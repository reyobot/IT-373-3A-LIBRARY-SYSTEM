<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Library System')</title>
    <link rel="stylesheet" href="{{ asset('css/pico.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/library.css') }}">
</head>

<body>
    <div class="app-shell">
        <aside class="sidebar">
            <a class="brand" href="{{ route('books.index') }}">
                <span class="brand-mark" aria-hidden="true">L</span>
                <span>Library System<small>Read. Learn. Share.</small></span>
            </a>

            <nav class="side-nav" aria-label="Main navigation">
                <span class="nav-heading">Library</span>
                <a class="{{ request()->routeIs('books.index', 'books.show') ? 'active' : '' }}" href="{{ route('books.index') }}">Books</a>
                <a class="{{ request()->routeIs('categories.*') ? 'active' : '' }}" href="{{ route('categories.index') }}">Categories</a>
                <a class="{{ request()->is('my-library') ? 'active' : '' }}" href="{{ url('/my-library') }}">My Library</a>
                <a class="{{ request()->is('reservations*') ? 'active' : '' }}" href="{{ url('/reservations') }}">Reservations</a>

                @auth
                    @if (auth()->user()->isAdmin())
                        <span class="nav-heading nav-heading-spaced">Admin</span>
                        <a class="{{ request()->is('admin/dashboard') ? 'active' : '' }}" href="{{ url('/admin/dashboard') }}">Dashboard</a>
                        <a class="{{ request()->routeIs('books.create') ? 'active' : '' }}" href="{{ route('books.create') }}">Add Book</a>
                        <a class="{{ request()->routeIs('admin.admins*') ? 'active' : '' }}" href="{{ route('admin.admins') }}">Manage Admins</a>
                    @endif
                @endauth
            </nav>

            <div class="sidebar-account">
                @auth
                    <p>Signed in as<br><strong>{{ auth()->user()->name }}</strong></p>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="button-secondary sidebar-signout" type="submit">Sign out</button>
                    </form>
                @else
                    <a class="account-link" href="{{ route('login') }}">Sign in</a>
                    <a class="button-secondary sidebar-signout" href="{{ route('register') }}">Register</a>
                @endauth
            </div>
        </aside>

        <div class="page-column">
            <header class="topbar">
                <div>
                    <h1>@yield('page-title', 'Library')</h1>
                    @hasSection('subtitle')
                        <p>@yield('subtitle')</p>
                    @endif
                </div>
                <div class="topbar-actions">@yield('header-actions')</div>
            </header>

            <main class="page-content">
                @if (session('success'))
                    <div class="alert-success" role="status">{{ session('success') }}</div>
                @endif
                @if ($errors->has('loan'))
                    <div class="alert-error" role="alert">{{ $errors->first('loan') }}</div>
                @endif
                @if ($errors->has('reservation'))
                    <div class="alert-error" role="alert">{{ $errors->first('reservation') }}</div>
                @endif
                @if ($errors->has('admin'))
                    <div class="alert-error" role="alert">{{ $errors->first('admin') }}</div>
                @endif
                @if ($errors->has('book'))
                    <div class="alert-error" role="alert">{{ $errors->first('book') }}</div>
                @endif
                @yield('content')
            </main>
        </div>
    </div>
</body>

</html>
