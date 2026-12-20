@extends('layouts.app')
@section('title', 'My reservations')
@section('page-title', 'My reservations')
@section('subtitle', 'Track your requests and pickup deadlines.')
@section('content')
    <section class="panel member-reservations-panel">
        <nav class="status-tabs" aria-label="Filter my reservations">
            @foreach (['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'] as $status => $label)
                <a class="{{ ($filters['status'] ?? 'all') === $status ? 'is-active' : '' }}"
                    href="{{ route('reservations.index', array_merge(request()->except(['page']), ['status' => $status])) }}">
                    {{ $label }}
                </a>
            @endforeach
        </nav>
        <form class="loan-filter-form auto-filter-form" method="GET" action="{{ route('reservations.index') }}">
            <input type="hidden" name="status" value="{{ $filters['status'] ?? 'all' }}">
            <label>
                <span>Search book</span>
                <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search book">
            </label>
            <label>
                <span>Requested on</span>
                <span class="date-filter-control">
                    <input type="date" name="requested_on" value="{{ $filters['requested_on'] ?? '' }}">
                    <button class="date-picker-button" type="button" data-date-picker aria-label="Open requested date calendar" title="Choose a date">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 2v3m10-3v3M4 9h16M5 4h14a1 1 0 0 1 1 1v15H4V5a1 1 0 0 1 1-1Zm3 9h2m4 0h2m-8 4h2m4 0h2" /></svg>
                    </button>
                </span>
            </label>
            <a class="button-secondary" href="{{ route('reservations.index') }}">Clear</a>
        </form>

        @forelse ($reservations as $reservation)
            <article class="member-reservation-row">
                <span class="profile-book-thumbnail">
                    @if ($reservation->book->cover)
                        <img src="{{ \Illuminate\Support\Str::startsWith($reservation->book->cover, ['http://', 'https://']) ? $reservation->book->cover : asset('storage/'.$reservation->book->cover) }}"
                            alt="" loading="lazy" onerror="this.nextElementSibling.hidden=false;this.remove();">
                        <span class="profile-cover-fallback" hidden aria-hidden="true">{{ strtoupper(substr($reservation->book->title, 0, 1)) }}</span>
                    @else
                        <span aria-hidden="true">{{ strtoupper(substr($reservation->book->title, 0, 1)) }}</span>
                    @endif
                </span>
                <div class="reservation-member-details">
                    <strong><a href="{{ route('books.show', $reservation->book) }}">{{ $reservation->book->title }}</a></strong>
                    <small>Requested {{ $reservation->created_at->format('M j, Y') }}</small>
                    <span class="reservation-status reservation-status-{{ $reservation->status }}">{{ ucfirst($reservation->status) }}</span>
                    @if ($reservation->status === 'pending' && $reservation->book->availableToBorrow() === 0 && $reservation->queue_position)
                        <small>You are number {{ $reservation->queue_position }} in the queue.</small>
                    @endif
                    @if ($reservation->librarian_note)
                        <small>Librarian note: {{ $reservation->librarian_note }}</small>
                    @endif
                    @if ($reservation->status === 'approved' && $reservation->pickup_until)
                        <small>Pick up by {{ $reservation->pickup_until->format('M j, Y') }}</small>
                    @endif
                </div>
                @if (in_array($reservation->status, ['pending', 'approved'], true))
                    <form method="POST" action="{{ route('reservations.destroy', $reservation) }}">
                        @csrf
                        @method('DELETE')
                        <button class="reservation-cancel-link" type="submit">Cancel reservation</button>
                    </form>
                @endif
            </article>
        @empty
            <p class="empty-state">No reservations match your filters.</p>
        @endforelse
        <div class="data-table-pager">{{ $reservations->links('pagination.library') }}</div>
    </section>
@endsection
