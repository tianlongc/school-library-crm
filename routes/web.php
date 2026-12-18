<?php

use App\Http\Controllers\Admin\CirculationSettingsController;
use App\Http\Controllers\Admin\CmsController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\CommunityReportController;
use App\Http\Controllers\Member\CommunityPostController;
use App\Http\Controllers\Member\MemberBookController;
use App\Http\Controllers\Member\MemberDashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Staff\BookController;
use App\Http\Controllers\Staff\CategoryController;
use App\Http\Controllers\Staff\LoanController;
use App\Http\Controllers\Staff\MemberController;
use App\Http\Controllers\Staff\ReportController;
use App\Http\Controllers\Staff\StaffDashboardController;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/dashboard', function (Request $request) {
    if ($request->user()->can('workspace.access')) {
        return redirect()->route('staff.dashboard', $request->query());
    }

    return redirect()->route('member.dashboard', $request->query());
})->middleware(['auth'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

/**
 * Member Area
 */
Route::middleware('auth')
    ->prefix('member')
    ->name('member.')
    ->group(function (): void {
        Route::get('/', MemberDashboardController::class)->name('dashboard');

        Route::controller(MemberBookController::class)
            ->prefix('books')
            ->name('books.')
            ->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::post('/{book}/borrow', 'borrow')->name('borrow');
            });

        Route::post('/loans/{loan}/return-request', [LoanController::class, 'requestReturn'])
            ->name('loans.request-return');

        Route::post('/community/posts/{post}/report', [CommunityReportController::class, 'store'])->middleware(['can:community.posts.comment', 'throttle:5,1'])->name('community.posts.report');

        Route::controller(CommunityPostController::class)
            ->prefix('community')
            ->name('community.')
            ->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::post('/feed', 'feed')->name('feed');
                Route::post('/posts', 'store')->middleware('can:community.posts.create')->name('posts.store');
                Route::post('/posts/{post}/update', 'update')->middleware('can:community.posts.update')->name('posts.update');
                Route::post('/posts/{post}/delete', 'destroy')->middleware('can:community.posts.delete')->name('posts.destroy');
                Route::post('/posts/{post}/comments/feed', 'comments')->middleware('throttle:60,1')->name('posts.comments.index');
                Route::post('/posts/{post}/comments', 'storeComment')->middleware('throttle:10,1')->name('posts.comments.store');
                Route::post('/posts/{post}/like', 'toggleLike')->middleware('throttle:60,1')->name('posts.like');
                Route::post('/posts/{post}/share', 'share')->middleware('throttle:20,1')->name('posts.share');
            });
    });

/**
 * Admin Area
 */
Route::middleware(['auth', 'can:admin.dashboard.view'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::controller(UserManagementController::class)
            ->group(function (): void {
                Route::get('/', 'index')->middleware('can:users.view')->name('dashboard');
                Route::post('/users/query', 'query')->middleware('can:users.view')->name('users.query');
                Route::post('/{user}/role', 'updateRole')->name('users.role.update');
            });

        Route::controller(CirculationSettingsController::class)
            ->middleware('can:circulation.settings.update')
            ->prefix('circulation')
            ->name('circulation.')
            ->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'update')->name('update');
                Route::get('/history', 'history')->name('history');
            });

        Route::controller(CmsController::class)
            ->prefix('cms')
            ->name('cms.')
            ->group(function (): void {
                Route::get('/', 'index')->middleware('can:cms.view')->name('index');
                Route::get('/preview', 'preview')->middleware('can:cms.view')->name('preview');
                Route::post('/content', 'updateContent')->middleware('can:cms.update')->name('content.update');
                Route::post('/media', 'storeMedia')->middleware('can:cms.update')->name('media.store');
                Route::get('/revisions', 'revisions')->middleware('can:cms.view')->name('revisions.index');
                Route::post('/revisions/{revision}/restore', 'restore')->middleware('can:cms.update')->name('revisions.restore');
                Route::post('/publish', 'publish')->middleware('can:cms.publish')->name('publish');
            });
    });

/**
 * Staff Area: Librarian + Admin
 */
Route::middleware(['auth', 'can:workspace.access'])
    ->prefix('staff')
    ->name('staff.')
    ->group(function (): void {
        Route::get('/', StaffDashboardController::class)->name('dashboard');

        Route::controller(CommunityReportController::class)
            ->middleware('can:community.posts.moderate')->group(function (): void {
                Route::get('/community/reports', 'index')->name('community.reports.index');
                Route::post('/community/reports/{report}/resolve', 'resolve')->name('community.reports.resolve');
            });

        Route::controller(BookController::class)
            ->prefix('books')
            ->name('books.')
            ->group(function () {
                Route::get('/', 'index')->middleware('can:books.view')->name('index');
                Route::post('/query', 'query')->middleware('can:books.view')->name('query');
                Route::get('/create', 'create')->middleware('can:books.create')->name('create');
                Route::post('/', 'store')->middleware('can:books.create')->name('store');
                Route::get('/{book}/edit', 'edit')->middleware('can:books.update')->name('edit');
                Route::post('/{book}', 'update')->middleware('can:books.update')->name('update');
                Route::delete('/{book}', 'destroy')->middleware('can:books.delete')->name('destroy');
                Route::get('/{book}', 'show')->middleware('can:books.view')->name('show');
            });

        Route::controller(CategoryController::class)
            ->prefix('categories')
            ->name('categories.')
            ->group(function () {
                Route::get('/', 'index')->middleware('can:categories.view')->name('index');
                Route::post('/query', 'query')->middleware('can:categories.view')->name('query');
                Route::get('/create', 'create')->middleware('can:categories.create')->name('create');
                Route::post('/', 'store')->middleware('can:categories.create')->name('store');
                Route::get('/{category}/edit', 'edit')->middleware('can:categories.update')->name('edit');
                Route::post('/{category}', 'update')->middleware('can:categories.update')->name('update');
                Route::delete('/{category}', 'destroy')->middleware('can:categories.delete')->name('destroy');
            });

        Route::controller(MemberController::class)
            ->prefix('members')
            ->name('members.')
            ->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::post('/query', 'query')->name('query');
                Route::post('/{member}/suspend', 'suspend')->name('suspend');
                Route::post('/{member}/reactivate', 'reactivate')->name('reactivate');
                Route::post('/{member}/deactivate', 'deactivate')->name('deactivate');
            });

        Route::controller(LoanController::class)
            ->prefix('loans')
            ->name('loans.')
            ->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::get('/attention/{status}', 'attention')->name('attention');
                Route::post('/query', 'query')->name('query');
                Route::post('/preview', 'preview')->name('preview');
                Route::get('/create', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::post('/{loan}/renew', 'renew')->name('renew');
                Route::post('/{loan}/return', 'returnLoan')->name('return');
            });

        Route::controller(ReportController::class)
            ->prefix('reports')
            ->name('reports.')
            ->group(function (): void {
                Route::get('/overdue', 'overdue')
                    ->middleware('can:reports.view')
                    ->name('overdue');

                Route::post('/overdue/query', 'overdueQuery')
                    ->middleware('can:reports.view')
                    ->name('overdue.query');

                Route::get('/overdue/export', 'overdueExport')
                    ->middleware('can:reports.export')
                    ->name('overdue.export');

                Route::post('/overdue/{loan}/reminder', 'queueOverdueReminder')
                    ->middleware('can:loans.send-reminders')
                    ->name('overdue.reminder');
            });
    });
