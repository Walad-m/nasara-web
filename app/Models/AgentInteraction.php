<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AgentInteraction extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'interaction_id',
        'order_id',
        'agent_name',
        'actor_type',
        'actor_id',
        'action',
        'reason',
        'input_payload',
        'output_payload',
        'occurred_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'input_payload' => 'array',
            'output_payload' => 'array',
            'occurred_at' => 'datetime',
        ];
    }
}
