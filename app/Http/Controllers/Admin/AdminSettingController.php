<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AdminAlertService;
use App\Services\GeminiAssistantService;
use App\Services\WhatsAppBotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AdminSettingController extends Controller
{
    public function index(): View
    {
        return view('admin.settings', [
            'setting' => Setting::current(),
            'webhookUrl' => url('/api/whatsapp/webhook'),
            'daemonUrl' => config('satset.whatsapp.daemon_url'),
            'geminiModels' => GeminiAssistantService::availableModels(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'store_name' => ['required', 'string', 'max:100'],
            'store_tagline' => ['nullable', 'string', 'max:150'],
            'business_hours' => ['nullable', 'string', 'max:100'],
            'open_time' => ['nullable', 'date_format:H:i'],
            'close_time' => ['nullable', 'date_format:H:i'],
            'open_days' => ['nullable', 'array'],
            'open_days.*' => ['integer', 'between:1,7'],
            'is_force_closed' => ['nullable', 'boolean'],
            'closed_notice' => ['nullable', 'string', 'max:300'],
            'store_address' => ['nullable', 'string', 'max:255'],
            'store_maps_url' => ['nullable', 'url:http,https', 'max:500'],
            'admin_whatsapp' => ['nullable', 'string', 'max:30'],
            'bank_account_info' => ['nullable', 'string', 'max:500'],
            'payment_methods' => ['nullable', 'array', 'max:20'],
            'payment_methods.*.type' => ['nullable', 'string', 'in:BANK,EWALLET'],
            'payment_methods.*.provider' => ['nullable', 'string', 'max:50'],
            'payment_methods.*.account_number' => ['nullable', 'string', 'max:60'],
            'payment_methods.*.account_name' => ['nullable', 'string', 'max:80'],
            'telegram_chat_id' => ['nullable', 'string', 'max:255'],
            'telegram_bot_token' => ['nullable', 'string', 'max:255'],
            'ai_enabled' => ['nullable', 'boolean'],
            'gemini_api_key' => ['nullable', 'string', 'max:255'],
            'remove_gemini_key' => ['nullable', 'boolean'],
            'gemini_model' => ['nullable', 'string', 'in:'.implode(',', array_keys(GeminiAssistantService::availableModels()))],
            'qris_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_qris' => ['nullable', 'boolean'],
        ]);

        $cleanMethods = [];
        foreach ((array) ($validated['payment_methods'] ?? []) as $row) {
            $provider = trim((string) ($row['provider'] ?? ''));
            $number = trim((string) ($row['account_number'] ?? ''));
            $holder = trim((string) ($row['account_name'] ?? ''));
            if ($provider === '' && $number === '') {
                continue;
            }
            $cleanMethods[] = [
                'type' => ($row['type'] ?? 'BANK') === 'EWALLET' ? 'EWALLET' : 'BANK',
                'provider' => $provider,
                'account_number' => $number,
                'account_name' => $holder,
            ];
        }

        $openDays = array_values(array_unique(array_map('intval', (array) ($validated['open_days'] ?? []))));
        if (empty($openDays)) {
            $openDays = [1, 2, 3, 4, 5, 6, 7];
        }

        $setting = Setting::current();
        $openTime = $validated['open_time'] ?? ($setting->open_time ?: '07:00');
        $closeTime = $validated['close_time'] ?? ($setting->close_time ?: '21:00');
        $rawHoursLabel = trim((string) ($validated['business_hours'] ?? ''));
        $previousDefaultLabel = str_replace(':', '.', (string) ($setting->open_time ?: '07:00'))
            .' - '.str_replace(':', '.', (string) ($setting->close_time ?: '21:00')).' WIB';
        $syncedLabel = str_replace(':', '.', $openTime).' - '.str_replace(':', '.', $closeTime).' WIB';

        $businessHoursLabel = ($rawHoursLabel === '' || $rawHoursLabel === $previousDefaultLabel)
            ? $syncedLabel
            : $rawHoursLabel;

        $data = [
            'store_name' => $validated['store_name'],
            'store_tagline' => $validated['store_tagline'] ?? null,
            'business_hours' => $businessHoursLabel,
            'open_time' => $openTime,
            'close_time' => $closeTime,
            'open_days' => $openDays,
            'is_force_closed' => $request->boolean('is_force_closed'),
            'closed_notice' => $validated['closed_notice'] ?? null,
            'store_address' => $validated['store_address'] ?? null,
            'store_maps_url' => $validated['store_maps_url'] ?? null,
            'admin_whatsapp' => $validated['admin_whatsapp'] ?? null,
            'bank_account_info' => $validated['bank_account_info'] ?? null,
            'payment_methods' => $cleanMethods,
            'telegram_chat_id' => $validated['telegram_chat_id'] ?? null,
            'whatsapp_auto_reply' => $request->boolean('whatsapp_auto_reply'),
            'whatsapp_status_notify' => $request->boolean('whatsapp_status_notify'),
            'telegram_notify_active' => $request->boolean('telegram_notify_active'),
            'ai_enabled' => $request->boolean('ai_enabled'),
            'gemini_model' => $validated['gemini_model'] ?? ($setting->resolvedGeminiModel() ?: 'gemini-flash-lite-latest'),
        ];

        if ($request->boolean('remove_qris') && $setting->qris_image_path) {
            Storage::disk('public')->delete($setting->qris_image_path);
            $data['qris_image_path'] = null;
        }

        if ($request->hasFile('qris_image')) {
            if ($setting->qris_image_path) {
                Storage::disk('public')->delete($setting->qris_image_path);
            }
            $data['qris_image_path'] = $request->file('qris_image')->store('qris', 'public');
        }

        $rawToken = trim((string) ($validated['telegram_bot_token'] ?? ''));
        if ($rawToken !== '' && ! str_contains($rawToken, '•')) {
            $data['telegram_bot_token'] = $rawToken;
        }

        if ($request->boolean('remove_gemini_key')) {
            $data['gemini_api_key'] = null;
        } else {
            $rawGeminiKey = trim((string) ($validated['gemini_api_key'] ?? ''));
            if ($rawGeminiKey !== '' && ! str_contains($rawGeminiKey, '•')) {
                $data['gemini_api_key'] = $rawGeminiKey;
            }
        }

        $setting->update($data);

        $tab = (string) $request->input('active_tab', 'toko');
        if (! in_array($tab, ['toko', 'pembayaran', 'whatsapp', 'telegram'], true)) {
            $tab = 'toko';
        }

        return redirect()->route('admin.settings.index', ['tab' => $tab])
            ->with('success', 'Pengaturan Sat Set Print berhasil disimpan.');
    }

    public function whatsappStatus(WhatsAppBotService $waBot): JsonResponse
    {
        return response()->json($waBot->getStatus());
    }

    public function whatsappQr(WhatsAppBotService $waBot): JsonResponse
    {
        return response()->json($waBot->getQr());
    }

    public function whatsappLogout(WhatsAppBotService $waBot): JsonResponse
    {
        return response()->json($waBot->logout());
    }

    public function whatsappTest(Request $request, WhatsAppBotService $waBot): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:30'],
            'message' => ['nullable', 'string', 'max:500'],
        ]);

        $setting = Setting::current();
        $msg = ($validated['message'] ?? null) ?: "*[TEST SAT SET PRINT]*\nBot WhatsApp {$setting->store_name} terhubung normal.";
        $res = $waBot->sendTextMessage($validated['phone'], $msg);

        return response()->json($res, ! empty($res['ok']) ? 200 : 400);
    }

    public function telegramTest(Request $request, AdminAlertService $alert): JsonResponse
    {
        $validated = $request->validate([
            'telegram_bot_token' => ['nullable', 'string', 'max:255'],
            'telegram_chat_id' => ['nullable', 'string', 'max:255'],
        ]);

        $res = $alert->sendTest(
            overrideToken: $validated['telegram_bot_token'] ?? null,
            overrideChatId: $validated['telegram_chat_id'] ?? null,
        );

        return response()->json($res, ! empty($res['ok']) ? 200 : 400);
    }

    public function geminiTest(Request $request, GeminiAssistantService $gemini): JsonResponse
    {
        $validated = $request->validate([
            'gemini_api_key' => ['nullable', 'string', 'max:255'],
            'gemini_model' => ['nullable', 'string', 'max:64'],
        ]);

        $res = $gemini->testConnection(
            overrideKey: $validated['gemini_api_key'] ?? null,
            overrideModel: $validated['gemini_model'] ?? null,
        );

        return response()->json($res, ! empty($res['ok']) ? 200 : 400);
    }
}
