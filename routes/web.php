<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\LibrarianReservationController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\MyLibraryController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

Route::get('/register', [AuthController::class, 'showRegister'])
    ->name('register');
Route::post('/register', [AuthController::class, 'register'])
    ->name('register.store');
Route::get('/login', [AuthController::class, 'showLogin'])
    ->name('login');
Route::post('/login', [AuthController::class, 'login'])
    ->name('login.store');
Route::post('/logout', [AuthController::class, 'logout'])
    ->name('logout');

Route::middleware(['auth', 'account'])->group(function () {
    Route::get('/password/change', [AuthController::class, 'showChangePassword'])->name('password.change');
    Route::post('/password/change', [AuthController::class, 'changePassword'])->name('password.change.update');
    Route::get('/notifications/{notification}', [NotificationController::class, 'open'])->name('notifications.open');
    Route::get('/books/{book}/loan', [LoanController::class, 'create'])->name('books.loan.create');
    Route::get('/books/{book}/loan/members', [LoanController::class, 'searchMembers'])->name('books.loan.members');
    Route::post('/books/{book}/loan', [LoanController::class, 'store'])->name('books.loan.store');
    Route::get('/loans/{loan}/receipt', [LoanController::class, 'receipt'])->name('loans.receipt');
});

Route::get('/', function () {
    return view('welcome');
})->name('welcome');

Route::resource('books', BookController::class)->only(['index']);
Route::get('/categories', [CategoryController::class, 'index'])
    ->name('categories.index');

Route::middleware(['auth', 'account', 'member'])->group(function () {
    Route::get('/my-library', [MyLibraryController::class, 'index'])->name('my-library');
    Route::get('/my-library/favorites-reviews', [MyLibraryController::class, 'favoritesAndReviews'])->name('my-library.favorites-reviews');
    Route::get('/my-account', [AdminController::class, 'myProfile'])->name('my-account');
    Route::patch('/my-account', [AdminController::class, 'updateMyProfile'])->name('my-account.update');
    Route::get('/my-account/loans', [AdminController::class, 'myLoanHistory'])->name('my-account.loans');
    Route::get('/my-library/reservations', [ReservationController::class, 'index'])->name('reservations.index');
    Route::get('/reservations', fn () => redirect()->route('reservations.index'));
    Route::post('/books/{book}/reservations', [ReservationController::class, 'store'])->name('reservations.store');
    Route::delete('/reservations/{reservation}', [ReservationController::class, 'destroy'])->name('reservations.destroy');
    Route::post('/books/{book}/reviews', [ReviewController::class, 'store'])->name('reviews.store');
    Route::delete('/books/{book}/reviews', [ReviewController::class, 'destroy'])->name('reviews.destroy');
    Route::put('/books/{book}/favorite', [FavoriteController::class, 'store'])->name('favorites.store');
    Route::delete('/books/{book}/favorite', [FavoriteController::class, 'destroy'])->name('favorites.destroy');
});

Route::middleware(['auth', 'account', 'staff'])->group(function () {
    Route::get('/dashboard', [AdminController::class, 'librarianDashboard'])->name('librarian.dashboard');
    Route::get('/librarian/reservations', [LibrarianReservationController::class, 'index'])->name('librarian.reservations.index');
    Route::post('/librarian/reservations/{reservation}/approve', [LibrarianReservationController::class, 'approve'])->name('librarian.reservations.approve');
    Route::post('/librarian/reservations/{reservation}/reject', [LibrarianReservationController::class, 'reject'])->name('librarian.reservations.reject');
    Route::get('/admin/accounts', [AdminController::class, 'accounts'])->name('admin.accounts');
    Route::get('/admin/accounts/{user}/edit', [AdminController::class, 'editAccount'])->name('admin.accounts.edit');
    Route::patch('/admin/accounts/{user}', [AdminController::class, 'updateAccount'])->name('admin.accounts.update');
    Route::patch('/admin/accounts/{user}/status', [AdminController::class, 'toggleAccountStatus'])->name('admin.accounts.status');
    Route::post('/admin/accounts/{user}/reset-password', [AdminController::class, 'resetMemberPassword'])->name('admin.accounts.password.reset');
    Route::get('/admin/accounts/{user}/loans', [AdminController::class, 'accountLoanHistory'])->name('admin.accounts.loans');
    Route::post('/admin/accounts/{user}/loans/{loan}/fine', [AdminController::class, 'markLoanFinePaid'])->name('admin.accounts.loans.fine');
    Route::post('/librarian/loans/{loan}/return', [LoanController::class, 'staffReturn'])->name('librarian.loans.return');
    Route::post('/books/{book}/copies', [BookController::class, 'addCopies'])->name('books.copies');
    Route::resource('books', BookController::class)->except(['index', 'show']);
    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');
});

Route::middleware(['auth', 'account', 'admin'])->group(function () {
    Route::get('/admin/dashboard', [AdminController::class, 'dashboard'])->name('admin.dashboard');
    Route::get('/admin/reports/reservations', [AdminController::class, 'reservationsReport'])->name('admin.reports.reservations');
    Route::get('/admin/audit-trail', [AdminController::class, 'auditTrail'])->name('admin.audit-trail');
    Route::get('/admin/loans/export', [AdminController::class, 'exportLoans'])->name('admin.loans.export');
    Route::get('/admin/librarians/{librarian}/loans', [AdminController::class, 'librarianLoans'])->name('admin.librarians.loans');
    Route::get('/admin/admins', [AdminController::class, 'accounts'])->name('admin.admins');
    Route::post('/admin/accounts/librarians', [AdminController::class, 'createLibrarian'])->name('admin.accounts.librarians.store');
    Route::post('/admin/admins', [AdminController::class, 'storeAdmin'])->name('admin.admins.store');
    Route::delete('/admin/admins/{user}', [AdminController::class, 'destroyAdmin'])->name('admin.admins.destroy');
});

Route::get('/books/{book}', [BookController::class, 'show'])->name('books.show');
