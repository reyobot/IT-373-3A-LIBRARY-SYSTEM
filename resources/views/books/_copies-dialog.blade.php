@php($copyDialogHasErrors = (string) session('open_add_copies') === (string) $book->id)
<dialog class="copy-dialog" id="add-copies-{{ $book->id }}"
    data-open-on-load="{{ $copyDialogHasErrors ? 'true' : 'false' }}"
    aria-labelledby="copy-dialog-title-{{ $book->id }}">
    <form class="copy-dialog-form" method="POST" action="{{ route('books.copies', $book) }}">
        @csrf
        <input type="hidden" name="copy_book_id" value="{{ $book->id }}">
        <h2 id="copy-dialog-title-{{ $book->id }}">Add copies of {{ $book->title }}</h2>
        <label for="copies-to-add-{{ $book->id }}">How many copies to add?</label>
        <input id="copies-to-add-{{ $book->id }}" type="number" name="copies_to_add"
            min="1" max="50"
            value="{{ $copyDialogHasErrors ? old('copies_to_add', 1) : 1 }}" required>
        @error('copies_to_add', 'addCopies')
            @if ($copyDialogHasErrors)
                <small class="field-error">{{ $message }}</small>
            @endif
        @enderror
        <div class="copy-dialog-actions">
            <button class="button-secondary" type="button" data-copy-dialog-close>Cancel</button>
            <button type="submit">Save</button>
        </div>
    </form>
</dialog>
