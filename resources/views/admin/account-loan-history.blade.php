@extends('layouts.app')
@section('title', 'Borrow History')
@section('page-title', 'Borrow history')
@section('subtitle', $user->name.' · all borrowing activity')
@section('header-actions')
    <a class="button-secondary" href="{{ $backUrl }}">Back to profile</a>
@endsection
@section('content')
    <section class="panel profile-card full-loan-history">
        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Book</th>
                        <th>Borrowed</th>
                        <th>Due</th>
                        <th>Returned</th>
                        <th>Recorded by</th>
                        <th>Received by</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($loanRecords as $loan)
                        @php($lateDays = $loan->lateDays())
                        <tr>
                            <td>
                                <span class="history-book-cell">
                                    <span class="profile-book-thumbnail">
                                        @if ($loan->book->cover)
                                            <img src="{{ \Illuminate\Support\Str::startsWith($loan->book->cover, ['http://', 'https://']) ? $loan->book->cover : asset('storage/'.$loan->book->cover) }}"
                                                alt="" loading="lazy" onerror="this.nextElementSibling.hidden=false;this.remove();">
                                            <span class="profile-cover-fallback" hidden aria-hidden="true">{{ strtoupper(substr($loan->book->title, 0, 1)) }}</span>
                                        @else
                                            <span aria-hidden="true">{{ strtoupper(substr($loan->book->title, 0, 1)) }}</span>
                                        @endif
                                    </span>
                                    <strong>{{ $loan->book->title }}</strong>
                                </span>
                            </td>
                            <td>{{ $loan->borrowed_at->format('M j, Y') }}</td>
                            <td>{{ $loan->due_at->format('M j, Y') }}</td>
                            <td>{{ $loan->returned_at?->format('M j, Y') ?? '—' }}</td>
                            <td>
                                @if ($loan->recordedBy?->isStaff())
                                    {{ $loan->recordedBy->name }}
                                @elseif ($loan->recordedBy)
                                    Self-service
                                @else
                                    Self-service
                                @endif
                            </td>
                            <td>
                                @if ($loan->receivedBy?->isStaff())
                                    {{ $loan->receivedBy->name }}
                                @elseif ($loan->receivedBy)
                                    Self-service
                                @else
                                    —
                                @endif
                            </td>
                            <td>
                                @if (! $loan->returned_at)
                                    <span class="profile-loan-status {{ $loan->overdueDays() ? 'status-overdue' : 'status-current' }}">
                                        {{ $loan->overdueDays() ? 'Borrowed · overdue' : 'Borrowed' }}
                                    </span>
                                @elseif ($lateDays === 0)
                                    <span class="profile-loan-status status-current">Returned on time</span>
                                @elseif ($loan->fine_paid_at)
                                    <span class="profile-loan-status status-current">Late · fine paid</span>
                                @else
                                    <span class="profile-loan-status status-overdue">
                                        Late {{ $lateDays }} {{ \Illuminate\Support\Str::plural('day', $lateDays) }}
                                        · ₱{{ number_format($loan->fineAtReturn(), 2) }} due
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty-state">No borrow records yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $loanRecords->links('pagination.library') }}
    </section>
@endsection
