@php($copyFormHasErrors = (string) session('open_add_copies') === (string) $book->id)
<form id="add-copies-form-{{ $book->id }}" class="copy-inline-form" method="POST"
    action="{{ route('books.copies', $book) }}"
    data-trigger-id="add-copies-trigger-{{ $book->id }}"
    data-controls-id="book-admin-controls-{{ $book->id }}"
    data-open-on-load="{{ $copyFormHasErrors ? 'true' : 'false' }}"
    @unless ($copyFormHasErrors) hidden @endunless>
    @csrf
    <input type="hidden" name="copy_book_id" value="{{ $book->id }}">
    <label class="copy-inline-label" for="copies-to-add-{{ $book->id }}">How many copies to add?</label>
    <input id="copies-to-add-{{ $book->id }}" type="number" name="copies_to_add"
        min="1" max="50" aria-label="How many copies to add?"
        value="{{ $copyFormHasErrors ? old('copies_to_add', 1) : 1 }}" required>
    @error('copies_to_add', 'addCopies')
        @if ($copyFormHasErrors)
            <small class="field-error">{{ $message }}</small>
        @endif
    @enderror
    <button type="submit">Save</button>
    <button class="button-secondary" type="button" data-copy-form-close>Cancel</button>
</form>
