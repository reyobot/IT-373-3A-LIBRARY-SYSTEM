<div class="book-form-grid">
    <div class="field-full">
        <label for="title">Title</label>
        <input id="title" name="title" value="{{ old('title', $book->title ?? '') }}" required>
        @error('title')<small class="field-error">{{ $message }}</small>@enderror
    </div>
    <div>
        <label for="author">Author</label>
        <input id="author" name="author" value="{{ old('author', $book->author ?? '') }}" required>
        @error('author')<small class="field-error">{{ $message }}</small>@enderror
    </div>
    <div>
        <label for="year">Publication year</label>
        <input id="year" type="number" min="1000" name="year" value="{{ old('year', $book->year ?? '') }}">
        @error('year')<small class="field-error">{{ $message }}</small>@enderror
    </div>
    <div>
        <label for="isbn">ISBN</label>
        <input id="isbn" name="isbn" value="{{ old('isbn', $book->isbn ?? '') }}">
        @error('isbn')<small class="field-error">{{ $message }}</small>@enderror
    </div>
    <div>
        <label for="category_id">Category</label>
        <select id="category_id" name="category_id" required>
            <option value="">Choose a category</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((string) old('category_id', $book->category_id ?? '') === (string) $category->id)>
                    {{ $category->name }}
                </option>
            @endforeach
        </select>
        @error('category_id')<small class="field-error">{{ $message }}</small>@enderror
    </div>
    <div>
        <label for="copies_total">Total copies</label>
        <input id="copies_total" type="number" min="1" name="copies_total"
            value="{{ old('copies_total', $book->copies_total ?? 1) }}" required>
        @error('copies_total')<small class="field-error">{{ $message }}</small>@enderror
    </div>
    <div>
        <label for="copies_available">Available copies</label>
        <input id="copies_available" type="number" min="0" name="copies_available"
            value="{{ old('copies_available', $book->copies_available ?? 1) }}" required>
        @error('copies_available')<small class="field-error">{{ $message }}</small>@enderror
    </div>
    <div>
        <label for="shelf_location">Shelf location</label>
        <input id="shelf_location" name="shelf_location" value="{{ old('shelf_location', $book->shelf_location ?? '') }}"
            placeholder="e.g. B-12">
        @error('shelf_location')<small class="field-error">{{ $message }}</small>@enderror
    </div>
    <div class="field-full">
        <label for="description">Description</label>
        <textarea id="description" name="description" rows="4">{{ old('description', $book->description ?? '') }}</textarea>
        @error('description')<small class="field-error">{{ $message }}</small>@enderror
    </div>
    <div class="field-full">
        <label for="cover">Cover image</label>
        @if (isset($book) && $book->cover)
            <img class="current-cover" src="{{ asset('storage/' . $book->cover) }}" alt="Current cover of {{ $book->title }}">
        @endif
        <input id="cover" type="file" name="cover" accept="image/jpeg,image/png">
        @error('cover')<small class="field-error">{{ $message }}</small>@enderror
    </div>
</div>
