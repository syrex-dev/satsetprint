<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PrintOrder extends Model
{
    protected $fillable = [
        'order_code',
        'customer_name',
        'customer_phone',
        'paper_size',
        'color_mode',
        'copies',
        'binding_type',
        'pickup_method',
        'delivery_campus',
        'delivery_fee',
        'delivery_address',
        'total_pages',
        'estimated_price',
        'cost_total',
        'final_cost',
        'final_price',
        'payment_status',
        'payment_proof_path',
        'status',
        'notes',
        'admin_note',
        'confirmed_at',
        'printed_at',
        'ready_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'copies' => 'integer',
            'total_pages' => 'integer',
            'delivery_fee' => 'integer',
            'estimated_price' => 'integer',
            'cost_total' => 'integer',
            'final_cost' => 'integer',
            'final_price' => 'integer',
            'status' => OrderStatus::class,
            'payment_status' => PaymentStatus::class,
            'confirmed_at' => 'datetime',
            'printed_at' => 'datetime',
            'ready_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function files(): HasMany
    {
        return $this->hasMany(PrintFile::class);
    }

    public function chatLogs(): HasMany
    {
        return $this->hasMany(ChatLog::class);
    }

    public function effectivePrice(): int
    {
        return (int) ($this->final_price ?? $this->estimated_price ?? 0);
    }

    public function effectiveCost(): int
    {
        return (int) ($this->final_cost ?? $this->cost_total ?? 0);
    }

    public function profit(): int
    {
        return $this->effectivePrice() - $this->effectiveCost();
    }

    public function profitMarginPercent(): float
    {
        $revenue = $this->effectivePrice();
        if ($revenue <= 0) {
            return 0.0;
        }

        return round(($this->profit() / $revenue) * 100, 1);
    }

    public function colorLabel(): string
    {
        $fallback = $this->color_mode === 'COLOR' ? 'Warna' : ($this->color_mode === 'BW' ? 'Hitam Putih' : $this->color_mode);

        return PrintOption::labelFor(PrintOption::GROUP_COLOR, $this->color_mode, $fallback);
    }

    public function bindingLabel(): string
    {
        $fallback = match ($this->binding_type) {
            'LAKBAN' => 'Jilid Lakban',
            'SPIRAL' => 'Jilid Spiral',
            'LAMINATING' => 'Laminating',
            'NONE', '', null => 'Tanpa Jilid',
            default => $this->binding_type,
        };

        return PrintOption::labelFor(PrintOption::GROUP_BINDING, $this->binding_type ?: 'NONE', $fallback);
    }

    /**
     * @return array<string, string>
     */
    public static function campusOptions(): array
    {
        $dynamic = PrintOption::activeFor(PrintOption::GROUP_DELIVERY)
            ->pluck('label', 'code')
            ->all();

        if (empty($dynamic)) {
            $dynamic = [
                'POLTEKMI' => 'Politeknik Mardira Indonesia (Majalengka)',
                'POLMAN' => 'Politeknik Manufaktur Bandung (Majalengka)',
            ];
        }

        $dynamic['OTHER'] = 'Alamat Lain / Ojol';

        return $dynamic;
    }

    public function campusLabel(): string
    {
        if ($this->pickup_method !== 'DELIVERY') {
            return 'Ambil di Toko';
        }

        if ($this->delivery_campus === 'OTHER') {
            return 'Alamat Lain / Ojol';
        }

        $fallback = match ($this->delivery_campus) {
            'POLTEKMI' => 'Politeknik Mardira Indonesia (Majalengka)',
            'POLMAN' => 'Politeknik Manufaktur Bandung (Majalengka)',
            default => $this->delivery_campus ?: 'Antar / Pengiriman',
        };

        return PrintOption::labelFor(PrintOption::GROUP_DELIVERY, $this->delivery_campus, $fallback);
    }

    public function campusShortLabel(): string
    {
        if ($this->pickup_method !== 'DELIVERY') {
            return 'Ambil di Toko';
        }

        if ($this->delivery_campus === 'OTHER') {
            return 'Antar Lainnya';
        }

        return match ($this->delivery_campus) {
            'POLTEKMI' => 'Poltekmi Majalengka',
            'POLMAN' => 'Polman Majalengka',
            default => PrintOption::labelFor(PrintOption::GROUP_DELIVERY, $this->delivery_campus, $this->delivery_campus ?: 'Antar'),
        };
    }

    public static function generateOrderCode(): string
    {
        $prefix = 'SSP-'.now()->format('ymd').'-';
        $countToday = static::whereDate('created_at', today())->count() + 1;
        do {
            $code = $prefix.str_pad((string) $countToday, 3, '0', STR_PAD_LEFT);
            $countToday++;
        } while (static::where('order_code', $code)->exists());

        return $code;
    }
}
