@extends('layouts.app')
@section('title', 'Reservation requests')
@section('page-title', 'Reservation requests')
@section('subtitle', 'Review and manage member requests.')
@section('content')
    <section class="panel reservation-requests-panel">
        <nav class="status-tabs" aria-label="Filter reservations">
            @foreach (['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'] as $status => $label)
                <a class="{{ ($filters['status'] ?? 'all') === $status ? 'is-active' : '' }}"
                    href="{{ route('librarian.reservations.index', array_merge(request()->except(['page']), ['status' => $status])) }}">
                    {{ $label }}
                </a>
            @endforeach
        </nav>
        <form class="loan-filter-form auto-filter-form" method="GET" action="{{ route('librarian.reservations.index') }}">
            <input type="hidden" name="status" value="{{ $filters['status'] ?? 'all' }}">
            <label>
                <span>Member search</span>
                <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search member">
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
            <a class="button-secondary" href="{{ route('librarian.reservations.index') }}">Clear</a>
        </form>

        @if ($reservations->isEmpty())
            <p class="empty-state">No reservations found.</p>
        @else
            @include('librarian._reservation-requests', [
                'reservations' => $reservations,
                'tableTitle' => 'Reservations',
                'reservationCount' => $reservations->total(),
                'reservationPager' => $reservations->links('pagination.library'),
                'includeStatus' => true,
            ])
        @endif
    </section>
@endsection
