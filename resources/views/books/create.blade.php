@extends('layouts.app')
@section('title', 'Add a Book')
@section('page-title', 'Add a Book')
@section('subtitle', 'Add a title to the library catalog.')
@section('content')
    <form class="form-card" method="POST" action="{{ route('books.store') }}" enctype="multipart/form-data">
        @csrf
        @include('books._form')
        <div class="form-actions">
            <a class="button-secondary" href="{{ route('books.index') }}">Cancel</a>
            <button type="submit">Save book</button>
        </div>
    </form>
@endsection
