<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

test('phase 1 domain tables exist', function () {
    expect(Schema::hasTable('patient_profiles'))->toBeTrue();
    expect(Schema::hasTable('health_folders'))->toBeTrue();
    expect(Schema::hasTable('order_requests'))->toBeTrue();
    expect(Schema::hasTable('safety_alerts'))->toBeTrue();
    expect(Schema::hasTable('agent_interactions'))->toBeTrue();
    expect(Schema::hasTable('provider_assignments'))->toBeTrue();
    expect(Schema::hasTable('delivery_assignments'))->toBeTrue();
    expect(Schema::hasColumn('users', 'role'))->toBeTrue();
});

test('agent interactions table has minimum audit columns', function () {
    expect(Schema::hasColumns('agent_interactions', [
        'interaction_id',
        'agent_name',
        'action',
        'occurred_at',
        'created_at',
    ]))->toBeTrue();
});
