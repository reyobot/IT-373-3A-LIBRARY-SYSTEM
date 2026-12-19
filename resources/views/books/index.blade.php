@extends('layouts.app')
@section('title', 'Books')
@section('page-title', 'Books')
@section('subtitle', 'Browse by category, then borrow or reserve.')
@section('header-actions')
    @auth
        @if (auth()->user()->isStaff())
            <a class="button-primary" href="{{ route('books.create') }}">Add Book</a>
        @endif
    @endauth
@endsection
@section('content')
    <form class="book-filters" method="GET" action="{{ route('books.index') }}">
        <label class="search-label" for="book-search">Search by title or author</label>
        <div class="book-search-field">
            <svg class="book-search-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                <circle cx="10.8" cy="10.8" r="6.8"></circle>
                <path d="m16 16 5 5"></path>
            </svg>
            <input id="book-search" type="search" name="search" value="{{ request('search') }}"
                placeholder="Search…">
            @if (request()->filled('category'))
                <input type="hidden" name="category" value="{{ request('category') }}">
            @endif
        </div>
        <label class="availability-label" for="availability-filter">Availability</label>
        <select class="availability-field" id="availability-filter" name="availability">
            <option value="any" @selected(request('availability', 'any') === 'any')>Any</option>
            <option value="available" @selected(request('availability') === 'available')>Available</option>
            <option value="waiting" @selected(request('availability') === 'waiting')>Waiting</option>
            <option value="unavailable" @selected(request('availability') === 'unavailable')>Unavailable</option>
        </select>
        <button class="search-submit" type="submit">Search</button>
    </form>

    <nav class="category-chips" aria-label="Filter books by category">
        <a class="category-chip {{ request('category') ? '' : 'active' }}"
            href="{{ route('books.index', request()->except('category', 'page')) }}">
            All <span>{{ $totalBooks }}</span>
        </a>
        @foreach ($categories as $category)
            <a class="category-chip {{ (string) request('category') === (string) $category->id ? 'active' : '' }}"
                href="{{ route('books.index', array_merge(request()->except('category', 'page'), ['category' => $category->id])) }}">
                {{ $category->name }} <span>{{ $category->books_count }}</span>
            </a>
        @endforeach
    </nav>

    <p class="results-count">
        @if ($books->total())
            Showing {{ $books->firstItem() }}–{{ $books->lastItem() }} of {{ $books->total() }} books
        @else
            No books match your search.
        @endif
    </p>

    <div class="book-grid {{ auth()->check() && auth()->user()->isStaff() ? 'book-grid-admin' : '' }}">
        @foreach ($books as $book)
            @php($freeCopies = max(0, $book->available_copies - $book->ready_count))
            <article class="book-card">
                <a class="book-cover" href="{{ route('books.show', $book) }}" aria-label="View {{ $book->title }}">
                    @if ($book->cover)
                        <img src="{{ \Illuminate\Support\Str::startsWith($book->cover, ['http://', 'https://']) ? $book->cover : asset('storage/' . $book->cover) }}"
                            alt="Cover of {{ $book->title }}" onerror="this.nextElementSibling.hidden = false; this.remove();">
                        <span class="book-cover-placeholder cover-{{ $loop->index % 4 }}" hidden>
                            <small>{{ $book->category?->name ?? 'Library' }}</small>
                            <strong title="{{ $book->title }}">{{ $book->title }}</strong>
                            <span title="{{ $book->author }}">{{ $book->author }}</span>
                        </span>
                    @else
                        <span class="book-cover-placeholder cover-{{ $loop->index % 4 }}">
                            <small>{{ $book->category?->name ?? 'Library' }}</small>
                            <strong title="{{ $book->title }}">{{ $book->title }}</strong>
                            <span title="{{ $book->author }}">{{ $book->author }}</span>
                        </span>
                    @endif
                </a>
                <div class="book-card-body">
                    <div class="book-info">
                        <h2><a href="{{ route('books.show', $book) }}" title="{{ $book->title }}">{{ $book->title }}</a></h2>
                        <div class="book-meta">
                            <span title="{{ $book->author }}">{{ $book->author }}</span>
                            <span>{{ $book->year }}</span>
                        </div>
                        <p class="book-rating" aria-label="Average rating">
                            @if ($book->reviews_count)
                                <span aria-hidden="true">★</span> {{ number_format((float) $book->reviews_avg_rating, 1) }}
                                <small>({{ $book->reviews_count }})</small>
                            @else
                                <span aria-hidden="true">☆</span> No ratings yet
                            @endif
                        </p>
                    </div>
                    <div class="book-actions">
                        <span class="availability-badge {{ $freeCopies ? '' : 'waiting' }}">
                            {{ $freeCopies }} available
                        </span>
                        <div class="book-action-buttons">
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
                                            <a class="button-secondary" href="{{ route('books.edit', $book) }}">Edit</a>
                                            <form method="POST" action="{{ route('books.destroy', $book) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button class="button-danger" type="submit">Delete</button>
                                            </form>
                                        </div>
                                        @include('books._copies-form', ['book' => $book])
                                    </div>
                                @elseif ($book->has_ready_user_reservation ?? false)
                                    <form method="POST" action="{{ route('books.borrow', $book) }}">
                                        @csrf
                                        <button type="submit">Borrow</button>
                                    </form>
                                @elseif ($book->has_user_reservation ?? false)
                                    <a class="button-secondary" href="{{ route('reservations.index') }}">Reserved</a>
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
                                @if (! auth()->user()->isStaff())
                                    <form method="POST" action="{{ route('favorites.' . ($book->is_favorited ? 'destroy' : 'store'), $book) }}">
                                        @csrf
                                        @if ($book->is_favorited)
                                            @method('DELETE')
                                        @else
                                            @method('PUT')
                                        @endif
                                        <button class="favorite-toggle" type="submit"
                                            aria-label="{{ $book->is_favorited ? 'Remove from favorites' : 'Add to favorites' }}">
                                            {{ $book->is_favorited ? '★' : '☆' }}
                                        </button>
                                    </form>
                                @endif
                            @else
                                <a class="button-secondary" href="{{ route('login') }}">{{ $freeCopies ? 'Sign in to borrow' : 'Sign in to reserve' }}</a>
                            @endauth
                        </div>
                    </div>
                </div>
            </article>
        @endforeach
    </div>

    {{ $books->links('pagination.library') }}
@endsection
