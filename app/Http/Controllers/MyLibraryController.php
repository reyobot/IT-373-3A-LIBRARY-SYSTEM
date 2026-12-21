<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Loan;
use App\Models\Reservation;
use Illuminate\Http\Request;

class MyLibraryController extends Controller
{
    public function index(Request $request)
    {
        $member = $request->user();
        if ($member->isStaff()) {
            return redirect()->route($member->isAdmin() ? 'admin.dashboard' : 'librarian.dashboard')
                ->with('warning', 'Library staff cannot borrow books.');
        }

        abort_unless($member->can('viewAny', Loan::class), 403);

        $loans = Loan::forMember($member)
            ->with(['book.category', 'recordedBy'])
            ->whereNull('returned_at')
            ->orderBy('due_at')
            ->get();
        $totalFine = $loans->sum(fn (Loan $loan) => $loan->fine());
        $loanHistory = Loan::forMember($member)
            ->with(['book', 'recordedBy', 'receivedBy'])
            ->whereNotNull('returned_at')
            ->orderByDesc('returned_at')
            ->paginate(15)
            ->withQueryString();
        $reservations = Reservation::with('book.category')
            ->where('member_id', $member->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(3)
            ->get();
        $queue = Reservation::pending()
            ->whereIn('book_id', $reservations->pluck('book_id')->unique())
            ->orderBy('book_id')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get(['id', 'book_id']);
        $positions = [];

        foreach ($queue as $reservation) {
            $positions[$reservation->book_id] ??= 0;
            $positions[$reservation->id] = ++$positions[$reservation->book_id];
        }

        foreach ($reservations as $reservation) {
            $reservation->queue_position = $positions[$reservation->id] ?? null;
        }

        return view('library.index', compact('loans', 'loanHistory', 'totalFine', 'reservations'));
    }

    public function favoritesAndReviews(Request $request)
    {
        $member = $request->user();
        if ($member->isStaff()) {
            return redirect()->route($member->isAdmin() ? 'admin.dashboard' : 'librarian.dashboard')
                ->with('warning', 'Library staff cannot borrow books.');
        }

        abort_unless($member->can('viewAny', Loan::class), 403);

        $favorites = $member->favoriteBooks()
            ->withCount('reviews')
            ->withAvg('reviews', 'rating')
            ->orderBy('title')
            ->get();
        $reviewableBooks = Book::query()
            ->whereHas('loans', fn ($query) => $query->forMember($member))
            ->with([
                'reviews' => fn ($query) => $query->where('user_id', $member->id),
                'loans' => fn ($query) => $query->forMember($member)
                    ->orderByDesc('borrowed_at')
                    ->orderByDesc('id'),
            ])
            ->withAvg('reviews', 'rating')
            ->orderBy('title')
            ->get();
        $postedReviews = $member->reviews()
            ->with('book')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return view('library.favorites-reviews', compact('favorites', 'reviewableBooks', 'postedReviews'));
    }
}
