<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AvatarController;
use App\Http\Controllers\DiscoveryController;
use App\Http\Controllers\GenreController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\MoodController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\ReviewModerationController;
use App\Http\Controllers\SpotlightController;
use App\Http\Controllers\WatchlistController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DiscoveryController::class, 'index'])->name('home');
Route::get('/discover', [DiscoveryController::class, 'browse'])->name('discover');
Route::get('/catalogue/{section}', [DiscoveryController::class, 'live'])
    ->whereIn('section', array_keys(config('cinema.sections')))->middleware('throttle:90,1')->name('catalogue');
Route::get('/surprise', [DiscoveryController::class, 'surprise'])->name('surprise');

foreach (array_keys(config('cinema.sections')) as $section) {
    Route::get('/'.$section, [DiscoveryController::class, 'index'])->defaults('section', $section)->name($section);
    Route::get('/'.$section.'/{id}', [DiscoveryController::class, 'show'])->defaults('section', $section)->name($section.'.show');
}

Route::middleware('guest')->group(function (): void {
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::view('/register', 'auth.register')->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register.store');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/reviews', [ReviewController::class, 'index'])->name('reviews.index');
    Route::patch('/reviews/{review}', [ReviewController::class, 'update'])->can('update', 'review')->name('reviews.update');
    Route::delete('/reviews/{review}', [ReviewController::class, 'destroy'])->can('delete', 'review')->name('reviews.destroy');
    Route::get('/reviews/{section}/{id}/return', [ReviewController::class, 'returnToTitle'])
        ->whereIn('section', array_keys(config('cinema.sections')))->name('reviews.return');
    Route::post('/reviews/{section}/{id}', [ReviewController::class, 'store'])
        ->whereIn('section', array_keys(config('cinema.sections')))->middleware('throttle:30,1')->name('reviews.store');
    Route::get('/watchlist', [WatchlistController::class, 'index'])->name('watchlist.index');
    Route::prefix('watchlist/{section}/{id}')->where(['section' => implode('|', array_keys(config('cinema.sections')))])
        ->controller(WatchlistController::class)->group(function (): void {
            Route::get('/return', 'returnToTitle')->name('watchlist.return');
            Route::put('/', 'store')->middleware('throttle:60,1')->name('watchlist.store');
            Route::delete('/', 'destroy')->name('watchlist.destroy');
        });
    Route::get('/account/session', [AuthController::class, 'session'])->name('account.session');
    Route::view('/account', 'account')->name('account');
    Route::get('/account/photo', [AvatarController::class, 'show'])->name('avatar.show');
    Route::post('/account/photo', [AvatarController::class, 'store'])->middleware('throttle:15,1')->name('avatar.store');
    Route::delete('/account/photo', [AvatarController::class, 'destroy'])->name('avatar.destroy');
    Route::view('/account/edit', 'profile')->name('profile.edit');
    Route::patch('/account', [ProfileController::class, 'update'])->middleware('throttle:10,1')->name('profile.update');
    Route::prefix('admin')->name('admin.')->middleware('can:access-admin')->group(function (): void {
        Route::get('/members', [MemberController::class, 'index'])->name('members.index');
        Route::patch('/members/{user}', [MemberController::class, 'update'])->name('members.update');
        Route::get('/spotlight', [SpotlightController::class, 'edit'])->name('spotlight.edit');
        Route::put('/spotlight', [SpotlightController::class, 'update'])->name('spotlight.update');
        Route::put('/genres', [GenreController::class, 'update'])->name('genres.update');
        Route::resource('moods', MoodController::class)->except('show');
    });
    Route::get('/admin/reviews', [ReviewModerationController::class, 'index'])->can('access-admin')->name('admin.reviews.index');
    Route::patch('/admin/reviews/{review}', [ReviewModerationController::class, 'update'])->can('access-admin')->name('admin.reviews.update');
    Route::get('/admin', AdminController::class)->can('access-admin')->name('admin');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});
