<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CommentController;
use App\Http\Controllers\Api\V1\FeedController;
use App\Http\Controllers\Api\V1\PublicationController;
use App\Http\Controllers\Api\V1\LocationController;
use App\Http\Controllers\Api\V1\UserModerationController;
use App\Http\Controllers\Api\V1\UserReportController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\AfishaController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::middleware('throttle:api')->group(function () {
        Route::get('feed', FeedController::class)->name('feed');
        Route::get('afisha', AfishaController::class)->name('afisha');
        Route::get('locations', [LocationController::class, 'index'])->name('locations');
        Route::get('locations/search', [LocationController::class, 'search'])->name('locations.search');
        Route::get('publications/{publication}', [PublicationController::class, 'show'])->name('publications.show');
        Route::get('publications/{publication}/comments', [CommentController::class, 'index'])->name('publications.comments.index');
        Route::post('auth/register', [AuthController::class, 'register'])->name('auth.register');
        Route::post('auth/login', [AuthController::class, 'login'])->name('auth.login');
    });

    Route::middleware(['auth:sanctum', 'not_blocked'])->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('profile', [ProfileController::class, 'show'])->name('profile.show');
        Route::get('profile/cities/ranked', [ProfileController::class, 'rankedCities'])->name('profile.cities.ranked');
        Route::post('profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::get('my/publications/unpublished', [PublicationController::class, 'unpublished'])->name('publications.unpublished');
        Route::post('publications', [PublicationController::class, 'store'])->middleware('throttle:10,1')->name('publications.store');
        Route::patch('publications/{publication}', [PublicationController::class, 'update'])->name('publications.update');
        Route::delete('publications/{publication}', [PublicationController::class, 'destroy'])->name('publications.destroy');
        Route::post('publications/{publication}/like', [PublicationController::class, 'toggleLike'])->name('publications.likes.toggle');
        Route::post('publications/{publication}/publish', [PublicationController::class, 'publish'])->name('publications.publish');
        Route::post('publications/{publication}/schedule', [PublicationController::class, 'schedule'])->name('publications.schedule');
        Route::post('publications/{publication}/comments', [CommentController::class, 'store'])->middleware('throttle:10,1')->name('publications.comments.store');
        Route::post('publications/{publication}/comments/{comment}/replies', [CommentController::class, 'reply'])->scopeBindings()->middleware('throttle:10,1')->name('publications.comments.replies.store');
        Route::patch('publications/{publication}/comments/{comment}', [CommentController::class, 'update'])->scopeBindings()->name('publications.comments.update');
        Route::post('publications/{publication}/comments/{comment}/like', [CommentController::class, 'toggleLike'])->scopeBindings()->name('publications.comments.likes.toggle');
        Route::delete('publications/{publication}/comments/{comment}', [CommentController::class, 'destroy'])->scopeBindings()->name('publications.comments.destroy');
        Route::post('users/{user}/reports', [UserReportController::class, 'store'])->middleware('throttle:5,60')->name('users.reports.store');

        Route::middleware('admin')->prefix('moderation')->name('moderation.')->group(function () {
            Route::get('user-reports', [UserModerationController::class, 'index'])->name('user-reports.index');
            Route::patch('user-reports/{report}', [UserModerationController::class, 'update'])->name('user-reports.update');
        });
    });

    Route::fallback(fn () => response()->json(['message' => 'API endpoint not found.'], 404))->name('fallback');
});
