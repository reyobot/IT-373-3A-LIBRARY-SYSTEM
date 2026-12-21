<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\Loan;
use App\Models\Reservation;
use App\Models\User;
use App\Notifications\ReservationNotification;
use Database\Seeders\AdminSeeder;
use Database\Seeders\BookSeeder;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class LibrarySystemTest extends TestCase
{
    use RefreshDatabase;

    public function test_welcome_page_centers_catalog_panel_and_hides_sidebar_until_browsing(): void
    {
        $this->get(route('welcome'))
            ->assertOk()
            ->assertSee('app-shell-welcome', false)
            ->assertSee('welcome-panel', false)
            ->assertSee(route('books.index'), false);

        $this->get(route('books.index'))
            ->assertOk()
            ->assertDontSee('app-shell-welcome', false)
            ->assertSee('Main navigation');
    }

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
            'member_id' => User::factory()->create(['role' => 'member'])->id,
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
            'member_id' => $member->id,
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
        $librarian = User::factory()->create(['role' => 'librarian']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($member)->get(route('books.create'))->assertForbidden();
        $this->actingAs($member)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($admin)->get(route('books.create'))->assertOk();
        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Admin dashboard');
        $this->actingAs($librarian)->get(route('books.create'))->assertOk();
        $this->get(route('librarian.dashboard'))
            ->assertOk()
            ->assertSee('Librarian dashboard')
            ->assertDontSee('Admin dashboard')
            ->assertDontSee('Manage staff')
            ->assertDontSee('Manage Accounts');
        $this->get(route('admin.admins'))->assertForbidden();
        $this->post(route('admin.admins.store'), ['email' => $member->email])->assertForbidden();
    }

    public function test_only_librarians_can_open_and_submit_the_loan_recording_flow(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $librarian = User::factory()->create(['role' => 'librarian']);
        $member = User::factory()->create(['role' => 'member']);
        $protectedBook = $this->makeBook();
        $protectedBook->update(['available_copies' => 0]);
        $loan = Loan::create([
            'member_id' => $member->id,
            'book_id' => $protectedBook->id,
            'borrowed_at' => now(),
            'due_at' => now()->addDays(7),
        ]);
        $reservation = Reservation::create([
            'member_id' => $member->id,
            'book_id' => $protectedBook->id,
        ]);

        $this->actingAs($admin)
            ->get(route('books.loan.create', $protectedBook))
            ->assertForbidden();
        $this->get(route('books.index'))
            ->assertOk()
            ->assertSee('Administrator')
            ->assertSee('href="'.route('books.create').'"', false)
            ->assertDontSee('href="'.route('books.loan.create', $protectedBook).'"', false);
        $this->get(route('categories.index'))->assertOk()->assertSee('+ Add category');
        $this->post(route('books.loan.store', $protectedBook), [
            'member_id' => $member->id,
            'loan_period' => '7',
        ])->assertForbidden();
        $this->actingAs($librarian)->get(route('books.index'))
            ->assertOk()
            ->assertSee('Librarian')
            ->assertDontSee('href="'.route('books.create').'"', false)
            ->assertDontSee('Ana Librarian')
            ->assertSee('book-actions-librarian', false)
            ->assertSee('href="'.route('books.loan.create', $protectedBook).'"', false)
            ->assertDontSee('href="'.route('books.edit', $protectedBook).'"', false)
            ->assertDontSee('action="'.route('books.copies', $protectedBook).'"', false)
            ->assertDontSee('action="'.route('books.destroy', $protectedBook).'"', false);
        $this->get(route('categories.index'))
            ->assertOk()
            ->assertDontSee('+ Add category')
            ->assertDontSee('href="'.route('books.create').'"', false);
        $this->get(route('librarian.dashboard'))->assertOk()->assertDontSee('+ Add Book');
        $this->actingAs($librarian)
            ->get(route('books.loan.create', $protectedBook))
            ->assertOk()
            ->assertSee('Record borrow')
            ->assertSee('Search by name, email, or member number');
        $this->post(route('reservations.store', $protectedBook))->assertForbidden();
        $this->post("/loans/{$loan->id}/renew")->assertNotFound();
        $this->post("/loans/{$loan->id}/return")->assertNotFound();
        $this->delete(route('reservations.destroy', $reservation))->assertForbidden();
        $this->put(route('favorites.store', $protectedBook))->assertForbidden();
        $this->post(route('reviews.store', $protectedBook), ['rating' => 5])->assertForbidden();

        $this->get(route('books.index'))
            ->assertOk()
            ->assertDontSee('My Library')
            ->assertSee('Reservations');
        $this->get(route('my-library'))
            ->assertRedirect(route('librarian.dashboard'))
            ->assertSessionHas('warning', 'Library staff cannot borrow books.');
        $this->get(route('reservations.index'))
            ->assertRedirect(route('librarian.dashboard'))
            ->assertSessionHas('warning', 'Library staff cannot borrow books.');
        $this->get(route('books.show', $protectedBook))
            ->assertOk()
            ->assertDontSee('+ Add copies')
            ->assertDontSee('Edit book')
            ->assertDontSee('Delete book')
            ->assertDontSee('Borrow reserved copy')
            ->assertDontSee('Add to favorites');

        $borrowableBook = $this->makeBook();
        $this->actingAs($member)->get(route('books.index'))
            ->assertOk()
            ->assertSee('My Library')
            ->assertDontSee('Reservations')
            ->assertSee('Reserve')
            ->assertDontSee('>Borrow</a>', false);
        $this->post(route('books.loan.store', $borrowableBook), [
            'member_id' => $member->id,
            'loan_period' => '7',
        ])->assertForbidden();
    }

    public function test_login_sends_admins_to_dashboard_and_members_to_books(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('data-password-toggle', false)
            ->assertSee('aria-label="Show password"', false);
        $registrationPage = $this->get('/register')->assertOk();
        $this->assertSame(2, substr_count($registrationPage->getContent(), 'aria-pressed="false"'));

        $admin = User::factory()->create([
            'role' => 'admin',
            'password' => Hash::make('admin-password'),
        ]);
        $member = User::factory()->create([
            'role' => 'member',
            'password' => Hash::make('member-password'),
        ]);
        $librarian = User::factory()->create([
            'role' => 'librarian',
            'password' => Hash::make('librarian-password'),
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
        $this->post(route('logout'));
        $this->post(route('login.store'), [
            'email' => $librarian->email,
            'password' => 'librarian-password',
        ])->assertRedirect(route('librarian.dashboard'));
    }

    public function test_admin_dashboard_shows_borrowed_and_returned_loan_records(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $member = User::factory()->create(['role' => 'member', 'name' => 'Loan Record Member']);
        $borrowedBook = $this->makeBook();
        $returnedBook = $this->makeBook();

        Loan::create([
            'member_id' => $member->id,
            'book_id' => $borrowedBook->id,
            'borrowed_at' => now(),
            'due_at' => now()->addDays(7),
        ]);
        Loan::create([
            'member_id' => $member->id,
            'book_id' => $returnedBook->id,
            'borrowed_at' => now()->subDays(9),
            'due_at' => now()->subDays(2),
            'returned_at' => now()->subDay(),
        ]);

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Manage staff')
            ->assertSee('Add a librarian or admin')
            ->assertSee('All borrows')
            ->assertSee('Loan Record Member')
            ->assertSee($borrowedBook->title)
            ->assertSee($returnedBook->title)
            ->assertSee('Borrowed')
            ->assertSee('Returned');
    }

    public function test_loans_are_isolated_by_admin_librarian_and_member_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $firstLibrarian = User::factory()->create(['role' => 'librarian', 'name' => 'First Librarian']);
        $secondLibrarian = User::factory()->create(['role' => 'librarian', 'name' => 'Second Librarian']);
        $firstMember = User::factory()->create(['role' => 'member', 'name' => 'First Member']);
        $secondMember = User::factory()->create(['role' => 'member', 'name' => 'Second Member']);
        $firstBook = $this->makeBook();
        $secondBook = $this->makeBook();

        $firstLoan = Loan::create([
            'member_id' => $firstMember->id,
            'book_id' => $firstBook->id,
            'borrowed_at' => now(),
            'due_at' => now()->addDays(7),
            'recorded_by' => $firstLibrarian->id,
        ]);
        Loan::create([
            'member_id' => $secondMember->id,
            'book_id' => $secondBook->id,
            'borrowed_at' => now(),
            'due_at' => now()->addDays(7),
            'recorded_by' => $secondLibrarian->id,
        ]);

        $this->actingAs($firstLibrarian)->get(route('librarian.dashboard'))
            ->assertOk()
            ->assertSee('First Member')
            ->assertDontSee('Second Member');
        $this->actingAs($secondLibrarian)->get(route('librarian.dashboard'))
            ->assertOk()
            ->assertSee('Second Member')
            ->assertDontSee('First Member');
        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('First Member')
            ->assertSee('Second Member');
        $libraryPage = $this->actingAs($firstMember)->get(route('my-library'))
            ->assertOk()
            ->assertSee($firstBook->title)
            ->assertDontSee($secondBook->title);
        $this->assertSame(7, substr_count($libraryPage->getContent(), '<th>'));
        $this->actingAs($firstMember)->get(route('admin.accounts.edit', $secondMember))->assertForbidden();

        $this->actingAs($secondLibrarian)->post(route('librarian.loans.return', $firstLoan))
            ->assertRedirect(route('librarian.dashboard'));
        $this->assertSame($secondLibrarian->id, $firstLoan->fresh()->received_by);
    }

    public function test_admin_management_prevents_self_removal_and_can_promote_a_member_by_email(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $librarian = User::factory()->create(['role' => 'librarian']);
        $member = User::factory()->create(['role' => 'member']);

        $this->actingAs($admin)->get(route('admin.admins'))
            ->assertOk()
            ->assertSee('Librarians')
            ->assertSee($librarian->name)
            ->assertDontSee($member->name)
            ->assertDontSee('My Library');
        $this->get(route('admin.accounts', ['role' => 'admin']))
            ->assertOk()
            ->assertSee($admin->name)
            ->assertDontSee('Deactivate');
        $this->get(route('admin.accounts', ['role' => 'member']))
            ->assertOk()
            ->assertSee($member->name);

        $this->actingAs($admin)->post(route('admin.admins.store'), ['email' => $member->email])
            ->assertRedirect(route('admin.admins'));
        $this->assertSame('admin', $member->fresh()->role);

        $this->delete(route('admin.admins.destroy', $admin))
            ->assertSessionHasErrors('admin');
        $this->assertSame('admin', $admin->fresh()->role);
        $this->post(route('admin.admins.store'), ['email' => $admin->email, 'role' => 'librarian'])
            ->assertSessionHasErrors('admin');
        $this->assertSame('admin', $admin->fresh()->role);

        $this->delete(route('admin.admins.destroy', $member))
            ->assertRedirect(route('admin.admins'));
        $this->assertSame('member', $member->fresh()->role);

        $dashboardMember = User::factory()->create(['role' => 'member']);
        $this->post(route('admin.admins.store', ['return_to' => 'dashboard']), [
            'email' => $dashboardMember->email,
            'role' => 'librarian',
        ])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertSame('librarian', $dashboardMember->fresh()->role);

        $this->post(route('admin.admins.store', ['return_to' => 'dashboard']), [
            'email' => $dashboardMember->email,
            'role' => 'admin',
        ])->assertRedirect(route('admin.dashboard'));
        $this->assertSame('admin', $dashboardMember->fresh()->role);

        $this->delete(route('admin.admins.destroy', ['user' => $dashboardMember, 'return_to' => 'dashboard']))
            ->assertRedirect(route('admin.dashboard'));
        $this->assertSame('member', $dashboardMember->fresh()->role);
    }

    public function test_account_tabs_search_members_and_limit_actions_by_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $librarian = User::factory()->create(['role' => 'librarian']);
        $member = User::factory()->create(['role' => 'member', 'name' => 'Searchable Member']);
        User::factory()->create(['role' => 'member', 'name' => 'Other Account']);

        $this->actingAs($admin)->get(route('admin.accounts', ['role' => 'member', 'search' => 'Searchable']))
            ->assertOk()
            ->assertSee('Searchable Member')
            ->assertSee('member-search-icon', false)
            ->assertSee('Edit')
            ->assertSee('Deactivate')
            ->assertDontSee('Other Account');

        $this->actingAs($librarian)->get(route('admin.accounts', ['role' => 'member']))
            ->assertOk()
            ->assertSee('Edit')
            ->assertSee('Deactivate')
            ->assertDontSee('href="'.route('admin.accounts').'"', false);

        $this->get(route('admin.accounts.edit', ['user' => $member, 'role' => 'member']))
            ->assertOk()
            ->assertSee('Member profile')
            ->assertSee('Account details')
            ->assertSee('Member number')
            ->assertSee('Account actions');
        $this->patch(route('admin.accounts.update', ['user' => $member, 'role' => 'member']), [
            'name' => 'Updated Member',
            'email' => $member->email,
            'phone' => '0917 000 0000',
            'course' => 'BSIT',
            'section' => '3A',
        ])->assertRedirect(route('admin.accounts', ['role' => 'member']));
        $this->assertSame('Updated Member', $member->fresh()->name);
        $this->assertSame('0917 000 0000', $member->fresh()->phone);
        $this->assertSame('BSIT', $member->fresh()->course);
        $this->assertSame('3A', $member->fresh()->section);

        $this->patch(route('admin.accounts.status', ['user' => $member, 'role' => 'member']))
            ->assertRedirect(route('admin.accounts', ['role' => 'member']));
        $this->assertFalse($member->fresh()->is_active);

        $this->actingAs($admin)->get(route('admin.accounts.edit', ['user' => $member]))
            ->assertOk()
            ->assertSee('Member profile')
            ->assertSee('Save changes')
            ->assertDontSee('Reset password');
        $this->patch(route('admin.accounts.update', $member), [
            'name' => 'Admin Updated Member',
            'email' => $member->email,
            'phone' => '0917 111 1111',
            'course' => 'BSCS',
            'section' => '4B',
        ])->assertRedirect(route('admin.accounts', ['role' => 'member']));
        $this->assertSame('Admin Updated Member', $member->fresh()->name);
        $this->assertSame('0917 111 1111', $member->fresh()->phone);
        $this->assertSame('BSCS', $member->fresh()->course);
        $this->assertSame('4B', $member->fresh()->section);
        $this->patch(route('admin.accounts.status', ['user' => $member, 'role' => 'member']))
            ->assertRedirect(route('admin.accounts', ['role' => 'member']));
        $this->assertTrue($member->fresh()->is_active);

        $this->actingAs($librarian)->get(route('admin.accounts.edit', ['user' => $librarian]))
            ->assertForbidden();
    }

    public function test_librarian_records_loan_and_receipt_with_member_and_copy_tracking(): void
    {
        $librarian = User::factory()->create(['role' => 'librarian', 'name' => 'Ana Librarian']);
        $admin = User::factory()->create(['role' => 'admin']);
        $member = User::factory()->create(['role' => 'member', 'name' => 'Rio Santos']);
        $book = $this->makeBook();
        $book->update(['year' => 2020, 'shelf_location' => 'FIC-02']);

        $this->actingAs($librarian)->get(route('books.loan.create', $book))
            ->assertOk()
            ->assertSee($book->title)
            ->assertSee($book->author)
            ->assertSee('FIC-02')
            ->assertSee('7 days')
            ->assertSee('value="Librarian" readonly', false)
            ->assertDontSee('Find a library member')
            ->assertSee('Confirm borrow');
        $this->get(route('books.loan.members', ['book' => $book, 'search' => 'LIB-'.str_pad((string) $member->id, 4, '0', STR_PAD_LEFT)]))
            ->assertOk()
            ->assertJsonPath('0.member_number', sprintf('LIB-%04d', $member->id))
            ->assertJsonPath('0.active', true);
        $this->get(route('books.loan.members', ['book' => $book, 'search' => 'R']))
            ->assertOk()
            ->assertJsonFragment(['id' => $member->id, 'name' => 'Rio Santos']);

        $response = $this->post(route('books.loan.store', $book), [
            'member_id' => $member->id,
            'loan_period' => '14',
            'notes' => 'Clean copy',
        ]);
        $loan = Loan::firstOrFail();
        $response->assertRedirect(route('loans.receipt', $loan));
        $this->assertDatabaseHas('book_loans', [
            'id' => $loan->id,
            'member_id' => $member->id,
            'book_id' => $book->id,
            'recorded_by' => $librarian->id,
            'notes' => 'Clean copy',
        ]);
        $this->assertSame(0, $book->fresh()->available_copies);
        $this->assertTrue($loan->due_at->isSameDay(today()->addDays(14)));
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $librarian->id,
            'action' => 'Borrow recorded',
            'subject_type' => Loan::class,
            'subject_id' => $loan->id,
        ]);

        $this->get(route('loans.receipt', $loan))
            ->assertOk()
            ->assertSee('Borrow recorded')
            ->assertSee('LN-'.str_pad((string) $loan->id, 6, '0', STR_PAD_LEFT))
            ->assertSee('Rio Santos')
            ->assertSee(sprintf('LIB-%04d', $member->id))
            ->assertSee($book->title)
            ->assertSee($book->author)
            ->assertSee('Clean copy')
            ->assertSee('Ana Librarian')
            ->assertSee('₱5 per day')
            ->assertSee('Print receipt');

        $this->actingAs($member)->get(route('my-library'))->assertOk()->assertSee($book->title);
        $this->get(route('my-account'))->assertOk()->assertSee('Current borrows')->assertSee($book->title);
        $this->actingAs($librarian)->get(route('librarian.dashboard'))
            ->assertOk()
            ->assertSee($book->title)
            ->assertSee('Ana Librarian');
        $this->actingAs($admin)->get(route('admin.audit-trail'))
            ->assertOk()
            ->assertSee('Ana Librarian')
            ->assertSee('Borrow recorded')
            ->assertSee("Recorded Rio Santos borrowing {$book->title}.")
            ->assertDontSee('Clean copy');
        $this->actingAs($librarian)->get(route('admin.audit-trail'))->assertForbidden();
        $this->actingAs($member)->get(route('admin.audit-trail'))->assertForbidden();
    }

    public function test_librarian_cannot_record_a_loan_for_a_member_with_unpaid_fines_until_paid(): void
    {
        $librarian = User::factory()->create(['role' => 'librarian']);
        $member = User::factory()->create(['role' => 'member']);
        $oldBook = $this->makeBook();
        $oldLoan = Loan::create([
            'member_id' => $member->id,
            'book_id' => $oldBook->id,
            'borrowed_at' => today()->subDays(10),
            'due_at' => today()->subDays(2),
            'returned_at' => today()->subDay(),
        ]);
        $book = $this->makeBook();

        $this->actingAs($librarian)->post(route('books.loan.store', $book), [
            'member_id' => $member->id,
            'loan_period' => '7',
        ])->assertSessionHasErrors('loan');
        $this->assertSame(1, $book->fresh()->available_copies);

        $oldLoan->update(['fine_paid_at' => now()]);
        $this->post(route('books.loan.store', $book), [
            'member_id' => $member->id,
            'loan_period' => '7',
        ])->assertRedirect();
        $this->assertSame(0, $book->fresh()->available_copies);
    }

    public function test_librarian_cannot_record_a_loan_when_the_book_has_no_available_copy(): void
    {
        $librarian = User::factory()->create(['role' => 'librarian']);
        $member = User::factory()->create(['role' => 'member']);
        $book = $this->makeBook();
        $book->update(['available_copies' => 0]);

        $this->actingAs($librarian)->post(route('books.loan.store', $book), [
            'member_id' => $member->id,
            'loan_period' => '7',
        ])->assertSessionHasErrors('loan');
        $this->assertDatabaseMissing('book_loans', ['book_id' => $book->id]);
        $this->assertSame(0, $book->fresh()->available_copies);
    }

    public function test_members_can_view_and_update_only_their_own_profile_details(): void
    {
        $member = User::factory()->create(['role' => 'member']);
        $otherMember = User::factory()->create(['role' => 'member']);

        $this->actingAs($member)->get(route('my-account'))
            ->assertOk()
            ->assertSee('Member profile')
            ->assertSee('value="LIB-0001" readonly', false)
            ->assertSee('readonly', false)
            ->assertDontSee('Deactivate');

        $this->patch(route('my-account.update'), [
            'name' => 'Updated Self',
            'email' => $member->email,
            'phone' => '0917 123 4567',
            'course' => 'BSIT',
            'section' => '3A',
            'member_number' => 'LIB-9999',
            'is_active' => false,
            'role' => 'admin',
        ])->assertRedirect(route('my-account'));

        $member->refresh();
        $this->assertSame('Updated Self', $member->name);
        $this->assertSame('0917 123 4567', $member->phone);
        $this->assertSame('BSIT', $member->course);
        $this->assertSame('3A', $member->section);
        $this->assertTrue($member->is_active);
        $this->assertSame('member', $member->role);
        $this->get(route('admin.accounts.edit', $otherMember))->assertForbidden();
    }

    public function test_member_profile_shows_loan_activity_records_fines_and_paginated_history(): void
    {
        $librarian = User::factory()->create(['role' => 'librarian', 'name' => 'Ana Librarian']);
        $member = User::factory()->create(['role' => 'member', 'name' => 'Profile Member']);
        $currentBook = $this->makeBook();
        $returnedBook = $this->makeBook();
        $activeLoan = Loan::create([
            'member_id' => $member->id,
            'book_id' => $currentBook->id,
            'borrowed_at' => today()->subDays(10),
            'due_at' => today()->subDays(3),
            'recorded_by' => $librarian->id,
        ]);
        $returnedLoan = Loan::create([
            'member_id' => $member->id,
            'book_id' => $returnedBook->id,
            'borrowed_at' => today()->subDays(12),
            'due_at' => today()->subDays(7),
            'returned_at' => today()->subDays(4),
            'recorded_by' => $librarian->id,
            'received_by' => $librarian->id,
        ]);
        Reservation::create(['member_id' => $member->id, 'book_id' => $this->makeBook()->id]);

        $historyBooks = [];
        foreach (range(1, 10) as $number) {
            $historyBook = $this->makeBook();
            $historyBooks[] = $historyBook;
            Loan::create([
                'member_id' => $member->id,
                'book_id' => $historyBook->id,
                'borrowed_at' => today()->subDays($number + 10),
                'due_at' => today()->subDays($number + 5),
                'returned_at' => today()->subDays($number + 4),
                'recorded_by' => $librarian->id,
                'received_by' => $librarian->id,
            ]);
        }

        $this->actingAs($librarian)->get(route('admin.accounts.edit', ['user' => $member, 'role' => 'member']))
            ->assertOk()
            ->assertSee('Profile Member')
            ->assertSee('Active borrows')
            ->assertSee($currentBook->title)
            ->assertSee('Overdue 3 days')
            ->assertSee('Ana Librarian')
            ->assertSee('Fines due')
            ->assertSee('Borrow history')
            ->assertSee('View all')
            ->assertSee('profile-loan-history-list', false)
            ->assertSee($historyBooks[8]->title)
            ->assertDontSee($historyBooks[9]->title);

        $this->get(route('admin.accounts.loans', ['user' => $member, 'role' => 'member']))
            ->assertOk()
            ->assertSee('Borrow history')
            ->assertSee('aria-label="Go to page 2"', false);

        $this->post(route('admin.accounts.loans.fine', ['user' => $member, 'loan' => $returnedLoan]))
            ->assertRedirect(route('admin.accounts.edit', ['user' => $member, 'role' => 'member']));
        $this->assertNotNull($returnedLoan->fresh()->fine_paid_at);
        $this->assertSame($librarian->id, $returnedLoan->fresh()->fine_paid_by_id);
        $this->assertSame($librarian->id, $activeLoan->fresh()->recorded_by);
    }

    public function test_librarian_can_reset_member_password_and_require_a_change_at_sign_in(): void
    {
        $librarian = User::factory()->create(['role' => 'librarian']);
        $member = User::factory()->create(['role' => 'member']);

        $response = $this->actingAs($librarian)->post(route('admin.accounts.password.reset', $member))
            ->assertRedirect(route('admin.accounts.edit', ['user' => $member, 'role' => 'member']))
            ->assertSessionHas('temporary_password');
        $temporaryPassword = $response->getSession()->get('temporary_password');

        $this->assertTrue(Hash::check($temporaryPassword, $member->fresh()->password));
        $this->assertTrue($member->fresh()->must_change_password);
        $this->post(route('logout'));
        $this->post(route('login.store'), ['email' => $member->email, 'password' => $temporaryPassword])
            ->assertRedirect(route('password.change'));
    }

    public function test_admin_can_reset_other_accounts_but_not_their_own_password(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $otherAdmin = User::factory()->create(['role' => 'admin']);
        $librarian = User::factory()->create(['role' => 'librarian']);
        $member = User::factory()->create(['role' => 'member']);

        $this->actingAs($admin)->get(route('admin.accounts', ['role' => 'admin']))
            ->assertOk()
            ->assertSee($otherAdmin->name)
            ->assertSee('Change password')
            ->assertSee('data-password-toggle', false)
            ->assertSee('aria-pressed="false"', false)
            ->assertSee('Cancel')
            ->assertSee('type="password"', false)
            ->assertSee('You');

        $this->actingAs($librarian)->post(route('admin.accounts.password.reset', [
            'user' => $otherAdmin,
            'role' => 'admin',
        ]))->assertForbidden();

        $originalMemberPassword = $member->password;
        $this->actingAs($admin)->post(route('admin.accounts.password.reset', [
            'user' => $member,
            'role' => 'member',
        ]), [
            'password' => [$member->id => 'short'],
        ])->assertSessionHasErrors('password.'.$member->id);
        $this->assertSame($originalMemberPassword, $member->fresh()->password);

        foreach ([$otherAdmin, $librarian, $member] as $account) {
            $this->actingAs($admin)->post(route('admin.accounts.password.reset', [
                'user' => $account,
                'role' => $account->role,
            ]), [
                'password' => [$account->id => 'Temporary-pass-'.$account->id],
            ])
                ->assertRedirect(route('admin.accounts', ['role' => $account->role]))
                ->assertSessionHas('success', 'Temporary password set. The account holder must change it at next sign in.')
                ->assertSessionMissing('password');

            $this->assertTrue(Hash::check('Temporary-pass-'.$account->id, $account->fresh()->password));
            $this->assertTrue($account->fresh()->must_change_password);
        }

        $adminPassword = $admin->fresh()->password;
        $this->actingAs($admin)->post(route('admin.accounts.password.reset', [
            'user' => $admin,
            'role' => 'admin',
        ]))->assertForbidden();
        $this->assertSame($adminPassword, $admin->fresh()->password);
    }

    public function test_admin_return_records_the_staff_member_who_received_the_book(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $member = User::factory()->create(['role' => 'member']);
        $book = $this->makeBook();
        $loan = Loan::create([
            'member_id' => $member->id,
            'book_id' => $book->id,
            'borrowed_at' => today()->subDays(10),
            'due_at' => today()->subDays(3),
        ]);

        $librarian = User::factory()->create(['role' => 'librarian']);
        $this->actingAs($librarian)->post(route('librarian.loans.return', $loan))
            ->assertRedirect(route('librarian.dashboard'));

        $this->assertSame($librarian->id, $loan->fresh()->received_by);
        $this->assertNotNull($loan->fresh()->returned_at);
    }

    public function test_empty_librarian_list_displays_a_designed_empty_state(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.accounts', ['role' => 'librarian']))
            ->assertOk()
            ->assertSee('account-empty-state', false)
            ->assertSee('data-password-toggle', false)
            ->assertSee('No librarian accounts yet')
            ->assertSee('Add the first librarian using the form beside this list.');
    }

    public function test_new_librarian_accounts_require_a_password_change_at_first_sign_in(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post(route('admin.accounts.librarians.store'), [
            'name' => 'New Librarian',
            'email' => 'new-librarian@example.test',
            'temporary_password' => 'temporary-pass-123',
        ])->assertRedirect(route('admin.accounts', ['role' => 'librarian']));

        $librarian = User::where('email', 'new-librarian@example.test')->firstOrFail();
        $this->assertSame('librarian', $librarian->role);
        $this->assertTrue($librarian->must_change_password);
        $this->assertTrue(Hash::check('temporary-pass-123', $librarian->password));

        $this->post(route('logout'));
        $this->post(route('login.store'), [
            'email' => $librarian->email,
            'password' => 'temporary-pass-123',
        ])->assertRedirect(route('password.change'));

        $passwordChangePage = $this->get(route('password.change'))
            ->assertOk()
            ->assertSee('Change your password')
            ->assertSee('app-shell-password-change', false);
        $this->assertSame(2, substr_count($passwordChangePage->getContent(), 'aria-pressed="false"'));
        $this->post(route('password.change.update'), [
            'new_password' => 'new-librarian-pass-123',
            'new_password_confirmation' => 'new-librarian-pass-123',
        ])->assertRedirect(route('librarian.dashboard'));
        $this->assertFalse($librarian->fresh()->must_change_password);
        $this->assertTrue(Hash::check('new-librarian-pass-123', $librarian->fresh()->password));
    }

    public function test_inactive_accounts_cannot_sign_in(): void
    {
        $user = User::factory()->create([
            'email' => 'inactive@example.test',
            'is_active' => false,
        ]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_only_library_staff_can_manage_categories(): void
    {
        $member = User::factory()->create(['role' => 'member']);
        $librarian = User::factory()->create(['role' => 'librarian']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($member)->post(route('categories.store'), ['name' => 'New Category'])
            ->assertForbidden();

        $this->actingAs($admin)->post(route('categories.store'), ['name' => 'New Category'])
            ->assertRedirect(route('categories.index'));
        $this->assertDatabaseHas('categories', ['name' => 'New Category']);
        $this->actingAs($librarian)->post(route('categories.store'), ['name' => 'Staff Category'])
            ->assertRedirect(route('categories.index'));
        $this->assertDatabaseHas('categories', ['name' => 'Staff Category']);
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
        ])->assertSessionHasErrorsIn('category-update-'.$category->id, 'name');

        $this->put(route('categories.update', $category), [
            'name' => str_repeat('a', 51),
            'editing_category_id' => $category->id,
        ])->assertSessionHasErrorsIn('category-update-'.$category->id, 'name');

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
        ])->assertSessionHasErrorsIn('category-delete-'.$category->id, 'move_to_category_id');

        $this->delete(route('categories.destroy', $category), [
            'delete_category_id' => $category->id,
            'move_to_category_id' => $targetCategory->id,
        ])->assertRedirect(route('categories.index'));

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
        $this->assertSame($targetCategory->id, $book->fresh()->category_id);
    }

    public function test_admin_adding_copies_notifies_librarians_without_auto_approving_the_queue(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $librarian = User::factory()->create(['role' => 'librarian']);
        $borrower = User::factory()->create(['role' => 'member']);
        $firstInQueue = User::factory()->create(['role' => 'member']);
        $secondInQueue = User::factory()->create(['role' => 'member']);
        $book = $this->makeBook();
        $book->update(['available_copies' => 0]);
        Loan::create([
            'member_id' => $borrower->id,
            'book_id' => $book->id,
            'borrowed_at' => now(),
            'due_at' => now()->addDays(7),
        ]);
        $firstReservation = Reservation::create(['member_id' => $firstInQueue->id, 'book_id' => $book->id]);
        $secondReservation = Reservation::create(['member_id' => $secondInQueue->id, 'book_id' => $book->id]);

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
        $this->assertSame(0, $book->fresh()->reserved_copies);
        $this->assertSame('pending', $firstReservation->fresh()->status);
        $this->assertSame('pending', $secondReservation->fresh()->status);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $librarian->id,
            'notifiable_type' => User::class,
            'type' => ReservationNotification::class,
        ]);

        $this->get(route('books.index'))
            ->assertOk()
            ->assertSee('+ Add copies')
            ->assertSee('1 available');
        $this->get(route('books.show', $book))
            ->assertOk()
            ->assertSee('2 copies total');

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
            'member_id' => $member->id,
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
        $librarian = User::factory()->create(['role' => 'librarian']);
        $book = $this->makeBook();
        $borrower = User::factory()->create(['role' => 'member']);
        $waitingMember = User::factory()->create(['role' => 'member']);

        $this->recordLoan($book, $borrower)->assertRedirect(route('loans.receipt', Loan::firstOrFail()));
        $loan = Loan::firstOrFail();
        $this->assertSame(0, $book->fresh()->available_copies);
        $this->assertSame(7, (int) $loan->borrowed_at->diffInDays($loan->due_at));
        $this->actingAs($borrower);
        $this->actingAs($borrower)->get(route('my-library'))->assertOk()->assertSee($book->title);
        $this->get(route('books.show', $book))->assertOk()->assertSee($book->title);

        $this->actingAs($waitingMember)->from(route('books.show', $book))->post(route('reservations.store', $book))
            ->assertRedirect(route('books.show', $book));
        $reservation = Reservation::firstOrFail();
        $this->assertSame('pending', $reservation->status);
        $this->actingAs($waitingMember)->get(route('reservations.index'))
            ->assertOk()
            ->assertSee('number 1 in the queue');

        $this->actingAs($librarian)->post(route('librarian.loans.return', $loan))
            ->assertRedirect(route('librarian.dashboard'));
        $this->assertSame('pending', $reservation->fresh()->status);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $librarian->id,
            'notifiable_type' => User::class,
            'type' => ReservationNotification::class,
        ]);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $waitingMember->id,
            'notifiable_type' => User::class,
            'type' => ReservationNotification::class,
        ]);
        $this->assertSame(1, $book->fresh()->available_copies);

        $this->actingAs($librarian)->post(route('librarian.reservations.approve', $reservation), [
            'pickup_until' => today()->addDays(2)->toDateString(),
        ])->assertRedirect();
        $this->assertSame('approved', $reservation->fresh()->status);
        $this->assertSame(1, $book->fresh()->reserved_copies);

        $this->recordLoan($book, $waitingMember)->assertRedirect(route('loans.receipt', Loan::latest('id')->firstOrFail()));
        $this->assertSame('fulfilled', $reservation->fresh()->status);
        $this->assertSame(Loan::latest('id')->value('id'), $reservation->fresh()->fulfilled_borrow_id);
        $this->assertSame(0, $book->fresh()->reserved_copies);
        $this->assertSame(0, $book->fresh()->available_copies);
    }

    public function test_members_can_reserve_once_per_book_and_at_most_three_active_reservations(): void
    {
        $librarian = User::factory()->create(['role' => 'librarian']);
        $member = User::factory()->create(['role' => 'member']);
        $books = collect(range(1, 4))->map(fn () => $this->makeBook());

        $this->actingAs($member)->from(route('books.index'))
            ->post(route('reservations.store', $books[0]), ['member_note' => 'I can pick it up Friday.'])
            ->assertRedirect(route('books.index'))
            ->assertSessionHas('success', 'Reservation sent. A librarian will review it.');
        $firstReservation = Reservation::firstOrFail();
        $this->assertSame('I can pick it up Friday.', $firstReservation->member_note);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $librarian->id,
            'notifiable_type' => User::class,
            'type' => ReservationNotification::class,
        ]);
        $this->actingAs($member)->get(route('books.index'))
            ->assertOk()
            ->assertSee('Reserved')
            ->assertDontSee('Cancel reservation');
        $this->get(route('books.show', $books[0]))
            ->assertOk()
            ->assertSee('Reserved')
            ->assertDontSee('Cancel reservation');
        $this->actingAs($member)->get(route('reservations.index'))
            ->assertOk()
            ->assertSee($books[0]->title)
            ->assertSee('Pending');

        $this->actingAs($member)->post(route('reservations.store', $books[0]))
            ->assertSessionHasErrors('reservation');

        foreach ($books->slice(1, 2) as $book) {
            $this->actingAs($member)->post(route('reservations.store', $book));
        }

        $this->actingAs($member)->post(route('reservations.store', $books[3]))
            ->assertSessionHasErrors('reservation');
        $this->assertSame(3, Reservation::where('member_id', $member->id)
            ->whereIn('status', ['pending', 'approved'])->count());
    }

    public function test_new_reservations_are_assigned_to_the_least_loaded_active_librarian(): void
    {
        $firstLibrarian = User::factory()->create(['role' => 'librarian', 'name' => 'Ana Reyes']);
        $secondLibrarian = User::factory()->create(['role' => 'staff', 'name' => 'Ben Cruz']);
        User::factory()->create(['role' => 'librarian', 'is_active' => false]);
        $admin = User::factory()->create(['role' => 'admin']);
        $member = User::factory()->create(['role' => 'member']);
        $books = collect(range(1, 3))->map(fn () => $this->makeBook());

        foreach ($books as $book) {
            $this->actingAs($member)->post(route('reservations.store', $book))->assertRedirect();
        }

        $reservations = Reservation::orderBy('id')->get();
        $this->assertSame(
            [$firstLibrarian->id, $secondLibrarian->id, $firstLibrarian->id],
            $reservations->pluck('assigned_librarian_id')->all(),
        );
        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Assigned librarian: Ana Reyes')
            ->assertSee('Assigned librarian: Ben Cruz');

        $reservations->first()->update(['status' => 'approved']);
        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee($books[0]->title);
    }

    public function test_reservation_requests_are_blocked_for_borrow_limit_and_unpaid_fines(): void
    {
        $memberAtLimit = User::factory()->create(['role' => 'member']);
        foreach (range(1, 5) as $number) {
            Loan::create([
                'member_id' => $memberAtLimit->id,
                'book_id' => $this->makeBook()->id,
                'borrowed_at' => today(),
                'due_at' => today()->addDays(7),
            ]);
        }

        $this->actingAs($memberAtLimit)->post(route('reservations.store', $this->makeBook()))
            ->assertSessionHasErrors('reservation');

        $memberWithFine = User::factory()->create(['role' => 'member']);
        Loan::create([
            'member_id' => $memberWithFine->id,
            'book_id' => $this->makeBook()->id,
            'borrowed_at' => today()->subDays(10),
            'due_at' => today()->subDays(5),
            'returned_at' => today()->subDays(2),
        ]);

        $this->actingAs($memberWithFine)->post(route('reservations.store', $this->makeBook()))
            ->assertSessionHasErrors('reservation');
    }

    public function test_librarian_rejection_requires_a_note_and_approval_holds_a_copy(): void
    {
        $librarian = User::factory()->create(['role' => 'librarian', 'name' => 'Ana Reyes']);
        $otherLibrarian = User::factory()->create(['role' => 'librarian', 'name' => 'Ben Cruz']);
        $member = User::factory()->create(['role' => 'member']);
        $rejectedReservation = Reservation::create([
            'member_id' => $member->id,
            'book_id' => $this->makeBook()->id,
        ]);
        $book = $this->makeBook();
        $approvedReservation = Reservation::create([
            'member_id' => $member->id,
            'book_id' => $book->id,
        ]);

        $this->actingAs($librarian)->get(route('librarian.dashboard'))
            ->assertOk()
            ->assertSee('Reservations')
            ->assertSee(route('librarian.reservations.index'), false);

        $this->actingAs($librarian)
            ->from(route('librarian.reservations.index'))
            ->post(route('librarian.reservations.reject', $rejectedReservation), ['librarian_note' => 'No'])
            ->assertRedirect(route('librarian.reservations.index'))
            ->assertSessionHasErrors('librarian_note');
        $this->assertSame('pending', $rejectedReservation->fresh()->status);

        $this->post(route('librarian.reservations.reject', $rejectedReservation), [
            'librarian_note' => 'The book is in repair.',
        ])->assertRedirect();
        $this->assertSame('rejected', $rejectedReservation->fresh()->status);
        $this->assertSame('The book is in repair.', $rejectedReservation->fresh()->librarian_note);

        $this->post(route('librarian.reservations.approve', $approvedReservation), [
            'pickup_until' => today()->addDays(2)->toDateString(),
            'librarian_note' => 'Ready at the desk.',
        ])->assertRedirect();
        $this->assertSame('approved', $approvedReservation->fresh()->status);
        $this->assertSame($librarian->id, $approvedReservation->fresh()->decided_by);
        $this->assertSame(today()->addDays(2)->toDateString(), $approvedReservation->fresh()->pickup_until->toDateString());
        $this->assertSame(1, $book->fresh()->reserved_copies);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $member->id,
            'notifiable_type' => User::class,
            'type' => ReservationNotification::class,
        ]);

        $this->actingAs($otherLibrarian)->post(route('librarian.reservations.approve', $approvedReservation), [
            'pickup_until' => today()->addDays(2)->toDateString(),
        ])->assertSessionHasErrors('reservation')
            ->assertSessionHas('errors', function ($errors): bool {
                return str_contains($errors->first('reservation'), 'Ana Reyes');
            });
    }

    public function test_librarian_cannot_approve_a_later_reservation_before_the_queue_head(): void
    {
        $librarian = User::factory()->create(['role' => 'librarian']);
        $book = $this->makeBook();
        $first = Reservation::create([
            'member_id' => User::factory()->create(['role' => 'member'])->id,
            'book_id' => $book->id,
        ]);
        $later = Reservation::create([
            'member_id' => User::factory()->create(['role' => 'member'])->id,
            'book_id' => $book->id,
        ]);

        $this->actingAs($librarian)->post(route('librarian.reservations.approve', $later), [
            'pickup_until' => today()->addDays(2)->toDateString(),
        ])->assertSessionHasErrors('reservation');
        $this->assertSame('pending', $later->fresh()->status);

        $this->post(route('librarian.reservations.approve', $first), [
            'pickup_until' => today()->addDays(2)->toDateString(),
        ])->assertRedirect();
        $this->assertSame('approved', $first->fresh()->status);
    }

    public function test_admin_can_read_all_reservations_but_members_and_librarians_cannot_open_the_report(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $librarian = User::factory()->create(['role' => 'librarian', 'name' => 'Report Librarian']);
        $member = User::factory()->create(['role' => 'member', 'name' => 'Report Member']);
        $book = $this->makeBook();
        Reservation::create([
            'member_id' => $member->id,
            'book_id' => $book->id,
            'status' => 'approved',
            'decided_by' => $librarian->id,
            'decided_at' => now(),
            'pickup_until' => today()->addDays(2),
        ]);

        $this->actingAs($admin)->get(route('admin.reports.reservations'))
            ->assertOk()
            ->assertSee($member->name)
            ->assertSee($book->title)
            ->assertSee('Report Librarian')
            ->assertDontSee('>Approve</button>', false)
            ->assertDontSee('>Reject</button>', false);
        $this->actingAs($librarian)->get(route('admin.reports.reservations'))->assertForbidden();
        $this->actingAs($member)->get(route('admin.reports.reservations'))->assertForbidden();
    }

    public function test_members_can_only_view_and_cancel_their_own_reservations(): void
    {
        $member = User::factory()->create(['role' => 'member']);
        $otherMember = User::factory()->create(['role' => 'member']);
        $ownReservation = Reservation::create([
            'member_id' => $member->id,
            'book_id' => $this->makeBook()->id,
        ]);
        $otherReservation = Reservation::create([
            'member_id' => $otherMember->id,
            'book_id' => $this->makeBook()->id,
        ]);

        $this->actingAs($member)->get(route('reservations.index'))
            ->assertOk()
            ->assertSee($ownReservation->book->title)
            ->assertDontSee($otherReservation->book->title);
        $this->delete(route('reservations.destroy', $otherReservation))->assertForbidden();
        $this->delete(route('reservations.destroy', $ownReservation))
            ->assertRedirect(route('reservations.index'));
        $this->assertSame('cancelled', $ownReservation->fresh()->status);
    }

    public function test_expiring_an_approved_reservation_releases_its_copy_and_notifies_the_queue(): void
    {
        $librarian = User::factory()->create(['role' => 'librarian']);
        $member = User::factory()->create(['role' => 'member']);
        $nextMember = User::factory()->create(['role' => 'member']);
        $book = $this->makeBook();
        $book->update(['reserved_copies' => 1]);
        $approved = Reservation::create([
            'member_id' => $member->id,
            'book_id' => $book->id,
            'status' => 'approved',
            'decided_by' => $librarian->id,
            'decided_at' => now()->subDays(3),
            'pickup_until' => today()->subDay(),
        ]);
        Reservation::create([
            'member_id' => $nextMember->id,
            'book_id' => $book->id,
        ]);

        Artisan::call('reservations:expire');

        $this->assertSame('expired', $approved->fresh()->status);
        $this->assertSame(0, $book->fresh()->reserved_copies);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $member->id,
            'notifiable_type' => User::class,
            'type' => ReservationNotification::class,
        ]);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $nextMember->id,
            'notifiable_type' => User::class,
            'type' => ReservationNotification::class,
        ]);
    }

    public function test_librarian_cannot_record_a_sixth_active_loan_and_fines_are_five_pesos_per_overdue_day(): void
    {
        $member = User::factory()->create(['role' => 'member']);
        $books = collect(range(1, 6))->map(fn () => $this->makeBook());

        foreach ($books->take(5) as $book) {
            $this->recordLoan($book, $member)->assertRedirect();
        }

        $this->actingAs(User::factory()->create(['role' => 'librarian']))
            ->post(route('books.loan.store', $books->last()), [
                'member_id' => $member->id,
                'loan_period' => '7',
            ])
            ->assertSessionHasErrors('loan');
        $this->assertSame(1, $books->last()->fresh()->available_copies);

        $loan = Loan::forMember($member)->firstOrFail();
        $loan->update(['due_at' => today()->subDays(3)]);
        $this->assertSame(15, $loan->fresh()->fine());
    }

    public function test_members_cannot_renew_or_return_borrows(): void
    {
        $book = $this->makeBook();
        $member = User::factory()->create(['role' => 'member']);
        $this->recordLoan($book, $member);
        $loan = Loan::firstOrFail();

        $this->actingAs($member)->get(route('my-library'))
            ->assertOk()
            ->assertDontSee('Renew')
            ->assertDontSee('Return');
        $this->post("/loans/{$loan->id}/renew")->assertNotFound();
        $this->post("/loans/{$loan->id}/return")->assertNotFound();
        $this->assertNull($loan->fresh()->returned_at);
        $this->assertSame(0, $loan->fresh()->renewal_count);
    }

    public function test_only_borrowers_can_review_and_members_can_favorite_books(): void
    {
        $book = $this->makeBook();
        $member = User::factory()->create(['role' => 'member']);

        $this->actingAs($member)->post(route('reviews.store', $book), [
            'rating' => 5,
            'review' => 'Excellent.',
        ])->assertForbidden();
        $this->actingAs($member)->delete(route('reviews.destroy', $book))->assertForbidden();

        $this->recordLoan($book, $member);
        $this->actingAs($member);
        $this->actingAs($member)->post(route('reviews.store', $book), [
            'rating' => 5,
            'review' => 'Excellent.',
        ])->assertRedirect(route('my-library.favorites-reviews'));
        $this->assertDatabaseHas('book_reviews', [
            'book_id' => $book->id,
            'user_id' => $member->id,
            'rating' => 5,
        ]);
        $this->get(route('books.show', $book))->assertOk()->assertSee('Excellent.');
        $this->get(route('my-library'))->assertOk()->assertSee('Favorites and reviews');
        $this->get(route('my-library.favorites-reviews'))
            ->assertOk()
            ->assertSee('Your posted reviews')
            ->assertSee('Excellent.')
            ->assertSee(route('reviews.destroy', $book), false);

        $this->delete(route('reviews.destroy', $book))
            ->assertRedirect(route('my-library.favorites-reviews'));
        $this->assertDatabaseMissing('book_reviews', [
            'book_id' => $book->id,
            'user_id' => $member->id,
        ]);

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

    private function recordLoan(Book $book, User $member): TestResponse
    {
        return $this->actingAs(User::factory()->create(['role' => 'librarian']))
            ->post(route('books.loan.store', $book), [
                'member_id' => $member->id,
                'loan_period' => '7',
            ]);
    }
}
