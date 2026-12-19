<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Category;
use App\Models\Loan;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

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
        $staffUsers = User::whereIn('role', ['admin', 'librarian', 'staff'])->orderBy('name')->get();
        $stats = [
            'books' => Book::count(),
            'categories' => $categories->count(),
            'borrowed' => $loans->count(),
            'borrowed_members' => $loans->pluck('user_id')->unique()->count(),
            'overdue' => $loans->filter(fn (Loan $loan) => $loan->overdueDays() > 0)->count(),
            'members' => User::where('role', 'member')->count(),
            'admins' => User::where('role', 'admin')->count(),
            'librarians' => User::whereIn('role', ['librarian', 'staff'])->count(),
        ];
        $maxCategoryCount = max(1, (int) $categories->max('books_count'));

        return view('admin.dashboard', compact('loans', 'loanRecords', 'reservationQueues', 'categories', 'staffUsers', 'stats', 'maxCategoryCount'));
    }

    public function accounts(Request $request): View
    {
        $validated = $request->validate([
            'role' => ['nullable', Rule::in(['librarian', 'member', 'admin'])],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $role = $validated['role'] ?? 'librarian';
        $search = $role === 'member' ? trim($validated['search'] ?? '') : '';
        $query = User::query();

        if ($role === 'librarian') {
            $query->whereIn('role', ['librarian', 'staff']);
        } else {
            $query->where('role', $role);
        }

        if ($search !== '') {
            $query->where(function ($query) use ($search): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->orderBy('name')->paginate(10)->withQueryString();
        $counts = [
            'librarian' => User::whereIn('role', ['librarian', 'staff'])->count(),
            'member' => User::where('role', 'member')->count(),
            'admin' => User::where('role', 'admin')->count(),
        ];

        return view('admin.admins', compact('users', 'role', 'search', 'counts'));
    }

    public function createLibrarian(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('createLibrarian', [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'temporary_password' => ['required', 'string', 'min:8', 'max:255'],
        ]);

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['temporary_password'],
            'role' => 'librarian',
            'is_active' => true,
            'must_change_password' => true,
        ]);

        return redirect()->route('admin.accounts', ['role' => 'librarian'])
            ->with('success', "{$data['name']} has been added as a librarian.");
    }

    public function editAccount(Request $request, User $user): View
    {
        abort_unless($this->canViewAccount($request->user(), $user), 403);

        $role = $this->accountTab($request, $user);
        $search = $role === 'member' ? (string) $request->query('search', '') : '';

        return $this->profileView($request, $user, $role, $search);
    }

    public function myProfile(Request $request): View
    {
        abort_unless($request->user()->role === 'member', 403);

        return $this->profileView($request, $request->user(), 'member', '');
    }

    private function profileView(Request $request, User $user, string $role, string $search): View
    {
        $actor = $request->user();
        $isOwnProfile = $user->is($actor);
        $isMember = $user->role === 'member';
        $canEditProfile = $this->canEditProfile($actor, $user);
        $canManageMemberActions = $actor->isLibrarian() && $isMember;
        $memberNumber = $isMember ? sprintf('LIB-%04d', $user->id) : null;
        $backUrl = $isOwnProfile
            ? route('books.index')
            : route('admin.accounts', array_filter(['role' => $role, 'search' => $search ?: null]));
        $historyUrl = $isOwnProfile
            ? route('my-account.loans')
            : route('admin.accounts.loans', array_merge(['user' => $user], $request->only(['role', 'search'])));

        $activeLoanCount = $isMember
            ? $user->loans()->whereNull('returned_at')->count()
            : 0;
        $currentLoans = $isMember
            ? $user->loans()->with(['book', 'recordedBy'])->whereNull('returned_at')->orderBy('due_at')->limit(5)->get()
            : collect();
        $loanHistory = $isMember
            ? $user->loans()->with(['book', 'returnedBy', 'finePaidBy'])->whereNotNull('returned_at')->orderByDesc('returned_at')->limit(10)->get()
            : collect();
        $reservationCount = $isMember
            ? $user->reservations()->whereNull('fulfilled_at')->whereNull('cancelled_at')->count()
            : 0;
        $latestReservation = $isMember
            ? Reservation::with('book')->where('user_id', $user->id)->whereNull('fulfilled_at')->whereNull('cancelled_at')->latest()->first()
            : null;
        $activeFines = $isMember
            ? $user->loans()->whereNull('returned_at')->get()
            : collect();
        $returnedFines = $isMember
            ? $user->loans()->whereNotNull('returned_at')->whereNull('fine_paid_at')->whereColumn('due_at', '<', 'returned_at')->get()
            : collect();
        $finesDue = $activeFines->sum(fn (Loan $loan) => $loan->fine())
            + $returnedFines->sum(fn (Loan $loan) => $loan->fineAtReturn());

        return view('admin.account-edit', compact(
            'user',
            'role',
            'search',
            'isOwnProfile',
            'isMember',
            'canEditProfile',
            'canManageMemberActions',
            'memberNumber',
            'backUrl',
            'historyUrl',
            'activeLoanCount',
            'currentLoans',
            'loanHistory',
            'reservationCount',
            'latestReservation',
            'finesDue',
        ));
    }

    public function updateAccount(Request $request, User $user): RedirectResponse
    {
        abort_unless($this->canEditProfile($request->user(), $user), 403);

        return $this->saveAccountDetails($request, $user);
    }

    public function updateMyProfile(Request $request): RedirectResponse
    {
        abort_unless($request->user()->role === 'member', 403);

        return $this->saveAccountDetails($request, $request->user());
    }

    private function saveAccountDetails(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:40'],
            'course' => ['nullable', 'string', 'max:120'],
            'section' => ['nullable', 'string', 'max:120'],
        ]);
        $user->update($data);

        if ($user->is($request->user()) && $user->role === 'member') {
            return redirect()->route('my-account')->with('success', 'Profile details updated.');
        }

        return $this->accountsRedirect($request, $user)->with('success', 'Account details updated.');
    }

    public function toggleAccountStatus(Request $request, User $user): RedirectResponse
    {
        abort_unless($this->canManageAccount($request->user(), $user), 403);

        if ($user->is($request->user())) {
            return back()->withErrors(['account' => 'You cannot deactivate your own account.']);
        }

        $user->update(['is_active' => ! $user->is_active]);

        $message = $user->is_active ? 'Account activated.' : 'Account deactivated.';

        if ($request->query('return_to') === 'profile') {
            return redirect()->route('admin.accounts.edit', ['user' => $user, 'role' => 'member'])
                ->with('success', $message);
        }

        return $this->accountsRedirect($request, $user)->with('success', $message);
    }

    public function resetMemberPassword(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();
        $canResetPassword = ($actor->isLibrarian() && $user->role === 'member')
            || ($actor->isAdmin() && ! $user->is($actor));
        abort_unless($canResetPassword, 403);

        $passwordField = 'password.'.$user->id;
        $temporaryPassword = $actor->isAdmin()
            ? $request->validate([
                $passwordField => ['required', 'string', 'min:8', 'max:255'],
            ])['password'][$user->id]
            : Str::password(16);
        $user->update([
            'password' => $temporaryPassword,
            'must_change_password' => true,
        ]);

        if ($actor->isAdmin()) {
            return $this->accountsRedirect($request, $user)
                ->with('success', 'Temporary password set. The account holder must change it at next sign in.');
        }

        return redirect()->route('admin.accounts.edit', ['user' => $user, 'role' => 'member'])
            ->with('success', 'Temporary password created. Share it securely; the member must change it at next sign in.')
            ->with('temporary_password', $temporaryPassword);
    }

    public function markLoanFinePaid(Request $request, User $user, Loan $loan): RedirectResponse
    {
        abort_unless(
            $request->user()->isLibrarian()
                && $user->role === 'member'
                && $loan->user_id === $user->id,
            403
        );
        abort_unless($loan->returned_at && $loan->fineAtReturn() > 0, 422, 'This loan has no returned fine to mark as paid.');

        if (! $loan->fine_paid_at) {
            $loan->update([
                'fine_paid_at' => now(),
                'fine_paid_by_id' => $request->user()->id,
            ]);
        }

        return redirect()->route('admin.accounts.edit', ['user' => $user, 'role' => 'member'])
            ->with('success', 'Fine marked as paid.');
    }

    public function accountLoanHistory(Request $request, User $user): View
    {
        abort_unless($this->canViewAccount($request->user(), $user), 403);

        return $this->loanHistoryView($request, $user);
    }

    public function myLoanHistory(Request $request): View
    {
        abort_unless($request->user()->role === 'member', 403);

        return $this->loanHistoryView($request, $request->user());
    }

    private function loanHistoryView(Request $request, User $user): View
    {
        $loanRecords = $user->loans()
            ->with(['book', 'recordedBy', 'returnedBy', 'finePaidBy'])
            ->orderByDesc('borrowed_at')
            ->paginate(10)
            ->withQueryString();
        $backUrl = $user->is($request->user())
            ? route('my-account')
            : route('admin.accounts.edit', array_merge(['user' => $user], $request->only('role')));

        return view('admin.account-loan-history', compact('user', 'loanRecords', 'backUrl'));
    }

    public function storeAdmin(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
            'role' => ['nullable', 'in:admin,librarian'],
        ]);

        $user = User::where('email', $data['email'])->firstOrFail();
        $role = $data['role'] ?? 'admin';

        if ($user->is(auth()->user()) && $user->isAdmin() && $role !== 'admin') {
            return back()->withErrors(['admin' => 'You cannot change your own admin access.']);
        }

        if ($role === 'librarian' && $user->role !== 'member') {
            return back()->withErrors(['email' => 'Only member accounts can be promoted to librarian.']);
        }

        if ($user->isAdmin() && $role !== 'admin' && User::where('role', 'admin')->count() <= 1) {
            return back()->withErrors(['admin' => 'The last admin account cannot be changed.']);
        }

        $user->update(['role' => $role]);

        $roleMessage = $role === 'admin' ? 'is now an admin.' : 'is now a librarian.';

        if ($request->query('return_to') === 'dashboard') {
            $destination = 'admin.dashboard';
        } elseif ($request->query('return_to') === 'accounts') {
            return redirect()->route('admin.accounts', ['role' => $role])
                ->with('success', "{$user->name} {$roleMessage}");
        } else {
            $destination = 'admin.admins';
        }

        return redirect()->route($destination)->with('success', "{$user->name} {$roleMessage}");
    }

    public function destroyAdmin(Request $request, User $user): RedirectResponse
    {
        if ($user->is(auth()->user())) {
            return back()->withErrors(['admin' => 'You cannot remove your own admin access.']);
        }

        if (! $user->isStaff()) {
            abort(404);
        }

        if ($user->isAdmin() && User::where('role', 'admin')->count() <= 1) {
            return back()->withErrors(['admin' => 'The last admin account cannot be removed.']);
        }

        $user->update(['role' => 'member']);

        $destination = $request->query('return_to') === 'dashboard' ? 'admin.dashboard' : 'admin.admins';

        return redirect()->route($destination)->with('success', "{$user->name} is no longer library staff.");
    }

    private function canManageAccount(User $actor, User $target): bool
    {
        if ($target->isAdmin()) {
            return false;
        }

        if ($target->isLibrarian()) {
            return $actor->isAdmin();
        }

        return $target->role === 'member' && $actor->isStaff();
    }

    private function canViewAccount(User $actor, User $target): bool
    {
        if ($target->role === 'member' && $actor->is($target)) {
            return true;
        }

        if ($target->role === 'member') {
            return $actor->isStaff();
        }

        return $target->isLibrarian() && $actor->isAdmin();
    }

    private function canEditProfile(User $actor, User $target): bool
    {
        if ($target->role === 'member') {
            return $actor->isStaff() || $actor->is($target);
        }

        return $target->isLibrarian() && $actor->isAdmin();
    }

    private function accountTab(Request $request, User $user): string
    {
        $requestedRole = $request->query('role');
        if (in_array($requestedRole, ['librarian', 'member', 'admin'], true)) {
            return $requestedRole;
        }

        if ($user->isAdmin()) {
            return 'admin';
        }

        return $user->isLibrarian() ? 'librarian' : 'member';
    }

    private function accountsRedirect(Request $request, User $user): RedirectResponse
    {
        $role = $this->accountTab($request, $user);
        $parameters = ['role' => $role];

        if ($role === 'member' && $request->query('search')) {
            $parameters['search'] = $request->query('search');
        }

        return redirect()->route('admin.accounts', $parameters);
    }
}
