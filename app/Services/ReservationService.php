<?php

namespace App\Services;

use App\Models\Book;
use App\Models\Loan;
use App\Models\Reservation;
use App\Models\User;
use App\Notifications\ReservationNotification;
use Illuminate\Database\Eloquent\Collection;
use LogicException;

class ReservationService
{
    /**
     * @return Collection<int, User>
     */
    public function librarians(): Collection
    {
        return User::query()
            ->whereIn('role', ['librarian', 'staff'])
            ->where('is_active', true)
            ->get();
    }

    public function unpaidFineBalance(User $member): float
    {
        return (float) $member->loans()
            ->whereNull('fine_paid_at')
            ->get()
            ->sum(fn (Loan $loan) => $loan->returned_at ? $loan->fineAtReturn() : $loan->fine());
    }

    public function releaseHold(Reservation $reservation, Book $book): void
    {
        if ($reservation->status !== 'approved') {
            return;
        }

        if ($book->reserved_copies < 1) {
            throw new LogicException("Reservation {$reservation->id} is approved without a reserved copy.");
        }

        $book->decrement('reserved_copies');
    }

    public function notifyLibrarians(Reservation $reservation, string $event): void
    {
        $reservation->loadMissing(['book', 'member']);

        foreach ($this->librarians() as $librarian) {
            $librarian->notify(new ReservationNotification($reservation, $event));
        }
    }

    public function notifyMember(Reservation $reservation, string $event): void
    {
        $reservation->loadMissing(['book', 'member']);
        $reservation->member->notify(new ReservationNotification($reservation, $event));
    }

    public function notifyLibrariansCanApprove(Book $book): void
    {
        if ($book->availableToBorrow() < 1) {
            return;
        }

        $nextReservation = Reservation::query()
            ->pending()
            ->where('book_id', $book->id)
            ->orderBy('created_at')
            ->orderBy('id')
            ->with(['book', 'member'])
            ->first();

        if ($nextReservation) {
            $this->notifyLibrarians($nextReservation, 'ready');
        }
    }

    public function notifyNextMember(Book $book): void
    {
        if ($book->availableToBorrow() < 1) {
            return;
        }

        $nextReservation = Reservation::query()
            ->pending()
            ->where('book_id', $book->id)
            ->orderBy('created_at')
            ->orderBy('id')
            ->with(['book', 'member'])
            ->first();

        if ($nextReservation) {
            $this->notifyMember($nextReservation, 'queue-advanced');
        }
    }
}
