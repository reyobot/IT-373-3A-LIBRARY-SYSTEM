@extends('layouts.app')
@section('title', 'Admin Dashboard')
@section('page-title', 'Admin dashboard')
@section('subtitle', 'Library-wide borrows, activity, and performance.')
@section('header-actions')
    <a class="button-secondary" href="{{ route('admin.accounts') }}">Manage accounts</a>
    <a class="button-primary" href="{{ route('books.create') }}">+ Add Book</a>
@endsection
@section('content')
    <div class="role-dashboard admin-loans-dashboard">
        <section class="dashboard-stats" aria-label="Library statistics">
            <article class="stat-card">
                <span>Total books</span>
                <strong>{{ $stats['books'] }}</strong>
                <small>In the catalog</small>
            </article>
            <article class="stat-card">
                <span>Active borrows</span>
                <strong>{{ $stats['active_loans'] }}</strong>
                <small>Currently borrowed</small>
            </article>
            <article class="stat-card stat-card-dark">
                <span>Overdue borrows</span>
                <strong>{{ $stats['overdue_loans'] }}</strong>
                <small>Past the due date</small>
            </article>
            <article class="stat-card">
                <span>Members</span>
                <strong>{{ $stats['members'] }}</strong>
                <small>Registered members</small>
            </article>
            <article class="stat-card">
                <span>Librarians</span>
                <strong>{{ $stats['librarians'] }}</strong>
                <small>Library staff</small>
            </article>
        </section>

        <section class="panel table-panel role-loans-panel">
            <div class="role-panel-heading">
                <div>
                    <h2>All borrows <span class="table-card-count">{{ $loans->total() }}</span></h2>
                    <p>Library-wide records · view only</p>
                </div>
                <a class="button-secondary" href="{{ route('admin.loans.export', request()->query()) }}">Export CSV</a>
            </div>

            <nav class="status-tabs" aria-label="Filter borrows by status">
                @foreach (['all' => 'All', 'active' => 'Active', 'overdue' => 'Overdue', 'returned' => 'Returned'] as $status => $label)
                    <a class="{{ ($filters['status'] ?? 'all') === $status ? 'is-active' : '' }}"
                        href="{{ route('admin.dashboard', array_merge(request()->except(['page']), ['status' => $status])) }}">
                        {{ $label }} {{ $tabCounts[$status] }}
                    </a>
                @endforeach
            </nav>

            <form class="loan-filter-form admin-loan-filter-form auto-filter-form" method="GET" action="{{ route('admin.dashboard') }}">
                <input type="hidden" name="status" value="{{ $filters['status'] ?? 'all' }}">
                <label>
                    <span>Librarian</span>
                    <select name="librarian">
                        <option value="">All librarians</option>
                        @foreach ($librarians as $librarian)
                            <option value="{{ $librarian->id }}" @selected((string) ($filters['librarian'] ?? '') === (string) $librarian->id)>
                                {{ $librarian->name }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <label>
                    <span>Member search</span>
                    <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search member">
                </label>
                <label>
                    <span>Borrow date</span>
                    <span class="date-filter-control">
                        <input type="date" name="borrow_date" value="{{ $filters['borrow_date'] ?? '' }}">
                        <button class="date-picker-button" type="button" data-date-picker aria-label="Open borrow date calendar" title="Choose a date">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 2v3m10-3v3M4 9h16M5 4h14a1 1 0 0 1 1 1v15H4V5a1 1 0 0 1 1-1Zm3 9h2m4 0h2m-8 4h2m4 0h2" /></svg>
                        </button>
                    </span>
                </label>
                <a class="button-secondary" href="{{ route('admin.dashboard') }}">Clear</a>
            </form>

            @if ($loans->isEmpty())
                <p class="empty-state">No borrows recorded yet.</p>
            @else
                <x-data-table
                    title="All borrows"
                    :count="$loans->total()"
                    :headers="['Member', 'Book', 'Borrowed', 'Due', 'Returned', 'Status', 'Recorded by', 'Received by', 'Fine']"
                    :pager="$loans->links('pagination.library')">
                            @foreach ($loans as $loan)
                                <tr>
                                    <td>
                                        <strong>{{ $loan->member->name }}</strong>
                                        <small>LIB-{{ str_pad((string) $loan->member_id, 4, '0', STR_PAD_LEFT) }}</small>
                                        <small class="mobile-recorded-by">Recorded by {{ $loan->recordedBy->name }}</small>
                                    </td>
                                    <td><span class="data-table-book" title="{{ $loan->book->title }}">{{ $loan->book->title }}</span></td>
                                    <td>{{ $loan->borrowed_at->format('M j, Y') }}</td>
                                    <td>{{ $loan->due_at->format('M j, Y') }}</td>
                                    <td>{{ $loan->returned_at?->format('M j, Y') ?? '—' }}</td>
                                    <td>
                                        <span class="loan-status-badge loan-status-{{ \Illuminate\Support\Str::slug($loan->statusLabel()) }}">
                                            {{ $loan->statusLabel() }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="loan-person">
                                            <span class="loan-person-avatar" aria-hidden="true">{{ strtoupper(substr($loan->recordedBy->name, 0, 1)) }}</span>
                                            {{ $loan->recordedBy->name }}
                                        </span>
                                    </td>
                                    <td>{{ $loan->receivedBy?->name ?? '—' }}</td>
                                    <td>
                                        @php($fine = $loan->returned_at ? $loan->fineAtReturn() : $loan->fine())
                                        @if ($fine > 0)
                                            ₱{{ number_format($fine, 2) }}{{ $loan->fine_paid_at ? ' · Paid' : ' · Due' }}
                                        @else
                                            —
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                </x-data-table>
            @endif
        </section>

        <section class="dashboard-columns role-dashboard-lower">
            <div class="dashboard-main-panels">
                <article class="panel table-panel librarian-performance-panel">
                    <div class="role-panel-heading">
                        <div>
                            <h2>Borrows per librarian</h2>
                            <p>Recorded borrows, returns received, and overdue books.</p>
                        </div>
                    </div>
                    @if ($librarianStats->isEmpty())
                        <p class="empty-state">No librarians have been added yet.</p>
                    @else
                        <div class="table-scroll">
                            <table class="role-loans-table">
                                <thead>
                                    <tr><th>Librarian</th><th>Borrows recorded</th><th>Returns received</th><th>Overdue borrows</th></tr>
                                </thead>
                                <tbody>
                                    @foreach ($librarianStats as $librarianStat)
                                        <tr>
                                            <td><a href="{{ route('admin.librarians.loans', $librarianStat['user']) }}">{{ $librarianStat['user']->name }}</a></td>
                                            <td>{{ $librarianStat['recorded'] }}</td>
                                            <td>{{ $librarianStat['received'] }}</td>
                                            <td>{{ $librarianStat['overdue'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </article>

                <article class="panel category-chart">
                    <h2>Books by category</h2>
                    @forelse ($categories as $category)
                        <div class="chart-row">
                            <span>{{ $category->name }}</span>
                            <div class="chart-track" role="img" aria-label="{{ $category->books_count }} books">
                                <span style="width: {{ ($category->books_count / $maxCategoryCount) * 100 }}%"></span>
                            </div>
                            <strong>{{ $category->books_count }}</strong>
                        </div>
                    @empty
                        <p class="empty-state">There are no categories yet.</p>
                    @endforelse
                </article>
            </div>

            <aside class="dashboard-side-panels">
                <article class="panel reservation-queue">
                    <h2>Reservation queue</h2>
                    @forelse ($reservationQueues as $queue)
                        @php($nextReservation = $queue->firstWhere('status', 'pending') ?? $queue->first())
                        <div class="reservation-row">
                            <div>
                                <strong>{{ $queue->first()->book->title }}</strong>
                                <small>Next: {{ $nextReservation->member->name }}</small>
                            </div>
                            <span class="availability-badge waiting">{{ $queue->where('status', 'pending')->count() }} waiting</span>
                        </div>
                    @empty
                        <p class="empty-state">There are no active reservations.</p>
                    @endforelse
                </article>

                <article class="panel admin-management-panel">
                    <h2>Manage staff</h2>
                    <ul class="dashboard-admin-list">
                        @foreach ($staffUsers as $staffUser)
                            <li>
                                <div class="dashboard-admin-identity">
                                    <span class="dashboard-admin-avatar" aria-hidden="true">{{ strtoupper(substr($staffUser->name, 0, 1)) }}</span>
                                    <span class="dashboard-admin-details">
                                        <strong>{{ $staffUser->name }}</strong>
                                        <small>{{ $staffUser->email }}</small>
                                    </span>
                                </div>
                                <div class="dashboard-admin-actions">
                                    <span class="dashboard-role-badge {{ $staffUser->isAdmin() ? 'dashboard-role-admin' : 'dashboard-role-librarian' }}">
                                        {{ $staffUser->isAdmin() ? 'Admin' : 'Librarian' }}
                                    </span>
                                    @if ($staffUser->is(auth()->user()))
                                        <span class="dashboard-current-admin">You</span>
                                    @else
                                        <form method="POST" action="{{ route('admin.admins.destroy', ['user' => $staffUser, 'return_to' => 'dashboard']) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button class="button-danger dashboard-remove-admin" type="submit" aria-label="Remove {{ $staffUser->name }} from library staff">Remove</button>
                                        </form>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                    <form id="dashboard-add-admin" class="dashboard-add-admin-form" method="POST"
                        action="{{ route('admin.admins.store', ['return_to' => 'dashboard']) }}">
                        @csrf
                        <h3>Add a librarian or admin</h3>
                        <label for="dashboard-admin-email">Account email</label>
                        <div class="dashboard-add-admin-field">
                            <input id="dashboard-admin-email" type="email" name="email" value="{{ old('email') }}"
                                placeholder="name@school.edu" required>
                        </div>
                        <div class="dashboard-add-admin-actions">
                            <button type="submit" name="role" value="librarian">Add librarian</button>
                            <button type="submit" name="role" value="admin">Add admin</button>
                        </div>
                        @error('email')<small class="field-error">{{ $message }}</small>@enderror
                        @error('role')<small class="field-error">{{ $message }}</small>@enderror
                    </form>
                </article>
            </aside>
        </section>
    </div>
@endsection
