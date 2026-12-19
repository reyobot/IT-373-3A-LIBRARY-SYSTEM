<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\MyLibraryController;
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

Route::get('/', function () {
    return view('welcome');
});

Route::resource('books', BookController::class)->only(['index']);
Route::get('/categories', [CategoryController::class, 'index'])
    ->name('categories.index');

Route::middleware(['auth', 'member'])->group(function () {
    Route::get('/my-library', [MyLibraryController::class, 'index'])->name('my-library');
    Route::post('/books/{book}/borrow', [LoanController::class, 'borrow'])->name('books.borrow');
    Route::post('/loans/{loan}/renew', [LoanController::class, 'renew'])->name('loans.renew');
    Route::post('/loans/{loan}/return', [LoanController::class, 'return'])->name('loans.return');
    Route::get('/reservations', [ReservationController::class, 'index'])->name('reservations.index');
    Route::post('/books/{book}/reservations', [ReservationController::class, 'store'])->name('reservations.store');
    Route::delete('/reservations/{reservation}', [ReservationController::class, 'destroy'])->name('reservations.destroy');
    Route::post('/books/{book}/reviews', [ReviewController::class, 'store'])->name('reviews.store');
    Route::put('/books/{book}/favorite', [FavoriteController::class, 'store'])->name('favorites.store');
    Route::delete('/books/{book}/favorite', [FavoriteController::class, 'destroy'])->name('favorites.destroy');
});

Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('admin.dashboard');
    Route::get('/admin/dashboard', [AdminController::class, 'dashboard'])->name('admin.dashboard.legacy');
    Route::post('/admin/loans/{loan}/return', [LoanController::class, 'adminReturn'])->name('admin.loans.return');
    Route::post('/books/{book}/copies', [BookController::class, 'addCopies'])->name('books.copies');
    Route::resource('books', BookController::class)->except(['index', 'show']);
    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');
    Route::get('/admin/admins', [AdminController::class, 'admins'])->name('admin.admins');
    Route::post('/admin/admins', [AdminController::class, 'storeAdmin'])->name('admin.admins.store');
    Route::delete('/admin/admins/{user}', [AdminController::class, 'destroyAdmin'])->name('admin.admins.destroy');
});

Route::get('/books/{book}', [BookController::class, 'show'])->name('books.show');
