<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Loan;
use App\Models\Reservation;

class MyLibraryController extends Controller
{
    public function index()
    {
        if (auth()->user()->isStaff()) {
            return redirect()->route('admin.dashboard')
                ->with('warning', 'Library staff cannot borrow books.');
        }

        $loans = Loan::with('book.category')
            ->where('user_id', auth()->id())
            ->whereNull('returned_at')
            ->orderBy('due_at')
            ->get();
        $totalFine = $loans->sum(fn (Loan $loan) => $loan->fine());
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

        $favorites = auth()->user()->favoriteBooks()
            ->with('category')
            ->withCount('reviews')
            ->withAvg('reviews', 'rating')
            ->orderBy('title')
            ->get();
        $reviewableBooks = Book::whereHas('loans', fn ($query) => $query->where('user_id', auth()->id()))
            ->with(['reviews' => fn ($query) => $query->where('user_id', auth()->id())])
            ->withAvg('reviews', 'rating')
            ->orderBy('title')
            ->get();

        return view('library.index', compact('loans', 'totalFine', 'reservations', 'favorites', 'reviewableBooks'));
    }
}
