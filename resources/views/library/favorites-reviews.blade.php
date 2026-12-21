@extends('layouts.app')
@section('title', 'Favorites and reviews')
@section('page-title', 'Favorites and reviews')
@section('subtitle', 'Books you saved and books you can rate.')
@section('header-actions')
    <a class="button-secondary" href="{{ route('my-library') }}">Back to My Library</a>
@endsection
@section('content')
    <div class="favorites-reviews-page">
        <section class="panel favorites-reviews-panel">
            <div class="panel-heading favorites-reviews-heading">
                <h2>Favorites</h2>
                <span>{{ $favorites->count() }} books</span>
            </div>
            <div class="favorite-grid">
                @forelse ($favorites as $book)
                    <article class="favorite-card">
                        <div class="favorite-book-summary">
                            <a href="{{ route('books.show', $book) }}" aria-label="View {{ $book->title }}">
                                @include('library._book-cover', ['book' => $book])
                            </a>
                            <div class="favorite-book-details">
                                <a href="{{ route('books.show', $book) }}"><strong>{{ $book->title }}</strong></a>
                                <small>{{ $book->author }}</small>
                                <span class="book-rating">
                                    @if ($book->reviews_count)
                                        ★ {{ number_format((float) $book->reviews_avg_rating, 1) }}
                                    @else
                                        ☆ Not rated yet
                                    @endif
                                </span>
                            </div>
                        </div>
                        <div class="favorite-card-actions">
                            @if ($reviewableBooks->contains('id', $book->id))
                                <a class="button-secondary" href="#review-book-{{ $book->id }}">Rate this book</a>
                            @else
                                <a class="button-secondary" href="{{ route('books.show', $book) }}">Borrow to rate</a>
                            @endif
                            <form method="POST" action="{{ route('favorites.destroy', $book) }}">
                                @csrf
                                @method('DELETE')
                                <button class="button-danger" type="submit">Remove favorite</button>
                            </form>
                        </div>
                    </article>
                @empty
                    <p class="empty-state">No favorites yet. Add books from the catalog.</p>
                @endforelse
            </div>
        </section>

        <section class="panel favorites-reviews-panel">
            <div class="panel-heading favorites-reviews-heading">
                <h2>Rate and review</h2>
                <span>{{ $reviewableBooks->count() }} books</span>
            </div>
            <p class="favorites-reviews-help">You can review books you have borrowed and returned.</p>
            <div class="reviewable-books-grid">
                @forelse ($reviewableBooks as $book)
                    @php($myReview = $book->reviews->first())
                    @php($loan = $book->loans->first())
                    <form id="review-book-{{ $book->id }}" class="review-form" method="POST" action="{{ route('reviews.store', $book) }}">
                        @csrf
                        <div class="review-book-summary">
                            @include('library._book-cover', ['book' => $book])
                            <div>
                                <h3 title="{{ $book->title }}">{{ $book->title }}</h3>
                                <small title="{{ $book->author }}">{{ $book->author }}</small>
                                @if ($loan)
                                    <small title="Borrowed {{ $loan->borrowed_at->format('M j') }}{{ $loan->returned_at ? ' · returned '.$loan->returned_at->format('M j') : ' · currently borrowed' }}">
                                        Borrowed {{ $loan->borrowed_at->format('M j') }}
                                        @if ($loan->returned_at)
                                            · returned {{ $loan->returned_at->format('M j') }}
                                        @else
                                            · currently borrowed
                                        @endif
                                    </small>
                                @endif
                            </div>
                        </div>
                        <fieldset class="star-rating">
                            <legend>Your rating</legend>
                            <div class="star-rating-options">
                                @foreach (range(1, 5) as $rating)
                                    <label title="{{ $rating }} star{{ $rating === 1 ? '' : 's' }}">
                                        <input type="radio" name="rating" value="{{ $rating }}"
                                            aria-label="{{ $rating }} star{{ $rating === 1 ? '' : 's' }}"
                                            @checked((int) old('rating', $myReview?->rating) === $rating) required>
                                        <span aria-hidden="true">★</span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                        @error('rating')<small class="field-error">{{ $message }}</small>@enderror
                        <label for="review-{{ $book->id }}">Your review (optional)</label>
                        <textarea id="review-{{ $book->id }}" name="review" rows="2" maxlength="2000"
                            placeholder="What did you think of this book?">{{ old('review', $myReview?->review) }}</textarea>
                        @error('review')<small class="field-error">{{ $message }}</small>@enderror
                        <button class="button-primary" type="submit">{{ $myReview ? 'Update review' : 'Post review' }}</button>
                    </form>
                @empty
                    <p class="empty-state">Borrow a book to leave a rating or review.</p>
                @endforelse
            </div>
        </section>

        <section class="panel favorites-reviews-panel">
            <div class="panel-heading favorites-reviews-heading">
                <h2>Your posted reviews</h2>
                <span>{{ $postedReviews->count() }} reviews</span>
            </div>
            <div class="posted-review-list">
                @forelse ($postedReviews as $review)
                    <article class="posted-review">
                        @include('library._book-cover', ['book' => $review->book])
                        <div class="posted-review-details">
                            <strong>{{ $review->book->title }}</strong>
                            <small>
                                <span class="posted-review-stars" aria-label="{{ $review->rating }} out of 5 stars">
                                    {{ str_repeat('★', $review->rating).str_repeat('☆', 5 - $review->rating) }}
                                </span>
                                · Posted {{ $review->created_at->format('M j') }}
                            </small>
                            <p>{{ $review->review ?: 'Rating only' }}</p>
                        </div>
                        <div class="posted-review-actions">
                            <a class="button-secondary" href="#review-book-{{ $review->book_id }}">Edit</a>
                            <form method="POST" action="{{ route('reviews.destroy', $review->book) }}">
                                @csrf
                                @method('DELETE')
                                <button class="button-danger" type="submit">Delete</button>
                            </form>
                        </div>
                    </article>
                @empty
                    <p class="empty-state">You have not posted any reviews yet.</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection
