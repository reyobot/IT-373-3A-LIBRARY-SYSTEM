@extends('layouts.app')
@section('title', 'Change Password')
@section('page-title', 'Change your password')
@section('subtitle', 'Set a new password before continuing to your account.')
@section('content')
    <section class="panel account-edit-panel password-change-panel">
        <form method="POST" action="{{ route('password.change.update') }}">
            @csrf
            <label for="new-password">New password</label>
            <div class="password-field">
                <input id="new-password" type="password" name="new_password" autocomplete="new-password" minlength="8"
                    required>
                <button class="button-secondary" type="button" data-password-toggle
                    aria-pressed="false" aria-label="Show password">Show</button>
            </div>
            @error('new_password')<small class="field-error">{{ $message }}</small>@enderror

            <label for="new-password-confirmation">Confirm new password</label>
            <div class="password-field">
                <input id="new-password-confirmation" type="password" name="new_password_confirmation"
                    autocomplete="new-password" minlength="8" required>
                <button class="button-secondary" type="button" data-password-toggle
                    aria-pressed="false" aria-label="Show password">Show</button>
            </div>

            <button type="submit">Save new password</button>
        </form>
    </section>
@endsection
