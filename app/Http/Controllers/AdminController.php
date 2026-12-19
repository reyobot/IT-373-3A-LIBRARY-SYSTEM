<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Category;
use App\Models\Loan;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function dashboard()
    {
        $loans = Loan::with(['book', 'user'])
            ->whereNull('returned_at')
            ->orderBy('due_at')
            ->get();
        $loanRecords = Loan::with(['book', 'user'])
            ->orderByDesc('borrowed_at')
            ->orderByDesc('id')
            ->paginate(10);
        $reservationQueues = Reservation::with(['book', 'user'])
            ->whereNull('fulfilled_at')
            ->whereNull('cancelled_at')
            ->orderBy('book_id')
            ->orderBy('id')
            ->get()
            ->groupBy('book_id');
        $categories = Category::withCount('books')->orderBy('name')->get();
        $stats = [
            'books' => Book::count(),
            'borrowed' => $loans->count(),
            'overdue' => $loans->filter(fn (Loan $loan) => $loan->overdueDays() > 0)->count(),
            'members' => User::where('role', '!=', 'admin')->count(),
        ];
        $maxCategoryCount = max(1, (int) $categories->max('books_count'));

        return view('admin.dashboard', compact('loans', 'loanRecords', 'reservationQueues', 'categories', 'stats', 'maxCategoryCount'));
    }

    public function admins()
    {
        $admins = User::where('role', 'admin')->orderBy('name')->get();

        return view('admin.admins', compact('admins'));
    }

    public function storeAdmin(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
        ]);

        $user = User::where('email', $data['email'])->firstOrFail();
        $user->update(['role' => 'admin']);

        return redirect()->route('admin.admins')->with('success', "{$user->name} is now an admin.");
    }

    public function destroyAdmin(User $user)
    {
        if ($user->is(auth()->user())) {
            return back()->withErrors(['admin' => 'You cannot remove your own admin access.']);
        }

        if (! $user->isAdmin()) {
            abort(404);
        }

        if (User::where('role', 'admin')->count() <= 1) {
            return back()->withErrors(['admin' => 'The last admin account cannot be removed.']);
        }

        $user->update(['role' => 'member']);

        return redirect()->route('admin.admins')->with('success', "{$user->name} is no longer an admin.");
    }
}
