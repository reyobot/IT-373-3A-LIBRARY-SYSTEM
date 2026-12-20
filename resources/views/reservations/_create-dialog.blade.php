<dialog id="reserve-book-{{ $book->id }}" class="reservation-dialog"
    @if ($errors->has('member_note') && (string) old('book_id') === (string) $book->id) data-open-on-load="true" @endif>
    <form method="POST" action="{{ route('reservations.store', $book) }}">
        @csrf
        <input type="hidden" name="book_id" value="{{ $book->id }}">
        <h2>Reserve {{ $book->title }}</h2>
        <p>Send this request to a librarian for review.</p>
        <label for="reservation-note-{{ $book->id }}">When will you pick it up? <span>(optional)</span></label>
        <textarea id="reservation-note-{{ $book->id }}" name="member_note" rows="3" maxlength="255"
            placeholder="Add a short note">{{ old('member_note') }}</textarea>
        @error('member_note')<small class="field-error">{{ $message }}</small>@enderror
        <div class="reservation-dialog-actions">
            <button type="button" class="button-secondary" data-dialog-close>Cancel</button>
            <button type="submit" class="reserve-button">Send reservation</button>
        </div>
    </form>
</dialog>
