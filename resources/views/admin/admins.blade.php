@extends('layouts.app')
@section('title', 'Manage Admins')
@section('page-title', 'Manage Admins')
@section('subtitle', 'Give existing members administrator access.')
@section('content')
    <section class="panel form-card">
        <h2>Add an administrator</h2>
        <p>Promote a registered member using their account email.</p>
        <form method="POST" action="{{ route('admin.admins.store') }}">
        @csrf
        <label for="admin-email">Member email</label>
        <input id="admin-email" type="email" name="email" value="{{ old('email') }}" required>
        @error('email')<small>{{ $message }}</small>@enderror
        <button type="submit">Add admin</button>
        </form>
    </section>

    <h2>Administrators</h2>
    <ul class="admin-list">
        @foreach ($admins as $admin)
            <li>
                <span>{{ $admin->name }} <small>{{ $admin->email }}</small></span>
                @if ($admin->is(auth()->user()))
                    <span>— You</span>
                @else
                    <form method="POST" action="{{ route('admin.admins.destroy', $admin) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="danger">Remove admin</button>
                    </form>
                @endif
            </li>
        @endforeach
    </ul>
@endsection
