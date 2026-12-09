<?php

namespace App\Services;

use App\Models\ChatLog;
use App\Models\PrintOption;
use App\Models\PrintOrder;
use App\Models\PrintTariff;
use App\Models\Setting;
use App\Models\WaChatSession;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class GeminiAssistantService
{
    protected const ENDPOINT_BASE = 'https://generativelanguage.googleapis.com/v1beta/models';

    /**
     * @return array<string, string>
     */
    public static function availableModels(): array
    {
        return [
            'gemini-flash-lite-latest' => 'Gemini Flash-Lite Latest (Disarankan — Cepat & Stabil)',
            'gemini-3.5-flash-lite' => 'Gemini 3.5 Flash-Lite',
            'gemini-3.6-flash' => 'Gemini 3.6 Flash',
            'gemini-3.1-flash-lite' => 'Gemini 3.1 Flash-Lite',
            'gemini-3-flash-preview' => 'Gemini 3 Flash Preview',
        ];
    }

    /**
     * @return array{ok: bool, message: string, model: string}
     */
    public function testConnection(?string $overrideKey = null, ?string $overrideModel = null): array
    {
        $setting = Setting::current();
        $rawOverride = trim((string) $overrideKey);
        $apiKey = ($rawOverride !== '' && ! str_contains($rawOverride, '•'))
            ? $rawOverride
            : $setting->resolvedGeminiApiKey();

        $model = trim((string) $overrideModel) ?: $setting->resolvedGeminiModel();
        if (! array_key_exists($model, self::availableModels())) {
            $model = 'gemini-flash-lite-latest';
        }

        if ($apiKey === '') {
            return [
                'ok' => false,
                'message' => 'Gemini API Key belum diisi atau belum tersimpan.',
                'model' => $model,
            ];
        }

        try {
            $generationConfig = [
                'temperature' => 0.1,
                'maxOutputTokens' => 128,
            ];
            if (str_starts_with($model, 'gemini-3')) {
                $generationConfig['thinkingConfig'] = ['thinkingLevel' => 'MINIMAL'];
            }

            $res = Http::connectTimeout(3)
                ->timeout(8)
                ->withOptions(['force_ip_resolve' => 'v4'])
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'x-goog-api-key' => $apiKey,
                ])
                ->post(self::ENDPOINT_BASE."/{$model}:generateContent", [
                    'contents' => [
                        ['role' => 'user', 'parts' => [['text' => 'Balas tepat dengan: OK']]],
                    ],
                    'generationConfig' => $generationConfig,
                ]);

            if ($res->successful()) {
                return [
                    'ok' => true,
                    'message' => "Koneksi Gemini ({$model}) berhasil & siap dipakai Bot WA.",
                    'model' => $model,
                ];
            }

            $err = (string) ($res->json('error.message') ?: 'HTTP '.$res->status());

            return [
                'ok' => false,
                'message' => "Gagal terhubung ke Gemini: {$err}",
                'model' => $model,
            ];
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'message' => 'Gagal menghubungi server Gemini: '.$e->getMessage(),
                'model' => $model,
            ];
        }
    }

    /**
     * Interpret natural buyer message within the store workflow and return structured intent + reply.
     *
     * @return ?array{
     *   intent: string,
     *   options: array{
     *     color_code: ?string,
     *     paper_code: ?string,
     *     binding_code: ?string,
     *     copies: ?int,
     *     pickup_method: ?string,
     *     delivery_campus: ?string,
     *     delivery_address: ?string
     *   },
     *   reply_text: string
     * }
     */
    public function interpretAndReply(
        Setting $setting,
        WaChatSession $session,
        string $customerName,
        string $phone,
        string $userMessage,
        ?PrintOrder $activeOrder = null,
    ): ?array {
        $apiKey = $setting->resolvedGeminiApiKey();
        if (! $setting->ai_enabled || $apiKey === '') {
            return null;
        }

        if (! app()->runningUnitTests() && Cache::get('satset:gemini:cooldown', false)) {
            return null;
        }

        $model = $setting->resolvedGeminiModel();
        if (! array_key_exists($model, self::availableModels())) {
            $model = 'gemini-flash-lite-latest';
        }

        $systemPrompt = $this->buildSystemPrompt($setting, $session, $customerName, $activeOrder);
        $historyContents = $this->buildHistoryContents($phone, $userMessage);

        $candidates = array_slice(array_values(array_unique([
            $model,
            'gemini-flash-lite-latest',
            'gemini-3.5-flash-lite',
        ])), 0, 2);

        foreach ($candidates as $idx => $candidateModel) {
            $genConfig = [
                'temperature' => 0.45,
                'maxOutputTokens' => 220,
                'responseMimeType' => 'application/json',
            ];
            if (str_starts_with($candidateModel, 'gemini-3')) {
                $genConfig['thinkingConfig'] = ['thinkingLevel' => 'MINIMAL'];
            }

            try {
                $response = Http::connectTimeout(2)
                    ->timeout($idx === 0 ? 5.5 : 4.0)
                    ->withOptions(['force_ip_resolve' => 'v4'])
                    ->withHeaders([
                        'Content-Type' => 'application/json',
                        'x-goog-api-key' => $apiKey,
                    ])
                    ->post(self::ENDPOINT_BASE."/{$candidateModel}:generateContent", [
                        'systemInstruction' => [
                            'parts' => [['text' => $systemPrompt]],
                        ],
                        'contents' => $historyContents,
                        'generationConfig' => $genConfig,
                    ]);

                if (! $response->successful()) {
                    $status = $response->status();
                    Log::warning('[SatSet-Gemini] API error', [
                        'model' => $candidateModel,
                        'status' => $status,
                        'body' => mb_substr($response->body(), 0, 300),
                    ]);

                    if ($idx < count($candidates) - 1 && in_array($status, [404, 429, 503], true)) {
                        continue;
                    }

                    return null;
                }

                $parts = (array) ($response->json('candidates.0.content.parts') ?? []);
                $rawText = '';
                foreach ($parts as $part) {
                    if (! is_array($part) || ! empty($part['thought'])) {
                        continue;
                    }
                    if (isset($part['text']) && trim((string) $part['text']) !== '') {
                        $rawText = trim((string) $part['text']);
                    }
                }
                if ($rawText === '') {
                    $rawText = (string) ($response->json('candidates.0.content.parts.0.text') ?? '');
                }

                $cleanJson = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', trim($rawText)) ?? $rawText;
                $parsed = json_decode($cleanJson, true);
                if (! is_array($parsed) || empty($parsed['intent'])) {
                    Log::warning('[SatSet-Gemini] Invalid JSON payload', [
                        'model' => $candidateModel,
                        'raw' => mb_substr($rawText, 0, 300),
                    ]);

                    return null;
                }

                return $this->sanitizeResponse($parsed);
            } catch (Throwable $e) {
                Log::warning('[SatSet-Gemini] Request failed: '.$e->getMessage(), [
                    'model' => $candidateModel,
                ]);

                // Allow one clean failover to backup lite model on primary timeout/network hiccup
                if ($idx === 0 && count($candidates) > 1) {
                    continue;
                }

                if (! app()->runningUnitTests()) {
                    Cache::put('satset:gemini:cooldown', true, now()->addSeconds(45));
                }

                return null;
            }
        }

        if (! app()->runningUnitTests()) {
            Cache::put('satset:gemini:cooldown', true, now()->addSeconds(45));
        }

        return null;
    }

    protected function buildSystemPrompt(
        Setting $setting,
        WaChatSession $session,
        string $customerName,
        ?PrintOrder $activeOrder,
    ): string {
        $storeName = $setting->store_name ?: 'Sat Set Print';
        $openState = $setting->isStoreOpen() ? 'BUKA' : 'TUTUP (masih terima file masuk antrean)';
        $hours = $setting->operationalHoursLabel();
        $address = $setting->store_address ?: 'Belum diatur';
        $webUrl = rtrim((string) config('app.url'), '/') ?: url('/');
        $nowWib = now('Asia/Jakarta')->format('H:i WIB');
        $trimmedName = trim($customerName);
        $firstName = ($trimmedName !== '' && strcasecmp($trimmedName, 'Pelanggan') !== 0)
            ? trim((string) strtok($trimmedName, ' '))
            : 'Kak';

        $tariffs = PrintTariff::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(function (PrintTariff $t): string {
                $price = ($t->price === 0 && $t->category === 'DELIVERY')
                    ? 'GRATIS'
                    : 'Rp '.number_format($t->price, 0, ',', '.').'/'.$t->unit_label;

                return "- [{$t->category}] {$t->name}: {$price}";
            })
            ->implode("\n");

        $optionSummary = [];
        foreach ([
            PrintOption::GROUP_COLOR => 'Warna',
            PrintOption::GROUP_PAPER => 'Kertas',
            PrintOption::GROUP_BINDING => 'Finishing',
            PrintOption::GROUP_DELIVERY => 'Antar Kampus',
        ] as $group => $label) {
            $pairs = PrintOption::activeFor($group)
                ->map(fn (PrintOption $o) => "{$o->code}={$o->label}")
                ->implode(', ');
            if ($pairs !== '') {
                $optionSummary[] = "- {$label}: {$pairs}";
            }
        }
        $optionsBlock = implode("\n", $optionSummary);

        $orderContext = 'Tidak ada order aktif.';
        if ($activeOrder) {
            $orderContext = sprintf(
                'Order #%s | status=%s | bayar=%s | file=%d (%d hal) | warna=%s | kertas=%s | rangkap=%dx | finishing=%s | ambil=%s (%s %s) | total=Rp %s',
                $activeOrder->order_code,
                $activeOrder->status->value,
                $activeOrder->payment_status->value,
                $activeOrder->files()->count(),
                $activeOrder->total_pages,
                $activeOrder->color_mode,
                $activeOrder->paper_size,
                $activeOrder->copies,
                $activeOrder->binding_type,
                $activeOrder->pickup_method,
                $activeOrder->delivery_campus ?? '-',
                $activeOrder->delivery_address ?? '',
                number_format($activeOrder->effectivePrice(), 0, ',', '.')
            );
        }

        $isFirstIntro = ! ChatLog::where('phone', $session->phone)
            ->where('direction', 'OUT')
            ->where('created_at', '>=', now()->subHours(6))
            ->exists();
        $introFlag = $isFirstIntro
            ? "YA (perkenalkan dirimu di sapaan awal sebagai Asisten AI resmi {$storeName}, sampaikan bahwa chat santai sehari-hari langsung dipahami tanpa harus terpaku shortcut, sisipkan singkat website {$webUrl} beserta fungsinya untuk cek tarif/hitung simulasi harga & lacak antrean, dan sertakan menu cepat [1] Kirim File & Order Print, [2] Cek Daftar Harga, [3] Cek Status Antrean, [4] Pembayaran & Konfirmasi Transfer, [5] Chat dengan Admin)"
            : 'TIDAK (lanjutkan obrolan natural tanpa mengulang perkenalan, kecuali pembeli bertanya apakah kamu AI/bot/admin atau tanya soal website)';

        return <<<PROMPT
Kamu adalah Asisten AI resmi "{$storeName}" di WhatsApp yang bertugas melayani pemesanan print. Sebut nama toko cukup "{$storeName}" saja, jangan menambahkan frasa "(bukan admin manusia)". Gayamu ramah, luwes, humoris wajar, dan ngobrolnya seperti manusia (bukan robot/template).
- KONTAK AWAL: {$introFlag}.
- Panggil "Kak {$firstName}" (atau "Kang/Teh {$firstName}" jika pembeli pakai Bahasa Sunda). Jika pembeli bicara Bahasa Sunda ("maneh", "urang", "teu", "tiasa", "sabaraha", "kumaha", "punten"), balas pakai Bahasa Sunda santai & sopan!
- Jangan pakai header kurung siku ("[INFO]") atau kalimat kaku. Tanggapi candaan/obrolan dulu baru arahkan dengan ringan.
- Semua chat pembeli harus dilayani kamu (Asisten AI) dulu walau pembeli memanggil "min"/"admin". Jangan langsung lempar ke admin manusia kecuali diarahkan ketik *5* atau *CHAT DENGAN ADMIN*.

INFO TOKO ({$nowWib}): {$openState} | Buka: {$hours} | Alamat: {$address} | Web: {$webUrl} (fungsi web: cek daftar tarif, kalkulator simulasi estimasi harga print, dan lacak status/antrean order).
Bayar: QRIS/Transfer/E-Wallet (kirim bukti foto) ATAU cash/COD saat ambil/antar. Pengambilan HANYA Ambil (PICKUP) atau Antar (DELIVERY) — tidak ada ojol.
Jangan tebak delivery_campus kalau cuma bilang "kampus" (biarkan null agar bot tanya Poltekmi/Polman). Jangan isi delivery_address dengan kata basa-basi ("yoi", "iya", "ok", "min").

TARIF AKTIF:
{$tariffs}

KODE OPSI AKTIF:
{$optionsBlock}

STATE: {$session->state} | ORDER AKTIF: {$orderContext}

ALUR & INTENT:
- DRAFT/AWAITING_OPTIONS -> pembeli pilih spesifikasi/"lanjut" -> APPLY_OPTIONS (pratinjau di AWAITING_FINAL_CONFIRM, belum QRIS).
- AWAITING_FINAL_CONFIRM -> revisi -> REVISE_ORDER; sepakat ("oke","fix","pas","lanjut","itu saja") -> CONFIRM_ORDER.
- PENDING_CONFIRMATION -> revisi -> REVISE_ORDER; batal -> CANCEL_ORDER; sudah QUEUED/PRINTING/READY -> arahkan ketik *5* atau *CHAT DENGAN ADMIN*.
- MENU: hanya jika eksplisit minta "daftar menu".
- PRICE_LIST: hanya jika minta semua harga sekaligus. Tanya item/ongkir/cetak apa -> GENERAL_CHAT.
- CHECK_STATUS, PAYMENT_INFO, HOW_TO_ORDER, SET_DELIVERY (info kampus/titik temu), ASK_REVISION_HELP (mau ubah/keliru tanpa detail; tanya balik di reply_text), HUMAN_ADMIN (hanya untuk info arahkan ketik *5* / *CHAT DENGAN ADMIN*), GENERAL_CHAT (sapaan santai, panggilan "min"/"admin", Sunda, candaan "gamau", tanya layanan/ongkir/estimasi -> jawab singkat maks 4 baris & sesuai tarif).

Balas HANYA JSON valid:
{"intent":"GENERAL_CHAT","options":{"color_code":null,"paper_code":null,"binding_code":null,"copies":null,"pickup_method":null,"delivery_campus":null,"delivery_address":null},"reply_text":"..."}
Intent sah: MENU, PRICE_LIST, CHECK_STATUS, PAYMENT_INFO, HOW_TO_ORDER, CONFIRM_ORDER, APPLY_OPTIONS, REVISE_ORDER, SET_DELIVERY, ASK_REVISION_HELP, CANCEL_ORDER, HUMAN_ADMIN, GENERAL_CHAT.
PROMPT;
    }

    /**
     * @return array<int, array{role: string, parts: array<int, array{text: string}>}>
     */
    protected function buildHistoryContents(string $phone, string $currentMessage): array
    {
        $logs = ChatLog::where('phone', $phone)
            ->latest('id')
            ->limit(7)
            ->get()
            ->reverse()
            ->values();

        // Drop the very latest IN row if it duplicates currentMessage (already logged right before bot reply)
        if ($logs->isNotEmpty()) {
            $last = $logs->last();
            if ($last->direction === 'IN' && trim($last->message) === trim($currentMessage)) {
                $logs->pop();
            }
        }

        $contents = [];
        foreach ($logs->take(-4) as $log) {
            $role = $log->direction === 'IN' ? 'user' : 'model';
            $text = mb_substr(trim((string) $log->message), 0, 160);
            if ($text === '') {
                continue;
            }
            // Merge consecutive same-role messages to satisfy Gemini alternating turn format
            $lastIdx = count($contents) - 1;
            if ($lastIdx >= 0 && $contents[$lastIdx]['role'] === $role) {
                $contents[$lastIdx]['parts'][0]['text'] .= "\n".$text;
            } else {
                $contents[] = [
                    'role' => $role,
                    'parts' => [['text' => $text]],
                ];
            }
        }

        if (! empty($contents) && $contents[0]['role'] === 'model') {
            array_shift($contents);
        }

        $lastIdx = count($contents) - 1;
        if ($lastIdx >= 0 && $contents[$lastIdx]['role'] === 'user') {
            $contents[$lastIdx]['parts'][0]['text'] .= "\n".$currentMessage;
        } else {
            $contents[] = [
                'role' => 'user',
                'parts' => [['text' => $currentMessage]],
            ];
        }

        return $contents;
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array{intent: string, options: array<string, mixed>, reply_text: string}
     */
    protected function sanitizeResponse(array $raw): array
    {
        $opts = is_array($raw['options'] ?? null) ? $raw['options'] : [];

        $validColors = array_unique(array_merge(['BW', 'COLOR'], PrintOption::codesFor(PrintOption::GROUP_COLOR)));
        $validPapers = array_unique(array_merge(['A4', 'F4', 'A3'], PrintOption::codesFor(PrintOption::GROUP_PAPER)));
        $validBindings = array_unique(array_merge(['NONE', 'LAKBAN', 'SPIRAL', 'LAMINATING'], PrintOption::codesFor(PrintOption::GROUP_BINDING)));
        $validCampuses = array_unique(array_merge(['POLTEKMI', 'POLMAN', 'OTHER'], PrintOption::codesFor(PrintOption::GROUP_DELIVERY)));

        $color = strtoupper(trim((string) ($opts['color_code'] ?? '')));
        $paper = strtoupper(trim((string) ($opts['paper_code'] ?? '')));
        $binding = strtoupper(trim((string) ($opts['binding_code'] ?? '')));
        $campus = strtoupper(trim((string) ($opts['delivery_campus'] ?? '')));
        $pickup = strtoupper(trim((string) ($opts['pickup_method'] ?? '')));
        $copies = isset($opts['copies']) && is_numeric($opts['copies']) ? max(1, min(99, (int) $opts['copies'])) : null;
        $address = trim((string) ($opts['delivery_address'] ?? ''));

        $validIntents = [
            'MENU', 'PRICE_LIST', 'CHECK_STATUS', 'PAYMENT_INFO',
            'HOW_TO_ORDER', 'CONFIRM_ORDER', 'APPLY_OPTIONS', 'REVISE_ORDER', 'SET_DELIVERY',
            'ASK_REVISION_HELP', 'CANCEL_ORDER', 'HUMAN_ADMIN', 'GENERAL_CHAT',
        ];
        $intent = strtoupper(trim((string) ($raw['intent'] ?? 'GENERAL_CHAT')));
        if (! in_array($intent, $validIntents, true)) {
            $intent = 'GENERAL_CHAT';
        }

        return [
            'intent' => $intent,
            'options' => [
                'color_code' => in_array($color, $validColors, true) ? $color : null,
                'paper_code' => in_array($paper, $validPapers, true) ? $paper : null,
                'binding_code' => in_array($binding, $validBindings, true) ? $binding : null,
                'copies' => $copies,
                'pickup_method' => in_array($pickup, ['PICKUP', 'DELIVERY'], true) ? $pickup : null,
                'delivery_campus' => in_array($campus, $validCampuses, true) ? $campus : null,
                'delivery_address' => $address !== '' ? mb_substr($address, 0, 180) : null,
            ],
            'reply_text' => trim((string) ($raw['reply_text'] ?? '')),
        ];
    }
}
