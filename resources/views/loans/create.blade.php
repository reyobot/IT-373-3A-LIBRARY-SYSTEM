@extends('layouts.app')
@section('title', 'Record borrow')
@section('page-title', 'Record borrow')
@section('subtitle', 'Select a member and confirm the borrow details.')
@section('content')
    <article class="panel loan-form-panel">
        <section class="loan-book-summary" aria-label="Book being borrowed">
            <div class="loan-book-cover">
                @if ($book->cover)
                    <img src="{{ \Illuminate\Support\Str::startsWith($book->cover, ['http://', 'https://']) ? $book->cover : asset('storage/' . $book->cover) }}"
                        alt="Cover of {{ $book->title }}" onerror="this.hidden = true; this.nextElementSibling.hidden = false;">
                    <span class="loan-book-cover-placeholder" hidden>
                        <small>{{ $book->category?->name ?? 'Library' }}</small>
                        <strong>{{ $book->title }}</strong>
                        <span>{{ $book->author }}</span>
                    </span>
                @else
                    <span class="loan-book-cover-placeholder">
                        <small>{{ $book->category?->name ?? 'Library' }}</small>
                        <strong>{{ $book->title }}</strong>
                        <span>{{ $book->author }}</span>
                    </span>
                @endif
            </div>
            <div class="loan-book-details">
                <h2>{{ $book->title }}</h2>
                <p>By {{ $book->author }}</p>
                <dl>
                    <dt>Year</dt><dd>{{ $book->year ?: '—' }}</dd>
                    <dt>Category</dt><dd>{{ $book->category?->name ?? 'Uncategorized' }}</dd>
                    <dt>Shelf location</dt><dd>{{ $book->shelf_location ?: 'Not assigned' }}</dd>
                </dl>
                <span class="availability-badge {{ $availableCopies ? '' : 'waiting' }}">{{ $availableCopies }} available</span>
            </div>
        </section>

        @if ($errors->has('loan'))
            <div class="alert-error" role="alert">{{ $errors->first('loan') }}</div>
        @endif
        @if ($errors->has('member_id'))
            <div class="alert-error" role="alert">{{ $errors->first('member_id') }}</div>
        @endif

        <form id="record-loan-form" class="record-loan-form" method="POST" action="{{ route('books.loan.store', $book) }}"
            data-member-search-url="{{ route('books.loan.members', $book) }}"
            data-available-copies="{{ $availableCopies }}">
            @csrf
            @if ($reservation)
                <input type="hidden" name="reservation_id" value="{{ $reservation->id }}">
            @endif
            <label for="member-search">Member search <span aria-hidden="true">*</span></label>
            <div class="member-search-box">
                <svg class="member-search-box-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <circle cx="10.8" cy="10.8" r="6.8"></circle>
                    <path d="m16 16 5 5"></path>
                </svg>
                <input id="member-search" type="search" autocomplete="off"
                    placeholder="Search by name, email, or member number" aria-controls="member-search-results"
                    @readonly($reservation)>
                <span class="member-search-live" aria-hidden="true"><span></span>Live search</span>
            </div>
            <input id="member-id" type="hidden" name="member_id" value="{{ old('member_id') }}">
            <div id="member-search-results" class="member-search-results" role="listbox" aria-label="Member search results" hidden></div>
            <p id="member-search-message" class="loan-form-help" aria-live="polite" hidden></p>

            <section id="selected-member" class="selected-member-card" aria-live="polite" hidden>
                <div class="selected-member-heading">
                    <div><h3 id="member-name"></h3><span id="member-number" class="member-number"></span></div>
                    <span id="member-status" class="status-pill"></span>
                </div>
                <p id="member-email"></p>
                <p id="member-loans"></p>
                <p id="member-fines"></p>
            </section>

            <section class="loan-eligibility" aria-label="Borrow eligibility checks">
                <h3>Before confirming</h3>
                <ul>
                    <li data-loan-check="active">Member account is active</li>
                    <li data-loan-check="loans">Member has fewer than 5 active borrows</li>
                    <li data-loan-check="fines">Member has no unpaid fines</li>
                    <li data-loan-check="copies">Book has an available copy</li>
                </ul>
                <p id="loan-block-message" class="field-error" role="alert" hidden></p>
            </section>

            <div class="record-loan-fields">
                <div>
                    <label for="borrowed-on">Borrowed on</label>
                    <input id="borrowed-on" type="date" value="{{ $borrowedOn }}" readonly>
                </div>
                <div>
                    <label for="loan-period">Borrow period</label>
                    <select id="loan-period" name="loan_period" required>
                        <option value="7" @selected(old('loan_period', '7') === '7')>7 days</option>
                        <option value="14" @selected(old('loan_period') === '14')>14 days</option>
                        <option value="custom" @selected(old('loan_period') === 'custom')>Custom date</option>
                    </select>
                </div>
                <div id="custom-due-date">
                    <label for="due-date">Due date</label>
                    <input id="due-date" type="date" name="due_date" min="{{ $borrowedOn }}"
                        value="{{ old('due_date', $defaultDueDate) }}" @readonly(old('loan_period', '7') !== 'custom')>
                    @error('due_date')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div>
                    <label for="recorded-by">Recorded by</label>
                    <input id="recorded-by" type="text"
                        value="{{ auth()->user()->isLibrarian() ? 'Librarian' : auth()->user()->name }}" readonly>
                </div>
            </div>

            <label for="loan-notes">Notes <span class="loan-form-help">(optional)</span></label>
            <textarea id="loan-notes" name="notes" rows="3" maxlength="2000"
                placeholder="For example, note the condition of the book">{{ old('notes') }}</textarea>
            @error('notes')<small class="field-error">{{ $message }}</small>@enderror

            <div class="record-loan-actions">
                <a class="button-secondary" href="{{ route('books.index') }}">Cancel</a>
                <button id="confirm-loan" type="submit" disabled>Confirm borrow</button>
            </div>
        </form>
    </article>

    <script>
        (() => {
            const form = document.getElementById('record-loan-form');
            const search = document.getElementById('member-search');
            const results = document.getElementById('member-search-results');
            const message = document.getElementById('member-search-message');
            const selectedCard = document.getElementById('selected-member');
            const memberId = document.getElementById('member-id');
            const period = document.getElementById('loan-period');
            const dueDate = document.getElementById('due-date');
            const submit = document.getElementById('confirm-loan');
            const blockMessage = document.getElementById('loan-block-message');
            const checks = [...document.querySelectorAll('[data-loan-check]')];
            let currentMember = null;
            let timer;
            let searchController;

            const escapeText = (value) => String(value ?? '');

            const updateEligibility = () => {
                const member = currentMember;
                const eligible = {
                    active: Boolean(member && member.active),
                    loans: Boolean(member && member.active_loans < 5),
                    fines: Boolean(member && member.unpaid_fines <= 0),
                    copies: Boolean(member && Number(form.dataset.availableCopies) > 0
                        || member && member.has_approved_reservation),
                };
                checks.forEach((item) => {
                    const passes = eligible[item.dataset.loanCheck];
                    item.classList.toggle('loan-check-pass', Boolean(member && passes));
                    item.classList.toggle('loan-check-fail', Boolean(member && !passes));
                });
                submit.disabled = !member || Object.values(eligible).some((passes) => !passes);
                const failed = Object.entries(eligible).filter(([, passes]) => !passes).map(([name]) => ({
                    active: 'The member account is inactive.',
                    loans: 'The member already has five active borrows.',
                    fines: 'Unpaid fines must be paid before this member can borrow.',
                    copies: 'No available copy can be issued to this member.',
                }[name]));
                blockMessage.textContent = member ? failed.join(' ') : '';
                blockMessage.hidden = !member || failed.length === 0;
            };

            const selectMember = (member) => {
                currentMember = member;
                memberId.value = member.id;
                search.value = `${member.name} (${member.member_number})`;
                results.hidden = true;
                message.hidden = true;
                selectedCard.hidden = false;
                document.getElementById('member-name').textContent = member.name;
                document.getElementById('member-number').textContent = member.member_number;
                document.getElementById('member-email').textContent = member.email;
                const status = document.getElementById('member-status');
                status.textContent = member.active ? 'Active' : 'Inactive';
                status.className = `status-pill ${member.active ? 'status-current' : 'status-overdue'}`;
                document.getElementById('member-loans').textContent = `${member.active_loans} of 5 active borrows`;
                document.getElementById('member-fines').textContent =
                    `Unpaid fines: ₱${Number(member.unpaid_fines).toFixed(2)}`;
                message.textContent = '';
                updateEligibility();
            };

            search.addEventListener('input', () => {
                clearTimeout(timer);
                searchController?.abort();
                currentMember = null;
                memberId.value = '';
                selectedCard.hidden = true;
                submit.disabled = true;
                blockMessage.hidden = true;
                results.hidden = true;
                const query = search.value.trim();
                if (!query) {
                    message.hidden = true;
                    return;
                }
                message.hidden = false;
                message.textContent = 'Searching members…';
                timer = setTimeout(async () => {
                    searchController = new AbortController();
                    try {
                        const url = new URL(form.dataset.memberSearchUrl, window.location.origin);
                        url.searchParams.set('search', query);
                        const response = await fetch(url, {
                            headers: { Accept: 'application/json' },
                            signal: searchController.signal,
                        });
                        if (!response.ok) throw new Error('Member search failed. Please try again.');
                        const members = await response.json();
                        if (query !== search.value.trim()) return;
                        results.replaceChildren();
                        members.forEach((member) => {
                            const option = document.createElement('button');
                            option.type = 'button';
                            option.className = 'member-search-option';
                            option.setAttribute('role', 'option');
                            const identity = document.createElement('span');
                            identity.className = 'member-search-option-identity';
                            const name = document.createElement('strong');
                            name.textContent = escapeText(member.name);
                            const numberEmail = document.createElement('small');
                            numberEmail.textContent = `${escapeText(member.member_number)} · ${escapeText(member.email)}`;
                            identity.append(name, numberEmail);

                            const details = document.createElement('span');
                            details.className = 'member-search-option-details';
                            const status = document.createElement('span');
                            status.className = `status-pill ${member.active ? 'status-current' : 'status-overdue'}`;
                            status.textContent = member.active ? 'Active' : 'Inactive';
                            const loans = document.createElement('small');
                            loans.textContent = `${member.active_loans} of 5 borrows`;
                            const fines = document.createElement('small');
                            fines.textContent = `₱${Number(member.unpaid_fines).toFixed(2)} unpaid`;
                            details.append(status, loans, fines);
                            option.append(identity, details);
                            option.addEventListener('click', () => selectMember(member));
                            results.append(option);
                        });
                        results.hidden = members.length === 0;
                        message.hidden = false;
                        message.textContent = members.length ? `${members.length} member(s) found.` : 'No members found.';
                    } catch (error) {
                        if (error.name !== 'AbortError') {
                            message.hidden = false;
                            message.textContent = error.message;
                        }
                    }
                }, 150);
            });

            search.addEventListener('focus', () => {
                if (currentMember) {
                    search.value = '';
                    currentMember = null;
                    memberId.value = '';
                    selectedCard.hidden = true;
                    message.hidden = true;
                    updateEligibility();
                }
            });

            period.addEventListener('change', () => {
                const custom = period.value === 'custom';
                dueDate.readOnly = !custom;
                if (!custom) {
                    const target = new Date(`${dueDate.min}T00:00:00`);
                    target.setDate(target.getDate() + Number(period.value));
                    dueDate.value = `${target.getFullYear()}-${String(target.getMonth() + 1).padStart(2, '0')}-${String(target.getDate()).padStart(2, '0')}`;
                }
            });

            dueDate.addEventListener('change', () => {
                if (dueDate.value && dueDate.value < dueDate.min) dueDate.value = dueDate.min;
            });

            form.addEventListener('submit', (event) => {
                updateEligibility();
                if (submit.disabled) event.preventDefault();
            });

            const preselectedMember = @json($selectedMember);
            if (preselectedMember) selectMember(preselectedMember);

            checks.forEach((item) => {
                item.classList.remove('loan-check-fail');
            });
        })();
    </script>
@endsection
