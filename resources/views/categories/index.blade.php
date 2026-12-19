@extends('layouts.app')
@section('title', 'Categories')
@section('page-title', 'Categories')
@section('subtitle', 'Explore books by subject.')
@section('header-actions')
    @auth
        @if (auth()->user()->isStaff())
            <form class="category-add-form category-add-header-form" method="POST" action="{{ route('categories.store') }}">
                @csrf
                <div class="category-add-field">
                    <label for="new-category">New category name</label>
                    <input id="new-category" name="name" value="{{ $errors->has('name') ? old('name') : '' }}" maxlength="50" required>
                    @error('name')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <button class="category-add-submit" type="submit">+ Add category</button>
            </form>
        @endif
    @endauth
@endsection
@section('content')
    <section class="panel category-table-panel">
        <div class="panel-heading category-table-header">
            <h2>Categories</h2>
            <span>{{ $categories->count() }} categories · {{ $totalBooks }} books</span>
        </div>
        <div class="category-table-scroll"
            data-editing-category="{{ old('editing_category_id') }}"
            data-deleting-category="{{ old('delete_category_id') }}">
            <table class="category-table">
                <thead>
                    <tr>
                        <th scope="col">Category</th>
                        <th scope="col">Books</th>
                        @auth
                            @if (auth()->user()->isStaff())
                                <th scope="col" class="category-actions-heading">Actions</th>
                            @endif
                        @endauth
                    </tr>
                </thead>
                <tbody>
                    @forelse ($categories as $category)
                        @php($editingThisCategory = (string) old('editing_category_id') === (string) $category->id)
                        <tr id="category-row-{{ $category->id }}">
                            <th scope="row">
                                <div class="category-identity">
                                    <span class="category-tile"
                                        style="--category-color: hsl({{ ($loop->index * 67) % 360 }} 65% 42%)">
                                        {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($category->name, 0, 1)) }}
                                    </span>
                                    <strong>{{ $category->name }}</strong>
                                </div>
                                @auth
                                    @if (auth()->user()->isStaff())
                                        <form id="category-edit-{{ $category->id }}" class="category-edit-form"
                                            method="POST" action="{{ route('categories.update', $category) }}" hidden>
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="editing_category_id" value="{{ $category->id }}">
                                            <div class="category-edit-field">
                                                <label for="category-name-{{ $category->id }}">Rename category</label>
                                                <input id="category-name-{{ $category->id }}" name="name"
                                                    value="{{ $editingThisCategory ? old('name', $category->name) : $category->name }}"
                                                    maxlength="50" required>
                                                @error('name', 'category-update-' . $category->id)
                                                    <small class="field-error">{{ $message }}</small>
                                                @enderror
                                            </div>
                                            <button type="submit">Save</button>
                                            <button class="button-secondary" type="button" data-category-edit-cancel>Cancel</button>
                                        </form>
                                    @endif
                                @endauth
                            </th>
                            <td>
                                <div class="category-books">
                                    <span>{{ $category->books_count }} {{ \Illuminate\Support\Str::plural('book', $category->books_count) }}</span>
                                    <div class="category-progress" role="meter"
                                        aria-label="Books in {{ $category->name }}"
                                        aria-valuemin="0" aria-valuemax="{{ $maxBooks }}"
                                        aria-valuenow="{{ $category->books_count }}">
                                        <span style="width: {{ ($category->books_count / $maxBooks) * 100 }}%"></span>
                                    </div>
                                </div>
                            </td>
                            @auth
                                @if (auth()->user()->isStaff())
                                    <td class="category-actions-cell">
                                        <div class="category-row-actions">
                                            <button class="button-secondary" type="button"
                                                data-category-edit="{{ $category->id }}" aria-expanded="false">Edit</button>
                                            <button class="button-danger" type="button"
                                                data-category-delete="{{ $category->id }}" aria-expanded="false">Delete</button>
                                        </div>
                                        <form id="category-delete-{{ $category->id }}" class="category-delete-form"
                                            method="POST" action="{{ route('categories.destroy', $category) }}"
                                            data-category-delete-confirm hidden>
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="delete_category_id" value="{{ $category->id }}">
                                            @if ($category->books_count)
                                                <p>Move the {{ $category->books_count }} {{ \Illuminate\Support\Str::plural('book', $category->books_count) }} to another category first.</p>
                                                @if ($categories->count() > 1)
                                                    <label for="move-category-{{ $category->id }}">Move books to</label>
                                                    <select id="move-category-{{ $category->id }}" name="move_to_category_id" required>
                                                        <option value="">Choose a category</option>
                                                        @foreach ($categories as $targetCategory)
                                                            @if ($targetCategory->id !== $category->id)
                                                                <option value="{{ $targetCategory->id }}"
                                                                    @selected((string) old('delete_category_id') === (string) $category->id && (string) old('move_to_category_id') === (string) $targetCategory->id)>
                                                                    {{ $targetCategory->name }}
                                                                </option>
                                                            @endif
                                                        @endforeach
                                                    </select>
                                                    @error('move_to_category_id', 'category-delete-' . $category->id)
                                                        <small class="field-error">{{ $message }}</small>
                                                    @enderror
                                                    <button class="button-danger" type="submit">Move books and delete</button>
                                                @else
                                                    <p>Create another category before deleting this one.</p>
                                                @endif
                                            @else
                                                <p>Delete this empty category?</p>
                                                <button class="button-danger" type="submit">Confirm delete</button>
                                            @endif
                                        </form>
                                    </td>
                                @endif
                            @endauth
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="empty-state">No categories have been added yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @auth
        @if (auth()->user()->isStaff())
            <script>
                (() => {
                    const table = document.querySelector('.category-table-scroll');
                    if (!table) return;

                    const closeEditors = () => {
                        table.querySelectorAll('.category-edit-form').forEach((form) => {
                            form.hidden = true;
                            form.closest('tr').classList.remove('is-editing');
                            form.closest('tr').querySelector('[data-category-edit]')?.setAttribute('aria-expanded', 'false');
                        });
                    };

                    const closeDeleteForms = () => {
                        table.querySelectorAll('.category-delete-form').forEach((form) => {
                            form.hidden = true;
                            form.closest('tr').querySelector('[data-category-delete]')?.setAttribute('aria-expanded', 'false');
                        });
                    };

                    table.addEventListener('click', (event) => {
                        const editButton = event.target.closest('[data-category-edit]');
                        if (editButton) {
                            closeEditors();
                            closeDeleteForms();
                            const row = editButton.closest('tr');
                            const form = row.querySelector('.category-edit-form');
                            form.hidden = false;
                            row.classList.add('is-editing');
                            editButton.setAttribute('aria-expanded', 'true');
                            form.querySelector('input[name="name"]').focus();
                            return;
                        }

                        if (event.target.closest('[data-category-edit-cancel]')) {
                            const form = event.target.closest('.category-edit-form');
                            form.hidden = true;
                            form.closest('tr').classList.remove('is-editing');
                            form.closest('tr').querySelector('[data-category-edit]')?.setAttribute('aria-expanded', 'false');
                            return;
                        }

                        const deleteButton = event.target.closest('[data-category-delete]');
                        if (deleteButton) {
                            closeEditors();
                            closeDeleteForms();
                            const form = document.getElementById(`category-delete-${deleteButton.dataset.categoryDelete}`);
                            form.hidden = false;
                            deleteButton.setAttribute('aria-expanded', 'true');
                        }
                    });

                    table.addEventListener('submit', (event) => {
                        if (event.target.matches('[data-category-delete-confirm]') &&
                            !window.confirm('Delete this category and move its books?')) {
                            event.preventDefault();
                        }
                    });

                    const editingId = table.dataset.editingCategory;
                    if (editingId) {
                        const form = document.getElementById(`category-edit-${editingId}`);
                        if (form) {
                            form.hidden = false;
                            form.closest('tr').classList.add('is-editing');
                        }
                    }

                    const deletingId = table.dataset.deletingCategory;
                    if (deletingId) {
                        const form = document.getElementById(`category-delete-${deletingId}`);
                        if (form) form.hidden = false;
                    }
                })();
            </script>
        @endif
    @endauth
@endsection
