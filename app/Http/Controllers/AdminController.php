<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Book;
use App\Models\Category;
use App\Models\Loan;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminController extends Controller
{
    public function dashboard(Request $request): View
    {
        abort_unless($request->user()->isAdmin(), 403);
        $filters = $this->validateLoanFilters($request, true);
        $loans = $this->filteredLoans($filters)
            ->orderByDesc('borrowed_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();
        $reservationQueues = Reservation::with(['book', 'member'])
            ->whereIn('status', ['pending', 'approved'])
            ->orderBy('book_id')
            ->orderBy('created_at')
            ->get()
            ->groupBy('book_id');
        $categories = Category::withCount('books')->orderBy('name')->get();
        $staffUsers = User::whereIn('role', ['admin', 'librarian', 'staff'])->orderBy('name')->get();
        $librarians = User::whereIn('role', ['librarian', 'staff'])->orderBy('name')->get();
        $recordedCounts = Loan::query()
            ->selectRaw('recorded_by, COUNT(*) AS loan_count')
            ->groupBy('recorded_by')
            ->pluck('loan_count', 'recorded_by');
        $receivedCounts = Loan::query()
            ->whereNotNull('returned_at')
            ->whereNotNull('received_by')
            ->selectRaw('received_by, COUNT(*) AS return_count')
            ->groupBy('received_by')
            ->pluck('return_count', 'received_by');
        $overdueCounts = Loan::query()
            ->whereNull('returned_at')
            ->whereDate('due_at', '<', today())
            ->selectRaw('recorded_by, COUNT(*) AS overdue_count')
            ->groupBy('recorded_by')
            ->pluck('overdue_count', 'recorded_by');
        $librarianStats = $librarians->map(fn (User $librarian): array => [
            'user' => $librarian,
            'recorded' => (int) $recordedCounts->get($librarian->id, 0),
            'received' => (int) $receivedCounts->get($librarian->id, 0),
            'overdue' => (int) $overdueCounts->get($librarian->id, 0),
        ]);
        $tabCounts = [
            'all' => Loan::count(),
            'active' => Loan::whereNull('returned_at')->count(),
            'overdue' => Loan::whereNull('returned_at')->whereDate('due_at', '<', today())->count(),
            'returned' => Loan::whereNotNull('returned_at')->count(),
        ];
        $stats = [
            'books' => Book::count(),
            'active_loans' => Loan::whereNull('returned_at')->count(),
            'overdue_loans' => Loan::whereNull('returned_at')->whereDate('due_at', '<', today())->count(),
            'members' => User::where('role', 'member')->count(),
            'librarians' => User::whereIn('role', ['librarian', 'staff'])->count(),
        ];
        $maxCategoryCount = max(1, (int) $categories->max('books_count'));

        return view('admin.dashboard', compact(
            'loans',
            'reservationQueues',
            'categories',
            'staffUsers',
            'librarians',
            'librarianStats',
            'stats',
            'maxCategoryCount',
            'filters',
            'tabCounts',
        ));
    }

    public function reservationsReport(Request $request): View
    {
        abort_unless($request->user()->isAdmin(), 403);
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['all', 'pending', 'approved', 'rejected', 'cancelled', 'expired', 'fulfilled'])],
            'search' => ['nullable', 'string', 'max:100'],
            'requested_on' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $reservations = Reservation::query()
            ->with(['member', 'book', 'decidedBy', 'borrow'])
            ->when(($filters['status'] ?? 'all') !== 'all', fn ($query) => $query->where('status', $filters['status']))
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->whereHas('member', fn ($memberQuery) => $memberQuery
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('id', 'like', "%{$search}%")))
            ->when($filters['requested_on'] ?? null, fn ($query, $date) => $query->whereDate('created_at', $date))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.reservations', compact('reservations', 'filters'));
    }

    public function librarianDashboard(Request $request): View
    {
        $librarian = $request->user();
        abort_unless($librarian->isLibrarian(), 403);

        $filters = $this->validateLoanFilters($request, false);
        $activeStatus = $request->validate([
            'active_status' => ['nullable', Rule::in(['all', 'overdue', 'due-soon'])],
        ])['active_status'] ?? 'all';
        $borrowedLoans = Loan::forLibrarian($librarian)
            ->with(['member', 'book', 'recordedBy', 'receivedBy'])
            ->whereNull('returned_at');
        $borrowedLoans = $this->applyLoanFilters($borrowedLoans, $filters, false);

        if ($activeStatus === 'overdue') {
            $borrowedLoans->whereDate('due_at', '<', today());
        } elseif ($activeStatus === 'due-soon') {
            $borrowedLoans->whereDate('due_at', '>=', today())
                ->whereDate('due_at', '<=', today()->addDays(3));
        }

        $borrowedLoans = $borrowedLoans->orderBy('due_at')
            ->orderByDesc('borrowed_at')
            ->paginate(15, ['*'], 'loans_page')
            ->withQueryString();
        $loanHistory = $this->applyLoanFilters(
            Loan::forLibrarian($librarian)->with(['member', 'book', 'recordedBy', 'receivedBy']),
            $filters,
            true,
        )->orderByDesc('borrowed_at')
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'history_page')
            ->withQueryString();
        $stats = [
            'recorded_today' => Loan::forLibrarian($librarian)->whereDate('borrowed_at', today())->count(),
            'active_loans' => Loan::forLibrarian($librarian)->whereNull('returned_at')->count(),
            'overdue_loans' => Loan::forLibrarian($librarian)
                ->whereNull('returned_at')
                ->whereDate('due_at', '<', today())
                ->count(),
            'returns_received' => Loan::where('received_by', $librarian->id)
                ->whereBetween('returned_at', [now()->startOfMonth(), now()->endOfMonth()])
                ->count(),
            'pending_reservations' => Reservation::pending()->count(),
        ];
        $pendingReservations = Reservation::with(['member', 'book'])
            ->pending()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(15)
            ->get();
        $firstPendingByBook = Reservation::query()
            ->pending()
            ->whereIn('book_id', $pendingReservations->pluck('book_id')->unique())
            ->orderBy('created_at')
            ->orderBy('id')
            ->get(['id', 'book_id'])
            ->groupBy('book_id')
            ->map(fn ($queue) => $queue->first()->id);

        foreach ($pendingReservations as $reservation) {
            $reservation->can_approve = (int) $firstPendingByBook->get($reservation->book_id) === $reservation->id;
        }
        $tabCounts = [
            'all' => Loan::forLibrarian($librarian)->whereNull('returned_at')->count(),
            'overdue' => Loan::forLibrarian($librarian)->whereNull('returned_at')->whereDate('due_at', '<', today())->count(),
            'due-soon' => Loan::forLibrarian($librarian)->whereNull('returned_at')
                ->whereDate('due_at', '>=', today())
                ->whereDate('due_at', '<=', today()->addDays(3))
                ->count(),
        ];

        return view('librarian.dashboard', compact(
            'librarian',
            'filters',
            'activeStatus',
            'borrowedLoans',
            'loanHistory',
            'stats',
            'tabCounts',
            'pendingReservations',
        ));
    }

    public function librarianLoans(Request $request, User $librarian): View
    {
        abort_unless($librarian->isLibrarian(), 404);
        $filters = $this->validateLoanFilters($request, false);
        $loans = $this->applyLoanFilters(
            Loan::forLibrarian($librarian)->with(['member', 'book', 'recordedBy', 'receivedBy']),
            $filters,
            true,
        )->orderByDesc('borrowed_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.librarian-loans', compact('librarian', 'loans', 'filters'));
    }

    public function exportLoans(Request $request): StreamedResponse
    {
        $filters = $this->validateLoanFilters($request, true);
        $loans = $this->filteredLoans($filters)
            ->orderByDesc('borrowed_at')
            ->orderByDesc('id')
            ->lazy(500);

        return response()->streamDownload(function () use ($loans): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Member', 'Member number', 'Book', 'Borrowed', 'Due', 'Returned', 'Status', 'Recorded by', 'Received by', 'Fine']);

            foreach ($loans as $loan) {
                fputcsv($output, [
                    $loan->member->name,
                    sprintf('LIB-%04d', $loan->member_id),
                    $loan->book->title,
                    $loan->borrowed_at->toDateTimeString(),
                    $loan->due_at->toDateTimeString(),
                    $loan->returned_at?->toDateTimeString() ?? '',
                    $loan->statusLabel(),
                    $loan->recordedBy->name,
                    $loan->receivedBy?->name ?? '',
                    number_format($loan->returned_at ? $loan->fineAtReturn() : $loan->fine(), 2, '.', ''),
                ]);
            }

            fclose($output);
        }, 'loans-'.today()->toDateString().'.csv', ['Content-Type' => 'text/csv']);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateLoanFilters(Request $request, bool $includeLibrarian): array
    {
        $rules = [
            'status' => ['nullable', Rule::in(['all', 'active', 'overdue', 'returned'])],
            'search' => ['nullable', 'string', 'max:100'],
            'borrow_date' => ['nullable', 'date_format:Y-m-d'],
        ];

        if ($includeLibrarian) {
            $rules['librarian'] = [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(fn (Builder $query) => $query->whereIn('role', ['librarian', 'staff'])),
            ];
        }

        return $request->validate($rules);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function filteredLoans(array $filters): Builder
    {
        return $this->applyLoanFilters(
            Loan::with(['member', 'book', 'recordedBy', 'receivedBy']),
            $filters,
            true,
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyLoanFilters(Builder $query, array $filters, bool $includeStatus): Builder
    {
        if ($includeStatus && isset($filters['status'])) {
            if ($filters['status'] === 'active') {
                $query->whereNull('returned_at')->whereDate('due_at', '>=', today());
            } elseif ($filters['status'] === 'overdue') {
                $query->whereNull('returned_at')->whereDate('due_at', '<', today());
            } elseif ($filters['status'] === 'returned') {
                $query->whereNotNull('returned_at');
            }
        }

        if (isset($filters['librarian'])) {
            $query->where('recorded_by', $filters['librarian']);
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $memberNumber = preg_replace('/^LIB-/i', '', $search);
            $query->whereHas('member', function (Builder $memberQuery) use ($search, $memberNumber): void {
                $memberQuery->where(function (Builder $details) use ($search, $memberNumber): void {
                    $details->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                    if ($memberNumber !== '' && ctype_digit($memberNumber)) {
                        $details->orWhere('id', (int) $memberNumber);
                    }
                });
            });
        }

        if (isset($filters['borrow_date'])) {
            $query->whereDate('borrowed_at', $filters['borrow_date']);
        }

        return $query;
    }

    public function auditTrail(): View
    {
        $auditLogs = AuditLog::with('actor')->orderByDesc('id')->paginate(30);

        return view('admin.audit-trail', compact('auditLogs'));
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

        $librarian = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['temporary_password'],
            'role' => 'librarian',
            'is_active' => true,
            'must_change_password' => true,
        ]);
        AuditLog::record($request->user(), 'Librarian created', "Created librarian account for {$librarian->name}.", $librarian);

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
            ? $user->loans()->with(['book', 'receivedBy', 'finePaidBy'])->whereNotNull('returned_at')->orderByDesc('returned_at')->limit(10)->get()
            : collect();
        $reservationCount = $isMember
            ? $user->reservations()->whereIn('status', ['pending', 'approved'])->count()
            : 0;
        $latestReservation = $isMember
            ? Reservation::with('book')->where('member_id', $user->id)->whereIn('status', ['pending', 'approved'])->latest()->first()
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
        if ($request->user()->isStaff()) {
            AuditLog::record($request->user(), 'Account updated', "Updated account details for {$user->name}.", $user);
        }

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
        AuditLog::record(
            $request->user(),
            $user->is_active ? 'Account activated' : 'Account deactivated',
            ($user->is_active ? 'Activated' : 'Deactivated')." account for {$user->name}.",
            $user
        );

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
        AuditLog::record($actor, 'Password reset', "Set a temporary password for {$user->name}; the password itself was not recorded.", $user);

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
                && $loan->member_id === $user->id,
            403
        );
        abort_unless($loan->returned_at && $loan->fineAtReturn() > 0, 422, 'This borrow has no returned fine to mark as paid.');

        if (! $loan->fine_paid_at) {
            $loan->update([
                'fine_paid_at' => now(),
                'fine_paid_by_id' => $request->user()->id,
            ]);
            AuditLog::record(
                $request->user(),
                'Fine marked paid',
                "Marked the returned fine paid for {$user->name}'s copy of {$loan->book->title}.",
                $loan
            );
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
            ->with(['book', 'recordedBy', 'receivedBy', 'finePaidBy'])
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

        $previousRole = $user->role;
        $user->update(['role' => $role]);
        AuditLog::record(
            $request->user(),
            'Account role changed',
            "Changed {$user->name}'s role from {$previousRole} to {$role}.",
            $user
        );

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
        AuditLog::record(
            $request->user(),
            'Staff access removed',
            "Removed {$user->name}'s library staff access.",
            $user
        );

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
