@extends('layouts.app')
@section('title', 'Edit Book')
@section('page-title', 'Edit Book')
@section('subtitle', 'Update the catalog details and inventory.')
@section('content')
    <form class="form-card" method="POST" action="{{ route('books.update', $book) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('books._form')
        <div class="form-actions">
            <a class="button-secondary" href="{{ route('books.show', $book) }}">Cancel</a>
            <button type="submit">Save changes</button>
        </div>
    </form>
@endsection
