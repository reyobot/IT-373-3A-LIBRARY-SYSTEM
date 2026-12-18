@extends('layouts.app')
@section('title', 'Books')
@section('page-title', 'Books')
@section('subtitle', 'Browse by category, then borrow or reserve.')
@section('header-actions')
    @auth
        @if (auth()->user()->isAdmin())
            <a class="button-primary" href="{{ route('books.create') }}">Add Book</a>
        @endif
    @endauth
@endsection
@section('content')
    <form class="book-filters" method="GET" action="{{ route('books.index') }}">
        <div>
            <label for="book-search">Search by title or author</label>
            <input id="book-search" type="search" name="search" value="{{ request('search') }}"
                placeholder="Search title or author">
        </div>
        <div>
            <label for="category-filter">Category</label>
            <select id="category-filter" name="category">
                <option value="">All categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) request('category') === (string) $category->id)>
                        {{ $category->name }} ({{ $category->books_count }})
                    </option>
                @endforeach
            </select>
        </div>
        <button type="submit">Search</button>
    </form>

    <nav class="category-chips" aria-label="Book categories">
        <a class="category-chip {{ request('category') ? '' : 'active' }}"
            href="{{ route('books.index', request()->except('category', 'page')) }}">All</a>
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

    <div class="book-grid">
        @foreach ($books as $book)
            @php($freeCopies = max(0, $book->copies_available - $book->ready_count))
            <article class="book-card">
                <a class="book-cover" href="{{ route('books.show', $book) }}" aria-label="View {{ $book->title }}">
                    @if ($book->cover)
                        <img src="{{ asset('storage/' . $book->cover) }}" alt="Cover of {{ $book->title }}">
                    @else
                        <span class="book-cover-placeholder cover-{{ $loop->index % 4 }}">
                            <small>{{ $book->category?->name ?? 'Library' }}</small>
                            <strong>{{ $book->title }}</strong>
                            <span>{{ $book->author }}</span>
                        </span>
                    @endif
                </a>
                <div class="book-card-body">
                    <h2><a href="{{ route('books.show', $book) }}">{{ $book->title }}</a></h2>
                    <div class="book-meta">
                        <span>{{ $book->author }}</span>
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
                    <div class="book-card-actions">
                        <span class="availability-badge {{ $freeCopies ? '' : 'waiting' }}">
                            @if ($freeCopies)
                                {{ $freeCopies }} available
                            @elseif ($book->waiting_count)
                                {{ $book->waiting_count }} waiting
                            @else
                                No copies
                            @endif
                        </span>
                        @auth
                            @if (auth()->user()->isAdmin())
                                <div class="admin-book-actions">
                                    <a class="button-secondary" href="{{ route('books.edit', $book) }}">Edit</a>
                                    <form method="POST" action="{{ route('books.destroy', $book) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="button-danger" type="submit">Delete</button>
                                    </form>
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
                            @if (! auth()->user()->isAdmin())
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
            </article>
        @endforeach
    </div>

    {{ $books->links() }}
@endsection
