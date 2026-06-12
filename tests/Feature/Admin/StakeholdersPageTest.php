<?php

use App\Models\AgentInteraction;
use App\Models\User;
use App\Notifications\StakeholderApprovalNotification;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

test('admin can view stakeholders page and default pending tab', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    User::factory()->create([
        'role' => 'provider',
        'email' => 'pending.provider@nasara.test',
        'stakeholder_approved_at' => null,
    ]);

    User::factory()->create([
        'role' => 'rider',
        'email' => 'approved.rider@nasara.test',
        'stakeholder_approved_at' => now(),
    ]);

    $this->withoutVite()->actingAs($admin)
        ->get(route('admin.stakeholders'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/stakeholders')
            ->where('filters.status', 'pending')
            ->where('totals.pending', 1)
            ->where('totals.approved', 1)
            ->has('stakeholders', 1),
        );
});

test('admin can filter stakeholders by status role and search query', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    User::factory()->create([
        'role' => 'provider',
        'name' => 'Pending Provider',
        'email' => 'pending.provider.filter@nasara.test',
        'stakeholder_approved_at' => null,
    ]);

    User::factory()->create([
        'role' => 'rider',
        'name' => 'Approved Rider',
        'email' => 'approved.rider.filter@nasara.test',
        'stakeholder_approved_at' => now(),
    ]);

    $this->withoutVite()->actingAs($admin)
        ->get(route('admin.stakeholders', [
            'status' => 'approved',
            'role' => 'rider',
            'q' => 'Approved Rider',
        ]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/stakeholders')
            ->where('filters.status', 'approved')
            ->where('filters.role', 'rider')
            ->where('filters.q', 'Approved Rider')
            ->has('stakeholders', 1)
            ->where('stakeholders.0.role', 'rider'),
        );
});

test('admin can approve pending stakeholder from stakeholders page', function () {
    Notification::fake();

    $admin = User::factory()->create(['role' => 'admin']);

    $stakeholder = User::factory()->create([
        'role' => 'provider',
        'stakeholder_approved_at' => null,
    ]);

    $this
        ->withoutMiddleware(PreventRequestForgery::class)
        ->actingAs($admin)
        ->patch(route('admin.stakeholders.approve', $stakeholder))
        ->assertRedirect(route('admin.stakeholders'));

    expect($stakeholder->fresh()->stakeholder_approved_at)->not->toBeNull();
    expect(AgentInteraction::where('action', 'admin.stakeholder.approve')->exists())->toBeTrue();

    Notification::assertSentTo(
        $stakeholder,
        StakeholderApprovalNotification::class,
        function (StakeholderApprovalNotification $notification, array $channels): bool {
            return $notification->state === 'approved'
                && in_array('mail', $channels, true)
                && in_array('database', $channels, true);
        },
    );
});

test('admin can revoke approved stakeholder from stakeholders page', function () {
    Notification::fake();

    $admin = User::factory()->create(['role' => 'admin']);

    $stakeholder = User::factory()->create([
        'role' => 'rider',
        'stakeholder_approved_at' => now(),
    ]);

    $this
        ->withoutMiddleware(PreventRequestForgery::class)
        ->actingAs($admin)
        ->patch(route('admin.stakeholders.revoke', $stakeholder))
        ->assertRedirect(route('admin.stakeholders'));

    expect($stakeholder->fresh()->stakeholder_approved_at)->toBeNull();
    expect(AgentInteraction::where('action', 'admin.stakeholder.revoke')->exists())->toBeTrue();

    Notification::assertSentTo(
        $stakeholder,
        StakeholderApprovalNotification::class,
        function (StakeholderApprovalNotification $notification, array $channels): bool {
            return $notification->state === 'revoked'
                && in_array('mail', $channels, true)
                && in_array('database', $channels, true);
        },
    );
});

test('non-admin cannot access stakeholders page or approval actions', function () {
    $provider = User::factory()->create(['role' => 'provider']);

    $stakeholder = User::factory()->create([
        'role' => 'rider',
        'stakeholder_approved_at' => null,
    ]);

    $this->actingAs($provider)
        ->get(route('admin.stakeholders'))
        ->assertForbidden();

    $this
        ->withoutMiddleware(PreventRequestForgery::class)
        ->actingAs($provider)
        ->patch(route('admin.stakeholders.approve', $stakeholder))
        ->assertForbidden();
});
