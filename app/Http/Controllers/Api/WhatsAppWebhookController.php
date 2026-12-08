<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\WhatsAppBotService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class WhatsAppWebhookController extends Controller
{
    public function handle(Request $request, WhatsAppBotService $botService): Response
    {
        if ($request->isMethod('GET')) {
            $setting = Setting::current();

            return response()->json([
                'ok' => true,
                'status' => 'active',
                'service' => 'Sat Set Print WhatsApp Webhook',
                'bot_active' => (bool) $setting->whatsapp_bot_active,
                'timestamp' => now()->toIso8601String(),
            ]);
        }

        $configuredSecret = (string) config('satset.whatsapp.webhook_secret', '');
        $providedSecret = (string) ($request->header('X-Webhook-Secret') ?: $request->input('secret', ''));

        if ($configuredSecret === '' && ! app()->runningUnitTests()) {
            Log::error('[SatSet-Webhook] WHATSAPP_WEBHOOK_SECRET is empty outside test environment.');

            return response()->json(['ok' => false, 'message' => 'Webhook secret is not configured'], 503);
        }

        if ($configuredSecret !== '' && ! hash_equals($configuredSecret, $providedSecret)) {
            return response()->json(['ok' => false, 'message' => 'Unauthorized webhook secret'], 401);
        }

        $maxKb = max(1024, (int) config('satset.upload.max_file_size_mb', 25) * 1024);

        $validated = $request->validate([
            'from' => ['required', 'string', 'max:60'],
            'message' => ['nullable', 'string', 'max:5000'],
            'name' => ['nullable', 'string', 'max:150'],
            'secret' => ['nullable', 'string'],
            'from_admin' => ['nullable', 'boolean'],
            'media_type' => ['nullable', 'string', 'in:document,image'],
            'media' => [
                'nullable',
                'file',
                "max:{$maxKb}",
                'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,webp,gif,txt,rtf',
            ],
        ]);

        try {
            $result = $botService->handleIncomingWebhook(
                from: $validated['from'],
                messageText: (string) ($validated['message'] ?? ''),
                senderName: $validated['name'] ?? null,
                fromAdmin: (bool) ($validated['from_admin'] ?? false),
                mediaFile: $request->file('media'),
                mediaType: $validated['media_type'] ?? null,
            );

            return response()->json($result);
        } catch (Throwable $e) {
            Log::warning('[SatSet-Webhook] Error: '.$e->getMessage());

            return response()->json([
                'ok' => false,
                'reply' => 'Maaf, sistem sedang mengalami sedikit kendala. Silakan coba sesaat lagi.',
            ], 500);
        }
    }
}
