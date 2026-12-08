<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class AdminAlertService
{
    public function send(string $message): void
    {
        $setting = Setting::current();
        $token = ! empty($setting->telegram_bot_token)
            ? $setting->telegram_bot_token
            : config('satset.telegram.bot_token');

        $chatIdRaw = ! empty($setting->telegram_chat_id)
            ? $setting->telegram_chat_id
            : config('satset.telegram.chat_id');

        if (empty($token) || empty($chatIdRaw)) {
            return;
        }

        if (! empty($setting->telegram_bot_token) && ! $setting->telegram_notify_active) {
            return;
        }

        $chatIds = array_filter(array_map('trim', preg_split('/[\r\n,]+/', (string) $chatIdRaw)));

        foreach ($chatIds as $chatId) {
            try {
                Http::timeout(8)->post("https://api.telegram.org/bot{$token}/sendMessage", [
                    'chat_id' => $chatId,
                    'text' => $message,
                    'disable_web_page_preview' => true,
                ]);
            } catch (Throwable $e) {
                Log::warning('[SatSetPrint] Telegram alert failed: ' . $e->getMessage());
            }
        }
    }
}
