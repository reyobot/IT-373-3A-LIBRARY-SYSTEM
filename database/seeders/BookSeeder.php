<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\Seeder;

class BookSeeder extends Seeder
{
    public function run(): void
    {
        $books = [
            ['Noli Me Tangere', 'Jose Rizal', 1887, 'Literature', '9789712718923', 'A landmark Filipino novel about colonial society.', 'F-01', 4],
            ['El Filibusterismo', 'Jose Rizal', 1891, 'Literature', '9789712718930', 'The sequel to Noli Me Tangere.', 'F-02', 3],
            ['Florante at Laura', 'Francisco Balagtas', 1838, 'Literature', '9789715081200', 'An awit and classic of Filipino literature.', 'F-03', 3],
            ['The Little Prince', 'Antoine de Saint-Exupery', 1943, 'Literature', '9780156012195', 'A poetic novella about friendship and wonder.', 'F-04', 2],
            ['Pride and Prejudice', 'Jane Austen', 1813, 'Literature', '9780141439518', 'A comedy of manners and marriage in Regency England.', 'F-05', 3],
            ['Clean Code', 'Robert C. Martin', 2008, 'Technology', '9780132350884', 'Practical principles for writing maintainable software.', 'T-01', 2],
            ['The Pragmatic Programmer', 'David Thomas and Andrew Hunt', 1999, 'Technology', '9780135957059', 'A guide to effective software development practices.', 'T-02', 2],
            ['Introduction to Algorithms', 'Thomas H. Cormen et al.', 2009, 'Technology', '9780262033848', 'A comprehensive introduction to computer algorithms.', 'T-03', 1],
            ['Design Patterns', 'Erich Gamma et al.', 1994, 'Technology', '9780201633610', 'Reusable object-oriented software design patterns.', 'T-04', 2],
            ['The Mythical Man-Month', 'Frederick P. Brooks Jr.', 1975, 'Technology', '9780201835953', 'Essays on software engineering and project management.', 'T-05', 2],
            ['A Brief History of Time', 'Stephen Hawking', 1988, 'Science', '9780553380163', 'An accessible exploration of cosmology and the universe.', 'S-01', 2],
            ['The Selfish Gene', 'Richard Dawkins', 1976, 'Science', '9780198788607', 'An evolutionary view centered on genes and selection.', 'S-02', 2],
            ['Cosmos', 'Carl Sagan', 1980, 'Science', '9780345539434', 'A journey through the history and scale of the cosmos.', 'S-03', 2],
            ['The Gene', 'Siddhartha Mukherjee', 2016, 'Science', '9781476733524', 'A history of genetics and human heredity.', 'S-04', 1],
            ['A Short History of Nearly Everything', 'Bill Bryson', 2003, 'Science', '9780767908184', 'A tour of major ideas in modern science.', 'S-05', 2],
            ['Sapiens', 'Yuval Noah Harari', 2011, 'History', '9780062316097', 'A broad history of humankind.', 'H-01', 4],
            ['Guns, Germs, and Steel', 'Jared Diamond', 1997, 'History', '9780393354324', 'An inquiry into the forces shaping societies.', 'H-02', 2],
            ['The Silk Roads', 'Peter Frankopan', 2015, 'History', '9781101912379', 'A history of the world through its connected trade routes.', 'H-03', 2],
            ['The Diary of a Young Girl', 'Anne Frank', 1947, 'History', '9780553296983', 'A firsthand account of life in hiding during World War II.', 'H-04', 2],
            ['1776', 'David McCullough', 2005, 'History', '9780743226721', 'A narrative of the American Revolution in 1776.', 'H-05', 1],
            ['Calculus: Early Transcendentals', 'James Stewart', 2015, 'Mathematics', '9781285741550', 'A comprehensive introduction to differential and integral calculus.', 'M-01', 5],
            ['The Joy of x', 'Steven Strogatz', 2012, 'Mathematics', '9780547517650', 'An inviting tour of mathematical ideas.', 'M-02', 2],
            ['How Not to Be Wrong', 'Jordan Ellenberg', 2014, 'Mathematics', '9780143127536', 'How mathematical thinking helps make sense of everyday life.', 'M-03', 2],
            ['Flatland', 'Edwin A. Abbott', 1884, 'Mathematics', '9780141437005', 'A mathematical satire set in a world of dimensions.', 'M-04', 2],
            ['The Princeton Companion to Mathematics', 'Timothy Gowers', 2008, 'Mathematics', '9780691118802', 'An overview of the major areas of modern mathematics.', 'M-05', 1],
            ['To Kill a Mockingbird', 'Harper Lee', 1960, 'Fiction', '9780061120084', 'A novel about justice and childhood in the American South.', 'C-01', 3],
            ['The Hobbit', 'J. R. R. Tolkien', 1937, 'Fiction', '9780547928227', 'A fantasy adventure through Middle-earth.', 'C-02', 2],
            ['Things Fall Apart', 'Chinua Achebe', 1958, 'Fiction', '9780385474542', 'A novel of community and change in pre-colonial Nigeria.', 'C-03', 2],
            ['The Alchemist', 'Paulo Coelho', 1988, 'Fiction', '9780062315007', 'A shepherd travels in search of a personal legend.', 'C-04', 2],
            ['The Great Gatsby', 'F. Scott Fitzgerald', 1925, 'Fiction', '9780743273565', 'A portrait of ambition and excess in the Jazz Age.', 'C-05', 3],
        ];

        foreach ($books as [$title, $author, $year, $categoryName, $isbn, $description, $shelf, $copies]) {
            $category = Category::firstOrCreate(['name' => $categoryName]);

            $book = Book::firstOrNew(['title' => $title, 'author' => $author]);
            $hasHistory = $book->exists && ($book->loans()->exists() || $book->reservations()->exists());
            $book->fill([
                'year' => $year,
                'category_id' => $category->id,
                'isbn' => $isbn,
                'description' => $description,
                'shelf_location' => $shelf,
            ]);

            if (! $hasHistory) {
                $book->copies_total = $copies;
                $book->copies_available = $copies;
            } else {
                $activeLoans = $book->loans()->whereNull('returned_at')->count();
                $book->copies_total = max($book->copies_total, $activeLoans + $book->copies_available);
            }

            $book->save();
        }
    }
}
