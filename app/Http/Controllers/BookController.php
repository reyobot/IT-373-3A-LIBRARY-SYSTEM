<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookRequest;
use App\Models\AuditLog;
use App\Models\Book;
use App\Models\Category;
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
                'reservations as waiting_count' => fn ($query) => $query->where('status', 'pending'),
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

        if ($availability === 'available') {
            $query->whereColumn('books.available_copies', '>', 'books.reserved_copies');
        } elseif ($availability === 'waiting') {
            $query->whereColumn('books.available_copies', '<=', 'books.reserved_copies')
                ->whereHas('reservations', fn ($query) => $query->where('status', 'pending'));
        } elseif ($availability === 'unavailable') {
            $query->whereColumn('books.available_copies', '<=', 'books.reserved_copies')
                ->whereDoesntHave('reservations', fn ($query) => $query->where('status', 'pending'));
        }

        if ($request->user()) {
            $userId = $request->user()->id;
            $query->withCount([
                'reservations as has_user_reservation' => fn ($query) => $query
                    ->where('member_id', $userId)
                    ->whereIn('status', ['pending', 'approved']),
                'reservations as has_approved_user_reservation' => fn ($query) => $query
                    ->where('member_id', $userId)
                    ->where('status', 'approved'),
            ])->with([
                'reservations' => fn ($query) => $query
                    ->where('member_id', $userId)
                    ->whereIn('status', ['pending', 'approved']),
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
        $book = Book::create($data);
        AuditLog::record($request->user(), 'Book created', "Added {$book->title} to the catalog.", $book);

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

        $copyCounts = DB::transaction(function () use ($book, $copiesToAdd, $request): array {
            $lockedBook = Book::query()->lockForUpdate()->findOrFail($book->id);
            $lockedBook->increment('copies', $copiesToAdd);
            $lockedBook->increment('available_copies', $copiesToAdd);
            $lockedBook->refresh();
            AuditLog::record(
                $request->user(),
                'Book copies added',
                "Added {$copiesToAdd} copies of {$lockedBook->title}.",
                $lockedBook
            );

            return [
                'title' => $lockedBook->title,
                'copies' => $lockedBook->copies,
                'available' => $lockedBook->availableToBorrow(),
            ];
        });
        $reservations->notifyLibrariansCanApprove($book->fresh());

        $copyLabel = $copiesToAdd === 1 ? 'copy' : 'copies';

        return redirect()->back()->with(
            'success',
            "Added {$copiesToAdd} {$copyLabel} of {$copyCounts['title']}. Total: {$copyCounts['copies']}, available: {$copyCounts['available']}."
        );
    }

    public function show(Book $book)
    {
        $book->loadCount([
            'reservations as waiting_count' => fn ($query) => $query->where('status', 'pending'),
            'reviews',
        ]);
        $book->loadAvg('reviews', 'rating');
        $reviews = $book->reviews()->with('user')->latest()->get();

        if (request()->user()) {
            $book->loadCount([
                'reservations as has_user_reservation' => fn ($query) => $query
                    ->where('member_id', request()->user()->id)
                    ->whereIn('status', ['pending', 'approved']),
            ])->loadCount([
                'reservations as has_approved_user_reservation' => fn ($query) => $query
                    ->where('member_id', request()->user()->id)
                    ->where('status', 'approved'),
            ]);
            if (! request()->user()->isStaff()) {
                $book->load([
                    'reservations' => fn ($query) => $query
                        ->where('member_id', request()->user()->id)
                        ->whereIn('status', ['pending', 'approved']),
                ]);
            }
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

            if ($data['copies'] < $activeLoans + $lockedBook->reserved_copies) {
                throw ValidationException::withMessages([
                    'copies' => 'Total copies cannot be less than the number of books borrowed or reserved.',
                ]);
            }
            $data['available_copies'] = $data['copies'] - $activeLoans;

            if ($request->hasFile('cover')) {
                $data['cover'] = $request->file('cover')->store('covers', 'public');
            } else {
                unset($data['cover']);
            }

            $lockedBook->update($data);
            AuditLog::record(
                $request->user(),
                'Book updated',
                "Updated catalog details for {$lockedBook->title}.",
                $lockedBook
            );
        });

        return redirect()->route('books.index')
            ->with('success', 'Book updated.');
    }

    public function destroy(Request $request, Book $book)
    {
        if ($book->loans()->whereNull('returned_at')->exists()) {
            return back()->withErrors(['book' => 'A book with active borrows cannot be deleted.']);
        }

        if ($book->reservations()->whereIn('status', ['pending', 'approved'])->exists()) {
            return back()->withErrors(['book' => 'A book with active reservations cannot be deleted.']);
        }

        DB::transaction(function () use ($request, $book): void {
            $book->delete();
            AuditLog::record($request->user(), 'Book deleted', "Removed {$book->title} from the catalog.", $book);
        });

        return redirect()->route('books.index')
            ->with('success', 'Book deleted.');
    }
}
