<?php

namespace App\Services;

use App\Models\Book;
use App\Models\Reservation;

class ReservationService
{
    public function readyCount(Book $book): int
    {
        return Reservation::where('book_id', $book->id)
            ->whereNotNull('notified_at')
            ->whereNull('fulfilled_at')
            ->whereNull('cancelled_at')
            ->count();
    }

    public function notifyAvailable(Book $book): void
    {
        $book->refresh();
        $readyCount = $this->readyCount($book);
        $slots = max(0, $book->available_copies - $readyCount);

        if ($slots === 0) {
            return;
        }

        $nextReservations = Reservation::where('book_id', $book->id)
            ->whereNull('notified_at')
            ->whereNull('fulfilled_at')
            ->whereNull('cancelled_at')
            ->orderBy('id')
            ->limit($slots)
            ->get();

        foreach ($nextReservations as $reservation) {
            $reservation->update(['notified_at' => now()]);
        }
    }
}
