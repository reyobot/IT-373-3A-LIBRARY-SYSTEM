<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Library System')</title>
    <link rel="stylesheet" href="{{ asset('css/pico.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/library.css') }}?v={{ filemtime(public_path('css/library.css')) }}">
</head>

<body>
    <div class="app-shell {{ request()->routeIs('admin.dashboard') ? 'app-shell-admin-dashboard' : '' }} {{ request()->routeIs('librarian.dashboard') ? 'app-shell-librarian-dashboard' : '' }} {{ request()->routeIs('password.change') ? 'app-shell-password-change' : '' }} {{ request()->routeIs('welcome') ? 'app-shell-welcome' : '' }}">
        <aside class="sidebar">
            <a class="brand" href="{{ route('books.index') }}">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                        stroke-linecap="round" stroke-linejoin="round" focusable="false">
                        <path d="M12 6.5c-2.2-1.6-5.1-1.6-8-1v12.7c2.9-.6 5.8-.6 8 1.1m0-12.8c2.2-1.6 5.1-1.6 8-1v12.7c-2.9-.6-5.8-.6-8 1.1m0-12.8v12.8" />
                        <path d="M6.5 9.2c1.4-.2 2.7 0 3.8.6M6.5 12c1.4-.2 2.7 0 3.8.6m7.2-3.4c-1.4-.2-2.7 0-3.8.6m3.8 2.2c-1.4-.2-2.7 0-3.8.6" />
                    </svg>
                </span>
                <span>Library System<small>Read. Learn. Share.</small></span>
            </a>

            <nav class="side-nav" aria-label="Main navigation">
                <span class="nav-heading">Library</span>
                <a class="{{ request()->routeIs('books.index', 'books.show') ? 'active' : '' }}" href="{{ route('books.index') }}">Books</a>
                @if (! auth()->check() || auth()->user()->isStaff())
                    <a class="{{ request()->routeIs('categories.*') ? 'active' : '' }}" href="{{ route('categories.index') }}">Categories</a>
                @endif
                @auth
                    @unless (auth()->user()->isStaff())
                        <a class="{{ request()->routeIs('my-account*') ? 'active' : '' }}" href="{{ route('my-account') }}">My profile</a>
                        <a class="{{ request()->routeIs('my-library*') ? 'active' : '' }}" href="{{ route('my-library') }}">My Library</a>
                    @endunless
                @else
                    <a href="{{ route('my-library') }}">My Library</a>
                    <a href="{{ route('reservations.index') }}">Reservations</a>
                @endauth

                @auth
                    @if (auth()->user()->isStaff())
                        <span class="nav-heading nav-heading-spaced">{{ auth()->user()->isAdmin() ? 'Admin' : 'Librarian' }}</span>
                        <a class="{{ request()->routeIs('admin.dashboard', 'librarian.dashboard') ? 'active' : '' }}"
                            href="{{ route(auth()->user()->isAdmin() ? 'admin.dashboard' : 'librarian.dashboard') }}">Dashboard</a>
                        @unless (auth()->user()->isAdmin())
                            <a class="{{ request()->routeIs('librarian.reservations.*') ? 'active' : '' }}"
                                href="{{ route('librarian.reservations.index') }}">Reservations</a>
                        @endunless
                        @if (auth()->user()->isAdmin())
                            <a class="{{ request()->routeIs('admin.audit-trail') ? 'active' : '' }}" href="{{ route('admin.audit-trail') }}">Audit trail</a>
                            <a class="{{ request()->routeIs('books.create') ? 'active' : '' }}" href="{{ route('books.create') }}">Add Book</a>
                            <a class="{{ request()->routeIs('admin.accounts*', 'admin.admins*') ? 'active' : '' }}" href="{{ route('admin.accounts') }}">Manage Accounts</a>
                            <span class="nav-heading nav-heading-spaced">Reports</span>
                            <a class="{{ request()->routeIs('admin.reports.*') ? 'active' : '' }}" href="{{ route('admin.reports.reservations') }}">Reservations</a>
                        @endif
                    @endif
                @endauth
            </nav>

            <div class="sidebar-account">
                @auth
                    <p>Signed in as<br><strong>{{ auth()->user()->isAdmin() ? 'Administrator' : (auth()->user()->isLibrarian() ? 'Librarian' : auth()->user()->name) }}</strong></p>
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
            <header class="topbar {{ request()->routeIs('categories.index') ? 'topbar-categories' : '' }}">
                <div>
                    <h1>@yield('page-title', 'Library')</h1>
                    @hasSection('subtitle')
                        <p>@yield('subtitle')</p>
                    @endif
                </div>
                <div class="topbar-actions">
                    @auth
                        @php($recentNotifications = auth()->user()->notifications()->latest()->limit(5)->get())
                        @php($unreadNotificationCount = auth()->user()->unreadNotifications()->count())
                        <details class="notification-menu">
                            <summary aria-label="Notifications, {{ $unreadNotificationCount }} unread">
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4" />
                                </svg>
                                @if ($unreadNotificationCount)
                                    <span>{{ $unreadNotificationCount > 9 ? '9+' : $unreadNotificationCount }}</span>
                                @endif
                            </summary>
                            <div class="notification-dropdown">
                                <strong>Notifications</strong>
                                @forelse ($recentNotifications as $notification)
                                    <a class="notification-item {{ $notification->read_at ? 'is-read' : 'is-unread' }}"
                                        href="{{ route('notifications.open', $notification->id) }}">
                                        <b>{{ $notification->data['title'] ?? 'Library update' }}</b>
                                        <span>{{ $notification->data['message'] ?? '' }}</span>
                                        @if (! empty($notification->data['librarian_note']))
                                            <small>Note: {{ $notification->data['librarian_note'] }}</small>
                                        @elseif (! empty($notification->data['member_note']))
                                            <small>Member note: {{ $notification->data['member_note'] }}</small>
                                        @endif
                                        @if (! empty($notification->data['pickup_until']))
                                            <small>Pick up by {{ \Illuminate\Support\Carbon::parse($notification->data['pickup_until'])->format('M j, Y') }}</small>
                                        @endif
                                        <small>{{ $notification->created_at->diffForHumans() }}</small>
                                    </a>
                                @empty
                                    <p class="notification-empty">No notifications yet.</p>
                                @endforelse
                            </div>
                        </details>
                    @endauth
                    @yield('header-actions')
                </div>
            </header>

            <main class="page-content">
                @if (session('success'))
                    <div class="alert-success" role="status">{{ session('success') }}</div>
                @endif
                @if (session('warning'))
                    <div class="alert-error" role="status">{{ session('warning') }}</div>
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
    <script>
        document.querySelectorAll('[data-copy-form-open]').forEach((button) => {
            const form = document.getElementById(button.dataset.copyFormOpen);
            if (!form) return;
            const controls = document.getElementById(form.dataset.controlsId);
            if (!controls) return;

            if (form.dataset.openOnLoad === 'true') {
                controls.hidden = true;
                button.setAttribute('aria-expanded', 'true');
            }

            button.addEventListener('click', () => {
                form.hidden = false;
                controls.hidden = true;
                button.setAttribute('aria-expanded', 'true');
                form.querySelector('input[type="number"]').focus();
            });
        });

        document.querySelectorAll('[data-copy-form-close]').forEach((button) => {
            button.addEventListener('click', () => {
                const form = button.closest('form');
                const trigger = document.getElementById(form.dataset.triggerId);
                const controls = document.getElementById(form.dataset.controlsId);

                form.hidden = true;
                controls.hidden = false;
                trigger.setAttribute('aria-expanded', 'false');
                trigger.focus();
            });
        });

        document.querySelectorAll('[data-password-toggle]').forEach((button) => {
            const field = button.closest('.password-field');
            const input = field ? field.querySelector('input') : null;
            if (!input) return;

            button.addEventListener('click', () => {
                const isVisible = input.type === 'text';
                input.type = isVisible ? 'password' : 'text';
                button.textContent = isVisible ? 'Show' : 'Hide';
                button.setAttribute('aria-label', isVisible ? 'Show password' : 'Hide password');
                button.setAttribute('aria-pressed', String(!isVisible));
            });
        });

        document.querySelectorAll('form.auto-filter-form').forEach((form) => {
            let searchTimer;
            form.querySelectorAll('input[type="search"]').forEach((input) => {
                input.addEventListener('input', () => {
                    clearTimeout(searchTimer);
                    searchTimer = setTimeout(() => form.submit(), 450);
                });
            });
            form.querySelectorAll('input[type="date"], select').forEach((control) => {
                control.addEventListener('change', () => form.submit());
            });
        });

        document.querySelectorAll('[data-dialog-open]').forEach((button) => {
            button.addEventListener('click', () => {
                document.getElementById(button.dataset.dialogOpen)?.showModal();
            });
        });

        document.querySelectorAll('[data-dialog-close]').forEach((button) => {
            button.addEventListener('click', () => button.closest('dialog')?.close());
        });

        document.querySelectorAll('dialog[data-open-on-load="true"]').forEach((dialog) => {
            dialog.showModal();
        });

        document.querySelectorAll('[data-date-picker]').forEach((button) => {
            const input = button.parentElement.querySelector('input[type="date"]');
            button.addEventListener('click', () => {
                if (typeof input.showPicker === 'function') {
                    input.showPicker();
                } else {
                    input.focus();
                    input.click();
                }
            });
        });
    </script>
</body>

</html>
