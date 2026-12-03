<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\BorrowingController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\MyBorrowingController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// IDs in URLs are numbers; anything else is a 404 instead of a database error
Route::patterns([
    'id' => '[0-9]+',
    'book' => '[0-9]+',
    'borrowing' => '[0-9]+',
    'category' => '[0-9]+',
    'member' => '[0-9]+',
    'user' => '[0-9]+',
]);

Route::get('/', [HomeController::class, 'index'])->name('home');

// Uploaded book covers; public, because the landing page shows them to guests
Route::get('books/{id}/cover', [BookController::class, 'cover'])->name('books.cover');

// The link in the verification email: signed, so it can't be guessed or edited
Route::get('email/confirm/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware(['signed', 'throttle:6,1'])
    ->name('verification.confirm');

Route::middleware(['auth', 'verified'])->group(function () {

    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Librarians and admins run the library
    Route::middleware('role:admin,librarian')->group(function () {
        Route::resource('categories', CategoryController::class)->only(['index', 'store', 'update', 'destroy']);
        // Soft delete: archived books, and bringing one back
        Route::get('books/archived', [BookController::class, 'archived'])->name('books.archived');
        Route::patch('books/{id}/restore', [BookController::class, 'restore'])->name('books.restore');
        Route::resource('books', BookController::class)->except(['show']);
        Route::resource('members', MemberController::class)->except(['destroy']);

        Route::resource('borrowings', BorrowingController::class)->only(['index', 'create', 'store']);
        Route::patch('borrowings/{borrowing}/approve', [BorrowingController::class, 'approve'])->name('borrowings.approve');
        Route::patch('borrowings/{borrowing}/reject', [BorrowingController::class, 'reject'])->name('borrowings.reject');
        Route::patch('borrowings/{borrowing}/return', [BorrowingController::class, 'markReturned'])->name('borrowings.mark-returned');
    });

    // Only admins manage accounts and read the logs
    Route::middleware('role:admin')->group(function () {
        Route::resource('users', UserController::class)->except(['show', 'destroy']);
        Route::get('logs', [ActivityLogController::class, 'index'])->name('logs.index');
    });

    // Readers browse and borrow
    Route::middleware('role:borrower')->group(function () {
        Route::get('catalog', [CatalogController::class, 'index'])->name('catalog.index');
        Route::post('catalog/{book}/borrow', [CatalogController::class, 'borrow'])->name('catalog.borrow');
        Route::get('my-borrowings', [MyBorrowingController::class, 'index'])->name('my-borrowings.index');
        Route::delete('my-borrowings/{borrowing}', [MyBorrowingController::class, 'destroy'])->name('my-borrowings.destroy');
    });

});

require __DIR__.'/settings.php';
