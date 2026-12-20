<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Book;
use App\Models\Loan;
use App\Models\Reservation;
use App\Models\User;
use App\Services\ReservationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoanController extends Controller
{
    public function create(Request $request, Book $book, ReservationService $reservations): View
    {
        $this->authorizeLibrarian();
        $book->load('category');
        $reservation = null;
        $selectedMember = null;

        if ($request->filled('reservation_id')) {
            $reservation = Reservation::with('member')
                ->whereKey($request->integer('reservation_id'))
                ->firstOrFail();
            abort_unless($reservation->book_id === $book->id && $reservation->status === 'approved', 404);
            $member = $reservation->member;
            $selectedMember = [
                'id' => $member->id,
                'name' => $member->name,
                'email' => $member->email,
                'member_number' => sprintf('LIB-%04d', $member->id),
                'active' => $member->is_active,
                'active_loans' => $member->loans()->whereNull('returned_at')->count(),
                'unpaid_fines' => $reservations->unpaidFineBalance($member),
                'has_approved_reservation' => true,
            ];
        }

        return view('loans.create', [
            'book' => $book,
            'availableCopies' => $book->availableToBorrow(),
            'borrowedOn' => today()->toDateString(),
            'defaultDueDate' => today()->addDays(7)->toDateString(),
            'reservation' => $reservation,
            'selectedMember' => $selectedMember,
        ]);
    }

    public function searchMembers(Request $request, Book $book): JsonResponse
    {
        $this->authorizeLibrarian();
        $search = trim((string) $request->query('search', ''));

        if ($search === '') {
            return response()->json([]);
        }

        $memberNumber = preg_replace('/^LIB-/i', '', $search);
        $members = User::query()
            ->where('role', 'member')
            ->where(function ($query) use ($search, $memberNumber): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
                if ($memberNumber !== '' && ctype_digit($memberNumber)) {
                    $query->orWhere('id', (int) $memberNumber);
                }
            })
            ->withCount(['loans as active_loans_count' => fn ($query) => $query->whereNull('returned_at')])
            ->with(['loans' => fn ($query) => $query->whereNull('fine_paid_at')])
            ->orderBy('name')
            ->limit(10)
            ->get()
            ->map(function (User $member) use ($book): array {
                $approvedReservation = Reservation::where('member_id', $member->id)
                    ->where('book_id', $book->id)
                    ->where('status', 'approved')
                    ->exists();

                return [
                    'id' => $member->id,
                    'name' => $member->name,
                    'email' => $member->email,
                    'member_number' => sprintf('LIB-%04d', $member->id),
                    'active' => $member->is_active,
                    'active_loans' => $member->active_loans_count,
                    'unpaid_fines' => $member->loans->sum(fn (Loan $loan) => $loan->returned_at
                        ? $loan->fineAtReturn()
                        : $loan->fine()),
                    'has_approved_reservation' => $approvedReservation,
                ];
            });

        return response()->json($members);
    }

    public function store(Request $request, Book $book, ReservationService $reservations): RedirectResponse
    {
        $this->authorizeLibrarian();
        $data = $request->validate([
            'member_id' => ['required', 'integer', 'exists:users,id'],
            'loan_period' => ['required', 'in:7,14,custom'],
            'due_date' => ['nullable', 'required_if:loan_period,custom', 'date_format:Y-m-d', 'after_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'reservation_id' => ['nullable', 'integer', 'exists:reservations,id'],
        ]);

        $librarian = $request->user();
        $loan = DB::transaction(function () use ($book, $data, $librarian): Loan {
            $lockedBook = Book::whereKey($book->id)->lockForUpdate()->firstOrFail();
            $member = User::whereKey($data['member_id'])->lockForUpdate()->firstOrFail();

            if ($member->role !== 'member') {
                throw ValidationException::withMessages(['member_id' => 'Select a library member.']);
            }
            if (! $member->is_active) {
                throw ValidationException::withMessages(['loan' => 'This member account is inactive.']);
            }

            if (Loan::forMember($member)->whereNull('returned_at')->count() >= 5) {
                throw ValidationException::withMessages([
                    'loan' => 'This member already has the maximum of five active borrows.',
                ]);
            }

            if ($this->unpaidFineBalance($member) > 0) {
                throw ValidationException::withMessages([
                    'loan' => 'This member has unpaid fines. The balance must be paid before borrowing.',
                ]);
            }

            $userReservation = Reservation::where('member_id', $member->id)
                ->where('book_id', $lockedBook->id)
                ->where('status', 'approved')
                ->when($data['reservation_id'] ?? null, fn ($query, $id) => $query->whereKey($id))
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if (($data['reservation_id'] ?? null) && ! $userReservation) {
                throw ValidationException::withMessages([
                    'loan' => 'This approved reservation does not belong to the selected member and book.',
                ]);
            }

            if (! $userReservation && Reservation::where('member_id', $member->id)
                ->where('book_id', $lockedBook->id)
                ->where('status', 'pending')
                ->exists()) {
                throw ValidationException::withMessages([
                    'loan' => 'This member has a reservation request that is still pending review.',
                ]);
            }

            if ($lockedBook->available_copies < 1 || (! $userReservation && $lockedBook->availableToBorrow() < 1)) {
                throw ValidationException::withMessages([
                    'loan' => 'No available copy can be issued to this member.',
                ]);
            }

            if ($userReservation && $lockedBook->reserved_copies < 1) {
                throw ValidationException::withMessages([
                    'loan' => 'This reservation no longer has a copy on hold.',
                ]);
            }

            $lockedBook->decrement('available_copies');
            $days = $data['loan_period'] === 'custom' ? null : (int) $data['loan_period'];
            $dueAt = $days
                ? now()->addDays($days)
                : Carbon::parse($data['due_date'])->startOfDay();
            $loan = Loan::create([
                'member_id' => $member->id,
                'book_id' => $lockedBook->id,
                'borrowed_at' => now(),
                'due_at' => $dueAt,
                'notes' => $data['notes'] ?? null,
                'recorded_by' => auth()->id(),
            ]);
            if ($userReservation) {
                $lockedBook->decrement('reserved_copies');
                $userReservation->update([
                    'status' => 'fulfilled',
                    'fulfilled_borrow_id' => $loan->id,
                ]);
            }
            AuditLog::record(
                $librarian,
                'Borrow recorded',
                "Recorded {$member->name} borrowing {$lockedBook->title}.",
                $loan
            );
            $lockedBook->refresh();

            return $loan;
        });
        $reservations->notifyLibrariansCanApprove($book->fresh());

        return redirect()->route('loans.receipt', $loan);
    }

    public function receipt(Loan $loan): View
    {
        $this->authorizeLibrarian();
        $loan->load(['member', 'book.category', 'recordedBy']);

        return view('loans.receipt', [
            'loan' => $loan,
            'memberNumber' => sprintf('LIB-%04d', $loan->member_id),
            'receiptNumber' => sprintf('LN-%06d', $loan->id),
        ]);
    }

    public function staffReturn(Loan $loan, ReservationService $reservations): RedirectResponse
    {
        abort_unless(auth()->user()->can('return', $loan), 403);
        $this->returnLoan($loan, $reservations, auth()->user());

        return redirect()->route('librarian.dashboard')->with('success', 'Book marked as returned.');
    }

    private function returnLoan(Loan $loan, ReservationService $reservations, User $returnedBy): void
    {
        $book = DB::transaction(function () use ($loan, $returnedBy): Book {
            $lockedLoan = Loan::whereKey($loan->id)->lockForUpdate()->firstOrFail();

            if ($lockedLoan->returned_at) {
                throw ValidationException::withMessages(['loan' => 'This book has already been returned.']);
            }

            $lockedBook = Book::whereKey($lockedLoan->book_id)->lockForUpdate()->firstOrFail();
            $lockedLoan->update([
                'returned_at' => now(),
                'received_by' => $returnedBy->id,
            ]);
            $lockedBook->increment('available_copies');
            $lockedBook->refresh();
            $lockedBook->update([
                'available_copies' => min($lockedBook->copies, $lockedBook->available_copies),
            ]);
            if ($returnedBy->isStaff()) {
                AuditLog::record(
                    $returnedBy,
                    'Book returned',
                    "Marked {$lockedBook->title} returned for {$lockedLoan->member->name}.",
                    $lockedLoan
                );
            }

            return $lockedBook->fresh();
        });
        $reservations->notifyLibrariansCanApprove($book);
        $reservations->notifyNextMember($book);
    }

    private function authorizeLibrarian(): void
    {
        abort_unless(auth()->user()->can('create', Loan::class), 403);
    }

    private function unpaidFineBalance(User $member): int
    {
        return $member->loans()
            ->whereNull('fine_paid_at')
            ->get()
            ->sum(fn (Loan $loan) => $loan->returned_at ? $loan->fineAtReturn() : $loan->fine());
    }
}
