@extends('layouts.app')
@section('title', 'Create an Account')
@section('page-title', 'Create an Account')
@section('subtitle', 'Join the library to borrow, reserve, and review books.')
@section('content')
    <form class="auth-card card" method="POST" action="{{ route('register.store') }}">
        @csrf
        <label for="name">Name</label>
        <input id="name" name="name" value="{{ old('name') }}" autocomplete="name" required>
        @error('name')<small class="field-error">{{ $message }}</small>@enderror
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required>
        @error('email')<small class="field-error">{{ $message }}</small>@enderror
        <label for="password">Password</label>
        <div class="password-field">
            <input id="password" type="password" name="password" autocomplete="new-password" required>
            <button class="button-secondary" type="button" data-password-toggle
                aria-pressed="false" aria-label="Show password">Show</button>
        </div>
        @error('password')<small class="field-error">{{ $message }}</small>@enderror
        <label for="password_confirmation">Confirm password</label>
        <div class="password-field">
            <input id="password_confirmation" type="password" name="password_confirmation"
                autocomplete="new-password" required>
            <button class="button-secondary" type="button" data-password-toggle
                aria-pressed="false" aria-label="Show password">Show</button>
        </div>
        <button type="submit">Create account</button>
    </form>
@endsection
