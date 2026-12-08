<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrintFile extends Model
{
    protected $fillable = [
        'print_order_id',
        'original_name',
        'stored_path',
        'mime_type',
        'extension',
        'file_size',
        'page_count',
        'is_page_count_estimated',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'page_count' => 'integer',
            'is_page_count_estimated' => 'boolean',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(PrintOrder::class, 'print_order_id');
    }
}
