<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookRequest;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class BookController extends Controller
{
    public function index(Request $request)
    {
        $categoryId = $request->input('category');
        $search = $request->input('search');

        $query = Book::with('category')
            ->withCount([
                'reservations as waiting_count' => fn ($query) => $query->whereNull('fulfilled_at')->whereNull('cancelled_at'),
                'reservations as ready_count' => fn ($query) => $query->whereNotNull('notified_at')->whereNull('fulfilled_at')->whereNull('cancelled_at'),
                'reviews',
            ])
            ->withAvg('reviews', 'rating')
            ->when($search, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhere('author', 'like', "%{$search}%");
                });
            })
            ->when($categoryId, function ($query, $categoryId) {
                $query->where('category_id', $categoryId);
            })
            ->orderBy('title');

        if ($request->user()) {
            $userId = $request->user()->id;
            $query->withCount([
                'reservations as has_user_reservation' => fn ($query) => $query
                    ->where('user_id', $userId)
                    ->whereNull('fulfilled_at')
                    ->whereNull('cancelled_at'),
                'reservations as has_ready_user_reservation' => fn ($query) => $query
                    ->where('user_id', $userId)
                    ->whereNotNull('notified_at')
                    ->whereNull('fulfilled_at')
                    ->whereNull('cancelled_at'),
            ])->withExists([
                'favoritedBy as is_favorited' => fn ($query) => $query->where('users.id', $userId),
            ]);
        }

        $books = $query->paginate(12)
            ->withQueryString();

        $categories = Category::withCount('books')->orderBy('name')->get();

        return view('books.index', compact('books', 'categories'));
    }

    public function create()
    {
        $categories = Category::orderBy('name')->get();

        return view('books.create', compact('categories'));
    }

    public function store(StoreBookRequest $request)
    {
        $data = $request->validated();
        if ($request->hasFile('cover')) {
            $data['cover'] = $request->file('cover')->store('covers', 'public');
        }
        $data['copies_available'] ??= $data['copies_total'];
        Book::create($data);

        // Book::create($request->validated());
        return redirect()->route('books.index')
            ->with('success', 'Book added.');
    }

    public function show(Book $book)
    {
        $book->loadCount([
            'reservations as waiting_count' => fn ($query) => $query->whereNull('fulfilled_at')->whereNull('cancelled_at'),
            'reservations as ready_count' => fn ($query) => $query->whereNotNull('notified_at')->whereNull('fulfilled_at')->whereNull('cancelled_at'),
            'reviews',
        ]);
        $book->loadAvg('reviews', 'rating');
        $reviews = $book->reviews()->with('user')->latest()->get();

        if (request()->user()) {
            $book->loadCount([
                'reservations as has_user_reservation' => fn ($query) => $query
                    ->where('user_id', request()->user()->id)
                    ->whereNull('fulfilled_at')
                    ->whereNull('cancelled_at'),
            ])->loadCount([
                'reservations as has_ready_user_reservation' => fn ($query) => $query
                    ->where('user_id', request()->user()->id)
                    ->whereNotNull('notified_at')
                    ->whereNull('fulfilled_at')
                    ->whereNull('cancelled_at'),
            ]);
            $book->is_favorited = $book->favoritedBy()->whereKey(request()->user()->id)->exists();
        }

        return view('books.show', compact('book', 'reviews'));
    }

    public function edit(Book $book)
    {
        $categories = Category::orderBy('name')->get();

        return view('books.edit', compact('book', 'categories'));
    }

    public function update(StoreBookRequest $request, Book $book)
    {
        $data = $request->validated();
        $activeLoans = $book->loans()->whereNull('returned_at')->count();

        if ($data['copies_total'] < $activeLoans + $data['copies_available']) {
            throw ValidationException::withMessages([
                'copies_total' => 'Total copies cannot be less than active loans plus available copies.',
            ]);
        }

        if ($request->hasFile('cover')) {
            $data['cover'] = $request->file('cover')->store('covers', 'public');
        } else {
            unset($data['cover']);    // no new photo: keep the old one
        }
        $book->update($data);

        return redirect()->route('books.index')
            ->with('success', 'Book updated.');
    }

    public function destroy(Book $book)
    {
        if ($book->loans()->whereNull('returned_at')->exists()) {
            return back()->withErrors(['book' => 'A book with active loans cannot be deleted.']);
        }

        if ($book->reservations()->whereNull('fulfilled_at')->whereNull('cancelled_at')->exists()) {
            return back()->withErrors(['book' => 'A book with active reservations cannot be deleted.']);
        }

        $book->delete();

        return redirect()->route('books.index')
            ->with('success', 'Book deleted.');
    }
}
