<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookRequest;
use App\Models\Book;
use App\Models\Category;
use App\Models\Reservation;
use App\Services\ReservationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BookController extends Controller
{
    public function index(Request $request)
    {
        $availability = $request->validate([
            'availability' => ['nullable', Rule::in(['any', 'available', 'waiting', 'unavailable'])],
        ])['availability'] ?? 'any';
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

        $readyReservationCount = fn () => Reservation::query()
            ->selectRaw('count(*)')
            ->whereColumn('book_reservations.book_id', 'books.id')
            ->whereNotNull('notified_at')
            ->whereNull('fulfilled_at')
            ->whereNull('cancelled_at');

        if ($availability === 'available') {
            $query->where('books.available_copies', '>', $readyReservationCount());
        } elseif ($availability === 'waiting') {
            $query->where('books.available_copies', '<=', $readyReservationCount())
                ->whereHas('reservations', fn ($query) => $query
                    ->whereNull('fulfilled_at')
                    ->whereNull('cancelled_at'));
        } elseif ($availability === 'unavailable') {
            $query->where('books.available_copies', '<=', $readyReservationCount())
                ->whereDoesntHave('reservations', fn ($query) => $query
                    ->whereNull('fulfilled_at')
                    ->whereNull('cancelled_at'));
        }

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
        $totalBooks = Book::count();

        return view('books.index', compact('books', 'categories', 'totalBooks'));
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
        $data['available_copies'] = $data['copies'];
        Book::create($data);

        return redirect()->route('books.index')
            ->with('success', 'Book added.');
    }

    public function addCopies(Request $request, Book $book, ReservationService $reservations): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'copies_to_add' => ['required', 'integer', 'min:1', 'max:50'],
        ]);
        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator, 'addCopies')
                ->withInput()
                ->with('open_add_copies', $book->id);
        }
        $data = $validator->validated();
        $copiesToAdd = (int) $data['copies_to_add'];

        $copyCounts = DB::transaction(function () use ($book, $copiesToAdd, $reservations): array {
            $lockedBook = Book::query()->lockForUpdate()->findOrFail($book->id);
            $lockedBook->increment('copies', $copiesToAdd);
            $lockedBook->increment('available_copies', $copiesToAdd);
            $lockedBook->refresh();
            $reservations->notifyAvailable($lockedBook);

            return [
                'title' => $lockedBook->title,
                'copies' => $lockedBook->copies,
                'available' => $lockedBook->available_copies,
            ];
        });

        $copyLabel = $copiesToAdd === 1 ? 'copy' : 'copies';

        return redirect()->back()->with(
            'success',
            "Added {$copiesToAdd} {$copyLabel} of {$copyCounts['title']}. Total: {$copyCounts['copies']}, available: {$copyCounts['available']}."
        );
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
        DB::transaction(function () use ($request, $book, $data): void {
            $lockedBook = Book::query()->lockForUpdate()->findOrFail($book->id);
            $activeLoans = $lockedBook->loans()->whereNull('returned_at')->count();

            if ($data['copies'] < $activeLoans) {
                throw ValidationException::withMessages([
                    'copies' => 'Total copies cannot be less than the number of books currently borrowed.',
                ]);
            }
            $data['available_copies'] = $data['copies'] - $activeLoans;

            if ($request->hasFile('cover')) {
                $data['cover'] = $request->file('cover')->store('covers', 'public');
            } else {
                unset($data['cover']);
            }

            $lockedBook->update($data);
        });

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
