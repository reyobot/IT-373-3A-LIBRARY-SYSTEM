<x-data-table
    :title="$tableTitle"
    :count="$reservationCount"
    :headers="$includeStatus
        ? ['Member', 'Book', 'Requested on', 'Member note', 'Status', 'Copies available', 'Actions']
        : ['Member', 'Book', 'Requested on', 'Member note', 'Copies available', 'Actions']"
    :pager="$reservationPager">
    @foreach ($reservations as $reservation)
        @php($availableCopies = $reservation->book->availableToBorrow())
        <tr id="reservation-{{ $reservation->id }}">
            <td>
                <strong class="data-table-member">{{ $reservation->member->name }}</strong>
                <small>LIB-{{ str_pad((string) $reservation->member_id, 4, '0', STR_PAD_LEFT) }}</small>
            </td>
            <td><span class="data-table-book" title="{{ $reservation->book->title }}">{{ $reservation->book->title }}</span></td>
            <td>{{ $reservation->created_at->format('M j, Y') }}</td>
            <td>{{ $reservation->member_note ?: '—' }}</td>
            @if ($includeStatus)
                <td><span class="reservation-status reservation-status-{{ $reservation->status }}">{{ ucfirst($reservation->status) }}</span></td>
            @endif
            <td>{{ $availableCopies }}</td>
            <td>
                @if ($reservation->status === 'pending')
                    <div class="reservation-row-actions">
                        @if ($reservation->can_approve && $availableCopies > 0)
                            <button type="button" class="button-secondary reservation-action-button"
                                data-dialog-open="approve-reservation-{{ $reservation->id }}">Approve</button>
                        @else
                            <button type="button" class="button-secondary reservation-action-button" disabled
                                title="A copy must be available and earlier requests handled first.">Waiting</button>
                        @endif
                        <button type="button" class="button-secondary reservation-action-button"
                            data-dialog-open="reject-reservation-{{ $reservation->id }}">Reject</button>
                    </div>
                    <dialog id="approve-reservation-{{ $reservation->id }}" class="reservation-dialog"
                        @if ($errors->any() && old('decision') === 'approve' && (string) old('reservation_id') === (string) $reservation->id) data-open-on-load="true" @endif>
                        <form method="POST" action="{{ route('librarian.reservations.approve', $reservation) }}">
                            @csrf
                            <input type="hidden" name="reservation_id" value="{{ $reservation->id }}">
                            <input type="hidden" name="decision" value="approve">
                            <h2>Approve reservation</h2>
                            <p>{{ $reservation->member->name }} · {{ $reservation->book->title }}</p>
                            <label for="pickup-until-{{ $reservation->id }}">Pick up by</label>
                            <input id="pickup-until-{{ $reservation->id }}" type="date" name="pickup_until"
                                min="{{ today()->toDateString() }}"
                                value="{{ old('pickup_until', today()->addDays(2)->toDateString()) }}" required>
                            @error('pickup_until')<small class="field-error">{{ $message }}</small>@enderror
                            <label for="approve-note-{{ $reservation->id }}">Note <span>(optional)</span></label>
                            <textarea id="approve-note-{{ $reservation->id }}" name="librarian_note" rows="3" maxlength="1000">{{ old('librarian_note') }}</textarea>
                            @error('reservation')<small class="field-error">{{ $message }}</small>@enderror
                            <div class="reservation-dialog-actions">
                                <button type="button" class="button-secondary" data-dialog-close>Cancel</button>
                                <button type="submit" class="reserve-button">Approve</button>
                            </div>
                        </form>
                    </dialog>
                    <dialog id="reject-reservation-{{ $reservation->id }}" class="reservation-dialog"
                        @if ($errors->any() && old('decision') === 'reject' && (string) old('reservation_id') === (string) $reservation->id) data-open-on-load="true" @endif>
                        <form method="POST" action="{{ route('librarian.reservations.reject', $reservation) }}">
                            @csrf
                            <input type="hidden" name="reservation_id" value="{{ $reservation->id }}">
                            <input type="hidden" name="decision" value="reject">
                            <h2>Reject reservation</h2>
                            <p>{{ $reservation->member->name }} · {{ $reservation->book->title }}</p>
                            <label for="reject-note-{{ $reservation->id }}">Reason <span>(required, at least 5 characters)</span></label>
                            <textarea id="reject-note-{{ $reservation->id }}" name="librarian_note" rows="3" minlength="5" maxlength="1000" required>{{ old('librarian_note') }}</textarea>
                            @error('librarian_note')<small class="field-error">{{ $message }}</small>@enderror
                            @error('reservation')<small class="field-error">{{ $message }}</small>@enderror
                            <div class="reservation-dialog-actions">
                                <button type="button" class="button-secondary" data-dialog-close>Cancel</button>
                                <button type="submit" class="reserve-button">Reject</button>
                            </div>
                        </form>
                    </dialog>
                @elseif ($reservation->status === 'approved')
                    <a class="button-primary reservation-action-button"
                        href="{{ route('books.loan.create', ['book' => $reservation->book, 'reservation_id' => $reservation->id]) }}">Record borrow</a>
                @else
                    <span>{{ $reservation->decidedBy?->name ?? '—' }}</span>
                @endif
            </td>
        </tr>
    @endforeach
</x-data-table>
