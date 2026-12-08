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
        'admin_whatsapp',
        'whatsapp_bot_active',
        'whatsapp_bot_phone',
        'whatsapp_auto_reply',
        'whatsapp_status_notify',
        'qris_image_path',
        'bank_account_info',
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
}
