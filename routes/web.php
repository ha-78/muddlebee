<?php

use App\Http\Controllers\AcceptInviteController;
use App\Http\Controllers\AvatarController;
use App\Http\Controllers\BookmarkController;
use App\Http\Controllers\ColorPaletteController;
use App\Http\Controllers\ContextController;
use App\Http\Controllers\DeviceRememberController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InviteController;
use App\Http\Controllers\ListController;
use App\Http\Controllers\ListItemController;
use App\Http\Controllers\MealRatingController;
use App\Http\Controllers\MealTagController;
use App\Http\Controllers\MealsController;
use App\Http\Controllers\NoticeController;
use App\Http\Controllers\PasswordResetLinkController;
use App\Http\Controllers\ReplyController;
use App\Http\Controllers\ResetPasswordController;
use App\Http\Controllers\ThreadController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/colors', ColorPaletteController::class)->name('colors');

Route::middleware('throttle:60,1')->group(function () {
    Route::get('/invites/{token}', [AcceptInviteController::class, 'create'])
        ->name('invites.accept')
        ->where('token', '[A-Za-z0-9]{64}');
    Route::post('/invites/{token}', [AcceptInviteController::class, 'store'])
        ->name('invites.accept.store')
        ->where('token', '[A-Za-z0-9]{64}');
    Route::get('/password-reset/{token}', [ResetPasswordController::class, 'create'])
        ->name('password-reset.show')
        ->where('token', '[A-Za-z0-9]{64}');
    Route::post('/password-reset/{token}', [ResetPasswordController::class, 'store'])
        ->name('password-reset.store')
        ->where('token', '[A-Za-z0-9]{64}');
});

Route::middleware('auth')->group(function () {
    Route::get('/home', HomeController::class)->name('home');

    Route::get('/lists', [ListController::class, 'index'])->name('lists.index');
    Route::get('/list/{list}', [ListController::class, 'show'])->name('lists.show');
    Route::get('/lists/edit', [ListController::class, 'edit'])->name('lists.edit');
    Route::post('/lists', [ListController::class, 'store'])->name('lists.store');
    Route::post('/lists/items', [ListItemController::class, 'store'])->name('lists.items.store');
    Route::patch('/lists/items/{item}', [ListItemController::class, 'update'])->name('lists.items.update');
    Route::patch('/lists/items/{item}/handle', [ListItemController::class, 'handle'])->name('lists.items.handle');
    Route::patch('/lists/items/{item}/unhandle', [ListItemController::class, 'unhandle'])->name('lists.items.unhandle');
    Route::delete('/lists/items/{item}', [ListItemController::class, 'destroy'])->name('lists.items.destroy');
    Route::patch('/lists/{list}', [ListController::class, 'update'])->name('lists.update');
    Route::patch('/lists/{list}/archive', [ListController::class, 'archive'])->name('lists.archive');
    Route::patch('/lists/{list}/unarchive', [ListController::class, 'unarchive'])->name('lists.unarchive');
    Route::delete('/lists/{list}', [ListController::class, 'destroy'])->name('lists.destroy');

    Route::get('/bookmarks', [BookmarkController::class, 'index'])->name('bookmarks.index');
    Route::post('/bookmarks', [BookmarkController::class, 'store'])->name('bookmarks.store');
    Route::delete('/bookmarks/{bookmark}', [BookmarkController::class, 'destroy'])->name('bookmarks.destroy');

    Route::get('/meals', [MealsController::class, 'index'])->name('meals.index');
    Route::get('/meals/history', [MealsController::class, 'history'])->name('meals.history');
    Route::delete('/meals/discarded', [MealsController::class, 'destroyDiscarded'])->name('meals.discarded.destroy');
    Route::get('/meals/tags', [MealTagController::class, 'index'])->name('meals.tags.index');
    Route::post('/meals/tags', [MealTagController::class, 'store'])->name('meals.tags.store');
    Route::patch('/meals/tags/{tag}', [MealTagController::class, 'update'])->name('meals.tags.update');
    Route::delete('/meals/tags/{tag}', [MealTagController::class, 'destroy'])->name('meals.tags.destroy');
    Route::post('/meals', [MealsController::class, 'store'])->name('meals.store');
    Route::patch('/meals/{meal}', [MealsController::class, 'update'])->name('meals.update');
    Route::patch('/meals/{meal}/status', [MealsController::class, 'updateStatus'])->name('meals.status');
    Route::post('/meals/planned', [MealsController::class, 'createPlannedMeal'])->name('meals.create-planned-meal');
    Route::put('/meals/{meal}/plan', [MealsController::class, 'plan'])->name('meals.plan');
    Route::delete('/meals/{meal}/plan', [MealsController::class, 'unplan'])->name('meals.unplan');
    Route::post('/meals/{meal}/again', [MealsController::class, 'again'])->name('meals.again');
    Route::put('/meals/{meal}/rating', [MealRatingController::class, 'update'])->name('meals.rating');
    Route::delete('/meals/{meal}/rating', [MealRatingController::class, 'destroy'])->name('meals.rating.destroy');

    Route::get('/notices', [NoticeController::class, 'index'])->name('notices.index');
    Route::post('/notices', [NoticeController::class, 'store'])->name('notices.store');
    Route::patch('/notices/{notice}', [NoticeController::class, 'update'])->name('notices.update');
    Route::delete('/notices/{notice}', [NoticeController::class, 'destroy'])->name('notices.destroy');

    Route::get('/threads', [ThreadController::class, 'index'])->name('threads.index');
    Route::get('/threads/version', [ThreadController::class, 'version'])->name('threads.version');
    Route::post('/threads', [ThreadController::class, 'store'])->name('threads.store');
    Route::get('/threads/{thread}', [ThreadController::class, 'show'])->name('threads.show');
    Route::patch('/threads/{thread}', [ThreadController::class, 'update'])->name('threads.update');
    Route::patch('/threads/{thread}/archive', [ThreadController::class, 'archive'])->name('threads.archive');
    Route::patch('/threads/{thread}/unarchive', [ThreadController::class, 'unarchive'])->name('threads.unarchive');
    Route::delete('/threads/{thread}', [ThreadController::class, 'destroy'])->name('threads.destroy');
    Route::post('/threads/{thread}/replies', [ReplyController::class, 'store'])->name('threads.replies.store');
    Route::delete('/threads/{thread}/replies/{reply}', [ReplyController::class, 'destroy'])
        ->name('replies.destroy')
        ->scopeBindings();

    Route::post('/device/theme', [DeviceRememberController::class, 'updateTheme'])->name('device.theme');

    Route::get('/account', [UserController::class, 'account'])->name('account');
    Route::put('/account/avatar', [AvatarController::class, 'update'])->name('account.avatar.update');
    Route::delete('/account/avatar', [AvatarController::class, 'destroy'])->name('account.avatar.destroy');
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/invites', [InviteController::class, 'store'])->name('invites.store');
    Route::delete('/invites/{invite}', [InviteController::class, 'destroy'])
        ->whereNumber('invite')
        ->name('invites.destroy');
    Route::patch('/contexts/{context}', [ContextController::class, 'update'])->name('contexts.update');
    Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
    Route::patch('/users/{user}/role', [UserController::class, 'updateRole'])->name('users.role.update');
    Route::put('/users/{user}/features', [UserController::class, 'updateFeatures'])->name('users.features.update');
    Route::post('/users/{user}/password-reset-link', [PasswordResetLinkController::class, 'store'])->name('users.password-reset.store');
    Route::delete('/users/{user}/password-reset-link', [PasswordResetLinkController::class, 'destroy'])->name('users.password-reset.destroy');
});
