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
            'copies' => 1,
            'available_copies' => 1,
        ]);
        Book::create([
            'title' => 'Science Book',
            'author' => 'Jose Rizal',
            'category_id' => $science->id,
            'copies' => 1,
            'available_copies' => 1,
        ]);

        $this->get(route('books.index', ['search' => 'Rizal', 'category' => $fiction->id]))
            ->assertOk()
            ->assertSee('Rizal Story')
            ->assertDontSee('Science Book')
            ->assertSee('category-chip', false)
            ->assertSee('1 available')
            ->assertDontSee('id="category-filter"', false);
    }

    public function test_availability_filter_matches_the_book_card_status(): void
    {
        $availableBook = $this->makeBook();
        $waitingBook = $this->makeBook();
        $waitingBook->update(['available_copies' => 0]);
        $unavailableBook = $this->makeBook();
        $unavailableBook->update(['available_copies' => 0]);
        Reservation::create([
            'user_id' => User::factory()->create(['role' => 'member'])->id,
            'book_id' => $waitingBook->id,
        ]);

        $this->get(route('books.index', ['availability' => 'available']))
            ->assertOk()
            ->assertSee($availableBook->title)
            ->assertDontSee($waitingBook->title)
            ->assertDontSee($unavailableBook->title);

        $this->get(route('books.index', ['availability' => 'waiting']))
            ->assertOk()
            ->assertSee($waitingBook->title)
            ->assertDontSee($availableBook->title)
            ->assertDontSee($unavailableBook->title);

        $this->get(route('books.index', ['availability' => 'unavailable']))
            ->assertOk()
            ->assertSee($unavailableBook->title)
            ->assertDontSee($availableBook->title)
            ->assertDontSee($waitingBook->title);
    }

    public function test_books_page_paginates_twelve_books_per_page(): void
    {
        $category = Category::create(['name' => 'Fiction']);

        foreach (range(1, 13) as $number) {
            Book::create([
                'title' => sprintf('Title %02d', $number),
                'author' => 'Test Author',
                'category_id' => $category->id,
                'copies' => 1,
                'available_copies' => 1,
            ]);
        }

        $this->get(route('books.index'))
            ->assertOk()
            ->assertSee('Showing 1–12 of 13 books')
            ->assertDontSee('Title 13');
    }

    public function test_category_and_book_seeders_are_repeatable_and_create_five_titles_per_category(): void
    {
        $this->seed(CategorySeeder::class);
        $this->seed(BookSeeder::class);
        $this->seed(BookSeeder::class);

        $this->assertSame(30, Book::count());
        $this->assertDatabaseCount('categories', 6);

        foreach (['Fiction', 'Literature', 'Technology', 'Science', 'History', 'Mathematics'] as $name) {
            $this->assertSame(5, Book::whereHas('category', fn ($query) => $query->where('name', $name))->count());
        }

        $book = Book::where('title', 'PHP and MySQL Web Development')->firstOrFail();
        $this->assertSame(1, Book::where('title', $book->title)->where('author', $book->author)->count());
        $this->assertSame(
            "https://covers.openlibrary.org/b/isbn/{$book->isbn}-M.jpg?default=false",
            $book->cover
        );
        $this->actingAs(User::factory()->create(['role' => 'member']))
            ->get(route('books.index'))
            ->assertOk()
            ->assertSee('Fiction')
            ->assertSee('Showing 1–12 of 30 books');

        $member = User::factory()->create(['role' => 'member']);
        $book->update(['copies' => 2, 'available_copies' => 1]);
        Loan::create([
            'user_id' => $member->id,
            'book_id' => $book->id,
            'borrowed_at' => now(),
            'due_at' => now()->addDays(7),
        ]);
        $this->seed(BookSeeder::class);

        $this->assertSame(1, $book->fresh()->available_copies);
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

    public function test_admins_cannot_use_member_routes_and_members_can_still_borrow(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $member = User::factory()->create(['role' => 'member']);
        $protectedBook = $this->makeBook();
        $protectedBook->update(['available_copies' => 0]);
        $loan = Loan::create([
            'user_id' => $member->id,
            'book_id' => $protectedBook->id,
            'borrowed_at' => now(),
            'due_at' => now()->addDays(7),
        ]);
        $reservation = Reservation::create([
            'user_id' => $member->id,
            'book_id' => $protectedBook->id,
        ]);

        $this->actingAs($admin)
            ->post(route('books.borrow', $protectedBook))
            ->assertForbidden()
            ->assertSee('Admins cannot borrow books');
        $this->post(route('reservations.store', $protectedBook))->assertForbidden();
        $this->post(route('loans.renew', $loan))->assertForbidden();
        $this->post(route('loans.return', $loan))->assertForbidden();
        $this->delete(route('reservations.destroy', $reservation))->assertForbidden();
        $this->put(route('favorites.store', $protectedBook))->assertForbidden();
        $this->post(route('reviews.store', $protectedBook), ['rating' => 5])->assertForbidden();

        $this->get(route('books.index'))
            ->assertOk()
            ->assertDontSee('My Library')
            ->assertDontSee('Reservations');
        $this->get(route('my-library'))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('warning', 'Admins cannot borrow books.');
        $this->get(route('reservations.index'))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('warning', 'Admins cannot borrow books.');
        $this->get(route('books.show', $protectedBook))
            ->assertOk()
            ->assertSee('+ Add copies')
            ->assertSee('Edit book')
            ->assertSee('Delete book')
            ->assertDontSee('Borrow reserved copy')
            ->assertDontSee('Add to favorites');

        $borrowableBook = $this->makeBook();
        $this->actingAs($member)->get(route('books.index'))
            ->assertOk()
            ->assertSee('My Library')
            ->assertSee('Reservations');
        $this->post(route('books.borrow', $borrowableBook))
            ->assertRedirect(route('my-library'));
        $this->assertDatabaseHas('book_loans', [
            'user_id' => $member->id,
            'book_id' => $borrowableBook->id,
        ]);
    }

    public function test_login_sends_admins_to_dashboard_and_members_to_books(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'password' => Hash::make('admin-password'),
        ]);
        $member = User::factory()->create([
            'role' => 'member',
            'password' => Hash::make('member-password'),
        ]);

        $this->post(route('login.store'), [
            'email' => $admin->email,
            'password' => 'admin-password',
        ])->assertRedirect(route('admin.dashboard'));
        $this->post(route('logout'));
        $this->post(route('login.store'), [
            'email' => $member->email,
            'password' => 'member-password',
        ])->assertRedirect(route('books.index'));
    }

    public function test_admin_dashboard_shows_borrowed_and_returned_loan_records(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $member = User::factory()->create(['role' => 'member', 'name' => 'Loan Record Member']);
        $borrowedBook = $this->makeBook();
        $returnedBook = $this->makeBook();

        Loan::create([
            'user_id' => $member->id,
            'book_id' => $borrowedBook->id,
            'borrowed_at' => now(),
            'due_at' => now()->addDays(7),
        ]);
        Loan::create([
            'user_id' => $member->id,
            'book_id' => $returnedBook->id,
            'borrowed_at' => now()->subDays(9),
            'due_at' => now()->subDays(2),
            'returned_at' => now()->subDay(),
        ]);

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Loan history')
            ->assertSee('Loan Record Member')
            ->assertSee($borrowedBook->title)
            ->assertSee($returnedBook->title)
            ->assertSee('Borrowed')
            ->assertSee('Returned');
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
        $this->actingAs($admin)->get(route('categories.index'))
            ->assertOk()
            ->assertSee('topbar-categories', false)
            ->assertSee('category-add-header-form', false)
            ->assertDontSee('category-add-panel', false);
    }

    public function test_category_names_can_be_renamed_and_are_validated(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Old name']);
        $otherCategory = Category::create(['name' => 'Taken name']);

        $this->actingAs($admin)->post(route('categories.store'), ['name' => $otherCategory->name])
            ->assertSessionHasErrors('name');
        $this->post(route('categories.store'), ['name' => str_repeat('a', 51)])
            ->assertSessionHasErrors('name');

        $this->put(route('categories.update', $category), [
            'name' => $otherCategory->name,
            'editing_category_id' => $category->id,
        ])->assertSessionHasErrorsIn('category-update-' . $category->id, 'name');

        $this->put(route('categories.update', $category), [
            'name' => str_repeat('a', 51),
            'editing_category_id' => $category->id,
        ])->assertSessionHasErrorsIn('category-update-' . $category->id, 'name');

        $this->put(route('categories.update', $category), [
            'name' => 'Updated name',
            'editing_category_id' => $category->id,
        ])->assertRedirect(route('categories.index'));

        $this->assertSame('Updated name', $category->fresh()->name);
    }

    public function test_category_with_books_requires_a_different_category_before_delete(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Old category']);
        $targetCategory = Category::create(['name' => 'New category']);
        $book = $this->makeBook();
        $book->update(['category_id' => $category->id]);

        $this->actingAs($admin)->delete(route('categories.destroy', $category), [
            'delete_category_id' => $category->id,
            'move_to_category_id' => $category->id,
        ])->assertSessionHasErrorsIn('category-delete-' . $category->id, 'move_to_category_id');

        $this->delete(route('categories.destroy', $category), [
            'delete_category_id' => $category->id,
            'move_to_category_id' => $targetCategory->id,
        ])->assertRedirect(route('categories.index'));

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
        $this->assertSame($targetCategory->id, $book->fresh()->category_id);
    }

    public function test_admin_can_add_copies_and_only_the_first_waiting_reservation_is_notified(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $borrower = User::factory()->create(['role' => 'member']);
        $firstInQueue = User::factory()->create(['role' => 'member']);
        $secondInQueue = User::factory()->create(['role' => 'member']);
        $book = $this->makeBook();
        $book->update(['available_copies' => 0]);
        Loan::create([
            'user_id' => $borrower->id,
            'book_id' => $book->id,
            'borrowed_at' => now(),
            'due_at' => now()->addDays(7),
        ]);
        $firstReservation = Reservation::create(['user_id' => $firstInQueue->id, 'book_id' => $book->id]);
        $secondReservation = Reservation::create(['user_id' => $secondInQueue->id, 'book_id' => $book->id]);

        $this->actingAs($admin)
            ->from(route('books.index'))
            ->post(route('books.copies', $book), [
                'copies_to_add' => 1,
                'copy_book_id' => $book->id,
            ])
            ->assertRedirect(route('books.index'))
            ->assertSessionHas('success', "Added 1 copy of {$book->title}. Total: 2, available: 1.");

        $this->assertSame(2, $book->fresh()->copies);
        $this->assertSame(1, $book->fresh()->available_copies);
        $this->assertNotNull($firstReservation->fresh()->notified_at);
        $this->assertNull($secondReservation->fresh()->notified_at);

        $this->get(route('books.index'))
            ->assertOk()
            ->assertSee('+ Add copies')
            ->assertSee('availability-badge waiting', false)
            ->assertSee('0 available');
        $this->get(route('books.show', $book))
            ->assertOk()
            ->assertSee('2 copies total, 0 available');

        $this->from(route('books.index'))->post(route('books.copies', $book), [
            'copies_to_add' => 51,
            'copy_book_id' => $book->id,
        ])->assertRedirect(route('books.index'))
            ->assertSessionHas('_old_input.copy_book_id', $book->id)
            ->assertSessionHasErrorsIn('addCopies', 'copies_to_add');
        $this->get(route('books.index'))
            ->assertOk()
            ->assertSee('data-open-on-load="true"', false);

        $this->assertSame(2, $book->fresh()->copies);
        $this->actingAs($secondInQueue)->post(route('books.copies', $book), ['copies_to_add' => 1])
            ->assertForbidden();
    }

    public function test_book_copy_total_sets_availability_and_cannot_drop_below_active_loans(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $member = User::factory()->create(['role' => 'member']);
        $category = Category::create(['name' => 'Copies']);
        $bookData = [
            'title' => 'Five-copy book',
            'author' => 'Test Author',
            'category_id' => $category->id,
            'copies' => 5,
        ];

        $this->actingAs($admin)->post(route('books.store'), $bookData)
            ->assertRedirect(route('books.index'));
        $createdBook = Book::where('title', 'Five-copy book')->firstOrFail();
        $this->assertSame(5, $createdBook->copies);
        $this->assertSame(5, $createdBook->available_copies);

        $book = $this->makeBook();
        Loan::create([
            'user_id' => $member->id,
            'book_id' => $book->id,
            'borrowed_at' => now(),
            'due_at' => now()->addDays(7),
        ]);
        $updateData = [
            'title' => $book->title,
            'author' => $book->author,
            'category_id' => $book->category_id,
            'copies' => 0,
        ];
        $this->put(route('books.update', $book), $updateData)->assertSessionHasErrors('copies');
        $this->assertSame(1, $book->fresh()->copies);

        $updateData['copies'] = 3;
        $this->put(route('books.update', $book), $updateData)->assertRedirect(route('books.index'));
        $this->assertSame(3, $book->fresh()->copies);
        $this->assertSame(2, $book->fresh()->available_copies);
    }

    public function test_returning_a_borrowed_copy_notifies_the_next_reservation(): void
    {
        $book = $this->makeBook();
        $borrower = User::factory()->create(['role' => 'member']);
        $waitingMember = User::factory()->create(['role' => 'member']);

        $this->actingAs($borrower)->post(route('books.borrow', $book))->assertRedirect(route('my-library'));
        $loan = Loan::firstOrFail();
        $this->assertSame(0, $book->fresh()->available_copies);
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
        $this->assertSame(1, $book->fresh()->available_copies);

        $this->actingAs($waitingMember)->post(route('books.borrow', $book))->assertRedirect(route('my-library'));
        $this->assertNotNull($reservation->fresh()->fulfilled_at);
        $this->assertSame(0, $book->fresh()->available_copies);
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
        $this->assertSame(1, $books->last()->fresh()->available_copies);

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
            'copies' => 1,
            'available_copies' => 1,
        ]);
    }
}
