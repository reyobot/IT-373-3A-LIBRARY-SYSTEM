<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Loan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request, Book $book): RedirectResponse
    {
        abort_if($request->user()->isStaff(), 403, 'Library staff cannot borrow books');
        abort_unless(
            Loan::where('user_id', $request->user()->id)
                ->where('book_id', $book->id)
                ->exists(),
            403,
        );

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'review' => ['nullable', 'string', 'max:2000'],
        ]);

        $book->reviews()->updateOrCreate(
            ['user_id' => $request->user()->id],
            $data,
        );

        return redirect()->route('my-library')->with('success', 'Your review has been saved.');
    }
}
