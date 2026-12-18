@extends('layouts.app')
@section('title', 'Categories')
@section('page-title', 'Categories')
@section('subtitle', 'Explore books by subject.')
@section('content')
    @auth
        @if (auth()->user()->isAdmin())
            <form method="POST" action="{{ route('categories.store') }}">
                @csrf
                <label for="new-category">Add a category</label>
                <input id="new-category" name="name" value="{{ old('name') }}" required>
                @error('name')<small>{{ $message }}</small>@enderror
                <button type="submit">Add category</button>
            </form>
        @endif
    @endauth

    <div class="category-grid">
        @forelse ($categories as $category)
            <article class="category-card">
                <a href="{{ route('books.index', ['category' => $category->id]) }}">
                    <strong>{{ $category->name }}</strong>
                    <span>{{ $category->books_count }} {{ \Illuminate\Support\Str::plural('book', $category->books_count) }}</span>
                </a>
                @auth
                    @if (auth()->user()->isAdmin())
                        <form method="POST" action="{{ route('categories.update', $category) }}">
                            @csrf
                            @method('PUT')
                            <label for="category-{{ $category->id }}">Rename category</label>
                            <input id="category-{{ $category->id }}" name="name" value="{{ $category->name }}" required>
                            <button type="submit" class="secondary">Save</button>
                        </form>
                        <form method="POST" action="{{ route('categories.destroy', $category) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="danger">Delete category</button>
                        </form>
                    @endif
                @endauth
            </article>
        @empty
            <p>No categories have been added yet.</p>
        @endforelse
    </div>
@endsection
