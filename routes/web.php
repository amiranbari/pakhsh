<?php

use App\Enums\AdminSection;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ImageController;
use App\Http\Controllers\Admin\ProductImportController;
use App\Http\Controllers\Admin\RecordController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\SmsController;
use App\Http\Controllers\CatalogueController;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Public pages are stateless: skipping the session middleware stops an
 * anonymous visitor from creating a session file on every request.
 */
$stateless = [
    StartSession::class,
    ShareErrorsFromSession::class,
    AddQueuedCookiesToResponse::class,
    PreventRequestForgery::class,
];

Route::get('/', [CatalogueController::class, 'home'])
    ->withoutMiddleware($stateless)
    ->middleware('throttle:public-pages')
    ->name('home');
Route::get('/index.html', static fn () => redirect()->to(route('home'), 301))
    ->withoutMiddleware($stateless)
    ->middleware('throttle:public-pages')
    ->name('home.legacy');
Route::get('/distribution.php', [CatalogueController::class, 'legacyDistribution'])
    ->withoutMiddleware($stateless)
    ->middleware('throttle:public-pages')
    ->name('distribution.legacy');
Route::get('/distribution/{distributor}', [CatalogueController::class, 'distribution'])
    ->where('distributor', '[A-Za-z0-9_-]{1,80}')
    ->withoutMiddleware($stateless)
    ->middleware('throttle:public-pages')
    ->name('distribution.show');

Route::get('/catalogue-feed.php', [CatalogueController::class, 'feed'])
    ->withoutMiddleware($stateless)
    ->middleware('throttle:public-feed')
    ->name('catalogue.feed');
Route::get('/catalogue-feed.js', [CatalogueController::class, 'feed'])
    ->withoutMiddleware($stateless)
    ->middleware('throttle:public-feed')
    ->name('catalogue.feed.script');

Route::prefix('admin')->name('admin.')->middleware('throttle:admin')->group(function (): void {
    Route::get('/', [DashboardController::class, 'index'])->name('index');
    Route::get('/index.php', static fn () => redirect()->to(route('admin.index'), 301))->name('index.legacy');

    Route::get('/login', static fn () => redirect()->to(route('admin.index')))
        ->name('login.form');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:admin-login')
        ->name('login');
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('admin')->name('logout');

    Route::post('/records/{section}', [RecordController::class, 'store'])
        ->where('section', implode('|', AdminSection::recordValues()))
        ->middleware(['admin', 'throttle:admin-write'])
        ->name('records.store');
    Route::post('/records/{section}/delete', [RecordController::class, 'destroy'])
        ->where('section', implode('|', AdminSection::recordValues()))
        ->middleware(['admin', 'throttle:admin-write'])
        ->name('records.destroy');

    Route::post('/products/{product}/toggle', [RecordController::class, 'toggleProduct'])
        ->middleware(['admin', 'throttle:admin-write'])
        ->name('products.toggle');

    Route::post('/import/products', [ProductImportController::class, 'store'])
        ->middleware(['admin', 'throttle:admin-uploads'])
        ->name('import.products');

    Route::post('/images', [ImageController::class, 'store'])
        ->middleware(['admin', 'throttle:admin-uploads'])
        ->name('images.store');
    Route::post('/images/inline', [ImageController::class, 'storeInline'])
        ->middleware(['admin', 'throttle:admin-uploads'])
        ->name('images.inline');
    Route::post('/images/delete', [ImageController::class, 'destroy'])
        ->middleware(['admin', 'throttle:admin-write'])
        ->name('images.destroy');

    Route::post('/settings', [SettingsController::class, 'update'])
        ->middleware(['admin', 'throttle:admin-write'])
        ->name('settings.update');
    Route::post('/cache', [SettingsController::class, 'clearCache'])
        ->middleware(['admin', 'throttle:admin-write'])
        ->name('cache.clear');

    Route::post('/sms', [SmsController::class, 'send'])
        ->middleware(['admin', 'throttle:admin-sms'])
        ->name('sms.send');
});
