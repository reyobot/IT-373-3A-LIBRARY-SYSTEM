@extends('layouts.app')
@section('title', 'Borrow recorded')
@section('page-title', 'Borrow recorded')
@section('subtitle', 'The borrow was saved and the copy count updated.')
@section('header-actions')
    <a class="button-secondary" href="{{ route('books.index') }}">Back to books</a>
@endsection
@section('content')
    <article class="loan-receipt">
        <div class="receipt-heading">
            <span class="receipt-check" aria-hidden="true">✓</span>
            <div>
                <h2>Borrow recorded</h2>
                <p>Receipt no. {{ $receiptNumber }} · {{ $loan->created_at->format('M j, Y, g:i A') }}</p>
            </div>
        </div>
        <dl class="receipt-details">
            <dt>Member</dt><dd>{{ $loan->member->name }} ({{ $memberNumber }})</dd>
            <dt>Book</dt><dd>{{ $loan->book->title }}, {{ $loan->book->author }}</dd>
            <dt>Borrowed on</dt><dd>{{ $loan->borrowed_at->format('M j, Y') }}</dd>
            <dt>Due date</dt><dd>{{ $loan->due_at->format('M j, Y') }}</dd>
            <dt>Notes</dt><dd>{{ $loan->notes ?: 'None' }}</dd>
            <dt>Recorded by</dt><dd>{{ $loan->recordedBy->name }}</dd>
            <dt>Fine if late</dt><dd>₱5 per day</dd>
        </dl>
        <div class="receipt-actions">
            <button type="button" onclick="window.print()">Print receipt</button>
            <a class="button-secondary" href="{{ route('books.loan.create', $loan->book) }}">Record another borrow</a>
            <a class="button-secondary" href="{{ route('books.index') }}">Back to books</a>
        </div>
    </article>
@endsection
