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
            <small>Maximum active loans</small>
        </article>
        <article class="stat-card {{ $totalFine ? 'stat-card-dark' : '' }}">
            <span>Fines due</span>
            <strong>₱{{ number_format($totalFine, 2) }}</strong>
            <small>₱5 per overdue day</small>
        </article>
    </section>

    <section class="panel table-panel">
        <div class="panel-heading">
            <h2>Currently borrowed</h2>
        </div>
        @if ($loans->isEmpty())
            <p class="empty-state">You have no active loans.</p>
        @else
            <div class="table-scroll">
                <table>
                    <thead>
                        <tr><th>Book</th><th>Due date</th><th>Status</th><th>Fine</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($loans as $loan)
                            <tr>
                                <td><a href="{{ route('books.show', $loan->book) }}">{{ $loan->book->title }}</a></td>
                                <td>{{ $loan->due_at->format('M j, Y') }}</td>
                                <td>
                                    @if ($loan->overdueDays())
                                        <span class="status-pill status-overdue">Overdue {{ $loan->overdueDays() }} day(s)</span>
                                    @else
                                        <span class="status-pill status-current">On time</span>
                                    @endif
                                </td>
                                <td>₱{{ number_format($loan->fine(), 2) }}</td>
                                <td>
                                    <div class="table-actions">
                                        @if ($loan->renewal_count === 0 && ! $loan->overdueDays())
                                            <form method="POST" action="{{ route('loans.renew', $loan) }}">
                                                @csrf
                                                <button class="button-secondary" type="submit">Renew</button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('loans.return', $loan) }}">
                                            @csrf
                                            <button type="submit">Return</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="panel reservations-panel">
        <div class="panel-heading">
            <h2>My reservations</h2>
        </div>
        @forelse ($reservations as $reservation)
            <div class="reservation-row">
                <div>
                    <strong>{{ $reservation->book->title }}</strong>
                    @if ($reservation->notified_at)
                        <span class="status-pill status-current">Ready for pickup</span>
                    @else
                        <small>Queue position #{{ $reservation->queue_position }}</small>
                    @endif
                </div>
                <form method="POST" action="{{ route('reservations.destroy', $reservation) }}">
                    @csrf
                    @method('DELETE')
                    <button class="button-danger" type="submit">Cancel reservation</button>
                </form>
            </div>
        @empty
            <p class="empty-state">You have no active reservations.</p>
        @endforelse
        <a href="{{ route('reservations.index') }}">View all reservations</a>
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
