<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = [
        'store_name',
        'store_tagline',
        'business_hours',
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
    ];

    protected function casts(): array
    {
        return [
            'whatsapp_bot_active' => 'boolean',
            'whatsapp_auto_reply' => 'boolean',
            'whatsapp_status_notify' => 'boolean',
            'payment_methods' => 'array',
            'telegram_bot_token' => 'encrypted',
            'telegram_notify_active' => 'boolean',
        ];
    }

    public static function current(): self
    {
        return static::firstOrCreate([], [
            'store_name' => 'Sat Set Print',
            'store_tagline' => 'Cetak Dokumen Cepat & Rapi via WhatsApp',
            'business_hours' => '07.00 - 21.00 WIB',
            'whatsapp_auto_reply' => true,
            'whatsapp_status_notify' => true,
        ]);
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
