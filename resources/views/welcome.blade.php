@extends('layouts.app')
@section('title', 'Welcome')
@section('page-title', 'Welcome to the Library')
@section('subtitle', 'Find your next good read.')
@section('content')
    <section class="panel form-card welcome-panel">
        <h2>Explore the catalog</h2>
        <p>Search books by title or author, browse categories, and sign in to borrow or reserve available titles.</p>
        <a class="button-primary" href="{{ route('books.index') }}">Browse books</a>
        @guest
            <a class="button-secondary" href="{{ route('register') }}">Create an account</a>
        @endguest
    </section>
@endsection
