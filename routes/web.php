<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\CommentController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::middleware(['security.headers'])->group(function () {
    Route::get('/', [ArticleController::class, 'index'])->name('home');
    Route::get('/articles/search', [ArticleController::class, 'search'])->middleware('throttle:5,1')->name('articles.search');

    Route::get('/articles', [ArticleController::class, 'index'])->name('articles.index');
    Route::get('/articles/{article}', [ArticleController::class, 'show'])->name('articles.show');

    Route::view('/about', 'about')->name('about');
    Route::view('/contact', 'contact')->name('contact');

    Route::middleware(['auth'])->group(function () {
        Route::get('/articles/create', [ArticleController::class, 'create'])->name('articles.create');
        Route::post('/articles', [ArticleController::class, 'store'])->name('articles.store');
        Route::get('/articles/{article}/edit', [ArticleController::class, 'edit'])->name('articles.edit');
        Route::put('/articles/{article}', [ArticleController::class, 'update'])->name('articles.update');
        Route::delete('/articles/{article}', [ArticleController::class, 'destroy'])->name('articles.destroy');

        Route::get('/profile', [UserController::class, 'profile'])->name('profile');
        Route::patch('/profile', [UserController::class, 'updateProfile'])->name('profile.update');
        Route::post('/profile/avatar', [UserController::class, 'changeImg'])->name('profile.avatar');

        Route::get('/documents/{document}', [UserController::class, 'download'])
            ->where('document', '^(privacy|cookie-policy)\\.pdf$')
            ->name('documents.download');

        Route::middleware(['admin'])->prefix('dashboard')->group(function () {
            Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
            Route::get('/articles', [AdminController::class, 'articles'])->name('admin.articles');
            Route::get('/users', [AdminController::class, 'users'])->name('admin.users');
            Route::post('/users/{user}/toggle-admin', [AdminController::class, 'toggleUsersAdmin'])->name('admin.users.toggle');
            Route::post('/articles/{article}/toggle-published', [AdminController::class, 'toggleArticleStatus'])->name('admin.articles.toggle');
        });

        Route::post('/articles/{articleId}/comments', [CommentController::class, 'store'])
            ->middleware('throttle:10,1')
            ->name('comments.store');
    });
});
