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

        $this->dispatchToTelegram($token, (string) $chatIdRaw, $message);
    }

    /**
     * Send a test alert and return detailed status for the admin UI.
     *
     * @return array{ok: bool, message: string}
     */
    public function sendTest(?string $overrideToken = null, ?string $overrideChatId = null): array
    {
        $setting = Setting::current();
        $rawToken = trim((string) $overrideToken);
        $token = ($rawToken !== '' && ! str_contains($rawToken, '•'))
            ? $rawToken
            : (! empty($setting->telegram_bot_token) ? $setting->telegram_bot_token : config('satset.telegram.bot_token'));

        $rawChatId = trim((string) $overrideChatId);
        $chatIdRaw = $rawChatId !== ''
            ? $rawChatId
            : (! empty($setting->telegram_chat_id) ? $setting->telegram_chat_id : config('satset.telegram.chat_id'));

        if (empty($token) || empty($chatIdRaw)) {
            return [
                'ok' => false,
                'message' => 'Token Bot Telegram dan Chat ID wajib diisi terlebih dahulu.',
            ];
        }

        $storeName = $setting->store_name ?: 'Sat Set Print';
        $text = "[TEST TELEGRAM {$storeName}]\n"
            ."Notifikasi alert admin Telegram terhubung normal.\n"
            .'Waktu: '.now()->format('d/m/Y H:i:s').' WIB';

        return $this->dispatchToTelegram((string) $token, (string) $chatIdRaw, $text);
    }

    /**
     * @return array{ok: bool, message: string}
     */
    protected function dispatchToTelegram(string $token, string $chatIdRaw, string $message): array
    {
        $chatIds = array_filter(array_map('trim', preg_split('/[\r\n,]+/', $chatIdRaw) ?: []));
        if (empty($chatIds)) {
            return ['ok' => false, 'message' => 'Chat ID Telegram tidak valid.'];
        }

        $sentCount = 0;
        $lastError = null;

        foreach ($chatIds as $chatId) {
            try {
                $res = Http::timeout(8)->post("https://api.telegram.org/bot{$token}/sendMessage", [
                    'chat_id' => $chatId,
                    'text' => $message,
                    'disable_web_page_preview' => true,
                ]);

                if ($res->successful() && $res->json('ok')) {
                    $sentCount++;
                } else {
                    $lastError = $res->json('description') ?? ('HTTP '.$res->status());
                    Log::warning('[SatSetPrint] Telegram alert failed: '.$lastError);
                }
            } catch (Throwable $e) {
                $lastError = $e->getMessage();
                Log::warning('[SatSetPrint] Telegram alert failed: '.$lastError);
            }
        }

        if ($sentCount > 0) {
            return ['ok' => true, 'message' => "Pesan tes Telegram terkirim ke {$sentCount} Chat ID."];
        }

        return ['ok' => false, 'message' => $lastError ? "Gagal mengirim: {$lastError}" : 'Gagal mengirim pesan Telegram.'];
    }
}
