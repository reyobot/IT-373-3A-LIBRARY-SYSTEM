@extends('layouts.app')
@section('title', $librarian->name.' Borrows')
@section('page-title', $librarian->name.' — borrow records')
@section('subtitle', 'All borrows recorded by this librarian.')
@section('header-actions')
    <a class="button-secondary" href="{{ route('admin.dashboard') }}">Back to admin dashboard</a>
@endsection
@section('content')
    <section class="panel table-panel role-loans-panel">
        <div class="role-panel-heading">
            <div>
                <h2>Borrows recorded by {{ $librarian->name }}</h2>
                <p>Read-only library-wide history for this librarian.</p>
            </div>
        </div>
        @if ($loans->isEmpty())
            <p class="empty-state">No borrows recorded yet.</p>
        @else
            <div class="table-scroll">
                <table class="role-loans-table">
                    <thead>
                        <tr><th>Member</th><th>Book</th><th>Borrowed</th><th>Due</th><th>Returned</th><th>Status</th><th>Received by</th><th>Fine</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($loans as $loan)
                            @php($fine = $loan->returned_at ? $loan->fineAtReturn() : $loan->fine())
                            <tr>
                                <td><strong>{{ $loan->member->name }}</strong><small>LIB-{{ str_pad((string) $loan->member_id, 4, '0', STR_PAD_LEFT) }}</small></td>
                                <td>{{ $loan->book->title }}</td>
                                <td>{{ $loan->borrowed_at->format('M j, Y') }}</td>
                                <td>{{ $loan->due_at->format('M j, Y') }}</td>
                                <td>{{ $loan->returned_at?->format('M j, Y') ?? '—' }}</td>
                                <td><span class="loan-status-badge loan-status-{{ \Illuminate\Support\Str::slug($loan->statusLabel()) }}">{{ $loan->statusLabel() }}</span></td>
                                <td>{{ $loan->receivedBy?->name ?? '—' }}</td>
                                <td>{{ $fine > 0 ? '₱'.number_format($fine, 2).($loan->fine_paid_at ? ' · Paid' : ' · Due') : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $loans->links('pagination.library') }}
        @endif
    </section>
@endsection
