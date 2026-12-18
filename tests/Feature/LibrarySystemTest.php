<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\Loan;
use App\Models\Reservation;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Database\Seeders\BookSeeder;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LibrarySystemTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_filter_is_combined_with_title_and_author_search(): void
    {
        $fiction = Category::create(['name' => 'Fiction']);
        $science = Category::create(['name' => 'Science']);

        Book::create([
            'title' => 'Rizal Story',
            'author' => 'Another Writer',
            'category_id' => $fiction->id,
            'copies_total' => 1,
            'copies_available' => 1,
        ]);
        Book::create([
            'title' => 'Science Book',
            'author' => 'Jose Rizal',
            'category_id' => $science->id,
            'copies_total' => 1,
            'copies_available' => 1,
        ]);

        $this->get(route('books.index', ['search' => 'Rizal', 'category' => $fiction->id]))
            ->assertOk()
            ->assertSee('Rizal Story')
            ->assertDontSee('Science Book');
    }

    public function test_books_page_paginates_twelve_books_per_page(): void
    {
        $category = Category::create(['name' => 'Fiction']);

        foreach (range(1, 13) as $number) {
            Book::create([
                'title' => sprintf('Title %02d', $number),
                'author' => 'Test Author',
                'category_id' => $category->id,
                'copies_total' => 1,
                'copies_available' => 1,
            ]);
        }

        $this->get(route('books.index'))
            ->assertOk()
            ->assertSee('Showing 1–12 of 13 books')
            ->assertDontSee('Title 13');
    }

    public function test_category_and_book_seeders_are_repeatable_and_create_thirty_titles(): void
    {
        $this->seed(CategorySeeder::class);
        $this->seed(BookSeeder::class);
        $this->seed(BookSeeder::class);

        $this->assertSame(30, Book::count());
        $this->assertDatabaseCount('categories', 6);

        $book = Book::where('title', 'Clean Code')->firstOrFail();
        $member = User::factory()->create(['role' => 'member']);
        $book->update(['copies_available' => 1]);
        Loan::create([
            'user_id' => $member->id,
            'book_id' => $book->id,
            'borrowed_at' => now(),
            'due_at' => now()->addDays(7),
        ]);
        $this->seed(BookSeeder::class);

        $this->assertSame(1, $book->fresh()->copies_available);
    }

    public function test_admin_seeder_creates_one_repeatable_admin_with_configured_credentials(): void
    {
        config()->set('library.admin.name', 'Seeded Admin');
        config()->set('library.admin.email', 'seeded-admin@example.test');
        config()->set('library.admin.password', 'test-admin-password');

        $this->seed(AdminSeeder::class);
        $this->seed(AdminSeeder::class);

        $admin = User::where('email', 'seeded-admin@example.test')->firstOrFail();
        $this->assertSame('admin', $admin->role);
        $this->assertTrue(Hash::check('test-admin-password', $admin->password));
        $this->assertSame(1, User::where('role', 'admin')->count());
    }

    public function test_members_cannot_manage_books_but_admins_can_open_the_admin_pages(): void
    {
        $member = User::factory()->create(['role' => 'member']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($member)->get(route('books.create'))->assertForbidden();
        $this->actingAs($member)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($admin)->get(route('books.create'))->assertOk();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
    }

    public function test_admin_management_prevents_self_removal_and_can_promote_a_member_by_email(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $member = User::factory()->create(['role' => 'member']);

        $this->actingAs($admin)->post(route('admin.admins.store'), ['email' => $member->email])
            ->assertRedirect(route('admin.admins'));
        $this->assertSame('admin', $member->fresh()->role);

        $this->delete(route('admin.admins.destroy', $admin))
            ->assertSessionHasErrors('admin');
        $this->assertSame('admin', $admin->fresh()->role);

        $this->delete(route('admin.admins.destroy', $member))
            ->assertRedirect(route('admin.admins'));
        $this->assertSame('member', $member->fresh()->role);
    }

    public function test_only_admins_can_manage_categories(): void
    {
        $member = User::factory()->create(['role' => 'member']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($member)->post(route('categories.store'), ['name' => 'New Category'])
            ->assertForbidden();

        $this->actingAs($admin)->post(route('categories.store'), ['name' => 'New Category'])
            ->assertRedirect(route('categories.index'));
        $this->assertDatabaseHas('categories', ['name' => 'New Category']);
        $this->actingAs($member)->get(route('categories.index'))->assertOk()->assertSee('New Category');
    }

    public function test_returning_a_borrowed_copy_notifies_the_next_reservation(): void
    {
        $book = $this->makeBook();
        $borrower = User::factory()->create(['role' => 'member']);
        $waitingMember = User::factory()->create(['role' => 'member']);

        $this->actingAs($borrower)->post(route('books.borrow', $book))->assertRedirect(route('my-library'));
        $loan = Loan::firstOrFail();
        $this->assertSame(0, $book->fresh()->copies_available);
        $this->assertSame(7, (int) $loan->borrowed_at->diffInDays($loan->due_at));
        $this->actingAs($borrower)->get(route('my-library'))->assertOk()->assertSee($book->title);
        $this->get(route('books.show', $book))->assertOk()->assertSee($book->title);

        $this->actingAs($waitingMember)->post(route('reservations.store', $book))
            ->assertRedirect(route('reservations.index'));
        $reservation = Reservation::firstOrFail();
        $this->assertNull($reservation->notified_at);
        $this->actingAs($waitingMember)->get(route('reservations.index'))
            ->assertOk()
            ->assertSee('Queue position #1');

        $this->actingAs($borrower)->post(route('loans.return', $loan))->assertRedirect(route('my-library'));
        $this->assertNotNull($reservation->fresh()->notified_at);
        $this->assertSame(1, $book->fresh()->copies_available);

        $this->actingAs($waitingMember)->post(route('books.borrow', $book))->assertRedirect(route('my-library'));
        $this->assertNotNull($reservation->fresh()->fulfilled_at);
        $this->assertSame(0, $book->fresh()->copies_available);
    }

    public function test_members_cannot_exceed_five_loans_and_fines_are_five_pesos_per_overdue_day(): void
    {
        $member = User::factory()->create(['role' => 'member']);
        $books = collect(range(1, 6))->map(fn () => $this->makeBook());

        foreach ($books->take(5) as $book) {
            $this->actingAs($member)->post(route('books.borrow', $book))->assertRedirect(route('my-library'));
        }

        $this->actingAs($member)->post(route('books.borrow', $books->last()))
            ->assertSessionHasErrors('loan');
        $this->assertSame(1, $books->last()->fresh()->copies_available);

        $loan = Loan::where('user_id', $member->id)->firstOrFail();
        $loan->update(['due_at' => today()->subDays(3)]);
        $this->assertSame(15, $loan->fresh()->fine());
    }

    public function test_a_loan_can_only_be_renewed_once(): void
    {
        $book = $this->makeBook();
        $member = User::factory()->create(['role' => 'member']);
        $this->actingAs($member)->post(route('books.borrow', $book));
        $loan = Loan::firstOrFail();

        $this->post(route('loans.renew', $loan))->assertRedirect(route('my-library'));
        $renewedDueDate = $loan->fresh()->due_at;
        $this->assertSame(1, $loan->fresh()->renewal_count);

        $this->post(route('loans.renew', $loan))->assertSessionHasErrors('loan');
        $this->assertTrue($renewedDueDate->equalTo($loan->fresh()->due_at));
    }

    public function test_only_borrowers_can_review_and_members_can_favorite_books(): void
    {
        $book = $this->makeBook();
        $member = User::factory()->create(['role' => 'member']);

        $this->actingAs($member)->post(route('reviews.store', $book), [
            'rating' => 5,
            'review' => 'Excellent.',
        ])->assertForbidden();

        $this->actingAs($member)->post(route('books.borrow', $book));
        $this->actingAs($member)->post(route('reviews.store', $book), [
            'rating' => 5,
            'review' => 'Excellent.',
        ])->assertRedirect(route('my-library'));
        $this->assertDatabaseHas('book_reviews', [
            'book_id' => $book->id,
            'user_id' => $member->id,
            'rating' => 5,
        ]);
        $this->get(route('books.show', $book))->assertOk()->assertSee('Excellent.');
        $this->get(route('my-library'))->assertOk()->assertSee('Rate and review');

        $this->put(route('favorites.store', $book))->assertRedirect();
        $this->assertDatabaseHas('book_favorites', ['book_id' => $book->id, 'user_id' => $member->id]);
    }

    private function makeBook(): Book
    {
        $category = Category::firstOrCreate(['name' => 'Fiction']);

        return Book::create([
            'title' => fake()->unique()->sentence(3),
            'author' => fake()->name(),
            'category_id' => $category->id,
            'copies_total' => 1,
            'copies_available' => 1,
        ]);
    }
}
