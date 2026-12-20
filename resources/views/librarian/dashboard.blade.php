@extends('layouts.app')
@section('title', 'Librarian Dashboard')
@section('page-title', 'Librarian dashboard')
@section('subtitle', 'Your borrow records, active books, and returns.')
@section('header-actions')
    <a class="button-primary" href="{{ route('books.index') }}">Record borrow</a>
@endsection
@section('content')
    <div class="role-dashboard librarian-loans-dashboard">
        <section class="dashboard-stats" aria-label="My library activity">
            <article class="stat-card">
                <span>My borrows recorded today</span>
                <strong>{{ $stats['recorded_today'] }}</strong>
                <small>Issued by you</small>
            </article>
            <article class="stat-card">
                <span>My active borrows</span>
                <strong>{{ $stats['active_loans'] }}</strong>
                <small>Recorded by you</small>
            </article>
            <article class="stat-card stat-card-dark">
                <span>My overdue borrows</span>
                <strong>{{ $stats['overdue_loans'] }}</strong>
                <small>Recorded by you</small>
            </article>
            <article class="stat-card">
                <span>My returns received this month</span>
                <strong>{{ $stats['returns_received'] }}</strong>
                <small>Received at the desk</small>
            </article>
            <article class="stat-card">
                <span>Pending reservations</span>
                <strong>{{ $stats['pending_reservations'] }}</strong>
                <small>Awaiting librarian review</small>
            </article>
        </section>

        <section class="panel role-loans-panel" id="reservation-requests">
            <div class="role-panel-heading">
                <h2>Reservation requests <span class="table-card-count">{{ $stats['pending_reservations'] }}</span></h2>
                <a class="button-secondary" href="{{ route('librarian.reservations.index') }}">View all</a>
            </div>
            @if ($pendingReservations->isEmpty())
                <p class="empty-state">No pending reservation requests.</p>
            @else
                @include('librarian._reservation-requests', [
                    'reservations' => $pendingReservations,
                    'tableTitle' => 'Pending reservations',
                    'reservationCount' => $stats['pending_reservations'],
                    'reservationPager' => null,
                    'includeStatus' => false,
                ])
            @endif
        </section>

        <section class="panel table-panel role-loans-panel">
            <div class="role-panel-heading">
                <div>
                    <h2>Borrowed books <span class="table-card-count">{{ $borrowedLoans->total() }}</span></h2>
                    <p>Only borrows you recorded.</p>
                </div>
            </div>
            <nav class="status-tabs" aria-label="Filter my active borrows">
                @foreach (['all' => 'All', 'overdue' => 'Overdue', 'due-soon' => 'Due soon'] as $status => $label)
                    <a class="{{ $activeStatus === $status ? 'is-active' : '' }}"
                        href="{{ route('librarian.dashboard', array_merge(request()->except(['loans_page']), ['active_status' => $status])) }}">
                        {{ $label }} {{ $tabCounts[$status] }}
                    </a>
                @endforeach
            </nav>
            <form class="loan-filter-form auto-filter-form" method="GET" action="{{ route('librarian.dashboard') }}">
                <input type="hidden" name="active_status" value="{{ $activeStatus }}">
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
                <a class="button-secondary" href="{{ route('librarian.dashboard') }}">Clear</a>
            </form>

            @if ($borrowedLoans->isEmpty())
                <div class="role-empty-state">
                    <p>No borrows recorded yet.</p>
                    <a class="button-primary" href="{{ route('books.index') }}">Record borrow</a>
                </div>
            @else
                <x-data-table
                    title="Borrowed books"
                    :count="$borrowedLoans->total()"
                    :headers="['Member', 'Book', 'Borrowed', 'Due', 'Status', 'Action']"
                    table-class="borrowed-books-table"
                    :pager="$borrowedLoans->links('pagination.library')">
                            @foreach ($borrowedLoans as $loan)
                                @php($dueSoon = ! $loan->overdueDays() && $loan->due_at->lte(now()->endOfDay()->addDays(3)))
                                <tr>
                                    <td>
                                        <strong class="data-table-member">{{ $loan->member->name }}</strong>
                                        <small>LIB-{{ str_pad((string) $loan->member_id, 4, '0', STR_PAD_LEFT) }}</small>
                                    </td>
                                    <td><span class="data-table-book" title="{{ $loan->book->title }}">{{ $loan->book->title }}</span></td>
                                    <td>{{ $loan->borrowed_at->format('M j, Y') }}</td>
                                    <td>{{ $loan->due_at->format('M j, Y') }}</td>
                                    <td>
                                        @if ($loan->overdueDays())
                                            <span class="loan-status-badge loan-status-overdue">Overdue</span>
                                        @elseif ($dueSoon)
                                            <span class="loan-status-badge loan-status-due-soon">Due soon</span>
                                        @else
                                            <span class="loan-status-badge loan-status-active">Active</span>
                                        @endif
                                    </td>
                                    <td>
                                        <form method="POST" action="{{ route('librarian.loans.return', $loan) }}">
                                            @csrf
                                            <button class="button-secondary loan-return-button" type="submit">Mark returned</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                </x-data-table>
            @endif
        </section>

        <section class="panel table-panel role-loans-panel">
            <div class="role-panel-heading">
                <div>
                    <h2>My borrow history <span class="table-card-count">{{ $loanHistory->total() }}</span></h2>
                    <p>Every borrow recorded by you, including returns received by colleagues.</p>
                </div>
            </div>
            <form class="loan-filter-form loan-history-filter-form auto-filter-form" method="GET" action="{{ route('librarian.dashboard') }}">
                <label>
                    <span>Status</span>
                    <select name="status">
                        @foreach (['all' => 'All statuses', 'active' => 'Active', 'overdue' => 'Overdue', 'returned' => 'Returned'] as $status => $label)
                            <option value="{{ $status }}" @selected(($filters['status'] ?? 'all') === $status)>{{ $label }}</option>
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
                <a class="button-secondary" href="{{ route('librarian.dashboard') }}">Clear</a>
            </form>
            @if ($loanHistory->isEmpty())
                <div class="role-empty-state">
                    <p>No borrows recorded yet.</p>
                    <a class="button-primary" href="{{ route('books.index') }}">Record borrow</a>
                </div>
            @else
                <x-data-table
                    title="My borrow history"
                    :count="$loanHistory->total()"
                    :headers="['Member', 'Book', 'Borrowed', 'Due', 'Returned', 'Status', 'Recorded by', 'Received by', 'Fine']"
                    :pager="$loanHistory->links('pagination.library')">
                            @foreach ($loanHistory as $loan)
                                @php($fine = $loan->returned_at ? $loan->fineAtReturn() : $loan->fine())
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
    </div>
@endsection
