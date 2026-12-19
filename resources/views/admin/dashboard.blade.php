@extends('layouts.app')
@section('title', 'Admin Dashboard')
@section('page-title', 'Admin dashboard')
@section('subtitle', 'Track borrowing, manage books and admins.')
@section('header-actions')
    @if (auth()->user()->isAdmin())
        <a class="button-secondary dashboard-add-admin" href="{{ route('admin.accounts') }}">Manage accounts</a>
    @endif
    <a class="button-primary" href="{{ route('books.create') }}">+ Add Book</a>
@endsection
@section('content')
    <div class="admin-dashboard">
        <section class="dashboard-stats" aria-label="Library statistics">
            <article class="stat-card">
                <span>Total books</span>
                <strong>{{ $stats['books'] }}</strong>
                <small>{{ $stats['categories'] }} categories</small>
            </article>
            <article class="stat-card">
                <span>Borrowed</span>
                <strong>{{ $stats['borrowed'] }}</strong>
                <small>Across {{ $stats['borrowed_members'] }} members</small>
            </article>
            <article class="stat-card stat-card-dark">
                <span>Overdue</span>
                <strong>{{ $stats['overdue'] }}</strong>
                <small>Fines at ₱5 per day</small>
            </article>
            <article class="stat-card">
                <span>Members</span>
                <strong>{{ $stats['members'] }}</strong>
                <small>{{ $stats['admins'] }} admins · {{ $stats['librarians'] }} librarians</small>
            </article>
        </section>

        <section class="dashboard-columns">
            <div class="dashboard-main-panels">
                <article class="panel table-panel">
                    <div class="panel-heading dashboard-panel-heading">
                        <h2>Borrowed books</h2>
                        @unless ($loans->isEmpty())
                            <div class="loan-filters" role="group" aria-label="Filter borrowed books">
                                <button class="is-active" type="button" data-loan-filter="all" aria-pressed="true">All</button>
                                <button type="button" data-loan-filter="overdue" aria-pressed="false">Overdue</button>
                                <button type="button" data-loan-filter="due-soon" aria-pressed="false">Due soon</button>
                            </div>
                        @endunless
                    </div>
                    @if ($loans->isEmpty())
                        <p class="empty-state">There are no active loans.</p>
                    @else
                        <div class="table-scroll">
                            <table>
                                <thead>
                                    <tr><th>Member</th><th>Book</th><th>Due</th><th>Status</th><th>Action</th></tr>
                                </thead>
                                <tbody>
                                    @foreach ($loans as $loan)
                                        @php($overdueDays = $loan->overdueDays())
                                        @php($loanStatus = $overdueDays > 0 ? 'overdue' : ($loan->due_at->lte(now()->endOfDay()->addDays(3)) ? 'due-soon' : 'on-time'))
                                        <tr data-loan-status="{{ $loanStatus }}">
                                            <td>{{ $loan->user->name }}</td>
                                            <td>{{ $loan->book->title }}</td>
                                            <td>{{ $loan->due_at->format('M j') }}</td>
                                            <td>
                                                @if ($loanStatus === 'overdue')
                                                    <span class="status-pill status-overdue">Overdue</span>
                                                @elseif ($loanStatus === 'due-soon')
                                                    <span class="status-pill status-due-soon">Due soon</span>
                                                @else
                                                    <span class="status-pill status-current">On time</span>
                                                @endif
                                            </td>
                                            <td>
                                                <form method="POST" action="{{ route('admin.loans.return', $loan) }}">
                                                    @csrf
                                                    <button class="{{ $overdueDays > 0 ? 'button-danger' : 'button-secondary' }}" type="submit">Mark returned</button>
                                                </form>
                                            </td>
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
                @if (auth()->user()->isAdmin())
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
                            @error('email')
                                <small class="field-error">{{ $message }}</small>
                            @enderror
                            @error('role')
                                <small class="field-error">{{ $message }}</small>
                            @enderror
                        </form>
                    </article>
                @endif

                <article class="panel reservation-queue">
                    <h2>Reservation queue</h2>
                    @forelse ($reservationQueues as $queue)
                        @php($nextReservation = $queue->first(fn ($reservation) => $reservation->notified_at) ?? $queue->first())
                        <div class="reservation-row">
                            <div>
                                <strong>{{ $queue->first()->book->title }}</strong>
                                <small>Next: {{ $nextReservation->user->name }}</small>
                            </div>
                            <span class="availability-badge waiting">{{ $queue->count() }} waiting</span>
                        </div>
                    @empty
                        <p class="empty-state">There are no active reservations.</p>
                    @endforelse
                </article>
            </aside>
        </section>

        <section class="panel table-panel loan-history">
            <div class="panel-heading"><h2>Loan history</h2></div>
            @if ($loanRecords->isEmpty())
                <p class="empty-state">There are no loan records yet.</p>
            @else
                <div class="table-scroll">
                    <table>
                        <thead>
                            <tr><th>Member</th><th>Book</th><th>Borrowed</th><th>Due</th><th>Returned</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($loanRecords as $loan)
                                <tr>
                                    <td>{{ $loan->user->name }}</td>
                                    <td>{{ $loan->book->title }}</td>
                                    <td>{{ $loan->borrowed_at->format('M j, Y') }}</td>
                                    <td>{{ $loan->due_at->format('M j, Y') }}</td>
                                    <td>{{ $loan->returned_at?->format('M j, Y') ?? '—' }}</td>
                                    <td>
                                        @if ($loan->returned_at)
                                            <span class="status-pill status-current">Returned</span>
                                        @elseif ($loan->overdueDays())
                                            <span class="status-pill status-overdue">Overdue</span>
                                        @else
                                            <span class="status-pill status-current">Borrowed</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $loanRecords->links('pagination.library') }}
            @endif
        </section>
    </div>

    <script>
        document.querySelectorAll('[data-loan-filter]').forEach((button) => {
            button.addEventListener('click', () => {
                const filter = button.dataset.loanFilter;

                document.querySelectorAll('[data-loan-filter]').forEach((filterButton) => {
                    const isActive = filterButton === button;
                    filterButton.classList.toggle('is-active', isActive);
                    filterButton.setAttribute('aria-pressed', String(isActive));
                });

                document.querySelectorAll('[data-loan-status]').forEach((row) => {
                    row.hidden = filter !== 'all' && row.dataset.loanStatus !== filter;
                });
            });
        });
    </script>
@endsection
