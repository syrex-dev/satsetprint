<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WaChatSession extends Model
{
    protected $fillable = [
        'phone',
        'customer_name',
        'state',
        'active_order_id',
        'handoff_until',
        'last_message_at',
        'context',
    ];

    protected function casts(): array
    {
        return [
            'handoff_until' => 'datetime',
            'last_message_at' => 'datetime',
            'context' => 'array',
        ];
    }

    public function activeOrder(): BelongsTo
    {
        return $this->belongsTo(PrintOrder::class, 'active_order_id');
    }

    public function scopeActiveHandoff(Builder $query): Builder
    {
        return $query->where('state', 'HUMAN_HANDOFF')
            ->whereNotNull('handoff_until')
            ->where('handoff_until', '>', now());
    }

    public function isHumanHandoffActive(): bool
    {
        return $this->state === 'HUMAN_HANDOFF'
            && $this->handoff_until !== null
            && $this->handoff_until->isFuture();
    }
}
