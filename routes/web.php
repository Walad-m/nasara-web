<?php

use App\Http\Controllers\Cases\CaseIntakeController;
use App\Http\Controllers\Admin\AlertsController;
use App\Http\Controllers\Admin\AiStatusController;
use App\Http\Controllers\Admin\StakeholdersController;
use App\Http\Controllers\NotificationsController;
use App\Http\Controllers\Provider\QueueController;
use App\Http\Controllers\Rider\QueueController as RiderQueueController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

Route::inertia('/', 'welcome', [
    'canRegister' => Features::enabled(Features::registration()),
])->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
    Route::inertia('health/update', 'patient/health-update')->name('health.update');
    Route::get('notifications', NotificationsController::class)->name('notifications.index');
    Route::patch('notifications/mark-all-read', [NotificationsController::class, 'markAllRead'])->name('notifications.mark-all-read');

    Route::post('cases/intake', CaseIntakeController::class)
        ->middleware('minimize.data')
        ->name('cases.store');
});

Route::middleware(['auth', 'verified', 'provider.role'])->group(function () {
    Route::get('provider/queue', [QueueController::class, 'index'])->name('provider.queue');
    Route::patch('provider/assignments/{assignment}/accept', [QueueController::class, 'accept'])->name('provider.assignments.accept');
    Route::patch('provider/assignments/{assignment}/decline', [QueueController::class, 'decline'])->name('provider.assignments.decline');
});

Route::middleware(['auth', 'verified', 'rider.role'])->group(function () {
    Route::get('rider/queue', [RiderQueueController::class, 'index'])->name('rider.queue');
    Route::patch('rider/assignments/{assignment}/accept', [RiderQueueController::class, 'accept'])->name('rider.assignments.accept');
    Route::patch('rider/assignments/{assignment}/decline', [RiderQueueController::class, 'decline'])->name('rider.assignments.decline');
});

Route::middleware(['auth', 'verified', 'admin.role'])->group(function () {
    Route::get('admin/alerts', AlertsController::class)->name('admin.alerts');
    Route::get('admin/ai-status', AiStatusController::class)->name('admin.ai-status');
    Route::get('admin/stakeholders', StakeholdersController::class)->name('admin.stakeholders');
    Route::patch('admin/ai-status/breaker/{agent}/reset', [AiStatusController::class, 'resetBreaker'])->name('admin.ai-status.breaker.reset');
    Route::patch('admin/stakeholders/{user}/approve', [StakeholdersController::class, 'approve'])->name('admin.stakeholders.approve');
    Route::patch('admin/stakeholders/{user}/revoke', [StakeholdersController::class, 'revoke'])->name('admin.stakeholders.revoke');
    Route::patch('admin/alerts/stakeholders/{user}/approve', [AlertsController::class, 'approveStakeholder'])->name('admin.alerts.stakeholder.approve');
    Route::patch('admin/alerts/provider/{assignment}/reassign', [AlertsController::class, 'reassignProvider'])->name('admin.alerts.provider.reassign');
    Route::patch('admin/alerts/rider/{assignment}/reassign', [AlertsController::class, 'reassignRider'])->name('admin.alerts.rider.reassign');
});

require __DIR__.'/settings.php';
