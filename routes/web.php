<?php

use App\Http\Controllers\LibrarianDashboardController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// Route::get('/', function () {
//     return view('welcome');
// });

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('librarian.dashboard')
        : redirect()->route('login');
});

Route::get('/dashboard', function () {
    return redirect()->route('librarian.dashboard');
})->middleware(['auth'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'role:librarian'])->prefix('librarian')->name('librarian.')->group(function () {
    Route::get('dashboard', [LibrarianDashboardController::class, 'index'])->name('dashboard');
    Route::post('categories', [LibrarianDashboardController::class, 'storeCategory'])->name('categories.store');
    Route::post('books', [LibrarianDashboardController::class, 'storeBook'])->name('books.store');
    Route::put('books/{book}', [LibrarianDashboardController::class, 'updateBook'])->name('books.update');
    Route::delete('books/{book}', [LibrarianDashboardController::class, 'destroyBook'])->name('books.destroy');

    Route::patch('/orders/{order}', [LibrarianDashboardController::class, 'updateOrder'])->name('orders.update');
});



require __DIR__ . '/auth.php';
