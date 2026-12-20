<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Reservation;
use App\Services\ReservationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LibrarianReservationController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeLibrarian($request);
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['all', 'pending', 'approved', 'rejected'])],
            'search' => ['nullable', 'string', 'max:100'],
            'requested_on' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $memberNumber = preg_replace('/^LIB-/i', '', $filters['search'] ?? '');
        $reservations = Reservation::query()
            ->with(['member', 'book', 'decidedBy'])
            ->when(($filters['status'] ?? 'all') !== 'all', fn ($query) => $query->where('status', $filters['status']))
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->whereHas('member', function ($memberQuery) use ($search, $memberNumber): void {
                $memberQuery->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
                if ($memberNumber !== '' && ctype_digit($memberNumber)) {
                    $memberQuery->orWhere('id', (int) $memberNumber);
                }
            }))
            ->when($filters['requested_on'] ?? null, fn ($query, $date) => $query->whereDate('created_at', $date))
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();
        $firstPendingByBook = Reservation::query()
            ->pending()
            ->whereIn('book_id', $reservations->getCollection()->pluck('book_id')->unique())
            ->orderBy('created_at')
            ->orderBy('id')
            ->get(['id', 'book_id'])
            ->groupBy('book_id')
            ->map(fn ($queue) => $queue->first()->id);

        foreach ($reservations as $reservation) {
            $reservation->can_approve = (int) $firstPendingByBook->get($reservation->book_id) === $reservation->id;
        }

        return view('librarian.reservations', compact('reservations', 'filters'));
    }

    public function approve(Request $request, Reservation $reservation, ReservationService $service): RedirectResponse
    {
        $this->authorizeLibrarian($request);
        $data = $request->validate([
            'pickup_until' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'librarian_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $approvedReservation = DB::transaction(function () use ($request, $reservation, $data): Reservation {
            $book = Book::query()->lockForUpdate()->findOrFail($reservation->book_id);
            $lockedReservation = Reservation::query()->lockForUpdate()->findOrFail($reservation->id);
            $this->ensurePending($lockedReservation);
            $firstPendingId = Reservation::query()
                ->pending()
                ->where('book_id', $book->id)
                ->orderBy('created_at')
                ->orderBy('id')
                ->value('id');
            if ((int) $firstPendingId !== (int) $lockedReservation->id) {
                throw ValidationException::withMessages([
                    'reservation' => 'Another member is ahead of this reservation in the queue.',
                ]);
            }

            if ($book->availableToBorrow() < 1) {
                throw ValidationException::withMessages([
                    'reservation' => 'No copy is available to hold yet. This request remains in the queue.',
                ]);
            }

            $book->increment('reserved_copies');
            $lockedReservation->update([
                'status' => 'approved',
                'librarian_note' => $data['librarian_note'] ?? null,
                'decided_by' => $request->user()->id,
                'decided_at' => now(),
                'pickup_until' => $data['pickup_until'],
            ]);

            return $lockedReservation->fresh(['member', 'book', 'decidedBy']);
        });

        $service->notifyMember($approvedReservation, 'approved');
        $service->notifyLibrariansCanApprove($approvedReservation->book);

        return back()->with('success', 'Reservation approved.');
    }

    public function reject(Request $request, Reservation $reservation, ReservationService $service): RedirectResponse
    {
        $this->authorizeLibrarian($request);
        $data = $request->validate([
            'librarian_note' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        [$rejectedReservation, $book] = DB::transaction(function () use ($request, $reservation, $data): array {
            $book = Book::query()->lockForUpdate()->findOrFail($reservation->book_id);
            $lockedReservation = Reservation::query()->lockForUpdate()->findOrFail($reservation->id);
            $this->ensurePending($lockedReservation);
            $lockedReservation->update([
                'status' => 'rejected',
                'librarian_note' => $data['librarian_note'],
                'decided_by' => $request->user()->id,
                'decided_at' => now(),
            ]);

            return [$lockedReservation->fresh(['member', 'book', 'decidedBy']), $book->fresh()];
        });

        $service->notifyMember($rejectedReservation, 'rejected');
        $service->notifyLibrariansCanApprove($book);
        $service->notifyNextMember($book);

        return back()->with('success', 'Reservation rejected.');
    }

    private function authorizeLibrarian(Request $request): void
    {
        abort_unless($request->user()->isLibrarian(), 403);
    }

    private function ensurePending(Reservation $reservation): void
    {
        if ($reservation->status === 'pending') {
            return;
        }

        $handledBy = $reservation->decidedBy?->name;
        $message = $handledBy
            ? "This reservation was already handled by {$handledBy}."
            : 'This reservation is no longer pending.';

        throw ValidationException::withMessages(['reservation' => $message]);
    }
}
