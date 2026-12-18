@extends('layouts.app')
@section('title', 'Admin Dashboard')
@section('page-title', 'Admin Dashboard')
@section('subtitle', 'Track borrowing and manage the library.')
@section('header-actions')
    <a class="button-secondary" href="{{ route('admin.admins') }}">Manage admins</a>
    <a class="button-primary" href="{{ route('books.create') }}">Add book</a>
@endsection
@section('content')
    <section class="dashboard-stats">
        <article class="stat-card"><span>Total books</span><strong>{{ $stats['books'] }}</strong></article>
        <article class="stat-card"><span>Borrowed</span><strong>{{ $stats['borrowed'] }}</strong></article>
        <article class="stat-card stat-card-dark"><span>Overdue</span><strong>{{ $stats['overdue'] }}</strong><small>Fines at ₱5 per day</small></article>
        <article class="stat-card"><span>Members</span><strong>{{ $stats['members'] }}</strong></article>
    </section>

    <section class="dashboard-columns">
        <article class="panel table-panel">
            <div class="panel-heading"><h2>Borrowed books</h2></div>
            @if ($loans->isEmpty())
                <p class="empty-state">There are no active loans.</p>
            @else
                <div class="table-scroll">
                    <table>
                        <thead><tr><th>Member</th><th>Book</th><th>Due</th><th>Status</th><th>Action</th></tr></thead>
                        <tbody>
                            @foreach ($loans as $loan)
                                <tr>
                                    <td>{{ $loan->user->name }}</td>
                                    <td>{{ $loan->book->title }}</td>
                                    <td>{{ $loan->due_at->format('M j') }}</td>
                                    <td>
                                        @if ($loan->overdueDays())
                                            <span class="status-pill status-overdue">Overdue</span>
                                        @else
                                            <span class="status-pill status-current">On time</span>
                                        @endif
                                    </td>
                                    <td>
                                        <form method="POST" action="{{ route('admin.loans.return', $loan) }}">
                                            @csrf
                                            <button class="{{ $loan->overdueDays() ? 'button-danger' : 'button-secondary' }}" type="submit">Mark returned</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </article>

        <div class="dashboard-side-panels">
            <article class="panel category-chart">
                <h2>Books by category</h2>
                @foreach ($categories as $category)
                    <div class="chart-row">
                        <span>{{ $category->name }}</span>
                        <div class="chart-track" role="img" aria-label="{{ $category->books_count }} books">
                            <span style="width: {{ ($category->books_count / $maxCategoryCount) * 100 }}%"></span>
                        </div>
                        <strong>{{ $category->books_count }}</strong>
                    </div>
                @endforeach
            </article>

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
        </div>
    </section>
@endsection
