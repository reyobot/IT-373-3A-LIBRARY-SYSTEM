@extends('layouts.app')
@section('title', 'My Library')
@section('page-title', 'My Library')
@section('subtitle', 'Track borrowed books, due dates, and fines.')
@section('header-actions')
    <a class="button-primary" href="{{ route('books.index') }}">Browse books</a>
@endsection
@section('content')
    <section class="library-summary">
        <article class="stat-card">
            <span>Borrowed now</span>
            <strong>{{ $loans->count() }} / 5</strong>
            <small>Maximum active borrows</small>
        </article>
        <article class="stat-card {{ $totalFine ? 'stat-card-dark' : '' }}">
            <span>Fines due</span>
            <strong>₱{{ number_format($totalFine, 2) }}</strong>
            <small>₱5 per overdue day</small>
        </article>
    </section>

    <section class="panel table-panel">
        @if ($loans->isEmpty())
            <p class="empty-state">You have no active borrows.</p>
        @else
            <x-data-table
                title="Current borrows"
                :count="$loans->count()"
                :headers="['Member', 'Book', 'Borrowed', 'Due', 'Recorded by', 'Status', 'Fine']"
                table-class="member-current-borrows">
                        @foreach ($loans as $loan)
                            <tr>
                                <td><strong class="data-table-member">{{ auth()->user()->name }}</strong></td>
                                <td><a class="data-table-book" title="{{ $loan->book->title }}" href="{{ route('books.show', $loan->book) }}">{{ $loan->book->title }}</a></td>
                                <td>{{ $loan->borrowed_at->format('M j, Y') }}</td>
                                <td>
                                    {{ $loan->due_at->format('M j, Y') }}
                                    <small>{{ $loan->overdueDays() ? 'Overdue '.$loan->overdueDays().' day(s)' : max(0, (int) today()->diffInDays($loan->due_at->copy()->startOfDay(), false)).' day(s) left' }}</small>
                                </td>
                                <td>{{ $loan->recordedBy->name }}</td>
                                <td>
                                    @if ($loan->overdueDays())
                                        <span class="status-pill status-overdue">Overdue {{ $loan->overdueDays() }} day(s)</span>
                                    @else
                                        <span class="status-pill status-current">On time</span>
                                    @endif
                                </td>
                                <td>₱{{ number_format($loan->fine(), 2) }}</td>
                            </tr>
                        @endforeach
            </x-data-table>
        @endif
    </section>

    <section class="panel table-panel">
        @if ($loanHistory->isEmpty())
            <p class="empty-state">No returned borrows yet.</p>
        @else
            <x-data-table
                title="Borrow history"
                :count="$loanHistory->total()"
                :headers="['Member', 'Book', 'Borrowed', 'Due', 'Returned', 'Recorded by', 'Status', 'Fine']"
                table-class="member-borrow-history"
                :pager="$loanHistory->links('pagination.library')">
                        @foreach ($loanHistory as $loan)
                            @php($lateDays = $loan->lateDays())
                            <tr>
                                <td><strong class="data-table-member">{{ auth()->user()->name }}</strong></td>
                                <td><span class="data-table-book" title="{{ $loan->book->title }}">{{ $loan->book->title }}</span></td>
                                <td>{{ $loan->borrowed_at->format('M j, Y') }}</td>
                                <td>{{ $loan->due_at->format('M j, Y') }}</td>
                                <td>{{ $loan->returned_at->format('M j, Y') }}</td>
                                <td>{{ $loan->recordedBy->name }}</td>
                                <td>
                                    @if ($lateDays === 0)
                                        <span class="status-pill status-current">Returned on time</span>
                                    @else
                                        <span class="status-pill status-overdue">Returned late</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($lateDays > 0)
                                        ₱{{ number_format($loan->fineAtReturn(), 2) }} {{ $loan->fine_paid_at ? '· Paid' : '· Due' }}
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @endforeach
            </x-data-table>
        @endif
    </section>

    <section class="panel reservations-panel">
        <div class="panel-heading">
            <h2>My reservations</h2>
            <a href="{{ route('reservations.index') }}">View all</a>
        </div>
        @forelse ($reservations as $reservation)
            <div class="reservation-row">
                <span class="profile-book-thumbnail reservation-book-cover">
                    @if ($reservation->book->cover)
                        <img src="{{ \Illuminate\Support\Str::startsWith($reservation->book->cover, ['http://', 'https://']) ? $reservation->book->cover : asset('storage/'.$reservation->book->cover) }}"
                            alt="" loading="lazy" onerror="this.hidden=true;this.nextElementSibling.hidden=false;">
                    @endif
                    <span class="reservation-cover-placeholder" @if ($reservation->book->cover) hidden @endif aria-hidden="true">
                        <small>{{ strtoupper($reservation->book->category?->name ?? 'Library') }}</small>
                        <strong>{{ $reservation->book->title }}</strong>
                        <span>{{ $reservation->book->author }}</span>
                    </span>
                </span>
                <div class="reservation-member-details">
                    <strong>{{ $reservation->book->title }}</strong>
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
            </div>
        @empty
            <p class="empty-state">You have no active reservations.</p>
        @endforelse
    </section>

    <section class="panel favorites-panel">
        <div class="panel-heading"><h2>Favorites</h2></div>
        <div class="favorite-grid">
            @forelse ($favorites as $book)
                <article class="favorite-card">
                    <a href="{{ route('books.show', $book) }}"><strong>{{ $book->title }}</strong></a>
                    <small>{{ $book->author }}</small>
                    <span class="book-rating">
                        @if ($book->reviews_count)
                            ★ {{ number_format((float) $book->reviews_avg_rating, 1) }}
                        @else
                            ☆ Not rated yet
                        @endif
                    </span>
                    <form method="POST" action="{{ route('favorites.destroy', $book) }}">
                        @csrf
                        @method('DELETE')
                        <button class="button-danger" type="submit">Remove favorite</button>
                    </form>
                </article>
            @empty
                <p class="empty-state">No favorites yet. Add books from the catalog.</p>
            @endforelse
        </div>
    </section>

    <section class="panel reviewable-panel">
        <div class="panel-heading"><h2>Rate and review</h2></div>
        @forelse ($reviewableBooks as $book)
            @php($myReview = $book->reviews->first())
            <form class="review-form" method="POST" action="{{ route('reviews.store', $book) }}">
                @csrf
                <h3>{{ $book->title }}</h3>
                @if ($book->reviews_avg_rating)
                    <p class="book-rating">Current average: ★ {{ number_format((float) $book->reviews_avg_rating, 1) }}</p>
                @endif
                <fieldset class="star-rating">
                    <legend>Your rating</legend>
                    @foreach (range(1, 5) as $rating)
                        <label for="rating-{{ $book->id }}-{{ $rating }}">
                            <input id="rating-{{ $book->id }}-{{ $rating }}" type="radio" name="rating"
                                value="{{ $rating }}" @checked((int) old('rating', $myReview?->rating) === $rating) required>
                            {{ $rating }} star{{ $rating === 1 ? '' : 's' }}
                        </label>
                    @endforeach
                </fieldset>
                @error('rating')<small class="field-error">{{ $message }}</small>@enderror
                <label for="review-{{ $book->id }}">Your review (optional)</label>
                <textarea id="review-{{ $book->id }}" name="review" rows="3">{{ old('review', $myReview?->review) }}</textarea>
                @error('review')<small class="field-error">{{ $message }}</small>@enderror
                <button type="submit">{{ $myReview ? 'Update review' : 'Post review' }}</button>
            </form>
        @empty
            <p class="empty-state">Borrow a book to leave a rating or review.</p>
        @endforelse
    </section>
@endsection
