<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::withCount('books')->orderBy('name')->get();
        $maxBooks = max(1, (int) $categories->max('books_count'));
        $totalBooks = Book::count();

        return view('categories.index', compact('categories', 'maxBooks', 'totalBooks'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', 'unique:categories,name'],
        ]);

        Category::create($data);

        return redirect()->route('categories.index')->with('success', 'Category added.');
    }

    public function update(Request $request, Category $category)
    {
        $data = $request->validateWithBag('category-update-' . $category->id, [
            'name' => ['required', 'string', 'max:50', Rule::unique('categories', 'name')->ignore($category->id)],
        ]);

        $category->update($data);

        return redirect()->route('categories.index')->with('success', 'Category updated.');
    }

    public function destroy(Request $request, Category $category)
    {
        $moveToCategoryId = null;
        if ($category->books()->exists()) {
            $data = $request->validateWithBag('category-delete-' . $category->id, [
                'move_to_category_id' => [
                    'required',
                    'integer',
                    'exists:categories,id',
                    Rule::notIn([$category->id]),
                ],
            ]);
            $moveToCategoryId = (int) $data['move_to_category_id'];
        }

        DB::transaction(function () use ($category, $moveToCategoryId): void {
            $category = Category::query()->lockForUpdate()->findOrFail($category->id);

            if ($category->books()->exists()) {
                $target = Category::query()->lockForUpdate()->findOrFail($moveToCategoryId);
                $category->books()->update(['category_id' => $target->id]);
            }

            $category->delete();
        });

        return redirect()->route('categories.index')->with('success', 'Category deleted.');
    }
}
