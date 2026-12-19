<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Reservation;
use App\Services\ReservationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReservationController extends Controller
{
    public function index()
    {
        if (auth()->user()->isStaff()) {
            return redirect()->route('admin.dashboard')
                ->with('warning', 'Library staff cannot borrow books.');
        }

        $reservations = Reservation::with('book')
            ->where('user_id', auth()->id())
            ->whereNull('fulfilled_at')
            ->whereNull('cancelled_at')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
        $queue = Reservation::whereIn('book_id', $reservations->pluck('book_id')->unique())
            ->whereNull('fulfilled_at')
            ->whereNull('cancelled_at')
            ->orderBy('book_id')
            ->orderBy('id')
            ->get(['id', 'book_id']);
        $positions = [];

        foreach ($queue as $reservation) {
            $positions[$reservation->book_id] ??= 0;
            $positions[$reservation->id] = ++$positions[$reservation->book_id];
        }

        foreach ($reservations as $reservation) {
            $reservation->queue_position = $positions[$reservation->id];
        }

        return view('reservations.index', compact('reservations'));
    }

    public function store(Book $book): RedirectResponse
    {
        abort_if(auth()->user()->isStaff(), 403, 'Library staff cannot borrow books');

        DB::transaction(function () use ($book): void {
            $lockedBook = Book::whereKey($book->id)->lockForUpdate()->firstOrFail();
            $service = app(ReservationService::class);

            $existing = Reservation::where('user_id', auth()->id())
                ->where('book_id', $lockedBook->id)
                ->whereNull('fulfilled_at')
                ->whereNull('cancelled_at')
                ->exists();

            if ($existing) {
                throw ValidationException::withMessages([
                    'reservation' => 'You already have an active reservation for this book.',
                ]);
            }

            if ($lockedBook->available_copies > $service->readyCount($lockedBook)) {
                throw ValidationException::withMessages([
                    'reservation' => 'A copy is available to borrow now.',
                ]);
            }

            Reservation::create([
                'user_id' => auth()->id(),
                'book_id' => $lockedBook->id,
            ]);
        });

        return redirect()->route('reservations.index')->with('success', "{$book->title} has been reserved.");
    }

    public function destroy(Reservation $reservation, ReservationService $service): RedirectResponse
    {
        abort_if(auth()->user()->isStaff(), 403, 'Library staff cannot borrow books');
        abort_unless($reservation->user_id === auth()->id(), 403);

        DB::transaction(function () use ($reservation, $service): void {
            $lockedReservation = Reservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail();

            if ($lockedReservation->fulfilled_at || $lockedReservation->cancelled_at) {
                throw ValidationException::withMessages([
                    'reservation' => 'This reservation is no longer active.',
                ]);
            }

            $lockedReservation->update(['cancelled_at' => now()]);
            $book = Book::whereKey($lockedReservation->book_id)->lockForUpdate()->firstOrFail();
            $service->notifyAvailable($book);
        });

        return redirect()->route('reservations.index')->with('success', 'Reservation cancelled.');
    }
}
