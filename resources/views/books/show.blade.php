@extends('layouts.app')
@section('title', $book->title)
@section('page-title', $book->title)
@section('subtitle', $book->category?->name ?? 'Library book')
@section('header-actions')
    @auth
        @if (auth()->user()->isStaff())
            <div class="admin-book-actions">
                <div id="book-admin-controls-{{ $book->id }}" class="book-admin-default-actions"
                    @if ((string) session('open_add_copies') === (string) $book->id) hidden @endif>
                    <button class="button-secondary" type="button"
                        id="add-copies-trigger-{{ $book->id }}"
                        data-copy-form-open="add-copies-form-{{ $book->id }}"
                        aria-controls="add-copies-form-{{ $book->id }}"
                        aria-expanded="{{ session('open_add_copies') == $book->id ? 'true' : 'false' }}">+ Add copies</button>
                    <a class="button-primary" href="{{ route('books.edit', $book) }}">Edit book</a>
                    <form method="POST" action="{{ route('books.destroy', $book) }}">
                        @csrf
                        @method('DELETE')
                        <button class="button-danger" type="submit">Delete book</button>
                    </form>
                </div>
                @include('books._copies-form', ['book' => $book])
            </div>
        @endif
    @endauth
@endsection
@section('content')
    @php($freeCopies = max(0, $book->available_copies - $book->ready_count))
    <article class="book-detail">
        <div class="book-cover">
            @if ($book->cover)
                <img src="{{ \Illuminate\Support\Str::startsWith($book->cover, ['http://', 'https://']) ? $book->cover : asset('storage/' . $book->cover) }}"
                    alt="Cover of {{ $book->title }}" onerror="this.nextElementSibling.hidden = false; this.remove();">
                <span class="book-cover-placeholder" hidden>
                    <small>{{ $book->category?->name ?? 'Library' }}</small>
                    <strong>{{ $book->title }}</strong>
                    <span>{{ $book->author }}</span>
                </span>
            @else
                <span class="book-cover-placeholder">
                    <small>{{ $book->category?->name ?? 'Library' }}</small>
                    <strong>{{ $book->title }}</strong>
                    <span>{{ $book->author }}</span>
                </span>
            @endif
        </div>
        <div>
            <h2>{{ $book->title }}</h2>
            <p>By {{ $book->author }}@if ($book->year), {{ $book->year }}@endif</p>
            <p class="book-rating">
                @if ($book->reviews_count)
                    <span aria-hidden="true">★</span> {{ number_format((float) $book->reviews_avg_rating, 1) }}
                    from {{ $book->reviews_count }} {{ \Illuminate\Support\Str::plural('review', $book->reviews_count) }}
                @else
                    ☆ No ratings yet
                @endif
            </p>
            @if ($book->description)
                <p>{{ $book->description }}</p>
            @endif
            <dl>
                <dt>ISBN</dt><dd>{{ $book->isbn ?: 'Not provided' }}</dd>
                <dt>Category</dt><dd>{{ $book->category?->name ?? 'Uncategorized' }}</dd>
                <dt>Copies</dt><dd>{{ $book->copies }} copies total, {{ $freeCopies }} available</dd>
                <dt>Shelf location</dt><dd>{{ $book->shelf_location ?: 'Not assigned' }}</dd>
            </dl>
            @auth
                @if (! auth()->user()->isStaff())
                    @if ($book->has_ready_user_reservation ?? false)
                        <form method="POST" action="{{ route('books.borrow', $book) }}">
                            @csrf
                            <button type="submit">Borrow reserved copy</button>
                        </form>
                    @elseif ($book->has_user_reservation ?? false)
                        <a class="button-secondary" href="{{ route('reservations.index') }}">View reservation</a>
                    @elseif ($freeCopies > 0)
                        <form method="POST" action="{{ route('books.borrow', $book) }}">
                            @csrf
                            <button type="submit">Borrow</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('reservations.store', $book) }}">
                            @csrf
                            <button type="submit">Reserve</button>
                        </form>
                    @endif
                @endif
            @else
                <a class="button-primary" href="{{ route('login') }}">{{ $freeCopies ? 'Sign in to borrow' : 'Sign in to reserve' }}</a>
            @endauth
            @auth
                @if (! auth()->user()->isStaff())
                    <form method="POST" action="{{ route('favorites.' . ($book->is_favorited ? 'destroy' : 'store'), $book) }}">
                        @csrf
                        @if ($book->is_favorited)
                            @method('DELETE')
                        @else
                            @method('PUT')
                        @endif
                        <button class="button-secondary" type="submit">
                            {{ $book->is_favorited ? 'Remove favorite' : 'Add to favorites' }}
                        </button>
                    </form>
                @endif
            @endauth
        </div>
    </article>
    <section class="panel book-reviews">
        <h2>Ratings and reviews</h2>
        @forelse ($reviews as $review)
            <article class="review">
                <strong>{{ $review->user->name }}</strong>
                <span class="book-rating" aria-label="{{ $review->rating }} out of 5 stars">
                    {{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}
                </span>
                @if ($review->review)
                    <p>{{ $review->review }}</p>
                @endif
            </article>
        @empty
            <p class="empty-state">No reviews yet.</p>
        @endforelse
    </section>
@endsection
