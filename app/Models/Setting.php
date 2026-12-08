<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = [
        'store_name',
        'store_tagline',
        'business_hours',
        'open_time',
        'close_time',
        'open_days',
        'is_force_closed',
        'closed_notice',
        'store_address',
        'store_maps_url',
        'admin_whatsapp',
        'whatsapp_bot_active',
        'whatsapp_bot_phone',
        'whatsapp_auto_reply',
        'whatsapp_status_notify',
        'qris_image_path',
        'bank_account_info',
        'payment_methods',
        'telegram_bot_token',
        'telegram_chat_id',
        'telegram_notify_active',
        'ai_enabled',
        'gemini_api_key',
        'gemini_model',
    ];

    protected function casts(): array
    {
        return [
            'whatsapp_bot_active' => 'boolean',
            'whatsapp_auto_reply' => 'boolean',
            'whatsapp_status_notify' => 'boolean',
            'open_days' => 'array',
            'is_force_closed' => 'boolean',
            'payment_methods' => 'array',
            'telegram_bot_token' => 'encrypted',
            'telegram_notify_active' => 'boolean',
            'ai_enabled' => 'boolean',
            'gemini_api_key' => 'encrypted',
        ];
    }

    public function resolvedGeminiApiKey(): string
    {
        $dbKey = trim((string) ($this->gemini_api_key ?? ''));
        if ($dbKey !== '') {
            return $dbKey;
        }

        return trim((string) config('satset.gemini.api_key', ''));
    }

    public function resolvedGeminiModel(): string
    {
        $model = trim((string) ($this->gemini_model ?: config('satset.gemini.model', 'gemini-flash-lite-latest')));
        if ($model === '' || str_starts_with($model, 'gemini-2.')) {
            return 'gemini-flash-lite-latest';
        }

        return $model;
    }

    public function hasGeminiEnabled(): bool
    {
        return (bool) $this->ai_enabled && $this->resolvedGeminiApiKey() !== '';
    }

    public static function current(): self
    {
        return static::firstOrCreate([], [
            'store_name' => 'Sat Set Print',
            'store_tagline' => 'Cetak Dokumen Cepat & Rapi via WhatsApp',
            'business_hours' => '07.00 - 21.00 WIB',
            'open_time' => '07:00',
            'close_time' => '21:00',
            'open_days' => [1, 2, 3, 4, 5, 6, 7],
            'is_force_closed' => false,
            'whatsapp_auto_reply' => true,
            'whatsapp_status_notify' => true,
        ]);
    }

    public function isStoreOpen(?CarbonInterface $moment = null): bool
    {
        if ($this->is_force_closed) {
            return false;
        }

        $wib = ($moment ? $moment->copy() : now())->timezone('Asia/Jakarta');

        $days = $this->open_days;
        if (is_array($days) && ! empty($days)) {
            $allowedDays = array_map('intval', $days);
            if (! in_array($wib->dayOfWeekIso, $allowedDays, true)) {
                return false;
            }
        }

        $open = trim((string) $this->open_time);
        $close = trim((string) $this->close_time);
        if (preg_match('/^\d{2}:\d{2}$/', $open) && preg_match('/^\d{2}:\d{2}$/', $close)) {
            [$openH, $openM] = array_map('intval', explode(':', $open));
            [$closeH, $closeM] = array_map('intval', explode(':', $close));
            $currentMin = ($wib->hour * 60) + $wib->minute;
            $openMin = ($openH * 60) + $openM;
            $closeMin = ($closeH * 60) + $closeM;

            if ($openMin < $closeMin) {
                return $currentMin >= $openMin && $currentMin < $closeMin;
            }
            if ($openMin > $closeMin) {
                return $currentMin >= $openMin || $currentMin < $closeMin;
            }
        }

        return true;
    }

    public function operationalHoursLabel(): string
    {
        $custom = trim((string) $this->business_hours);
        if ($custom !== '') {
            return $custom;
        }

        $open = trim((string) $this->open_time);
        $close = trim((string) $this->close_time);
        if ($open !== '' && $close !== '') {
            return str_replace(':', '.', $open).' - '.str_replace(':', '.', $close).' WIB';
        }

        return '07.00 - 21.00 WIB';
    }

    public function closedNoticeText(): string
    {
        $custom = trim((string) $this->closed_notice);
        if ($custom !== '') {
            return $custom;
        }

        return 'Pesanan & file Anda tetap kami terima untuk antrean dan akan segera diproses saat toko buka kembali.';
    }

    public function closedBannerForBot(?CarbonInterface $moment = null): ?string
    {
        if ($this->isStoreOpen($moment)) {
            return null;
        }

        $statusHeadline = $this->is_force_closed
            ? '⚠️ *TOKO SEDANG TUTUP SEMENTARA*'
            : '⏳ *CHAT MASUK DI LUAR JAM OPERASIONAL*';

        return "{$statusHeadline} (Buka {$this->operationalHoursLabel()})\n"
            ."_{$this->closedNoticeText()}_";
    }

    public function mapsLink(): ?string
    {
        $custom = trim((string) $this->store_maps_url);
        if ($custom !== '') {
            $scheme = strtolower((string) parse_url($custom, PHP_URL_SCHEME));
            if (in_array($scheme, ['http', 'https'], true)) {
                return $custom;
            }
        }

        $address = trim((string) $this->store_address);
        if ($address !== '') {
            return 'https://www.google.com/maps/search/?api=1&query='.urlencode($address);
        }

        return null;
    }

    /**
     * @return array<int, array{type: string, provider: string, account_number: string, account_name: string}>
     */
    public function paymentMethodsList(): array
    {
        $items = $this->payment_methods;
        if (! is_array($items)) {
            return [];
        }

        $clean = [];
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }
            $provider = trim((string) ($item['provider'] ?? ''));
            $number = trim((string) ($item['account_number'] ?? ''));
            $holder = trim((string) ($item['account_name'] ?? ''));
            $type = strtoupper(trim((string) ($item['type'] ?? 'BANK')));
            if ($provider === '' && $number === '') {
                continue;
            }
            $clean[] = [
                'type' => $type === 'EWALLET' ? 'EWALLET' : 'BANK',
                'provider' => $provider,
                'account_number' => $number,
                'account_name' => $holder,
            ];
        }

        return $clean;
    }

    public function formattedPaymentText(): string
    {
        $methods = $this->paymentMethodsList();
        $banks = array_values(array_filter($methods, fn (array $m) => $m['type'] === 'BANK'));
        $ewallets = array_values(array_filter($methods, fn (array $m) => $m['type'] === 'EWALLET'));

        $sections = [];

        if (! empty($banks)) {
            $lines = ['*Transfer Bank / m-Banking:*'];
            foreach ($banks as $b) {
                $holder = $b['account_name'] !== '' ? " (a.n. {$b['account_name']})" : '';
                $lines[] = "• {$b['provider']}: *{$b['account_number']}*{$holder}";
            }
            $sections[] = implode("\n", $lines);
        }

        if (! empty($ewallets)) {
            $lines = ['*E-Wallet:*'];
            foreach ($ewallets as $ew) {
                $holder = $ew['account_name'] !== '' ? " (a.n. {$ew['account_name']})" : '';
                $lines[] = "• {$ew['provider']}: *{$ew['account_number']}*{$holder}";
            }
            $sections[] = implode("\n", $lines);
        }

        $extraNote = trim((string) $this->bank_account_info);
        if ($extraNote !== '') {
            $sections[] = $extraNote;
        }

        return implode("\n\n", $sections);
    }
}
