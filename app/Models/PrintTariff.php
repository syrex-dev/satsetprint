<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrintTariff extends Model
{
    protected $fillable = [
        'code',
        'name',
        'category',
        'paper_size',
        'color_mode',
        'unit_label',
        'price',
        'cost_price',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'cost_price' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function profitPerUnit(): int
    {
        return (int) $this->price - (int) $this->cost_price;
    }
}
