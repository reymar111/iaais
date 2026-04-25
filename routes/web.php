<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\Admin\AcademicPeriodController;
use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\AdvisoryController;
use App\Http\Controllers\DocumentCategoryController;
use App\Http\Controllers\Admin\ProgramController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\DocumentWorkflowController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

// Root — renders login card on the welcome page
Route::inertia('/', 'Welcome', [
    'canResetPassword' => Features::enabled(Features::resetPasswords()),
])->name('home');

// ── Admin routes (ACTIS/Admin only) ───────────────────────────────────────────
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');

        // User management
        Route::resource('users', UserController::class);
        Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');

        // Reference data CRUD
        Route::resource('departments', DepartmentController::class)->except(['show']);
        Route::resource('programs', ProgramController::class)->except(['show']);
        Route::resource('academic-periods', AcademicPeriodController::class)->except(['show']);
        Route::patch('/academic-periods/{academic_period}/toggle-active', [AcademicPeriodController::class, 'toggleActive'])->name('academic-periods.toggle-active');
    });

// ── Academic routes (Dean, Program Chair, Faculty) ────────────────────────────
Route::middleware(['auth', 'role:dean,program_chair,faculty'])
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/advisories', [AdvisoryController::class, 'index'])->name('advisories.index');
        Route::get('/advisories/create', [AdvisoryController::class, 'create'])->name('advisories.create');
        Route::get('/advisories/{advisory}/edit', [AdvisoryController::class, 'edit'])->name('advisories.edit');
        Route::get('/advisories/{advisory}', [AdvisoryController::class, 'show'])->name('advisories.show');
        Route::resource('documents', DocumentController::class);
        Route::post('/documents/{document}/workflow', [DocumentWorkflowController::class, 'action'])
            ->name('documents.workflow');
        Route::get('/documents/{document}/preview', [DocumentController::class, 'preview'])
            ->name('documents.preview');
        Route::get('/documents/{document}/download', [DocumentController::class, 'download'])
            ->name('documents.download');
        Route::get('/documents/{document}/versions/{version}/download', [DocumentController::class, 'downloadVersion'])
            ->name('documents.versions.download');
        Route::get('/documents/{document}/versions/{version}/preview', [DocumentController::class, 'previewVersion'])
            ->name('documents.versions.preview');
        Route::get('/documents/{document}/review', [DocumentController::class, 'review'])
            ->name('documents.review');
    });

// ── Dean-only routes ──────────────────────────────────────────────────────────
Route::middleware(['auth', 'role:dean'])
    ->group(function () {
        Route::resource('reports', ReportController::class)
            ->only(['index', 'create', 'store', 'show', 'destroy']);
        Route::get('/reports/{report}/download', [ReportController::class, 'download'])
            ->name('reports.download');
        Route::get('/activity-logs', [ActivityLogController::class, 'index'])
            ->name('activity-logs.index');
        Route::resource('document-categories', DocumentCategoryController::class)->except(['show']);
        Route::post('/advisories', [AdvisoryController::class, 'store'])->name('advisories.store');
        Route::put('/advisories/{advisory}', [AdvisoryController::class, 'update'])->name('advisories.update');
        Route::patch('/advisories/{advisory}', [AdvisoryController::class, 'update']);
        Route::delete('/advisories/{advisory}', [AdvisoryController::class, 'destroy'])->name('advisories.destroy');
    });

// ── Notification routes (all authenticated users) ─────────────────────────────
Route::middleware('auth')
    ->prefix('notifications')
    ->name('notifications.')
    ->group(function () {
        Route::get('/',              [NotificationController::class, 'index'])->name('index');
        Route::post('/read-all',     [NotificationController::class, 'markAllRead'])->name('read-all');
        Route::post('/{id}/read',    [NotificationController::class, 'markRead'])->name('read');
    });

require __DIR__.'/settings.php';
