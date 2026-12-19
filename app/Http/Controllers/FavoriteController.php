<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Http\RedirectResponse;

class FavoriteController extends Controller
{
    public function store(Book $book): RedirectResponse
    {
        abort_if(auth()->user()->isStaff(), 403, 'Library staff cannot borrow books');
        auth()->user()->favoriteBooks()->syncWithoutDetaching([$book->id]);

        return back()->with('success', 'Book added to favorites.');
    }

    public function destroy(Book $book): RedirectResponse
    {
        abort_if(auth()->user()->isStaff(), 403, 'Library staff cannot borrow books');
        auth()->user()->favoriteBooks()->detach($book->id);

        return back()->with('success', 'Book removed from favorites.');
    }
}
