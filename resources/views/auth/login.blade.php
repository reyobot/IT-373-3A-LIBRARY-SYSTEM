@extends('layouts.app')
@section('title', 'Sign in')
@section('page-title', 'Sign in')
@section('subtitle', 'Access your library account.')
@section('content')
    <form class="auth-card card" method="POST" action="{{ route('login.store') }}">
        @csrf
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required>
        @error('email')<small class="field-error">{{ $message }}</small>@enderror
        <label for="password">Password</label>
        <div class="password-field">
            <input id="password" type="password" name="password" autocomplete="current-password" required>
            <button class="button-secondary" type="button" data-password-toggle
                aria-pressed="false" aria-label="Show password">Show</button>
        </div>
        <button type="submit">Sign in</button>
        <p>New to the library? <a href="{{ route('register') }}">Create an account</a>.</p>
    </form>
@endsection
