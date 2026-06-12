<?php

use App\Models\OrderRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use function Pest\Laravel\actingAs;
use function Pest\Laravel\withoutVite;

uses(RefreshDatabase::class);

test('patients can view the health update page', function () {
    $user = User::factory()->create([
        'role' => 'patient',
        'stakeholder_approved_at' => now(),
    ]);

    withoutVite()->actingAs($user)
        ->get(route('health.update'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('patient/health-update')
            ->where('auth.user.role', 'patient'),
        );
});

test('patients can submit a health update', function () {
    $user = User::factory()->create([
        'role' => 'patient',
        'stakeholder_approved_at' => now(),
    ]);

    actingAs($user)
        ->postJson(route('cases.store'), [
            'symptoms' => ['fever', 'cough'],
            'patient_attributes' => [
                'allergies' => 'none',
                'medications' => 'ibuprofen',
                'notes' => 'Started yesterday.',
            ],
            'metadata' => [
                'source' => 'patient-dashboard',
            ],
        ])
        ->assertCreated()
        ->assertJsonStructure([
            'order_id',
            'triage_level',
            'triage_summary',
            'has_blocking_alerts',
            'alerts',
            'next_action',
        ]);

    expect(OrderRequest::query()->where('created_by', $user->id)->count())->toBe(1);
    expect(OrderRequest::query()->firstWhere('created_by', $user->id)?->status)->toBe('accepted');
});