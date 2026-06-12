<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

test('agent interactions record minimum required audit fields', function () {
    DB::table('agent_interactions')->insert([
        'interaction_id' => (string) Str::uuid(),
        'agent_name' => 'orchestrator',
        'action' => 'intake.routed',
        'occurred_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $record = DB::table('agent_interactions')->first();

    expect($record)->not()->toBeNull();
    expect($record->interaction_id)->not()->toBeEmpty();
    expect($record->agent_name)->toBe('orchestrator');
    expect($record->action)->toBe('intake.routed');
    expect($record->occurred_at)->not()->toBeNull();
});
