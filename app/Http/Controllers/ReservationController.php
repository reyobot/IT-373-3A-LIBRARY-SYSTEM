<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Loan;
use App\Models\Reservation;
use App\Models\User;
use App\Services\ReservationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReservationController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $member = $request->user();
        if ($member->isStaff()) {
            return redirect()->route($member->isAdmin() ? 'admin.dashboard' : 'librarian.dashboard')
                ->with('warning', 'Library staff cannot reserve books.');
        }

        abort_unless($member->role === 'member', 403);
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['all', 'pending', 'approved', 'rejected'])],
            'search' => ['nullable', 'string', 'max:100'],
            'requested_on' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $reservations = Reservation::query()
            ->with(['book', 'decidedBy'])
            ->where('member_id', $member->id)
            ->when(($filters['status'] ?? 'all') !== 'all', fn ($query) => $query->where('status', $filters['status']))
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->whereHas('book', fn ($bookQuery) => $bookQuery
                ->where('title', 'like', "%{$search}%")
                ->orWhere('author', 'like', "%{$search}%")))
            ->when($filters['requested_on'] ?? null, fn ($query, $date) => $query->whereDate('created_at', $date))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $positions = [];
        $queue = Reservation::query()
            ->pending()
            ->whereIn('book_id', $reservations->getCollection()->pluck('book_id')->unique())
            ->orderBy('book_id')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get(['id', 'book_id'])
            ->groupBy('book_id');

        foreach ($queue as $bookReservations) {
            $position = 0;
            foreach ($bookReservations as $queuedReservation) {
                $positions[$queuedReservation->id] = ++$position;
            }
        }

        foreach ($reservations as $reservation) {
            $reservation->queue_position = $positions[$reservation->id] ?? null;
        }

        return view('reservations.index', compact('reservations', 'filters'));
    }

    public function store(Request $request, Book $book, ReservationService $service): RedirectResponse
    {
        $data = $request->validate([
            'member_note' => ['nullable', 'string', 'max:255'],
        ]);
        $memberId = $request->user()->id;

        $reservation = DB::transaction(function () use ($book, $memberId, $data, $service): Reservation {
            $lockedBook = Book::query()->lockForUpdate()->findOrFail($book->id);
            $member = User::query()->lockForUpdate()->findOrFail($memberId);

            if ($member->role !== 'member') {
                abort(403);
            }
            if (! $member->is_active) {
                throw ValidationException::withMessages([
                    'reservation' => 'Inactive members cannot reserve books.',
                ]);
            }
            if (Loan::forMember($member)->whereNull('returned_at')->count() >= 5) {
                throw ValidationException::withMessages([
                    'reservation' => 'You have reached the limit of five active borrows.',
                ]);
            }
            if ($service->unpaidFineBalance($member) > 0) {
                throw ValidationException::withMessages([
                    'reservation' => 'Unpaid fines must be cleared before reserving a book.',
                ]);
            }

            $activeReservations = Reservation::query()
                ->where('member_id', $member->id)
                ->whereIn('status', ['pending', 'approved']);
            if ($activeReservations->where('book_id', $lockedBook->id)->exists()) {
                throw ValidationException::withMessages([
                    'reservation' => 'You already have a pending or approved reservation for this book.',
                ]);
            }
            if (Reservation::query()
                ->where('member_id', $member->id)
                ->whereIn('status', ['pending', 'approved'])
                ->count() >= 3) {
                throw ValidationException::withMessages([
                    'reservation' => 'You can have at most three pending or approved reservations.',
                ]);
            }

            $librarians = User::query()
                ->whereIn('role', ['librarian', 'staff'])
                ->where('is_active', true)
                ->withCount(['assignedReservations as open_reservations_count' => fn (Builder $query) => $query->where('status', 'pending')])
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            $assignedLibrarian = null;

            foreach ($librarians as $librarian) {
                if ($assignedLibrarian === null || $librarian->open_reservations_count < $assignedLibrarian->open_reservations_count) {
                    $assignedLibrarian = $librarian;
                }
            }

            return Reservation::create([
                'member_id' => $member->id,
                'book_id' => $lockedBook->id,
                'status' => 'pending',
                'member_note' => $data['member_note'] ?? null,
                'assigned_librarian_id' => $assignedLibrarian?->id,
            ]);
        });

        $service->notifyLibrarians($reservation, 'created');

        return redirect()->back()->with('success', 'Reservation sent. A librarian will review it.');
    }

    public function destroy(Request $request, Reservation $reservation, ReservationService $service): RedirectResponse
    {
        abort_unless($reservation->member_id === $request->user()->id, 403);

        $book = DB::transaction(function () use ($reservation, $request, $service): Book {
            $lockedBook = Book::query()->lockForUpdate()->findOrFail($reservation->book_id);
            $lockedReservation = Reservation::query()->lockForUpdate()->findOrFail($reservation->id);

            abort_unless($lockedReservation->member_id === $request->user()->id, 403);
            if (! in_array($lockedReservation->status, ['pending', 'approved'], true)) {
                throw ValidationException::withMessages([
                    'reservation' => 'Only pending or approved reservations can be cancelled.',
                ]);
            }

            $service->releaseHold($lockedReservation, $lockedBook);
            $lockedReservation->update(['status' => 'cancelled']);

            return $lockedBook;
        });

        $service->notifyLibrariansCanApprove($book->refresh());
        $service->notifyNextMember($book);

        return redirect()->route('reservations.index')->with('success', 'Reservation cancelled.');
    }
}
