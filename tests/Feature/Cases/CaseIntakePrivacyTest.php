<?php

use App\Models\OrderRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;

uses(RefreshDatabase::class);

test('case intake stores minimized patient attributes only', function () {
    $user = User::factory()->create();

    $response = $this
        ->withoutMiddleware(PreventRequestForgery::class)
        ->actingAs($user)
        ->postJson(route('cases.store'), [
            'symptoms' => ['fever', 'chills'],
            'minimization_scope' => 'case_intake',
            'patient_attributes' => [
                'age' => 24,
                'weight_kg' => 54,
                'allergies' => ['penicillin'],
                'current_medications' => ['ibuprofen'],
                'email' => 'sensitive@example.com',
                'full_name' => 'Sensitive Name',
            ],
        ]);

    $response
        ->assertCreated()
        ->assertJsonPath('has_blocking_alerts', false);

    $stored = OrderRequest::query()->latest('id')->firstOrFail();
    $minimized = $stored->metadata['minimized_patient_attributes'] ?? [];

    expect($minimized)->toHaveKeys(['age', 'weight_kg', 'allergies', 'current_medications']);
    expect($minimized)->not()->toHaveKey('email');
    expect($minimized)->not()->toHaveKey('full_name');
});
