@extends('layouts.app')
@section('title', 'Manage Accounts')
@section('page-title', 'Manage accounts')
@section('subtitle', 'Admins, librarians and members kept separate.')
@section('header-actions')
    <a class="button-secondary" href="{{ route('admin.dashboard') }}">Back to dashboard</a>
@endsection
@section('content')
    @php($roleLabels = ['librarian' => 'Librarians', 'member' => 'Members', 'admin' => 'Admins'])
    @php($canManageRows = ($role === 'librarian' && auth()->user()->isAdmin()) || ($role === 'member' && auth()->user()->isStaff()))
    @php($canResetPasswords = auth()->user()->isAdmin())
    @php($accountReturnParams = request()->only(['role', 'search']))

    <div class="admin-accounts-page">
        @if ($errors->has('account'))
            <div class="alert-error" role="alert">{{ $errors->first('account') }}</div>
        @endif

        <nav class="account-role-tabs" aria-label="Filter accounts by role">
            @foreach (['librarian', 'member', 'admin'] as $tabRole)
                <a class="{{ $role === $tabRole ? 'active' : '' }}"
                    href="{{ route('admin.accounts', ['role' => $tabRole]) }}"
                    @if ($role === $tabRole) aria-current="page" @endif>
                    {{ $roleLabels[$tabRole] }}
                    <span>{{ $counts[$tabRole] }}</span>
                </a>
            @endforeach
        </nav>

        <div class="accounts-layout {{ $role === 'librarian' && auth()->user()->isAdmin() ? 'accounts-layout-with-form' : '' }}">
            <section class="panel accounts-panel">
                <div class="accounts-heading">
                    <h2>{{ $roleLabels[$role] }}</h2>
                    <span>{{ $users->total() }} accounts</span>
                </div>

                @if ($role === 'member')
                    <form class="member-search-form" method="GET" action="{{ route('admin.accounts') }}">
                        <input type="hidden" name="role" value="member">
                        <label for="member-search">Search members by name or email</label>
                        <div>
                            <span class="member-search-field">
                                <svg class="member-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" aria-hidden="true">
                                    <circle cx="10.8" cy="10.8" r="6.8" />
                                    <path d="m16 16 4.5 4.5" />
                                </svg>
                                <input id="member-search" type="search" name="search" value="{{ $search }}"
                                    placeholder="Name or email">
                            </span>
                            <button type="submit">Search</button>
                            @if ($search !== '')
                                <a class="button-secondary" href="{{ route('admin.accounts', ['role' => 'member']) }}">Clear</a>
                            @endif
                        </div>
                    </form>
                @endif

                <div class="table-scroll account-table-scroll">
                    <table class="accounts-table">
                        <thead>
                            <tr>
                                <th>{{ strtoupper(rtrim($roleLabels[$role], 's')) }}</th>
                                <th>Status</th>
                                <th>Last active</th>
                                @if ($canManageRows || $canResetPasswords)
                                    <th>Actions</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($users as $user)
                                <tr>
                                    <td>
                                        <div class="account-identity">
                                            <span class="account-avatar" aria-hidden="true">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                                            <span class="account-details">
                                                <strong>{{ $user->name }}</strong>
                                                <small>{{ $user->email }}</small>
                                            </span>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="account-status {{ $user->is_active ? 'is-active' : 'is-inactive' }}">
                                            {{ $user->is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </td>
                                    <td>
                                        @php($lastActive = $user->last_active_at)
                                        {{ $lastActive?->isToday() ? 'Today' : ($lastActive?->isYesterday() ? 'Yesterday' : ($lastActive?->format('M j') ?? 'Never')) }}
                                    </td>
                                    @if ($canManageRows || $canResetPasswords)
                                        <td>
                                            <div class="account-row-actions">
                                                @if ($canManageRows && ! $user->is(auth()->user()))
                                                    <a class="button-secondary" href="{{ route('admin.accounts.edit', array_merge(['user' => $user], $accountReturnParams)) }}">Edit</a>
                                                    <form method="POST" action="{{ route('admin.accounts.status', array_merge(['user' => $user], $accountReturnParams)) }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button class="{{ $user->is_active ? 'button-danger' : 'button-primary' }}"
                                                            type="submit">{{ $user->is_active ? 'Deactivate' : 'Activate' }}</button>
                                                    </form>
                                                @elseif ($user->is(auth()->user()))
                                                    <span>You</span>
                                                @endif
                                                @if ($canResetPasswords && ! $user->is(auth()->user()))
                                                    @php($passwordErrorKey = 'password.'.$user->id)
                                                    <button class="button-secondary account-password-reset-trigger"
                                                        type="button" popovertarget="account-password-reset-{{ $user->id }}"
                                                        aria-label="Change temporary password for {{ $user->name }}">
                                                        Change password
                                                    </button>
                                                    <form id="account-password-reset-{{ $user->id }}" method="POST"
                                                        class="account-password-reset-form" popover="auto"
                                                        aria-label="Set a temporary password for {{ $user->name }}"
                                                        @if ($errors->has($passwordErrorKey)) open @endif
                                                        action="{{ route('admin.accounts.password.reset', array_merge(['user' => $user], $accountReturnParams)) }}">
                                                        @csrf
                                                        <strong>Temporary password for {{ $user->name }}</strong>
                                                        <div class="password-field">
                                                            <input type="password" name="password[{{ $user->id }}]"
                                                                aria-label="Temporary password for {{ $user->name }}"
                                                                placeholder="Temporary password" autocomplete="new-password"
                                                                minlength="8" maxlength="255" required>
                                                            <button class="button-secondary" type="button"
                                                                data-password-toggle aria-pressed="false"
                                                                aria-label="Show password">Show</button>
                                                        </div>
                                                        <div class="account-password-reset-actions">
                                                            <button class="button-secondary" type="button"
                                                                popovertarget="account-password-reset-{{ $user->id }}"
                                                                popovertargetaction="hide">Cancel</button>
                                                            <button class="button-secondary" type="submit">Confirm</button>
                                                        </div>
                                                        @error($passwordErrorKey)
                                                            <small class="field-error">{{ $message }}</small>
                                                        @enderror
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($users->isEmpty())
                    <div class="account-empty-state">
                        <span class="account-empty-illustration" aria-hidden="true">
                            <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1.8"
                                stroke-linecap="round" stroke-linejoin="round">
                                <path d="M24 13c-5.3-3.8-12-3.9-18-2.2v25.1c6-1.6 12.7-1.5 18 2.2m0-25.1c5.3-3.8 12-3.9 18-2.2v25.1c-6-1.6-12.7-1.5-18 2.2m0-25.1v25.1" />
                                <path d="M12 18c2.8-.6 5.2-.3 7.5.8M12 23c2.8-.6 5.2-.3 7.5.8m16.5-5.8c-2.8-.6-5.2-.3-7.5.8M36 23c-2.8-.6-5.2-.3-7.5.8" />
                            </svg>
                        </span>
                        <strong>
                            @if ($search !== '')
                                No matching members
                            @elseif ($role === 'librarian')
                                No librarian accounts yet
                            @elseif ($role === 'member')
                                No members yet
                            @else
                                No admin accounts yet
                            @endif
                        </strong>
                        <p>
                            @if ($search !== '')
                                Try another name or email address.
                            @elseif ($role === 'librarian' && auth()->user()->isAdmin())
                                Add the first librarian using the form beside this list.
                            @elseif ($role === 'member')
                                Member accounts will appear here after users register.
                            @else
                                Accounts with this role will appear here.
                            @endif
                        </p>
                    </div>
                @endif
                {{ $users->links('pagination.library') }}
            </section>

            @if ($role === 'librarian' && auth()->user()->isAdmin())
                <aside class="panel librarian-create-panel">
                    <h2>Add a librarian</h2>
                    <form method="POST" action="{{ route('admin.accounts.librarians.store') }}">
                        @csrf
                        <label for="librarian-name">Full name</label>
                        <input id="librarian-name" type="text" name="name" value="{{ old('name') }}" required>
                        @error('name', 'createLibrarian')<small class="field-error">{{ $message }}</small>@enderror

                        <label for="librarian-email">Email</label>
                        <input id="librarian-email" type="email" name="email" value="{{ old('email') }}"
                            autocomplete="email" required>
                        @error('email', 'createLibrarian')<small class="field-error">{{ $message }}</small>@enderror

                        <label for="temporary-password">Temporary password</label>
                        <div class="password-field">
                            <input id="temporary-password" type="password" name="temporary_password"
                                autocomplete="new-password" minlength="8" required>
                            <button class="button-secondary" type="button" data-password-toggle
                                aria-pressed="false" aria-label="Show password">Show</button>
                        </div>
                        @error('temporary_password', 'createLibrarian')<small class="field-error">{{ $message }}</small>@enderror
                        <small class="account-password-help">The librarian must change this password at first sign in.</small>
                        <button class="create-librarian-button" type="submit">+ Create librarian account</button>
                    </form>

                    <div class="promote-member-section">
                        <h3>Or promote an existing member</h3>
                        <form method="POST" action="{{ route('admin.admins.store', ['return_to' => 'accounts']) }}">
                            @csrf
                            <label for="promote-member-email">Member email</label>
                            <div>
                                <input id="promote-member-email" type="email" name="email" value="{{ old('email') }}"
                                    autocomplete="email" required>
                                <button class="button-secondary" type="submit" name="role" value="librarian">Promote</button>
                            </div>
                            @error('email')<small class="field-error">{{ $message }}</small>@enderror
                        </form>
                    </div>
                </aside>
            @endif
        </div>

        <section class="who-can-do-what">
            <h2>Who can do what</h2>
            <div>
                <article>
                    <span class="account-role account-role-admin">Admin</span>
                    <ul>
                        <li>Creates librarian accounts</li>
                        <li>Manages role access and library settings</li>
                        <li>Views all account records</li>
                    </ul>
                </article>
                <article>
                    <span class="account-role account-role-librarian">Librarian</span>
                    <ul>
                        <li>Manages books and categories</li>
                        <li>Records borrows, returns and fines</li>
                        <li>Manages member accounts</li>
                    </ul>
                </article>
                <article>
                    <span class="account-role account-role-member">Member</span>
                    <ul>
                        <li>Browses and reserves books</li>
                        <li>Manages their borrows and favorites</li>
                        <li>Reviews books they borrow</li>
                    </ul>
                </article>
            </div>
        </section>
    </div>
@endsection
