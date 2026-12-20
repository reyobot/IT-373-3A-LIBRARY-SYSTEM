@extends('layouts.app')
@section('title', 'Member Profile')
@section('page-title', $isMember ? 'Member profile' : 'Librarian profile')
@section('subtitle', $user->name.' · account details and library activity')
@section('header-actions')
    <a class="{{ $isOwnProfile ? 'button-primary' : 'button-secondary' }}" href="{{ $backUrl }}">{{ $isOwnProfile ? 'Browse books' : 'Back to accounts' }}</a>
@endsection
@section('content')
    <div class="member-profile-page">
        <div class="member-profile-left">
            <section class="panel profile-card account-details-card">
                <header class="profile-card-header">
                    <h2>Account details</h2>
                </header>

                @if (session('temporary_password'))
                    <div class="temporary-password-reveal" role="status">
                        <strong>Temporary password</strong>
                        <code>{{ session('temporary_password') }}</code>
                        <span>Share it securely. The member must change it at next sign in.</span>
                    </div>
                @endif

                <form method="POST"
                    action="{{ $isOwnProfile ? route('my-account.update') : route('admin.accounts.update', array_merge(['user' => $user], request()->only(['role', 'search']))) }}">
                    @csrf
                    @method('PATCH')

                    <label for="account-name">Full name</label>
                    <input id="account-name" type="text" name="name" value="{{ old('name', $user->name) }}"
                        @if (! $canEditProfile) readonly @endif required>
                    @error('name')<small class="field-error">{{ $message }}</small>@enderror

                    <label for="member-number">Member number</label>
                    <input id="member-number" class="readonly-profile-field" type="text"
                        value="{{ $memberNumber ?? '—' }}" readonly>

                    <label for="account-email">Email</label>
                    <input id="account-email" type="email" name="email" value="{{ old('email', $user->email) }}"
                        @if (! $canEditProfile) readonly @endif required>
                    @error('email')<small class="field-error">{{ $message }}</small>@enderror

                    <label for="account-phone">Phone</label>
                    <input id="account-phone" type="tel" name="phone" value="{{ old('phone', $user->phone) }}"
                        @if (! $canEditProfile) readonly @endif>
                    @error('phone')<small class="field-error">{{ $message }}</small>@enderror

                    <label for="account-course">Course</label>
                    <input id="account-course" type="text" name="course" value="{{ old('course', $user->course) }}"
                        @if (! $canEditProfile) readonly @endif>
                    @error('course')<small class="field-error">{{ $message }}</small>@enderror

                    <label for="account-section">Section</label>
                    <input id="account-section" type="text" name="section" value="{{ old('section', $user->section) }}"
                        @if (! $canEditProfile) readonly @endif>
                    @error('section')<small class="field-error">{{ $message }}</small>@enderror

                    <span class="profile-field-label" id="profile-status-label">Status</span>
                    <div class="profile-status-field" aria-labelledby="profile-status-label">
                        <span class="account-status {{ $user->is_active ? 'is-active' : 'is-inactive' }}">
                            {{ $user->is_active ? 'Active' : 'Inactive' }}
                        </span>
                        <small>
                            @if ($canManageMemberActions)
                                Status is managed from Account actions.
                            @elseif ($isOwnProfile)
                                Contact a librarian to change your status.
                            @else
                                Only library staff can change status.
                            @endif
                        </small>
                    </div>

                    @if ($canEditProfile)
                        <div class="profile-form-actions">
                            <a class="button-secondary" href="{{ $backUrl }}">Cancel</a>
                            <button class="profile-save-button" type="submit">Save changes</button>
                        </div>
                    @elseif (! $isOwnProfile)
                        <p class="profile-readonly-note">View only. Librarians can edit member details.</p>
                    @endif
                </form>

                @if ($isMember)
                    <section class="profile-card profile-loans-card account-history-embedded">
                        <header class="profile-card-header">
                            <h2>Borrow history</h2>
                            <a href="{{ $historyUrl }}">View all</a>
                        </header>
                        <div class="profile-loan-list profile-loan-history-list" role="region"
                            aria-label="Recent borrow history" tabindex="0">
                            @forelse ($loanHistory as $loan)
                                @php($lateDays = $loan->lateDays())
                                <article class="profile-loan-row profile-history-row">
                                    <span class="profile-book-thumbnail">
                                        @if ($loan->book->cover)
                                            <img src="{{ \Illuminate\Support\Str::startsWith($loan->book->cover, ['http://', 'https://']) ? $loan->book->cover : asset('storage/'.$loan->book->cover) }}"
                                                alt="" loading="lazy" onerror="this.nextElementSibling.hidden=false;this.remove();">
                                            <span class="profile-cover-fallback" hidden aria-hidden="true">{{ strtoupper(substr($loan->book->title, 0, 1)) }}</span>
                                        @else
                                            <span aria-hidden="true">{{ strtoupper(substr($loan->book->title, 0, 1)) }}</span>
                                        @endif
                                    </span>
                                    <div class="profile-loan-details">
                                        <strong>{{ $loan->book->title }}</strong>
                                        <small>
                                            Returned {{ $loan->returned_at->format('M j, Y') }}
                                            · received by
                                            @if ($loan->receivedBy?->isLibrarian())
                                                {{ $loan->receivedBy->name }}
                                            @elseif ($loan->receivedBy?->isStaff())
                                                {{ $loan->receivedBy->name }} (staff)
                                            @elseif ($loan->receivedBy)
                                                Self-service
                                            @else
                                                —
                                            @endif
                                        </small>
                                    </div>
                                    <div class="profile-history-status">
                                        @if ($lateDays === 0)
                                            <span class="profile-loan-status status-current">On time</span>
                                        @elseif ($loan->fine_paid_at)
                                            <span class="profile-loan-status status-current">Late · fine paid</span>
                                        @else
                                            <span class="profile-loan-status status-overdue">
                                                Late {{ $lateDays }} {{ \Illuminate\Support\Str::plural('day', $lateDays) }}
                                                · ₱{{ number_format($loan->fineAtReturn(), 2) }} due
                                            </span>
                                        @endif
                                        @if ($loan->fine_paid_at)
                                            <small>Paid {{ $loan->fine_paid_at->format('M j, Y') }}</small>
                                        @elseif ($canManageMemberActions && $lateDays > 0)
                                            <form method="POST"
                                                action="{{ route('admin.accounts.loans.fine', ['user' => $user, 'loan' => $loan]) }}">
                                                @csrf
                                                <button class="button-secondary profile-pay-fine-button" type="submit">Mark fine paid</button>
                                            </form>
                                        @endif
                                    </div>
                                </article>
                            @empty
                                <p class="profile-empty-message">No returned borrows yet.</p>
                            @endforelse
                        </div>
                    </section>
                @endif
            </section>

            @if ($canManageMemberActions)
                <section class="panel profile-card account-actions-card">
                    <header class="profile-card-header">
                        <h2>Account actions</h2>
                    </header>
                    <div class="profile-account-action">
                        <div>
                            <strong>Reset password</strong>
                            <p>The member must choose a new password at next sign in.</p>
                        </div>
                        <form method="POST" action="{{ route('admin.accounts.password.reset', $user) }}">
                            @csrf
                            <button class="button-secondary" type="submit">Reset password</button>
                        </form>
                    </div>
                    <div class="profile-account-action profile-deactivate-action">
                        <div>
                            <strong>{{ $user->is_active ? 'Deactivate account' : 'Activate account' }}</strong>
                            <p>{{ $user->is_active ? 'Block sign in. Borrow history will be kept.' : 'Allow this member to sign in again.' }}</p>
                        </div>
                        <form method="POST"
                            action="{{ route('admin.accounts.status', ['user' => $user, 'role' => 'member', 'return_to' => 'profile']) }}"
                            onsubmit="return confirm('{{ $user->is_active ? 'Deactivate this account? Borrow history will be kept.' : 'Reactivate this account?' }}')">
                            @csrf
                            @method('PATCH')
                            <button class="{{ $user->is_active ? 'button-danger' : 'button-primary' }}" type="submit">
                                {{ $user->is_active ? 'Deactivate' : 'Activate' }}
                            </button>
                        </form>
                    </div>
                </section>
            @endif
        </div>

        <div class="member-profile-right">
            <section class="panel profile-card member-summary-card">
                <header class="profile-card-header">
                    <h2>{{ $isMember ? 'Member' : 'Librarian' }}</h2>
                </header>
                <div class="member-summary">
                    <span class="member-profile-avatar" aria-hidden="true">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                    <div class="member-summary-details">
                        <strong>{{ $user->name }}</strong>
                        <div class="member-summary-badges">
                            <span class="account-role {{ $isMember ? 'account-role-member' : 'account-role-librarian' }}">
                                {{ $isMember ? 'Member' : 'Librarian' }}
                            </span>
                            <span class="account-status {{ $user->is_active ? 'is-active' : 'is-inactive' }}">
                                {{ $user->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </div>
                        <small>
                            {{ $memberNumber ?? 'Staff account' }}
                            · {{ $isMember ? 'Member since' : 'Staff since' }} {{ $user->created_at->format('M Y') }}
                        </small>
                    </div>
                </div>
            </section>

            @if ($isMember)
                <section class="member-profile-stats" aria-label="Member activity summary">
                    <article class="panel profile-stat-card">
                        <span>Active borrows</span>
                        <strong>{{ $activeLoanCount }} / 5</strong>
                        <small>Borrow limit is 5</small>
                    </article>
                    <article class="panel profile-stat-card">
                        <span>Reservations</span>
                        <strong>{{ $reservationCount }}</strong>
                        <small>{{ $latestReservation?->book?->title ?? 'Active reservations' }}</small>
                    </article>
                    <article class="panel profile-stat-card profile-fines-card {{ $finesDue > 0 ? 'has-fine' : '' }}">
                        <span>Fines due</span>
                        <strong>₱{{ number_format($finesDue, 2) }}</strong>
                        <small>Overdue fines are ₱5 per day</small>
                    </article>
                </section>

                <section class="panel profile-card profile-loans-card">
                    <header class="profile-card-header">
                        <h2>Current borrows</h2>
                    </header>
                    <div class="profile-loan-list">
                        @forelse ($currentLoans as $loan)
                            @php($overdueDays = $loan->overdueDays())
                            @php($daysLeft = max(0, (int) today()->diffInDays($loan->due_at->copy()->startOfDay(), false)))
                            <article class="profile-loan-row">
                                <span class="profile-book-thumbnail">
                                    @if ($loan->book->cover)
                                        <img src="{{ \Illuminate\Support\Str::startsWith($loan->book->cover, ['http://', 'https://']) ? $loan->book->cover : asset('storage/'.$loan->book->cover) }}"
                                            alt="" loading="lazy" onerror="this.nextElementSibling.hidden=false;this.remove();">
                                        <span class="profile-cover-fallback" hidden aria-hidden="true">{{ strtoupper(substr($loan->book->title, 0, 1)) }}</span>
                                    @else
                                        <span aria-hidden="true">{{ strtoupper(substr($loan->book->title, 0, 1)) }}</span>
                                    @endif
                                </span>
                                <div class="profile-loan-details">
                                    <strong>{{ $loan->book->title }}</strong>
                                    <small>
                                        Due {{ $loan->due_at->format('M j, Y') }}
                                        · recorded by
                                        @if ($loan->recordedBy?->isStaff())
                                            {{ $loan->recordedBy->name }}
                                        @elseif ($loan->recordedBy)
                                            Self-service
                                        @else
                                            Self-service
                                        @endif
                                    </small>
                                </div>
                                @if ($overdueDays > 0)
                                    <span class="profile-loan-status status-overdue">
                                        Overdue {{ $overdueDays }} {{ \Illuminate\Support\Str::plural('day', $overdueDays) }}
                                        · fine ₱{{ number_format($loan->fine(), 2) }}
                                    </span>
                                @elseif ($daysLeft === 0)
                                    <span class="profile-loan-status status-due-soon">Due today</span>
                                @else
                                    <span class="profile-loan-status status-current">
                                        {{ $daysLeft }} {{ \Illuminate\Support\Str::plural('day', $daysLeft) }} left
                                    </span>
                                @endif
                            </article>
                        @empty
                            <p class="profile-empty-message">No active borrows.</p>
                        @endforelse
                    </div>
                </section>

            @endif
        </div>
    </div>
@endsection
