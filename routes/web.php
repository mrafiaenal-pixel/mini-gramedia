<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\BookCategoryController;
use App\Http\Controllers\SubscriptionPackageController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\SubscriptionPackageBookController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;

use App\Models\Checkout;

// kelompok yang bisa di akses oleh user yang sudah login
Route::middleware(['isLoggedIn'])->group(function () {
    Route::get('/logout', function () {
        Auth::logout();
        return redirect()
            ->route('home')->with('success', 'Berhasil logout');
    })->name('logout');
    Route::get('/profile', [UserController::class, 'profile'])->name('profile');
    Route::get('/subscription-packages/{id}/checkout', [SubscriptionPackageController::class, 'checkoutPage'])->name('subscription-packages.checkout.page');
    Route::post('/subscription-packages/{id}/checkout', [SubscriptionPackageController::class, 'checkout'])
        ->name('subscription-packages.checkout');
    Route::get('/carts', [CartController::class, 'index'])->name('carts');
    Route::post('/carts', [CartController::class, 'store'])->name('carts.store');
    Route::delete('/carts/{id}', [CartController::class, 'destroy'])->name('carts.destroy');

    Route::post('checkouts', [CheckoutController::class, 'store'])->name('checkouts.store');
    Route::get('checkouts/{id}', [CheckoutController::class, 'show'])->name('checkouts.show');
    Route::get('checkouts/{id}/finish', [CheckoutController::class, 'finish'])->name('checkouts.finish');
    Route::get('checkouts/{id}/struk', [CheckoutController::class, 'exportPdf'])->name('checkouts.pdf');

    // kelompok yang bisa di akses oleh user yang sudah login dan memiliki rorole admin
    // prefix adalah untuk menambahkan prefix pada url, misal /admin/dashboard
    Route::prefix('admin')->name('admin.')->middleware(['IsAdmin'])->group(function () {
        Route::get('/dashboard', [UserController::class, 'adminDashboard'])->name('dashboard');

        Route::get('book-categories/export', [BookCategoryController::class, 'export'])->name('book-categories.export');
        // resource adalah untuk membuat route resource, yang otomatis membuat route untuk index, create, store, show, edit, update, destroy
        Route::get('/subscription-packages/{id}/books', [SubscriptionPackageBookController::class, 'index'])->name('subscription-packages.books');
        Route::post('/subscription-packages/{id}/books', [SubscriptionPackageBookController::class, 'store'])->name('subscription-packages.books.store');

        Route::get('/books/export', [BookController::class, 'export'])->name('books.export');
        Route::get('/subscription-packages/export', [SubscriptionPackageController::class, 'export'])->name('subscription-packages.export');

        Route::resource('book-categories', BookCategoryController::class);
        Route::resource('subscription-packages', SubscriptionPackageController::class)->except(['show']);
        Route::resource('books', BookController::class)->except(['show']);
        Route::get('/categories', function () {
            // return view('admin.categories');
        })->name('categories');
    });
});



Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/search', [HomeController::class, 'search'])->name('search');
Route::get('/subscription-packages', [SubscriptionPackageController::class, 'userIndex'])->name('subscription-packages.index');
Route::get('/subscription-show/{id}', [HomeController::class, 'showSubscription'])->name('subscription.show');
Route::get('/category-show/{id}', [HomeController::class, 'showCategory'])->name('category.show');
Route::get('books/{id}', [BookController::class, 'show'])->name('books.show');
Route::post('payment/midtrans-notification', [CheckoutController::class, 'receive'])->name('receive');


Route::middleware(['isGuest'])->group(function () {

    Route::get('/register', function () {
        return view('register');
    })->name('register');

    Route::post('/register', [UserController::class, 'register'])->name('register.store')->middleware('throttle:5,1');
    // membatasi jumlah request yang bisa dilakukan oleh user dalam 1 menit, jika lebih dari 5 maka akan di blokir selama 1 menit
    Route::post('/login', [UserController::class, 'login'])->name('login.store')->middleware('throttle:5,1');
    Route::get('/login', function () {
        return view('login');
    })->name('login');
});
