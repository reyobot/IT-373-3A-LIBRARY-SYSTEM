<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Loan;
use App\Models\Reservation;
use App\Models\User;
use App\Services\ReservationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LoanController extends Controller
{
    public function borrow(Book $book, ReservationService $reservations): RedirectResponse
    {
        abort_if(auth()->user()->isStaff(), 403, 'Library staff cannot borrow books');
        $user = auth()->user();

        DB::transaction(function () use ($book, $user, $reservations): void {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $lockedBook = Book::whereKey($book->id)->lockForUpdate()->firstOrFail();

            if (Loan::where('user_id', $user->id)->whereNull('returned_at')->count() >= 5) {
                throw ValidationException::withMessages([
                    'loan' => 'You can have no more than five active loans.',
                ]);
            }

            $userReservation = Reservation::where('user_id', $user->id)
                ->where('book_id', $lockedBook->id)
                ->whereNull('fulfilled_at')
                ->whereNull('cancelled_at')
                ->orderBy('id')
                ->first();

            if ($userReservation && ! $userReservation->notified_at) {
                throw ValidationException::withMessages([
                    'loan' => 'Your reservation is not ready yet.',
                ]);
            }

            $unreservedCopies = $lockedBook->available_copies - $reservations->readyCount($lockedBook);
            if ($lockedBook->available_copies < 1 || (! $userReservation && $unreservedCopies < 1)) {
                throw ValidationException::withMessages([
                    'loan' => 'No unreserved copies are currently available.',
                ]);
            }

            $userReservation?->update(['fulfilled_at' => now()]);
            $lockedBook->decrement('available_copies');
            Loan::create([
                'user_id' => $user->id,
                'book_id' => $lockedBook->id,
                'borrowed_at' => now(),
                'due_at' => now()->addDays(7),
                'recorded_by_id' => $user->id,
            ]);
            $lockedBook->refresh();
            $reservations->notifyAvailable($lockedBook);
        });

        return redirect()->route('my-library')->with('success', "{$book->title} has been borrowed.");
    }

    public function renew(Loan $loan): RedirectResponse
    {
        abort_if(auth()->user()->isStaff(), 403, 'Library staff cannot borrow books');
        abort_unless($loan->user_id === auth()->id(), 403);

        DB::transaction(function () use ($loan): void {
            $lockedLoan = Loan::whereKey($loan->id)->lockForUpdate()->firstOrFail();
            abort_unless($lockedLoan->user_id === auth()->id(), 403);

            if ($lockedLoan->returned_at) {
                throw ValidationException::withMessages(['loan' => 'This loan has already been returned.']);
            }

            if ($lockedLoan->renewal_count >= 1) {
                throw ValidationException::withMessages(['loan' => 'This loan has already been renewed.']);
            }

            if ($lockedLoan->due_at->isBefore(today())) {
                throw ValidationException::withMessages(['loan' => 'Overdue loans cannot be renewed.']);
            }

            $lockedLoan->update([
                'due_at' => $lockedLoan->due_at->copy()->addDays(7),
                'renewal_count' => $lockedLoan->renewal_count + 1,
            ]);
        });

        return redirect()->route('my-library')->with('success', 'Loan renewed for seven days.');
    }

    public function return(Loan $loan, ReservationService $reservations): RedirectResponse
    {
        abort_if(auth()->user()->isStaff(), 403, 'Library staff cannot borrow books');
        abort_unless($loan->user_id === auth()->id(), 403);
        $this->returnLoan($loan, $reservations, auth()->user());

        return redirect()->route('my-library')->with('success', 'Book returned.');
    }

    public function adminReturn(Loan $loan, ReservationService $reservations): RedirectResponse
    {
        $this->returnLoan($loan, $reservations, auth()->user());

        return redirect()->route('admin.dashboard')->with('success', 'Book marked as returned.');
    }

    private function returnLoan(Loan $loan, ReservationService $reservations, User $returnedBy): void
    {
        DB::transaction(function () use ($loan, $reservations, $returnedBy): void {
            $lockedLoan = Loan::whereKey($loan->id)->lockForUpdate()->firstOrFail();

            if ($lockedLoan->returned_at) {
                throw ValidationException::withMessages(['loan' => 'This book has already been returned.']);
            }

            $lockedBook = Book::whereKey($lockedLoan->book_id)->lockForUpdate()->firstOrFail();
            $lockedLoan->update([
                'returned_at' => now(),
                'returned_by_id' => $returnedBy->id,
            ]);
            $lockedBook->increment('available_copies');
            $lockedBook->refresh();
            $lockedBook->update([
                'available_copies' => min($lockedBook->copies, $lockedBook->available_copies),
            ]);
            $reservations->notifyAvailable($lockedBook);
        });
    }
}
