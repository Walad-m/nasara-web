<?php

use App\Models\User;
use App\Notifications\StakeholderApprovalNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('authenticated user can view notifications inbox', function () {
    $user = User::factory()->create([
        'role' => 'provider',
        'stakeholder_approved_at' => now(),
    ]);

    $user->notify(new StakeholderApprovalNotification('approved', 'Admin User'));

    $this->withoutVite()->actingAs($user)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('notifications/index')
            ->where('unreadCount', 1)
            ->has('notifications'),
        );
});

test('user can mark all notifications read', function () {
    $user = User::factory()->create([
        'role' => 'rider',
        'stakeholder_approved_at' => now(),
    ]);

    $user->notify(new StakeholderApprovalNotification('approved', 'Admin User'));

    $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class)
        ->actingAs($user)
        ->patch(route('notifications.mark-all-read'))
        ->assertRedirect(route('notifications.index'));

    expect($user->fresh()->unreadNotifications()->count())->toBe(0);
});
