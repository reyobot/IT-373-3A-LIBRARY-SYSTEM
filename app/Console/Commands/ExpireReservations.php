<?php

namespace App\Console\Commands;

use App\Models\Book;
use App\Models\Reservation;
use App\Services\ReservationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpireReservations extends Command
{
    protected $signature = 'reservations:expire';

    protected $description = 'Expire approved reservations after their pickup deadline';

    public function handle(ReservationService $service): int
    {
        $reservationIds = Reservation::query()
            ->where('status', 'approved')
            ->whereNotNull('pickup_until')
            ->whereDate('pickup_until', '<', today())
            ->orderBy('id')
            ->pluck('id');
        $expiredCount = 0;

        foreach ($reservationIds as $reservationId) {
            $result = DB::transaction(function () use ($reservationId, $service): ?array {
                $reservation = Reservation::query()->find($reservationId);
                if (! $reservation) {
                    return null;
                }

                $book = Book::query()->lockForUpdate()->findOrFail($reservation->book_id);
                $lockedReservation = Reservation::query()->lockForUpdate()->findOrFail($reservationId);
                if ($lockedReservation->status !== 'approved'
                    || ! $lockedReservation->pickup_until
                    || ! $lockedReservation->pickup_until->isBefore(today())) {
                    return null;
                }

                $service->releaseHold($lockedReservation, $book);
                $lockedReservation->update(['status' => 'expired']);

                return [
                    'reservation' => $lockedReservation->fresh(['member', 'book']),
                    'book' => $book->fresh(),
                ];
            });

            if (! $result) {
                continue;
            }

            $service->notifyMember($result['reservation'], 'expired');
            $service->notifyNextMember($result['book']);
            $service->notifyLibrariansCanApprove($result['book']);
            $expiredCount++;
        }

        $this->info("Expired {$expiredCount} reservation(s).");

        return self::SUCCESS;
    }
}
