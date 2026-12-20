@extends('layouts.app')
@section('title', 'Reservation report')
@section('page-title', 'Reservation report')
@section('subtitle', 'Read-only reservation history across the library.')
@section('content')
    <section class="panel admin-reservations-report">
        <form class="loan-filter-form auto-filter-form" method="GET" action="{{ route('admin.reports.reservations') }}">
            <label>
                <span>Status</span>
                <select name="status">
                    @foreach (['all' => 'All statuses', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled', 'expired' => 'Expired', 'fulfilled' => 'Fulfilled'] as $status => $label)
                        <option value="{{ $status }}" @selected(($filters['status'] ?? 'all') === $status)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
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
            <a class="button-secondary" href="{{ route('admin.reports.reservations') }}">Clear</a>
        </form>

        @if ($reservations->isEmpty())
            <p class="empty-state">No reservations match your filters.</p>
        @else
            <x-data-table
                title="All reservations"
                :count="$reservations->total()"
                :headers="['Member', 'Book', 'Requested', 'Status', 'Decided by', 'Librarian note', 'Pick up by', 'Borrow']"
                :pager="$reservations->links('pagination.library')">
                @foreach ($reservations as $reservation)
                    <tr>
                        <td>
                            <strong class="data-table-member">{{ $reservation->member->name }}</strong>
                            <small>LIB-{{ str_pad((string) $reservation->member_id, 4, '0', STR_PAD_LEFT) }}</small>
                        </td>
                        <td><span class="data-table-book" title="{{ $reservation->book->title }}">{{ $reservation->book->title }}</span></td>
                        <td>{{ $reservation->created_at->format('M j, Y') }}</td>
                        <td><span class="reservation-status reservation-status-{{ $reservation->status }}">{{ ucfirst($reservation->status) }}</span></td>
                        <td>{{ $reservation->decidedBy?->name ?? '—' }}</td>
                        <td>{{ $reservation->librarian_note ?? '—' }}</td>
                        <td>{{ $reservation->pickup_until?->format('M j, Y') ?? '—' }}</td>
                        <td>{{ $reservation->borrow?->id ? sprintf('BR-%06d', $reservation->borrow->id) : '—' }}</td>
                    </tr>
                @endforeach
            </x-data-table>
        @endif
    </section>
@endsection
