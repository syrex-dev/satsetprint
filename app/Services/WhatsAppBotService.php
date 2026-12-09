<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\ChatLog;
use App\Models\PrintFile;
use App\Models\PrintOption;
use App\Models\PrintOrder;
use App\Models\PrintTariff;
use App\Models\Setting;
use App\Models\WaChatSession;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class WhatsAppBotService
{
    protected const HANDOFF_TTL_MINUTES = 120;

    protected string $daemonUrl;

    public function __construct(
        protected PdfPageCounterService $pageCounter,
        protected PriceCalculatorService $priceCalculator,
        protected AdminAlertService $adminAlert,
        protected GeminiAssistantService $gemini,
    ) {
        $this->daemonUrl = rtrim((string) config('satset.whatsapp.daemon_url', 'http://127.0.0.1:3200'), '/');
    }

    public function normalizePhone(string $phone): string
    {
        $clean = preg_replace('/[^0-9]/', '', $phone) ?? '';
        if (str_starts_with($clean, '08')) {
            $clean = '628'.substr($clean, 2);
        } elseif (str_starts_with($clean, '8')) {
            $clean = '628'.substr($clean, 1);
        }

        return $clean;
    }

    protected function daemonHttp(int $timeoutSeconds = 5): PendingRequest
    {
        $secret = (string) config('satset.whatsapp.webhook_secret', '');

        return Http::timeout($timeoutSeconds)->withHeaders(
            $secret !== '' ? ['X-Daemon-Secret' => $secret] : []
        );
    }

    public function getStatus(): array
    {
        try {
            $response = $this->daemonHttp(3)->get("{$this->daemonUrl}/status");
            if ($response->successful()) {
                $data = $response->json();
                $connected = (bool) ($data['connected'] ?? false);
                $phone = $data['phone'] ?? null;

                $setting = Setting::current();
                if ($setting->whatsapp_bot_active !== $connected || $setting->whatsapp_bot_phone !== $phone) {
                    $setting->update([
                        'whatsapp_bot_active' => $connected,
                        'whatsapp_bot_phone' => $phone,
                    ]);
                }

                return [
                    'connected' => $connected,
                    'phone' => $phone,
                    'name' => $data['name'] ?? null,
                    'qrAvailable' => (bool) ($data['qrAvailable'] ?? false),
                    'error' => null,
                ];
            }
        } catch (Throwable $e) {
            Log::debug('[SatSet-WA] Daemon offline: '.$e->getMessage());
        }

        return [
            'connected' => false,
            'phone' => null,
            'name' => null,
            'qrAvailable' => false,
            'error' => 'Daemon WhatsApp lokal belum berjalan atau tidak merespons.',
        ];
    }

    public function getQr(): array
    {
        try {
            $response = $this->daemonHttp(4)->get("{$this->daemonUrl}/qr");
            if ($response->successful()) {
                return $response->json();
            }
        } catch (Throwable $e) {
            Log::warning('[SatSet-WA] getQr error: '.$e->getMessage());
        }

        return [
            'ok' => false,
            'qr' => null,
            'connected' => false,
            'message' => 'Layanan WhatsApp belum siap.',
        ];
    }

    public function logout(): array
    {
        try {
            $response = $this->daemonHttp(5)->post("{$this->daemonUrl}/logout");
            Setting::current()->update([
                'whatsapp_bot_active' => false,
                'whatsapp_bot_phone' => null,
            ]);

            return $response->json() ?? ['ok' => true];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    public function sendTextMessage(string $to, string $message): array
    {
        $normalized = $this->normalizePhone($to);
        if (empty($normalized)) {
            return ['ok' => false, 'message' => 'Nomor WhatsApp tidak valid.'];
        }

        try {
            $response = $this->daemonHttp(8)->post("{$this->daemonUrl}/send", [
                'to' => $normalized,
                'message' => $message,
            ]);

            if ($response->successful() && $response->json('ok')) {
                ChatLog::create([
                    'phone' => $normalized,
                    'direction' => 'ADMIN',
                    'message' => $message,
                ]);

                return ['ok' => true];
            }

            return ['ok' => false, 'message' => $response->json('message') ?? 'Gagal mengirim pesan WA.'];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    public function notifyOrderStatus(PrintOrder $order): bool
    {
        $setting = Setting::current();
        if (! $setting->whatsapp_bot_active || ! $setting->whatsapp_status_notify) {
            return false;
        }

        $storeName = $setting->store_name ?: 'Sat Set Print';
        $priceFormatted = 'Rp '.number_format($order->effectivePrice(), 0, ',', '.');
        $hours = $setting->operationalHoursLabel();
        $mapsUrl = $setting->mapsLink();

        $readyDetails = $order->pickup_method === 'DELIVERY'
            ? "Halo {$order->customer_name}, cetakan *#{$order->order_code}* sudah selesai dan siap diantar.\n\n"
                ."Total: *{$priceFormatted}* ({$order->payment_status->label()})\n"
                ."Tujuan: *{$order->campusLabel()}*"
                .($order->delivery_address ? "\nTitik temu: {$order->delivery_address}" : '')
            : "Halo {$order->customer_name}, cetakan *#{$order->order_code}* sudah selesai dan siap diambil.\n\n"
                ."Total: *{$priceFormatted}* ({$order->payment_status->label()})\n"
                .($setting->store_address ? "\nLokasi: {$setting->store_address}" : '')
                .($hours !== '' ? "\nJam buka: {$hours}" : '')
                .($mapsUrl ? "\nMaps: {$mapsUrl}" : '');

        $message = match ($order->status) {
            OrderStatus::QUEUED => "*[{$storeName} - ANTREAN CETAK]*\n\n"
                ."Halo {$order->customer_name}, order *#{$order->order_code}* sudah masuk antrean print.\n\n"
                ."Total: *{$priceFormatted}* ({$order->total_pages} hal, {$order->copies}x)"
                .($order->pickup_method === 'DELIVERY' ? "\nPengantaran: {$order->campusLabel()}" : '')
                ."\n\nKami kabari lagi begitu cetakan siap ya.",
            OrderStatus::PRINTING => "*[{$storeName} - SEDANG DIPRINT]*\n\n"
                ."Order *#{$order->order_code}* sedang diproses cetak. Mohon ditunggu sebentar ya.",
            OrderStatus::READY => '*['.$storeName.' - '.($order->pickup_method === 'DELIVERY' ? 'SIAP DIANTAR' : 'SIAP DIAMBIL')."]*\n\n"
                .$readyDetails,
            OrderStatus::COMPLETED => "*[{$storeName} - SELESAI]*\n\n"
                ."Terima kasih {$order->customer_name}! Order *#{$order->order_code}* telah selesai.",
            OrderStatus::CANCELLED => "*[{$storeName} - DIBATALKAN]*\n\n"
                ."Order *#{$order->order_code}* dibatalkan."
                .($order->admin_note ? "\n\nCatatan: {$order->admin_note}" : ''),
            default => null,
        };

        if (! $message) {
            return false;
        }

        $res = $this->sendTextMessage($order->customer_phone, $message);

        return (bool) ($res['ok'] ?? false);
    }

    /**
     * Handle incoming WhatsApp webhook payload (text or media file).
     *
     * @return array{ok: bool, reply: ?string, handoff?: bool, order_code?: string}
     */
    public function handleIncomingWebhook(
        string $from,
        string $messageText,
        ?string $senderName = null,
        bool $fromAdmin = false,
        ?UploadedFile $mediaFile = null,
        ?string $mediaType = null,
    ): array {
        $setting = Setting::current();
        $cleanFrom = $this->normalizePhone($from);
        $text = trim($messageText);
        $name = trim((string) $senderName) ?: 'Pelanggan';
        $storeName = $setting->store_name ?: 'Sat Set Print';

        if (empty($cleanFrom)) {
            return ['ok' => true, 'reply' => null];
        }

        $session = WaChatSession::firstOrCreate(
            ['phone' => $cleanFrom],
            ['customer_name' => $name, 'state' => 'IDLE']
        );

        if ($name !== 'Pelanggan' && $session->customer_name !== $name) {
            $session->customer_name = $name;
        }
        $session->last_message_at = now();

        // Sync manual admin replies from WhatsApp Web/Phone
        if ($fromAdmin) {
            $lowerAdmin = strtolower($text);
            if (in_array($lowerAdmin, ['/bot', '#bot', '/auto', '/selesai', '#selesai'], true)) {
                $this->endHumanHandoff($session);
            } else {
                $this->startHumanHandoff($session);
                ChatLog::create([
                    'phone' => $cleanFrom,
                    'sender_name' => 'Admin',
                    'direction' => 'ADMIN',
                    'message' => $text ?: '[Balasan Admin]',
                    'print_order_id' => $session->active_order_id,
                ]);
            }

            return ['ok' => true, 'reply' => null];
        }

        $session->save();

        // Record inbound customer chat
        ChatLog::create([
            'phone' => $cleanFrom,
            'sender_name' => $name,
            'direction' => 'IN',
            'message' => $text ?: ($mediaFile ? '[Kirim File: '.$mediaFile->getClientOriginalName().']' : '[Media]'),
            'media_type' => $mediaType,
            'print_order_id' => $session->active_order_id,
        ]);

        if (! $setting->whatsapp_auto_reply) {
            return ['ok' => true, 'reply' => null];
        }

        $lowerText = strtolower($text);

        // 0. Active Human Handoff -> keep bot silent unless customer explicitly exits
        if ($session->isHumanHandoffActive()) {
            if (in_array($lowerText, ['0', 'menu', '/menu', '/start', '/bot', '/selesai', 'selesai chat', 'kembali ke bot', 'aktifkan bot'], true)) {
                $this->endHumanHandoff($session);

                return $this->reply($cleanFrom, $session->active_order_id, $this->getMainMenuText($name, $storeName, $setting));
            }

            $this->startHumanHandoff($session);
            $this->adminAlert->send(
                "[CHAT WA MASUK - MODE ADMIN]\n"
                ."Dari: {$name} (+{$cleanFrom})\n"
                .'Pesan: '.($text ?: '[File Lampiran]')."\n"
                ."Balas WA: https://wa.me/{$cleanFrom}"
            );

            return ['ok' => true, 'reply' => null, 'handoff' => true];
        }

        // 1. Incoming media file (Document / Image)
        if ($mediaFile) {
            return $this->handleMediaUpload($session, $cleanFrom, $name, $text, $mediaFile, $mediaType, $storeName);
        }

        if ($text === '') {
            return ['ok' => true, 'reply' => null];
        }

        // 2. Explicit Human Admin Request (must run before greetings)
        if ($this->isHumanAdminRequest($lowerText)) {
            return $this->startHumanHandoffFlow($session, $cleanFrom, $name, $text, $storeName);
        }

        // 3. Explicit order code lookup (e.g. SSP-261208-001)
        if (preg_match('/SSP-\d{6}-\d+/i', $text, $match)) {
            return $this->lookupOrderByCode(strtoupper($match[0]), $cleanFrom, $storeName, $setting);
        }

        // 4. Numbered shortcuts & feature commands
        $stripped = rtrim(trim(preg_replace('/\s+/', ' ', $lowerText) ?? $lowerText), " \t\n\r\0\x0B?!.,");

        if (in_array($stripped, ['2', 'harga', 'tarif', 'pricelist', 'list harga', 'daftar harga', 'biaya'], true)) {
            return $this->reply($cleanFrom, $session->active_order_id, $this->getTariffListText($storeName, $setting));
        }

        if (in_array($stripped, ['3', 'cek', 'status', 'antrean', 'antrian', 'cek status', 'cek antrean', 'pesanan saya'], true)) {
            return $this->lookupLatestOrdersByPhone($cleanFrom, $name, $storeName, $setting);
        }

        if (in_array($stripped, ['4', 'bayar', 'pembayaran', 'transfer', 'tf', 'rekening', 'qris', 'cara bayar'], true)) {
            return $this->replyPaymentInstructions($session, $cleanFrom, $name, $storeName, $setting);
        }

        if (in_array($stripped, ['1', 'order', 'print', 'cetak', 'kirim file'], true)) {
            return $this->reply(
                $cleanFrom,
                $session->active_order_id,
                "*[ORDER PRINT {$storeName}]*\n\n"
                ."Silakan langsung kirim file dokumen (*PDF / DOCX / JPG / PNG*) di chat ini.\n"
                ."Halaman dan estimasi biaya otomatis dihitung.\n\n"
                .'_Ketik *0* atau *MENU* untuk kembali ke menu utama._'
            );
        }

        if (in_array($stripped, ['0', 'kembali', 'menu utama', 'daftar menu', 'menu', 'help', '/start', '/menu', 'start'], true)) {
            return $this->reply($cleanFrom, $session->active_order_id, $this->getMainMenuText($name, $storeName, $setting));
        }

        // Exact short single-token greetings without extra question -> instant main menu only when Gemini is off
        if (! $setting->hasGeminiEnabled() && $this->isExactShortGreeting($stripped) && ! ($session->activeOrder && in_array($session->state, ['AWAITING_OPTIONS', 'AWAITING_REVISION_OPTIONS', 'AWAITING_DELIVERY_LOCATION', 'AWAITING_FINAL_CONFIRM'], true))) {
            return $this->reply($cleanFrom, $session->active_order_id, $this->getMainMenuText($name, $storeName, $setting));
        }

        // Fast deterministic exit for final confirmation ("OKE" / "FIX" / "LANJUT" in AWAITING_FINAL_CONFIRM or AWAITING_REVISION_OPTIONS),
        // initial "LANJUT", cancellation, pure revision trigger ("ubah" / "ada yang kelewat"), or clear rule-matched workflow steps
        if (in_array($session->state, ['AWAITING_FINAL_CONFIRM', 'AWAITING_REVISION_OPTIONS'], true) && $session->activeOrder && in_array($session->activeOrder->status, [OrderStatus::DRAFT, OrderStatus::PENDING_CONFIRMATION], true)) {
            if ($this->isFinalConfirmationIntent($stripped, $lowerText)) {
                return $this->finalizeConfirmedOrder($session, $session->activeOrder, $cleanFrom, $name, $storeName, $setting);
            }
        }

        if ($session->state === 'AWAITING_OPTIONS' && $stripped === 'lanjut' && $session->activeOrder && $session->activeOrder->status === OrderStatus::DRAFT) {
            return $this->applyPrintOptions($session, $session->activeOrder, $cleanFrom, $name, $text, $storeName, $setting, false);
        }

        if ($session->activeOrder && in_array($session->activeOrder->status, [OrderStatus::DRAFT, OrderStatus::PENDING_CONFIRMATION], true) && $this->isCancelOrderIntent($lowerText)) {
            return $this->cancelActiveOrder($session, $session->activeOrder, $cleanFrom, $name);
        }

        $isQuestion = str_contains($text, '?')
            || (bool) preg_match('/\b(berapa|brp|ada gak|ada ga|bisa gak|bisa ga|gimana|apa saja|apa aja|kapan|buka|tutup|ongkirnya|kena berapa|teu|tiasa|sabaraha|kumaha|naha|emang|kenapa|cash|tunai|cod)\b/i', $lowerText);

        // Instant deterministic workflow handling (<10ms) when buyer gives explicit workflow commands/options (not casual chat or questions)
        if (! $isQuestion && ! $this->isGreeting($lowerText, $stripped)) {
            if ($session->state === 'AWAITING_DELIVERY_LOCATION' && $session->activeOrder) {
                if ($this->hasPickupSwitchKeyword($lowerText)) {
                    return $this->applyPrintOptions($session, $session->activeOrder, $cleanFrom, $name, $text, $storeName, $setting, true);
                }

                // When Gemini is active, allow pure non-location chatter to pass through to Gemini unless user wrote location/campus/short junk
                $looksLikeDeliveryInput = $this->detectDeliveryDetails('antar '.$text)[1] !== 'OTHER'
                    || $this->cleanDeliveryAddress($text) !== null && str_word_count($text) <= 4
                    || ! $setting->hasGeminiEnabled();

                if ($looksLikeDeliveryInput) {
                    return $this->applyDeliveryLocation($session, $session->activeOrder, $cleanFrom, $name, $text);
                }
            }

            if ($session->activeOrder && in_array($session->activeOrder->status, [OrderStatus::DRAFT, OrderStatus::PENDING_CONFIRMATION], true)) {
                if ($this->isPureRevisionIntent($stripped, $lowerText)) {
                    $session->update(['state' => 'AWAITING_REVISION_OPTIONS']);

                    return $this->reply(
                        $cleanFrom,
                        $session->activeOrder->id,
                        "*[UBAH PILIHAN • #{$session->activeOrder->order_code}]*\n\n"
                        ."Boleh banget Kak, silakan langsung tulis bagian mana yang mau diubah untuk order *#{$session->activeOrder->order_code}* (misal: *Warna F4 2x jilid*, *Tambah jilid spiral*, atau *Ambil di toko*).\n\n"
                        .'_Kalau mau batalin pesanannya juga tinggal ketik *BATAL* ya._'
                    );
                }

                $isRevision = $session->state !== 'AWAITING_OPTIONS' || $session->activeOrder->status !== OrderStatus::DRAFT;
                $shouldRunRuleOptions = $this->hasRevisionOptionChange($lowerText)
                    || (! $setting->hasGeminiEnabled() && in_array($session->state, ['AWAITING_OPTIONS', 'AWAITING_REVISION_OPTIONS'], true));

                if ($shouldRunRuleOptions) {
                    return $this->applyPrintOptions(
                        $session,
                        $session->activeOrder,
                        $cleanFrom,
                        $name,
                        $text,
                        $storeName,
                        $setting,
                        $isRevision
                    );
                }
            } elseif (
                $session->activeOrder
                && in_array($session->activeOrder->status, [OrderStatus::QUEUED, OrderStatus::PRINTING, OrderStatus::READY], true)
                && ($this->isPureRevisionIntent($stripped, $lowerText) || $this->isCancelOrderIntent($lowerText) || $this->hasRevisionOptionChange($lowerText))
            ) {
                return $this->reply(
                    $cleanFrom,
                    $session->activeOrder->id,
                    "Order *#{$session->activeOrder->order_code}* saat ini berstatus *{$session->activeOrder->status->label()}*.\n\n"
                    .'Untuk perubahan atau pembatalan mendadak, silakan ketik *ADMIN* agar langsung dibantu operator.'
                );
            }
        }

        // 4.6 Instant natural responses (<20ms) for clear status inquiries, thank-yous, and open-hours checks
        if (! $this->hasPrintOptionKeywords($lowerText) && ! $this->isCancelOrderIntent($lowerText) && ! $this->isPureRevisionIntent($stripped, $lowerText)) {
            $firstName = trim((string) strtok(trim($name), ' ')) ?: 'Kak';
            if (strcasecmp($firstName, 'Pelanggan') === 0) {
                $firstName = 'Kak';
            }
            $isSunda = (bool) preg_match('/\b(maneh|urang|teu|tiasa|sabaraha|kumaha|punten|atuh|deui|haturnuhun|nuhun|nuhunken|nuhunkeun|pami|tos|atos|engke|kang|teh|abi|abdi|lajeng\w*|muhun)\b/i', $lowerText);

            if (preg_match('/\b(haturnuhun|hatur nuhun|nuhun|nuhunken|nuhunkeun|makasih|makasi|terima kasih|terimakasih|thanks|tq|ditunggu)\b/i', $lowerText)
                && ! preg_match('/\b(berapa|brp|sabaraha|ongkir|harga|kertas|buka|tutup|gimana cara|bisa cetak|sudah selesai|tos beres teu|teu acan)\b/i', $lowerText)
            ) {
                $orderCode = $session->activeOrder?->order_code;
                if ($isSunda) {
                    $tail = $orderCode
                        ? " Siap, upami pesenan *#{$orderCode}* parantos beres engke langsung dikabaran di WA ieu nya."
                        : ' Mangga kabaran deui iraha wae upami bade ngeprint deui.';

                    return $this->reply($cleanFrom, $session->active_order_id, "Sami-sami Kang/Teh {$firstName}! 😊{$tail}");
                }

                $tail = $orderCode
                    ? " Siap, nanti kalau order *#{$orderCode}* sudah selesai langsung kami kabari lewat WA ini ya."
                    : ' Kabari lagi kapan saja ya kalau ada dokumen yang mau dicetak.';

                return $this->reply($cleanFrom, $session->active_order_id, "Sama-sama Kak {$firstName}! 😊{$tail}");
            }

            if (preg_match('/\b(tos beres|tos rengse|atos beres|teu acan beres|udah selesai|sudah selesai|udah beres|sudah beres|udah jadi|sudah jadi|gimana pesanan|gimana pesenan|status pesanan|status order|pesenan abi|pesanan saya|cek antrean|antrean nomor)\b/i', $lowerText)
                && ! preg_match('/\b(kalau|kalo|pami|upami|pas|nanti|dikabaran|kabarin)\b/i', $lowerText)
            ) {
                return $this->lookupLatestOrdersByPhone($cleanFrom, $name, $storeName, $setting);
            }

            if (preg_match('/\b(buka gak|buka ga|buka teu|masih buka|lagi buka|buka jam berapa|tutup jam berapa|tos tutup|udah tutup|jam buka|jam operasional)\b/i', $lowerText)) {
                $hours = $setting->operationalHoursLabel();
                if ($setting->isStoreOpen()) {
                    return $this->reply(
                        $cleanFrom,
                        $session->active_order_id,
                        "Masih buka dong Kak {$firstName}! 😊 Jam operasional kami *{$hours}*.\n\nLangsung kirim filenya di chat ini ya kalau mau print sekarang."
                    );
                }

                return $this->reply(
                    $cleanFrom,
                    $session->active_order_id,
                    "Saat ini toko sedang *TUTUP* ya Kak {$firstName} (buka lagi *{$hours}*).\n\nTapi tenang, file bisa langsung dikirim sekarang biar masuk antrean pertama pas toko buka!"
                );
            }
        }

        // 5. Gemini Cloud AI Assistant (if enabled) -> natural conversation, Q&A, and nuanced phrasing
        if ($setting->hasGeminiEnabled()) {
            $aiResult = $this->gemini->interpretAndReply(
                $setting,
                $session,
                $name,
                $cleanFrom,
                $text,
                $session->activeOrder
            );

            if ($aiResult !== null) {
                return $this->dispatchGeminiResult($aiResult, $session, $cleanFrom, $name, $text, $storeName, $setting);
            }
        }

        // 6. Rule-based fallback: waiting for delivery campus / meeting point details
        if ($session->state === 'AWAITING_DELIVERY_LOCATION' && $session->activeOrder) {
            if (! $this->isGreeting($lowerText, $stripped)) {
                if ($this->isCancelOrderIntent($lowerText)) {
                    return $this->cancelActiveOrder($session, $session->activeOrder, $cleanFrom, $name);
                }

                if ($this->hasPickupSwitchKeyword($lowerText)) {
                    return $this->applyPrintOptions($session, $session->activeOrder, $cleanFrom, $name, $text, $storeName, $setting, true);
                }

                return $this->applyDeliveryLocation($session, $session->activeOrder, $cleanFrom, $name, $text);
            }
        }

        // 7. Rule-based fallback: waiting for print options or final confirmation on active DRAFT or PENDING_CONFIRMATION order
        if (in_array($session->state, ['AWAITING_OPTIONS', 'AWAITING_REVISION_OPTIONS', 'AWAITING_FINAL_CONFIRM'], true) && $session->activeOrder && in_array($session->activeOrder->status, [OrderStatus::DRAFT, OrderStatus::PENDING_CONFIRMATION], true)) {
            if (! $this->isGreeting($lowerText, $stripped)) {
                if ($this->isPureRevisionIntent($stripped, $lowerText)) {
                    $session->update(['state' => 'AWAITING_REVISION_OPTIONS']);

                    return $this->reply(
                        $cleanFrom,
                        $session->activeOrder->id,
                        "*[UBAH PILIHAN • #{$session->activeOrder->order_code}]*\n\n"
                        ."Silakan ketik perubahan yang diinginkan (misal: *Warna F4 2x jilid*, *Tambah jilid spiral*, atau *Ambil di toko*).\n\n"
                        .'_Ketik *BATAL* jika ingin membatalkan order ini._'
                    );
                }

                $isRevision = $session->state !== 'AWAITING_OPTIONS' || $session->activeOrder->status !== OrderStatus::DRAFT;
                $allowFallbackOptions = ! $isQuestion
                    && ($this->hasRevisionOptionChange($lowerText)
                        || $stripped === 'lanjut'
                        || (! $setting->hasGeminiEnabled() && in_array($session->state, ['AWAITING_OPTIONS', 'AWAITING_REVISION_OPTIONS'], true)));

                if ($allowFallbackOptions) {
                    return $this->applyPrintOptions(
                        $session,
                        $session->activeOrder,
                        $cleanFrom,
                        $name,
                        $text,
                        $storeName,
                        $setting,
                        $isRevision
                    );
                }
            }
        }

        // 8. Rule-based fallback: allow buyer to revise, clarify, or cancel an active PENDING_CONFIRMATION order
        if ($session->activeOrder && ! $this->isGreeting($lowerText, $stripped)) {
            $activeOrder = $session->activeOrder;

            if ($activeOrder->status === OrderStatus::PENDING_CONFIRMATION) {
                if ($this->isCancelOrderIntent($lowerText)) {
                    return $this->cancelActiveOrder($session, $activeOrder, $cleanFrom, $name);
                }

                if ($this->isPureRevisionIntent($stripped, $lowerText)) {
                    $session->update(['state' => 'AWAITING_REVISION_OPTIONS']);

                    return $this->reply(
                        $cleanFrom,
                        $activeOrder->id,
                        "*[UBAH PILIHAN • #{$activeOrder->order_code}]*\n\n"
                        ."Silakan ketik perubahan yang diinginkan (misal: *Warna F4 2x jilid*, *Tambah jilid spiral*, atau *Ambil di toko*).\n\n"
                        .'_Ketik *BATAL* jika ingin membatalkan order ini._'
                    );
                }

                if ($this->hasRevisionOptionChange($lowerText)) {
                    return $this->applyPrintOptions($session, $activeOrder, $cleanFrom, $name, $text, $storeName, $setting, true);
                }
            } elseif (
                in_array($activeOrder->status, [OrderStatus::QUEUED, OrderStatus::PRINTING, OrderStatus::READY], true)
                && ($this->isPureRevisionIntent($stripped, $lowerText) || $this->isCancelOrderIntent($lowerText) || $this->hasRevisionOptionChange($lowerText))
            ) {
                return $this->reply(
                    $cleanFrom,
                    $activeOrder->id,
                    "Order *#{$activeOrder->order_code}* saat ini berstatus *{$activeOrder->status->label()}*.\n\n"
                    .'Untuk perubahan atau pembatalan mendadak, silakan ketik *ADMIN* agar langsung dibantu operator.'
                );
            }
        }

        // 9. Greetings / Menu
        if ($this->isGreeting($lowerText, $stripped)) {
            return $this->reply($cleanFrom, $session->active_order_id, $this->getMainMenuText($name, $storeName, $setting));
        }

        // 10. Context-aware Fallback
        return $this->reply($cleanFrom, $session->active_order_id, $this->getFallbackText($name, $storeName, $session, $text));
    }

    protected function handleMediaUpload(
        WaChatSession $session,
        string $phone,
        string $name,
        string $caption,
        UploadedFile $file,
        ?string $mediaType,
        string $storeName,
    ): array {
        $lowerCaption = strtolower($caption);
        $guessedExt = strtolower((string) ($file->guessExtension() ?: $file->getClientOriginalExtension()));
        if ($guessedExt === 'jpeg') {
            $guessedExt = 'jpg';
        }
        $isRasterImage = in_array($guessedExt, ['jpg', 'png', 'webp', 'gif'], true);
        $hasPendingUnpaidOrder = $session->activeOrder
            && $session->activeOrder->status === OrderStatus::PENDING_CONFIRMATION
            && $session->activeOrder->payment_status !== PaymentStatus::PAID;
        $isPaymentProof = ($session->state === 'AWAITING_PAYMENT_PROOF' && $isRasterImage)
            || ($isRasterImage && preg_match('/\b(bayar|tf|transfer|bukti|lunas|qris)\b/i', $lowerCaption))
            || ($isRasterImage && $hasPendingUnpaidOrder && preg_match('/\b(sudah|udah|done|selesai|struk|resi|ini min|cek min)\b/i', $lowerCaption));

        if ($isPaymentProof && $isRasterImage) {
            $unpaidOrder = $session->activeOrder;
            if (! $unpaidOrder || $unpaidOrder->payment_status === PaymentStatus::PAID) {
                $unpaidOrder = PrintOrder::where('customer_phone', $phone)
                    ->where('payment_status', '!=', PaymentStatus::PAID->value)
                    ->whereNotIn('status', [OrderStatus::CANCELLED->value, OrderStatus::COMPLETED->value])
                    ->latest('id')
                    ->first();
            }

            if ($unpaidOrder) {
                $proofPath = $file->storeAs('payment-proofs', Str::uuid().'.'.$guessedExt, 'public');
                $unpaidOrder->update([
                    'payment_proof_path' => $proofPath,
                    'payment_status' => PaymentStatus::WAITING_VERIFICATION,
                ]);
                $session->update(['state' => 'IDLE', 'active_order_id' => $unpaidOrder->id]);

                $this->adminAlert->send(
                    "[BUKTI TRANSFER MASUK]\n"
                    ."Order: #{$unpaidOrder->order_code}\n"
                    ."Pelanggan: {$name} (+{$phone})\n"
                    .'Estimasi: Rp '.number_format($unpaidOrder->effectivePrice(), 0, ',', '.')
                );

                return $this->reply(
                    $phone,
                    $unpaidOrder->id,
                    "*[BUKTI PEMBAYARAN DITERIMA]*\n\n"
                    ."Terima kasih {$name}, bukti pembayaran untuk order *#{$unpaidOrder->order_code}* sudah kami terima dan sedang dicek admin.\n"
                    .'File Anda akan segera diproses cetak.'
                );
            }
        }

        // Otherwise treat as printable document / photo
        $order = null;
        if ($session->activeOrder && $session->activeOrder->status === OrderStatus::DRAFT) {
            $order = $session->activeOrder;
        }

        if (! $order) {
            $order = PrintOrder::create([
                'order_code' => PrintOrder::generateOrderCode(),
                'customer_name' => $name,
                'customer_phone' => $phone,
                'status' => OrderStatus::DRAFT,
                'payment_status' => PaymentStatus::UNPAID,
            ]);
        }

        $allowedExts = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'jpg', 'png', 'webp', 'gif', 'txt', 'rtf'];
        $ext = in_array($guessedExt, $allowedExts, true) ? $guessedExt : 'bin';
        $rawOriginal = basename(str_replace(['\\', "\0", "\r", "\n", '"'], '', (string) $file->getClientOriginalName()));
        $cleanOriginal = trim((string) preg_replace('/[^\pL\pN\s._()-]/u', '_', $rawOriginal), ". \t");
        $originalName = $cleanOriginal !== '' ? Str::limit($cleanOriginal, 180, '') : ('dokumen-'.now()->format('His').'.'.$ext);
        $storedPath = $file->storeAs("print-files/{$order->order_code}", Str::uuid().'.'.$ext, 'local');
        $absolutePath = Storage::disk('local')->path($storedPath);

        $counted = $this->pageCounter->count($absolutePath, $ext, $file->getMimeType());

        PrintFile::create([
            'print_order_id' => $order->id,
            'original_name' => $originalName,
            'stored_path' => $storedPath,
            'mime_type' => $file->getMimeType(),
            'extension' => $ext,
            'file_size' => $file->getSize() ?: 0,
            'page_count' => $counted['pages'],
            'is_page_count_estimated' => $counted['estimated'],
        ]);

        if (! empty($caption)) {
            $existingNotes = trim((string) $order->notes);
            $order->notes = $existingNotes ? "{$existingNotes}\n{$caption}" : $caption;
            $order->save();
        }

        $calc = $this->priceCalculator->recalculate($order);
        $fileCount = $order->files()->count();

        // Check if caption already specifies complete options like "warna 2 jilid"
        if (! empty($caption) && $this->hasPrintOptionKeywords($lowerCaption)) {
            return $this->applyPrintOptions($session, $order, $phone, $name, $caption, $storeName, Setting::current());
        }

        $session->update([
            'state' => 'AWAITING_OPTIONS',
            'active_order_id' => $order->id,
        ]);

        $pageNote = $counted['estimated'] ? "{$counted['pages']} hal (estimasi)" : "{$counted['pages']} halaman";

        $fileSummary = $fileCount > 1
            ? "File: *{$originalName}* ({$pageNote})\nTotal sementara: {$fileCount} file ({$calc['total_pages']} hal)"
            : "File: *{$originalName}* ({$pageNote})";

        $colorsText = PrintOption::activeFor(PrintOption::GROUP_COLOR)->pluck('label')->implode(', ') ?: 'Hitam Putih, Warna';
        $papersText = PrintOption::activeFor(PrintOption::GROUP_PAPER)->pluck('label')->implode(', ') ?: 'A4, F4 / Folio, A3';
        $bindingsText = PrintOption::activeFor(PrintOption::GROUP_BINDING)->pluck('label')->implode(', ') ?: 'Tanpa Jilid, Jilid Lakban, Jilid Spiral, Laminating';
        $deliveryNames = PrintOption::activeFor(PrintOption::GROUP_DELIVERY)
            ->pluck('label')
            ->map(fn (string $label) => (string) preg_replace('/^Antar ke\s+/i', '', $label))
            ->filter()
            ->implode(', ');
        $deliveryOptionLine = $deliveryNames !== ''
            ? "Ambil di toko, atau Antar ({$deliveryNames})"
            : 'Ambil di toko, atau Antar';

        return $this->reply(
            $phone,
            $order->id,
            "*[FILE DITERIMA • #{$order->order_code}]*\n\n"
            ."{$fileSummary}\n\n"
            ."*Pilihan yang tersedia:*\n"
            ."• Warna: {$colorsText}\n"
            ."• Kertas: {$papersText}\n"
            ."• Finishing: {$bindingsText}\n"
            ."• Pengambilan: {$deliveryOptionLine}\n\n"
            ."Mau cetak seperti apa? *Silakan balas bebas sesuai keinginanmu.*\n"
            ."_(Boleh balas santai seperti ngobrol biasa — *Asisten AI* paham tanpa harus pakai format/shortcut kaku. Contoh: *\"Warna F4 2x jilid spiral\"*, *\"BW A4 1x antar Poltekmi - Pos Satpam\"*, atau ketik *LANJUT* untuk standar Hitam Putih A4 1x)_\n\n"
            .'_Masih ada file lain? Kirim lagi sebelum membalas, atau ketik *ADMIN* jika butuh operator._'
        );
    }

    protected function hasPrintOptionKeywords(string $lowerText): bool
    {
        if (preg_match('/\b(bw|hitam putih|hitam aja|hitam saja|grayscale|monochrome|monokrom|berwarna|warna|color|a4|f4|folio|a3|jilid|dijilid|jilidin|lakban|mika|spiral|laminat\w*|rangkap|copy|kopi|eksemplar|poltekmi|mardira|pmi|polman|manufaktur|anterin|antarin|anter|antar)\b/i', $lowerText)) {
            return true;
        }

        if ($this->extractExplicitCopies($lowerText, false) !== null) {
            return true;
        }

        foreach (PrintOption::where('is_active', true)->get() as $option) {
            foreach ($option->keywordList() as $kw) {
                if (preg_match('/\b'.preg_quote($kw, '/').'\b/i', $lowerText)) {
                    return true;
                }
            }
        }

        return false;
    }

    protected function extractExplicitCopies(string $lower, bool $allowBareNumber = false): ?int
    {
        if (preg_match('/\b(\d{1,2})\s*(?:x|rangkap|kali|copy|kopi|eksemplar|set)\b/i', $lower, $m)) {
            return max(1, (int) $m[1]);
        }

        if (preg_match('/\b(?:x|rangkap|kali|copy|kopi|eksemplar|set|jumlah|jml|sebanyak|buat|jadi|ubah|ganti)\s*[:=]?\s*(\d{1,2})\b(?!\s*(?:hal|halaman|lembar|gsm|gram|rb|ribu|k)\b)/i', $lower, $m)) {
            return max(1, (int) $m[1]);
        }

        if (preg_match('/(?:^|\s)x(\d{1,2})\b/i', $lower, $m)) {
            return max(1, (int) $m[1]);
        }

        if ($allowBareNumber) {
            $cleanedForCopies = preg_replace('/\b(?:a3|a4|f4|\d{2,4}\s*(?:gsm|gram|rb|ribu|k)|\d+\s*(?:sisi|muka|hal|halaman|lembar))\b/i', '', $lower) ?? $lower;
            if (preg_match('/(?:^|\s)(\d{1,2})(?:\s|$)/', $cleanedForCopies, $m)) {
                return max(1, (int) $m[1]);
            }
        } elseif (preg_match('/^\s*(\d{1,2})\s*$/', $lower, $m)) {
            return max(1, (int) $m[1]);
        }

        return null;
    }

    protected function hasPickupSwitchKeyword(string $lowerText): bool
    {
        return (bool) preg_match('/\b(ambil di toko|ambil ditempat|ambil di tempat|ambil sendiri|pickup|batal antar|tidak jadi antar|gak jadi antar|ga jadi antar)\b/i', $lowerText);
    }

    protected function isCancelOrderIntent(string $lowerText): bool
    {
        return (bool) preg_match('/\b(batal|cancel|batalkan)\b/i', $lowerText)
            && ! preg_match('/\b(batal|hapus)\s+(jilid|antar|kirim|laminat\w*|spiral)\b/i', $lowerText);
    }

    protected function isPureRevisionIntent(string $stripped, string $lowerText): bool
    {
        if ($this->hasPrintOptionKeywords($lowerText) || $this->hasPickupSwitchKeyword($lowerText) || $this->extractExplicitCopies($lowerText, false) !== null) {
            return false;
        }

        if (in_array($stripped, ['ubah', 'ganti', 'revisi', 'koreksi', 'edit', 'salah', 'keliru', 'salah pilih', 'konfirmasi ulang', 'ubah pilihan', 'ganti pilihan', 'ubah opsi', 'ganti opsi'], true)) {
            return true;
        }

        return (bool) preg_match('/\b(salah pilih|keliru|konfirmasi ulang|mau ubah|mau ganti|minta revisi|ubah pilihan|ganti pilihan|ada yang kelewat|ada yg kelewat|masih ada tambahan|mau nambah|ketinggalan|lupa nambah)\b/i', $lowerText);
    }

    protected function hasRevisionOptionChange(string $lowerText): bool
    {
        if ($this->hasPrintOptionKeywords($lowerText) || $this->hasPickupSwitchKeyword($lowerText)) {
            return true;
        }

        return (bool) preg_match('/\b(tanpa jilid|batal jilid|hapus jilid|tidak jilid|tidak usah jilid|ga usah jilid|gak usah jilid|jangan dijilid|polos|hitam|anterin|antarin|anter|antar|kirim|kampus)\b/i', $lowerText)
            || $this->extractExplicitCopies($lowerText, false) !== null;
    }

    protected function isFinalConfirmationIntent(string $stripped, string $lowerText): bool
    {
        if ($this->hasRevisionOptionChange($lowerText) || $this->isCancelOrderIntent($lowerText) || $this->isPureRevisionIntent($stripped, $lowerText)) {
            return false;
        }

        $exact = [
            'oke', 'ok', 'oks', 'oke kak', 'oke min', 'ok min', 'ok kak',
            'sip', 'siap', 'fix', 'fix ya', 'fix min', 'deal', 'sudah', 'udah',
            'udah itu aja', 'sudah itu aja', 'itu aja', 'itu saja', 'ini saja', 'ini aja',
            'sudah ini saja', 'udah ini saja', 'cukup', 'cukup itu aja', 'pas', 'pas min', 'pas kak',
            'betul', 'benar', 'bener', 'lanjut', 'proses', 'gas', 'gasmin', 'konfirmasi',
            'cetak aja', 'jadi', 'ya', 'iya', 'iya betul', 'iya bener',
            'lajeng', 'lajengken', 'lajengkeun', 'lajengken atuh', 'lajengkeun atuh',
            'mangga', 'mangga atuh', 'mangga lajengken', 'teraskeun', 'teraskeun atuh',
            'enya', 'hayu', 'gaskeun',
        ];

        if (in_array($stripped, $exact, true)) {
            return true;
        }

        return (bool) preg_match('/^(?:oke|ok|fix|sip|siap|sudah|udah|pas|betul|bener|iya|ya|mangga|muhun|enya)\b.*(?:saja|aja|lanjut|proses|cukup|sesuai|pas|betul|bener|lajeng\w*|teraskeun)\b/i', $stripped);
    }

    protected function cancelActiveOrder(WaChatSession $session, PrintOrder $order, string $phone, string $name): array
    {
        $wasDraft = $order->status === OrderStatus::DRAFT;
        $order->update(['status' => OrderStatus::CANCELLED]);
        $session->update(['state' => 'IDLE', 'active_order_id' => null]);

        if (! $wasDraft) {
            $this->adminAlert->send(
                "[PEMBATALAN ORDER #{$order->order_code}]\n"
                ."Pelanggan: {$name} (+{$phone})\n"
                .'Status: Dibatalkan oleh pelanggan via WhatsApp.'
            );
        }

        return $this->reply(
            $phone,
            $order->id,
            "Order *#{$order->order_code}* telah dibatalkan.\n\n"
            .'Kirim file baru kapan saja jika ingin membuat order baru, atau ketik *MENU*.'
        );
    }

    protected function matchDynamicOption(string $group, string $lowerText, string $default): string
    {
        $candidates = [];
        foreach (PrintOption::activeFor($group) as $option) {
            if ($group === PrintOption::GROUP_BINDING && $option->code === 'NONE') {
                continue;
            }
            foreach ($option->keywordList() as $kw) {
                $candidates[] = ['kw' => $kw, 'code' => $option->code];
            }
        }

        usort($candidates, fn (array $a, array $b) => mb_strlen($b['kw']) <=> mb_strlen($a['kw']));

        foreach ($candidates as $candidate) {
            if (preg_match('/\b'.preg_quote($candidate['kw'], '/').'\b/i', $lowerText)) {
                return $candidate['code'];
            }
        }

        return $default;
    }

    protected function applyPrintOptions(
        WaChatSession $session,
        PrintOrder $order,
        string $phone,
        string $name,
        string $text,
        string $storeName,
        Setting $setting,
        bool $isRevision = false,
    ): array {
        $lower = strtolower($text);

        if ($this->isCancelOrderIntent($lower)) {
            return $this->cancelActiveOrder($session, $order, $phone, $name);
        }

        $colorMode = $isRevision ? ($order->color_mode ?: 'BW') : 'BW';
        if (preg_match('/\b(bw|hitam putih|hitam saja|hitam aja|grayscale|monochrome|monokrom|ga warna|gak warna|tidak warna|bukan warna|jangan warna|tanpa warna)\b/i', $lower)) {
            $colorMode = 'BW';
        } elseif (preg_match('/\b(berwarna|warna|color|full color|fullcolor)\b/i', $lower)) {
            $colorMode = 'COLOR';
        } elseif (preg_match('/\bhitam\b/i', $lower)) {
            $colorMode = 'BW';
        } else {
            $matchedColor = $this->matchDynamicOption(PrintOption::GROUP_COLOR, $lower, '');
            if ($matchedColor !== '') {
                $colorMode = $matchedColor;
            }
        }

        $paperSize = $isRevision ? ($order->paper_size ?: 'A4') : 'A4';
        if (preg_match('/\b(f4|folio)\b/i', $lower)) {
            $paperSize = 'F4';
        } elseif (preg_match('/\ba3\b/i', $lower)) {
            $paperSize = 'A3';
        } elseif (preg_match('/\ba4\b/i', $lower)) {
            $paperSize = 'A4';
        } else {
            $matchedPaper = $this->matchDynamicOption(PrintOption::GROUP_PAPER, $lower, '');
            if ($matchedPaper !== '') {
                $paperSize = $matchedPaper;
            }
        }

        $bindingType = $isRevision ? ($order->binding_type ?: 'NONE') : 'NONE';
        if (preg_match('/\b(tanpa jilid|batal jilid|hapus jilid|tidak jilid|tidak usah jilid|ga usah jilid|gak usah jilid|jangan dijilid|polos)\b/i', $lower)) {
            $bindingType = 'NONE';
        } elseif (str_contains($lower, 'spiral')) {
            $bindingType = 'SPIRAL';
        } elseif (str_contains($lower, 'laminat')) {
            $bindingType = 'LAMINATING';
        } elseif (str_contains($lower, 'jilid') || str_contains($lower, 'lakban') || str_contains($lower, 'mika')) {
            $bindingType = 'LAKBAN';
        } else {
            $matchedBinding = $this->matchDynamicOption(PrintOption::GROUP_BINDING, $lower, '');
            if ($matchedBinding !== '') {
                $bindingType = $matchedBinding;
            }
        }

        $detectedCopies = $this->extractExplicitCopies($lower, ! $isRevision);
        $copies = $detectedCopies ?? ($isRevision ? max(1, (int) $order->copies) : 1);

        if ($this->hasPickupSwitchKeyword($lower)) {
            [$pickupMethod, $deliveryCampus, $deliveryAddress] = ['PICKUP', null, null];
        } elseif (! $isRevision || $this->hasDeliveryIntent($lower)) {
            [$pickupMethod, $deliveryCampus, $deliveryAddress] = $this->detectDeliveryDetails($text);
        } else {
            $pickupMethod = $order->pickup_method ?: 'PICKUP';
            $deliveryCampus = $order->delivery_campus;
            $deliveryAddress = $order->delivery_address;
        }

        return $this->persistAndSummarizePrintOptions(
            $session,
            $order,
            $phone,
            $name,
            $text,
            $storeName,
            $setting,
            $paperSize,
            $colorMode,
            $copies,
            $bindingType,
            $pickupMethod,
            $deliveryCampus,
            $deliveryAddress,
            $isRevision
        );
    }

    /**
     * Apply AI-extracted structured options when Gemini handles natural phrasing.
     *
     * @param  array<string, mixed>  $aiOptions
     */
    protected function applyStructuredPrintOptions(
        WaChatSession $session,
        PrintOrder $order,
        string $phone,
        string $name,
        string $rawText,
        string $storeName,
        Setting $setting,
        array $aiOptions,
        bool $isRevision,
    ): array {
        $lowerRaw = strtolower($rawText);

        // Always cross-check AI extraction against deterministic keyword matchers so campus ongkir / options are never missed
        $colorMode = (string) ($aiOptions['color_code'] ?? '');
        if ($colorMode === '') {
            if (preg_match('/\b(bw|hitam putih|hitam saja|hitam aja|grayscale|monochrome|monokrom|ga warna|gak warna|tidak warna|bukan warna|jangan warna|tanpa warna)\b/i', $lowerRaw)) {
                $colorMode = 'BW';
            } elseif (preg_match('/\b(berwarna|warna|color|full color|fullcolor)\b/i', $lowerRaw)) {
                $colorMode = 'COLOR';
            } else {
                $colorMode = $isRevision ? ($order->color_mode ?: 'BW') : 'BW';
            }
        }

        $paperSize = (string) ($aiOptions['paper_code'] ?? '');
        if ($paperSize === '') {
            if (preg_match('/\b(f4|folio)\b/i', $lowerRaw)) {
                $paperSize = 'F4';
            } elseif (preg_match('/\ba3\b/i', $lowerRaw)) {
                $paperSize = 'A3';
            } elseif (preg_match('/\ba4\b/i', $lowerRaw)) {
                $paperSize = 'A4';
            } else {
                $paperSize = $isRevision ? ($order->paper_size ?: 'A4') : 'A4';
            }
        }

        $bindingType = (string) ($aiOptions['binding_code'] ?? '');
        if ($bindingType === '') {
            if (preg_match('/\b(tanpa jilid|batal jilid|hapus jilid|tidak jilid|tidak usah jilid|ga usah jilid|gak usah jilid|jangan dijilid|polos)\b/i', $lowerRaw)) {
                $bindingType = 'NONE';
            } elseif (str_contains($lowerRaw, 'spiral')) {
                $bindingType = 'SPIRAL';
            } elseif (str_contains($lowerRaw, 'laminat')) {
                $bindingType = 'LAMINATING';
            } elseif (str_contains($lowerRaw, 'jilid') || str_contains($lowerRaw, 'lakban') || str_contains($lowerRaw, 'mika')) {
                $bindingType = 'LAKBAN';
            } else {
                $bindingType = $isRevision ? ($order->binding_type ?: 'NONE') : 'NONE';
            }
        }

        $ruleCopies = $this->extractExplicitCopies($lowerRaw, false);
        $copies = isset($aiOptions['copies']) && is_int($aiOptions['copies'])
            ? max(1, $aiOptions['copies'])
            : ($ruleCopies ?? ($isRevision ? max(1, (int) $order->copies) : 1));

        $pickupMethod = $isRevision ? ($order->pickup_method ?: 'PICKUP') : 'PICKUP';
        $deliveryCampus = $isRevision ? $order->delivery_campus : null;
        $existingAddress = $isRevision && $this->isValidDeliveryAddress($order->delivery_address)
            ? $order->delivery_address
            : null;
        $deliveryAddress = $existingAddress;

        $ruleDelivery = $this->detectDeliveryDetails($rawText);

        if ($this->hasPickupSwitchKeyword($lowerRaw) || ($aiOptions['pickup_method'] ?? null) === 'PICKUP') {
            $pickupMethod = 'PICKUP';
            $deliveryCampus = null;
            $deliveryAddress = null;
        } elseif ($ruleDelivery[0] === 'DELIVERY' || ($aiOptions['pickup_method'] ?? null) === 'DELIVERY' || ! empty($aiOptions['delivery_campus'])) {
            $pickupMethod = 'DELIVERY';
            // If buyer explicitly asked to deliver to "kampus" without naming which campus, never guess silently — confirm first!
            if ($ruleDelivery[0] === 'DELIVERY' && $ruleDelivery[1] === 'OTHER') {
                $deliveryCampus = 'OTHER';
                $deliveryAddress = $ruleDelivery[2];
            } elseif ($ruleDelivery[1] && $ruleDelivery[1] !== 'OTHER') {
                $deliveryCampus = $ruleDelivery[1];
                $deliveryAddress = $this->cleanDeliveryAddress((string) ($aiOptions['delivery_address'] ?? ''))
                    ?: ($ruleDelivery[2] ?: $deliveryAddress);
            } else {
                $aiCampus = (string) ($aiOptions['delivery_campus'] ?? '');
                $deliveryCampus = ($aiCampus !== '' && $aiCampus !== 'OTHER')
                    ? $aiCampus
                    : ($deliveryCampus ?: 'OTHER');
                $deliveryAddress = $this->cleanDeliveryAddress((string) ($aiOptions['delivery_address'] ?? ''))
                    ?: ($ruleDelivery[2] ?: $deliveryAddress);
            }
        } elseif ($pickupMethod === 'DELIVERY' && ! $this->isValidDeliveryAddress($deliveryAddress)) {
            $deliveryAddress = null;
        }

        return $this->persistAndSummarizePrintOptions(
            $session,
            $order,
            $phone,
            $name,
            $rawText,
            $storeName,
            $setting,
            $paperSize,
            $colorMode,
            $copies,
            $bindingType,
            $pickupMethod,
            $deliveryCampus,
            $deliveryAddress,
            $isRevision
        );
    }

    protected function persistAndSummarizePrintOptions(
        WaChatSession $session,
        PrintOrder $order,
        string $phone,
        string $name,
        string $text,
        string $storeName,
        Setting $setting,
        string $paperSize,
        string $colorMode,
        int $copies,
        string $bindingType,
        string $pickupMethod,
        ?string $deliveryCampus,
        ?string $deliveryAddress,
        bool $isRevision,
    ): array {
        $notePrefix = $isRevision ? 'Revisi buyer' : 'Instruksi buyer';
        $sanitizedAddress = $this->cleanDeliveryAddress($deliveryAddress);

        $order->update([
            'customer_name' => $name,
            'paper_size' => $paperSize,
            'color_mode' => $colorMode,
            'copies' => $copies,
            'binding_type' => $bindingType,
            'pickup_method' => $pickupMethod,
            'delivery_campus' => $deliveryCampus,
            'delivery_address' => $sanitizedAddress,
            'notes' => trim(($order->notes ? $order->notes."\n" : '')."{$notePrefix}: {$text}"),
        ]);

        $calc = $this->priceCalculator->recalculate($order);
        $needsDeliveryDetail = $pickupMethod === 'DELIVERY' && ($deliveryCampus === 'OTHER' || empty($deliveryCampus));

        if ($needsDeliveryDetail) {
            $session->update([
                'state' => 'AWAITING_DELIVERY_LOCATION',
                'active_order_id' => $order->id,
            ]);

            $priceFormatted = 'Rp '.number_format($calc['estimated_price'], 0, ',', '.');
            $campusChoices = $this->campusChoicesBulletText();

            return $this->reply(
                $phone,
                $order->id,
                "Sip, cetak *{$order->colorLabel()} {$paperSize}* ({$copies}x, {$order->bindingLabel()}) sudah dicatat — estimasi cetak *{$priceFormatted}*.\n\n"
                ."Mau diantar ke kampus mana ya? Tersedia untuk:\n{$campusChoices}\n\n"
                .'Balas dengan nama kampus & titik temunya (contoh: *Poltekmi - Titip di Satpam*), atau ketik *Ambil di toko* jika ingin ambil di tempat.'
            );
        }

        // Hold at AWAITING_FINAL_CONFIRM before generating QRIS / notifying admin
        $session->update([
            'state' => 'AWAITING_FINAL_CONFIRM',
            'active_order_id' => $order->id,
        ]);

        $priceFormatted = 'Rp '.number_format($calc['estimated_price'], 0, ',', '.');
        $hasEstimatedPages = $order->files()->where('is_page_count_estimated', true)->exists();
        $deliveryLine = $pickupMethod === 'DELIVERY'
            ? $order->campusLabel().($deliveryAddress ? " ({$deliveryAddress})" : '')
            : 'Ambil di Toko';
        $feeNote = ($pickupMethod === 'DELIVERY' && $calc['delivery_fee'] > 0)
            ? ' (termasuk ongkir Rp '.number_format($calc['delivery_fee'], 0, ',', '.').')'
            : '';

        $introLine = $isRevision
            ? "Sip, pilihannya sudah saya perbarui untuk order *#{$order->order_code}*:"
            : "Sip, dicatat dulu ya untuk order *#{$order->order_code}*:";

        return $this->reply(
            $phone,
            $order->id,
            "{$introLine}\n\n"
            ."• {$order->files()->count()} dokumen ({$calc['total_pages']} hal".($hasEstimatedPages ? ' estimasi' : '').")\n"
            ."• Cetak: *{$order->colorLabel()} {$paperSize}* ({$copies}x) • {$order->bindingLabel()}\n"
            ."• Pengambilan: {$deliveryLine}\n"
            ."• Estimasi Total: *{$priceFormatted}*{$feeNote}\n\n"
            ."Apakah sudah ini saja atau ada perubahan/tambahan lagi?\n"
            .'_Jika masih ada yang mau diubah langsung balas saja. Kalau sudah pas, balas *OKE* / *FIX* biar langsung kami proses & kirim info bayarnya._'
        );
    }

    protected function finalizeConfirmedOrder(
        WaChatSession $session,
        PrintOrder $order,
        string $phone,
        string $name,
        string $storeName,
        Setting $setting,
    ): array {
        $wasAlreadyConfirmed = $order->confirmed_at !== null;

        $order->update([
            'customer_name' => $name,
            'status' => OrderStatus::PENDING_CONFIRMATION,
            'confirmed_at' => $order->confirmed_at ?? now(),
        ]);

        $calc = $this->priceCalculator->recalculate($order);
        $session->update([
            'state' => 'AWAITING_PAYMENT_PROOF',
            'active_order_id' => $order->id,
        ]);

        $priceFormatted = 'Rp '.number_format($calc['estimated_price'], 0, ',', '.');
        $hasEstimatedPages = $order->files()->where('is_page_count_estimated', true)->exists();
        $deliveryLine = $order->pickup_method === 'DELIVERY'
            ? $order->campusLabel().($order->delivery_address ? " ({$order->delivery_address})" : '')
            : 'Ambil di Toko';

        $alertTag = $wasAlreadyConfirmed ? "[REVISI ORDER #{$order->order_code}]" : "[ORDER PRINT BARU #{$order->order_code}]";
        $this->adminAlert->send(
            "{$alertTag}\n"
            ."Pelanggan: {$name} (+{$phone})\n"
            ."File: {$order->files()->count()} file | {$calc['total_pages']} hal".($hasEstimatedPages ? ' (estimasi)' : '')."\n"
            ."Spesifikasi: {$order->colorLabel()} {$order->paper_size} | {$order->copies}x | {$order->bindingLabel()}\n"
            ."Pengambilan: {$deliveryLine}\n"
            ."Estimasi: {$priceFormatted}\n"
            ."WA: https://wa.me/{$phone}"
        );

        $paymentText = $setting->formattedPaymentText();
        $paymentNote = $paymentText !== ''
            ? "\n\n{$paymentText}\n_Kirim foto bukti transfer di sini, atau bayar saat ambil/antar._"
            : "\n\nBayar saat ambil/antar, atau kirim foto bukti transfer di chat ini.";

        $feeNote = ($order->pickup_method === 'DELIVERY' && $calc['delivery_fee'] > 0)
            ? ' (termasuk ongkir Rp '.number_format($calc['delivery_fee'], 0, ',', '.').')'
            : '';

        $extra = [];
        if ($setting->qris_image_path) {
            $extra['reply_image_url'] = asset('storage/'.$setting->qris_image_path);
            $extra['reply_image_caption'] = "QRIS {$storeName} (#{$order->order_code}) — {$priceFormatted}";
        }

        $headerTitle = $wasAlreadyConfirmed
            ? "*[RINGKASAN ORDER DIPERBARUI • #{$order->order_code}]*"
            : "*[RINGKASAN ORDER • #{$order->order_code}]*";

        $webUrl = $this->publicWebUrl();

        return $this->reply(
            $phone,
            $order->id,
            "{$headerTitle}\n\n"
            ."{$order->files()->count()} dokumen ({$calc['total_pages']} hal".($hasEstimatedPages ? ' estimasi' : '').")\n"
            ."Cetak: *{$order->colorLabel()} {$order->paper_size}* ({$order->copies}x) • {$order->bindingLabel()}\n"
            ."Pengambilan: {$deliveryLine}\n\n"
            ."Estimasi Total: *{$priceFormatted}*{$feeNote}"
            .$paymentNote."\n\n"
            ."*Ada yang keliru atau mau diubah?*\n"
            ."Balas langsung perubahannya (misal: _tambah jilid_, _ganti F4_, _jadi 2 rangkap_, _ambil di toko_), atau ketik *UBAH* / *BATAL*.\n\n"
            ."Order masuk ke antrean *{$storeName}*.\n"
            ."🌐 Lacak antrean di Web: {$webUrl}/?code={$order->order_code}\n"
            .'_Ketik *CEK* untuk pantau status, atau *0* / *MENU*._',
            $extra
        );
    }

    /**
     * Dispatch structured Gemini intent safely into Laravel's verified workflow engine.
     *
     * @param  array{intent: string, options: array<string, mixed>, reply_text: string}  $ai
     */
    protected function dispatchGeminiResult(
        array $ai,
        WaChatSession $session,
        string $phone,
        string $name,
        string $rawText,
        string $storeName,
        Setting $setting,
    ): array {
        $intent = $ai['intent'];
        $options = $ai['options'];
        $replyText = $ai['reply_text'];
        $activeOrder = $session->activeOrder;

        return match ($intent) {
            'MENU' => $this->reply($phone, $session->active_order_id, $this->getMainMenuText($name, $storeName, $setting)),
            'PRICE_LIST' => $this->reply($phone, $session->active_order_id, $this->getTariffListText($storeName, $setting)),
            'CHECK_STATUS' => $this->lookupLatestOrdersByPhone($phone, $name, $storeName, $setting),
            'PAYMENT_INFO' => $this->replyPaymentInstructions($session, $phone, $name, $storeName, $setting),
            'HUMAN_ADMIN' => $this->startHumanHandoffFlow($session, $phone, $name, $rawText, $storeName),
            'CONFIRM_ORDER' => match (true) {
                $activeOrder && in_array($activeOrder->status, [OrderStatus::DRAFT, OrderStatus::PENDING_CONFIRMATION], true) => $this->finalizeConfirmedOrder($session, $activeOrder, $phone, $name, $storeName, $setting),
                default => $this->reply($phone, $session->active_order_id, $replyText ?: $this->getFallbackText($name, $storeName, $session, $rawText)),
            },
            'CANCEL_ORDER' => match (true) {
                $activeOrder && in_array($activeOrder->status, [OrderStatus::DRAFT, OrderStatus::PENDING_CONFIRMATION], true) => $this->cancelActiveOrder($session, $activeOrder, $phone, $name),
                $activeOrder && in_array($activeOrder->status, [OrderStatus::QUEUED, OrderStatus::PRINTING, OrderStatus::READY], true) => $this->reply(
                    $phone,
                    $activeOrder->id,
                    "Order *#{$activeOrder->order_code}* saat ini sudah berstatus *{$activeOrder->status->label()}*.\n\n"
                    .'Untuk pembatalan mendadak, silakan ketik *ADMIN* agar langsung dibantu operator.'
                ),
                default => $this->reply($phone, $session->active_order_id, $replyText ?: $this->getFallbackText($name, $storeName, $session, $rawText)),
            },
            'ASK_REVISION_HELP' => match (true) {
                $activeOrder && in_array($activeOrder->status, [OrderStatus::DRAFT, OrderStatus::PENDING_CONFIRMATION], true) => tap(
                    $this->reply(
                        $phone,
                        $activeOrder->id,
                        $replyText !== ''
                            ? $replyText
                            : "Boleh banget Kak, silakan langsung tulis bagian mana yang mau diubah untuk order *#{$activeOrder->order_code}* (misal: *Warna F4 2x jilid*, *Tambah jilid spiral*, atau *Ambil di toko*), atau ketik *BATAL*."
                    ),
                    fn () => $session->update(['state' => 'AWAITING_REVISION_OPTIONS'])
                ),
                $activeOrder && in_array($activeOrder->status, [OrderStatus::QUEUED, OrderStatus::PRINTING, OrderStatus::READY], true) => $this->reply(
                    $phone,
                    $activeOrder->id,
                    "Order *#{$activeOrder->order_code}* saat ini sudah berstatus *{$activeOrder->status->label()}*.\n\n"
                    .'Silakan ketik *ADMIN* untuk koordinasi perubahan dengan operator.'
                ),
                default => $this->reply($phone, $session->active_order_id, $replyText ?: $this->getFallbackText($name, $storeName, $session, $rawText)),
            },
            'SET_DELIVERY' => match (true) {
                $session->state === 'AWAITING_DELIVERY_LOCATION' && $activeOrder && ($options['pickup_method'] ?? null) !== 'PICKUP' => $this->applyDeliveryLocation($session, $activeOrder, $phone, $name, $rawText),
                $activeOrder && in_array($activeOrder->status, [OrderStatus::DRAFT, OrderStatus::PENDING_CONFIRMATION], true) => $this->applyStructuredPrintOptions(
                    $session,
                    $activeOrder,
                    $phone,
                    $name,
                    $rawText,
                    $storeName,
                    $setting,
                    $options,
                    $session->state !== 'AWAITING_OPTIONS' || $activeOrder->status !== OrderStatus::DRAFT
                ),
                default => $this->reply($phone, $session->active_order_id, $replyText ?: $this->getFallbackText($name, $storeName, $session, $rawText)),
            },
            'APPLY_OPTIONS', 'REVISE_ORDER' => match (true) {
                $activeOrder && in_array($activeOrder->status, [OrderStatus::DRAFT, OrderStatus::PENDING_CONFIRMATION], true) => $this->applyStructuredPrintOptions(
                    $session,
                    $activeOrder,
                    $phone,
                    $name,
                    $rawText,
                    $storeName,
                    $setting,
                    $options,
                    $session->state !== 'AWAITING_OPTIONS' || $activeOrder->status !== OrderStatus::DRAFT
                ),
                $activeOrder && in_array($activeOrder->status, [OrderStatus::QUEUED, OrderStatus::PRINTING, OrderStatus::READY], true) => $this->reply(
                    $phone,
                    $activeOrder->id,
                    "Order *#{$activeOrder->order_code}* saat ini sudah berstatus *{$activeOrder->status->label()}*.\n\n"
                    .'Silakan ketik *ADMIN* jika ingin mengubah detail order ini.'
                ),
                default => $this->reply($phone, $session->active_order_id, $replyText ?: $this->getFallbackText($name, $storeName, $session, $rawText)),
            },
            default => $this->reply($phone, $session->active_order_id, $replyText ?: $this->getFallbackText($name, $storeName, $session, $rawText)),
        };
    }

    protected function hasDeliveryIntent(string $lowerText): bool
    {
        if (preg_match('/\b(poltekmi|mardira|pmi|polman|manufaktur|anterin|antarin|anter|antar|kirim|kampus)\b/i', $lowerText)) {
            return true;
        }

        return $this->matchDynamicOption(PrintOption::GROUP_DELIVERY, $lowerText, '') !== '';
    }

    /**
     * @return array{0: string, 1: ?string, 2: ?string}
     */
    protected function detectDeliveryDetails(string $text): array
    {
        $lower = strtolower($text);

        $campus = null;
        if (preg_match('/\b(poltekmi|mardira|pmi)\b/i', $lower)) {
            $campus = 'POLTEKMI';
        } elseif (preg_match('/\b(polman|manufaktur)\b/i', $lower)) {
            $campus = 'POLMAN';
        } else {
            $matchedDelivery = $this->matchDynamicOption(PrintOption::GROUP_DELIVERY, $lower, '');
            if ($matchedDelivery !== '') {
                $campus = $matchedDelivery;
            }
        }

        $wantsDelivery = $campus !== null
            || str_contains($lower, 'antar')
            || str_contains($lower, 'anter')
            || str_contains($lower, 'kampus')
            || str_contains($lower, 'kirim');

        if (! $wantsDelivery) {
            return ['PICKUP', null, null];
        }

        $deliveryCampus = $campus ?? 'OTHER';
        $addressNote = null;

        if (preg_match('/(?:titip\s*(?:di|ke)?\s*[a-z0-9]+|gedung|ruang|lab|bengkel|pos|lobby|gerbang|parkiran|kelas|lantai|lt\.|depan|di\s*[a-z0-9]+|[-:])\s*(.*)$/i', $text, $match)) {
            $addressNote = $this->cleanDeliveryAddress($match[0]);
        }

        return ['DELIVERY', $deliveryCampus, $addressNote];
    }

    protected function isValidDeliveryAddress(?string $address): bool
    {
        $clean = trim((string) $address, " \t\n\r\0\x0B.,!?-:");
        if ($clean === '' || mb_strlen($clean) < 3) {
            return false;
        }

        $lower = strtolower($clean);
        $junk = [
            'yoi', 'yoii', 'yoiii', 'ya', 'yaa', 'iya', 'iyaa', 'ok', 'oke', 'okay',
            'sip', 'siap', 'min', 'kak', 'mas', 'mba', 'mbak', 'halo', 'hai', 'tes', 'test',
            'kampus', 'di kampus', 'ke kampus', 'antar', 'anter', 'anterin',
        ];

        return ! in_array($lower, $junk, true);
    }

    protected function cleanDeliveryAddress(?string $address): ?string
    {
        $trimmed = trim((string) $address, " \t\n\r\0\x0B.,!?-:");

        return $this->isValidDeliveryAddress($trimmed) ? $trimmed : null;
    }

    protected function campusChoicesBulletText(): string
    {
        $options = PrintOption::activeFor(PrintOption::GROUP_DELIVERY);
        if ($options->isEmpty()) {
            return "• *Poltekmi* (Politeknik Mardira Indonesia)\n• *Polman* (Politeknik Manufaktur Bandung Majalengka)";
        }

        return $options->map(function (PrintOption $opt): string {
            $cleanLabel = trim((string) preg_replace('/^Antar ke\s+/i', '', $opt->label));
            $tariff = PrintTariff::where('category', 'DELIVERY')
                ->where('is_active', true)
                ->whereIn('code', [$opt->code, 'DELIVERY_'.$opt->code])
                ->first();
            $fee = $tariff && $tariff->price > 0
                ? ' (ongkir Rp '.number_format($tariff->price, 0, ',', '.').')'
                : ($tariff && $tariff->price === 0 ? ' (Gratis)' : '');

            return "• *{$cleanLabel}*{$fee}";
        })->implode("\n");
    }

    protected function applyDeliveryLocation(
        WaChatSession $session,
        PrintOrder $order,
        string $phone,
        string $name,
        string $text,
    ): array {
        [$pickupMethod, $deliveryCampus, $deliveryAddress] = $this->detectDeliveryDetails('antar '.$text);
        $cleanRawAddress = $this->cleanDeliveryAddress($text);

        if ($deliveryCampus === 'OTHER') {
            $campusChoices = $this->campusChoicesBulletText();

            return $this->reply(
                $phone,
                $order->id,
                "Maaf Kak, boleh disebutkan dulu nama kampusnya agar ongkir & tujuan pas?\n\n"
                ."{$campusChoices}\n\n"
                .'Balas nama kampus + titik temunya ya (contoh: *Poltekmi - Titip di Satpam*), atau ketik *Ambil di toko*.'
            );
        }

        $finalAddress = $deliveryAddress ?: $cleanRawAddress;

        $order->update([
            'pickup_method' => 'DELIVERY',
            'delivery_campus' => $deliveryCampus,
            'delivery_address' => $finalAddress,
        ]);

        $calc = $this->priceCalculator->recalculate($order);
        $session->update(['state' => 'AWAITING_FINAL_CONFIRM']);

        $priceFormatted = 'Rp '.number_format($calc['estimated_price'], 0, ',', '.');
        $feeNote = $calc['delivery_fee'] > 0
            ? ' (termasuk ongkir Rp '.number_format($calc['delivery_fee'], 0, ',', '.').')'
            : '';
        $spotText = $finalAddress ? " ({$finalAddress})" : '';

        return $this->reply(
            $phone,
            $order->id,
            "Siap, tujuan antar *#{$order->order_code}* dicatat ke *{$order->campusLabel()}*{$spotText}.\n\n"
            ."Estimasi Total: *{$priceFormatted}*{$feeNote}\n\n"
            ."Apakah sudah ini saja atau masih ada perubahan/tambahan lagi?\n"
            .'_Kalau sudah pas, balas *OKE* / *FIX* biar langsung kami proses & kirim info bayarnya._'
        );
    }

    protected function lookupOrderByCode(string $orderCode, string $phone, string $storeName, Setting $setting): array
    {
        $order = PrintOrder::with('files')->where('order_code', $orderCode)->first();
        if (! $order) {
            return $this->reply($phone, null, "Order *#{$orderCode}* tidak ditemukan di sistem {$storeName}.");
        }

        return $this->reply($phone, $order->id, $this->formatOrderStatusText($order, $storeName, $setting));
    }

    protected function lookupLatestOrdersByPhone(string $phone, string $name, string $storeName, Setting $setting): array
    {
        $orders = PrintOrder::where('customer_phone', $phone)
            ->where('status', '!=', OrderStatus::DRAFT->value)
            ->latest('id')
            ->limit(3)
            ->get();

        if ($orders->isEmpty()) {
            return $this->reply(
                $phone,
                null,
                "Halo {$name}, belum ada order aktif untuk nomor ini.\n\n"
                ."Kirim file (PDF / DOCX / foto) langsung di chat ini untuk mulai order.\n\n"
                .'_Ketik *0* atau *MENU* untuk kembali._'
            );
        }

        if ($orders->count() === 1) {
            return $this->reply($phone, $orders->first()->id, $this->formatOrderStatusText($orders->first(), $storeName, $setting));
        }

        $lines = ["*[STATUS ORDER TERAKHIR - {$storeName}]*\n"];
        foreach ($orders as $idx => $order) {
            $num = $idx + 1;
            $price = 'Rp '.number_format($order->effectivePrice(), 0, ',', '.');
            $lines[] = "*{$num}. #{$order->order_code}* — *{$order->status->label()}*\n{$order->colorLabel()} {$order->paper_size} ({$order->total_pages} hal, {$order->copies}x) • {$price}\n";
        }
        $lines[] = '_Ketik *0* atau *MENU* untuk kembali._';

        return $this->reply($phone, $orders->first()->id, implode("\n", $lines));
    }

    protected function replyPaymentInstructions(
        WaChatSession $session,
        string $phone,
        string $name,
        string $storeName,
        Setting $setting,
    ): array {
        $unpaidOrder = $session->activeOrder;
        if (! $unpaidOrder || $unpaidOrder->payment_status === PaymentStatus::PAID || $unpaidOrder->status === OrderStatus::DRAFT) {
            $unpaidOrder = PrintOrder::where('customer_phone', $phone)
                ->where('status', '!=', OrderStatus::DRAFT->value)
                ->where('status', '!=', OrderStatus::CANCELLED->value)
                ->where('payment_status', '!=', PaymentStatus::PAID->value)
                ->latest('id')
                ->first();
        }

        if ($unpaidOrder) {
            $session->update([
                'state' => 'AWAITING_PAYMENT_PROOF',
                'active_order_id' => $unpaidOrder->id,
            ]);
        }

        $lines = ["*[PEMBAYARAN - {$storeName}]*\n"];

        if ($unpaidOrder) {
            $totalFormatted = 'Rp '.number_format($unpaidOrder->effectivePrice(), 0, ',', '.');
            $lines[] = "Tagihan *#{$unpaidOrder->order_code}*: *{$totalFormatted}* ({$unpaidOrder->payment_status->label()})";
        } else {
            $lines[] = "Halo {$name}, berikut info pembayaran *{$storeName}*:";
        }

        $paymentText = $setting->formattedPaymentText();
        if ($paymentText !== '') {
            $lines[] = "\n{$paymentText}";
        } else {
            $lines[] = "\nBisa bayar tunai saat ambil/antar atau minta rekening ke admin.";
        }

        $extra = [];
        if ($setting->qris_image_path) {
            $lines[] = "\n*QRIS:* Terlampir bersama pesan ini.";
            $extra['reply_image_url'] = asset('storage/'.$setting->qris_image_path);
            $extra['reply_image_caption'] = $unpaidOrder
                ? "QRIS {$storeName} (#{$unpaidOrder->order_code}) — Rp ".number_format($unpaidOrder->effectivePrice(), 0, ',', '.')
                : "QRIS {$storeName}";
        }

        $lines[] = "\nSetelah bayar, kirim *foto bukti transfer* di chat ini ya.";
        $lines[] = '_Ketik *0* atau *MENU* untuk kembali._';

        return $this->reply($phone, $unpaidOrder?->id, implode("\n", $lines), $extra);
    }

    protected function formatOrderStatusText(PrintOrder $order, string $storeName, Setting $setting): string
    {
        $price = 'Rp '.number_format($order->effectivePrice(), 0, ',', '.');
        $queuePosition = 0;

        if ($order->status === OrderStatus::QUEUED || $order->status === OrderStatus::PENDING_CONFIRMATION) {
            $queuePosition = PrintOrder::whereIn('status', [OrderStatus::QUEUED->value, OrderStatus::PRINTING->value])
                ->where('id', '<=', $order->id)
                ->count();
        }

        $mapsUrl = $setting->mapsLink();
        $trackUrl = $this->publicWebUrl().'/?code='.$order->order_code;

        return "*[STATUS ORDER • #{$order->order_code}]*\n\n"
            ."Status: *{$order->status->label()}*"
            .($queuePosition > 0 ? " (Antrean #{$queuePosition})" : '')."\n"
            ."Rincian: {$order->colorLabel()} {$order->paper_size} • {$order->total_pages} hal ({$order->copies}x) • {$order->bindingLabel()}\n"
            ."Total: *{$price}* ({$order->payment_status->label()})"
            .($order->status === OrderStatus::READY && $setting->store_address ? "\n\nLokasi ambil: {$setting->store_address}" : '')
            .($order->status === OrderStatus::READY && $order->pickup_method !== 'DELIVERY' && $mapsUrl ? "\nMaps: {$mapsUrl}" : '')
            ."\n\n🌐 Pantau antrean di Web: {$trackUrl}"
            ."\n_Ketik *CHAT ADMIN* jika ada perubahan, atau *0* / *MENU* untuk kembali._";
    }

    protected function getTariffListText(string $storeName, Setting $setting): string
    {
        $tariffs = PrintTariff::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $categoryLabels = [
            'PRINT' => '*Cetak & Foto*',
            'FINISHING' => '*Finishing & Jilid*',
            'DELIVERY' => '*Antar Kampus*',
        ];

        $lines = ["*[DAFTAR HARGA {$storeName}]*"];
        $grouped = $tariffs->groupBy('category');

        foreach ($grouped as $category => $items) {
            if ($items->isEmpty()) {
                continue;
            }

            $lines[] = '';
            if (isset($categoryLabels[$category])) {
                $lines[] = $categoryLabels[$category];
            }

            foreach ($items as $tariff) {
                $price = ($tariff->price === 0 && $tariff->category === 'DELIVERY')
                    ? 'GRATIS'
                    : 'Rp '.number_format($tariff->price, 0, ',', '.').'/'.$tariff->unit_label;
                $lines[] = "• {$tariff->name}: *{$price}*";
            }
        }

        $hours = $setting->operationalHoursLabel();
        $webUrl = $this->publicWebUrl();
        $lines[] = '';
        $lines[] = "Jam buka: {$hours}";
        $lines[] = "🌐 *Hitung simulasi estimasi & lacak antrean di Web:* {$webUrl}";
        $lines[] = 'Langsung kirim file di chat ini untuk hitung estimasi otomatis.';
        $lines[] = "\n_Ketik *0* atau *MENU* untuk kembali._";

        return implode("\n", $lines);
    }

    protected function getMainMenuText(string $name, string $storeName, Setting $setting): string
    {
        $hours = $setting->operationalHoursLabel();
        $webUrl = $this->publicWebUrl();

        return "Halo *{$name}*! Selamat datang di *{$storeName}* ({$hours}).\n\n"
            ."Perkenalkan, saya *Asisten AI {$storeName}* 🤖 yang bertugas membantu melayani pemesanan print Anda (bukan admin manusia langsung).\n"
            ."Gak perlu terpaku shortcut — ngobrol santai pakai bahasa sehari-hari (Indonesia/Sunda) juga langsung saya pahami kok!\n\n"
            ."Langsung kirim file *PDF / DOCX / foto* di chat ini, tanya apa saja bebas, atau pilih menu cepat:\n\n"
            .$this->quickMenuOptionsBlock()."\n\n"
            ."🌐 *Web {$storeName}:* {$webUrl}\n"
            ."_Fungsi web: cek tarif, hitung simulasi estimasi harga cetak, & lacak antrean order._\n\n"
            .'_Balas angka *1–5*, ketik *HARGA*, *CEK*, *BAYAR*, atau *ADMIN* kapan saja untuk bicara dengan operator._';
    }

    protected function quickMenuOptionsBlock(): string
    {
        return "*[1] Kirim File & Order Print*\n"
            ."*[2] Cek Daftar Harga*\n"
            ."*[3] Cek Status Antrean*\n"
            ."*[4] Pembayaran & Konfirmasi Transfer*\n"
            .'*[5] Chat dengan Admin (Operator Manusia)*';
    }

    protected function publicWebUrl(): string
    {
        return rtrim((string) config('app.url'), '/') ?: url('/');
    }

    protected function getFallbackText(string $name, string $storeName, ?WaChatSession $session = null, string $incomingText = ''): string
    {
        $trimmedName = trim($name);
        $firstName = ($trimmedName !== '' && strcasecmp($trimmedName, 'Pelanggan') !== 0)
            ? trim((string) strtok($trimmedName, ' '))
            : 'Kak';
        $lower = strtolower(trim($incomingText));
        $activeOrder = $session?->activeOrder;
        $orderCode = $activeOrder?->order_code;

        $nextHintId = match (true) {
            $activeOrder && $session?->state === 'AWAITING_REVISION_OPTIONS' => "\n\nKalau masih ada yang mau diubah untuk order *#{$orderCode}*, langsung ketik saja ya (atau balas *OKE* / *FIX* kalau ternyata sudah pas).",
            $activeOrder && $session?->state === 'AWAITING_FINAL_CONFIRM' => "\n\nDraf order *#{$orderCode}* tinggal balas *OKE* / *FIX* kalau sudah pas semua, atau langsung tulis kalau ada yang mau diubah.",
            $activeOrder && $session?->state === 'AWAITING_OPTIONS' && $activeOrder->status === OrderStatus::DRAFT => "\n\nUntuk order *#{$orderCode}*, tinggal balas mau cetak seperti apa ya (misal: *Warna A4 2x jilid*, atau *LANJUT*).",
            default => '',
        };

        if ($lower !== '' && preg_match('/\b(maneh|urang|teu|tiasa|sabaraha|kumaha|punten|atuh|deui|nuhun|bade|naon|muhun)\b/i', $lower)) {
            $sundaHint = match (true) {
                $activeOrder && $session?->state === 'AWAITING_REVISION_OPTIONS' => "\n\nSok bade ngarobih naon tina pesenan *#{$orderCode}*? Sebutkeun wae langsung, atanapi bales *OKE* / *FIX* upami parantos pas.",
                $activeOrder && $session?->state === 'AWAITING_FINAL_CONFIRM' => "\n\nPesenan *#{$orderCode}* kantun bales *OKE* / *FIX* upami parantos pas sadayana, atanapi mangga sebutkeun upami aya nu bade ditambahkeun.",
                $activeOrder && $session?->state === 'AWAITING_OPTIONS' && $activeOrder->status === OrderStatus::DRAFT => "\n\nKanggo *#{$orderCode}*, mangga pilih bade cetak kumaha (conto: *Warna A4 2x jilid*, atanapi *LANJUT*).",
                default => "\n\nMangga kirim file PDF / DOCX / foto upami bade ngeprint, atanapi ketik *HARGA* kanggo ningal tarifna.",
            };

            return "Muhun tiasa pisan Kang/Teh {$firstName}, mangga nyariosna santai wae 😊{$sundaHint}";
        }

        if ($lower !== '' && preg_match('/\b(ongkir\w*|ongkos|antar|anter|kirim|kampus|poltekmi|polman)\b/i', $lower) && (str_contains($incomingText, '?') || preg_match('/\b(berapa|brp|kena|sabaraha|ada|gratis)\b/i', $lower))) {
            return "Untuk pengantaran kampus di {$storeName}, ongkirnya:\n\n"
                .$this->campusChoicesBulletText()
                .($nextHintId !== '' ? $nextHintId : "\n\nMau sekalian kirim file atau lanjut proses?");
        }

        if ($lower !== '' && preg_match('/\b(gamau|gak mau|ga mau|belum transfer|cash|tunai|cod)\b/i', $lower)) {
            return "Santai saja Kak {$firstName} 😊 Di *{$storeName}* bisa bayar *cash/tunai langsung saat ambil di toko atau saat diantar (COD)* kok, jadi gak harus transfer dulu."
                .($nextHintId !== '' ? $nextHintId : "\n\nAda lagi yang mau dibantu, Kak?");
        }

        if ($session?->state === 'AWAITING_FINAL_CONFIRM' && $activeOrder) {
            return "Siap Kak {$firstName}, draf order *#{$activeOrder->order_code}* sudah siap diproses nih.\n\n"
                ."• Balas *OKE* / *FIX* kalau sudah pas semua (nanti langsung kami kirim info bayarnya)\n"
                ."• Atau langsung tulis kalau masih ada yang mau ditambah/diubah\n"
                .'• Ketik *BATAL* kalau mau membatalkan.';
        }

        if ($session?->state === 'AWAITING_REVISION_OPTIONS' && $activeOrder) {
            return "Boleh Kak {$firstName}, silakan langsung tulis perubahan yang diinginkan untuk order *#{$activeOrder->order_code}* (misal: *tambah jilid*, *ganti F4*, *2 rangkap*, atau *ambil di toko*).\n\n"
                .'_Atau balas *OKE* / *FIX* kalau ternyata sudah pas semua, atau *BATAL*._';
        }

        if ($session?->state === 'AWAITING_OPTIONS' && $activeOrder && $activeOrder->status === OrderStatus::DRAFT) {
            return "Halo Kak {$firstName}, file untuk order *#{$activeOrder->order_code}* sudah masuk ya.\n\n"
                ."Tinggal balas mau cetak seperti apa (contoh: *Warna A4 2x jilid*, atau *LANJUT* untuk standar Hitam Putih A4 1x).\n"
                .'_Ketik *BATAL* untuk batal, atau *ADMIN* jika butuh bantuan._';
        }

        if ($session?->state === 'AWAITING_PAYMENT_PROOF' && $activeOrder && $activeOrder->status === OrderStatus::PENDING_CONFIRMATION) {
            return "Order *#{$activeOrder->order_code}* masih aktif Kak {$firstName}.\n\n"
                ."• Kirim *foto bukti transfer* jika sudah transfer (atau bisa bayar tunai pas ambil/antar)\n"
                ."• Tulis perubahan jika masih ada yang mau direvisi (misal: *tambah jilid*, *ganti F4*, *2 rangkap*)\n"
                .'• Ketik *CEK* untuk status, *BATAL* untuk batal, atau *ADMIN*.';
        }

        $webUrl = $this->publicWebUrl();

        return "Halo Kak {$firstName}! Saya *Asisten AI {$storeName}* 🤖 yang bertugas melayani pesanan print Anda (bukan admin manusia langsung).\n\n"
            ."Gak perlu terpaku shortcut — ngobrol santai pakai bahasa sehari-hari juga langsung saya pahami kok.\n\n"
            ."Langsung kirim *file PDF / DOCX / foto* di chat ini untuk order print, tanya apa saja bebas, atau pilih menu:\n\n"
            .$this->quickMenuOptionsBlock()."\n\n"
            ."🌐 {$webUrl} _(cek tarif, hitung simulasi biaya & lacak antrean)_\n\n"
            .'_Balas angka *1–5*, atau ketik *MENU*, *HARGA*, *CEK*, *BAYAR*, atau *ADMIN* untuk operator._';
    }

    protected function startHumanHandoffFlow(WaChatSession $session, string $phone, string $name, string $text, string $storeName): array
    {
        $this->startHumanHandoff($session);

        $this->adminAlert->send(
            "[PERMINTAAN CHAT ADMIN - SAT SET PRINT]\n"
            ."Dari: {$name} (+{$phone})\n"
            ."Pesan: {$text}\n"
            ."Status Bot: Dijeda otomatis (ketik /bot atau /selesai di WA jika selesai)\n"
            ."Balas WA: https://wa.me/{$phone}"
        );

        return $this->reply(
            $phone,
            $session->active_order_id,
            "Baik {$name}, Anda sekarang terhubung dengan *Admin {$storeName}*.\n\n"
            ."Asisten otomatis dijeda untuk percakapan ini. Silakan langsung sampaikan kebutuhan Anda, admin kami akan segera membalas.\n\n"
            .'_Untuk kembali ke asisten bot & daftar menu, ketik *MENU* atau */bot* kapan saja._',
            ['handoff' => true]
        );
    }

    public function startHumanHandoff(WaChatSession $session): void
    {
        $session->update([
            'state' => 'HUMAN_HANDOFF',
            'handoff_until' => now()->addMinutes(self::HANDOFF_TTL_MINUTES),
        ]);
    }

    public function endHumanHandoff(WaChatSession $session): void
    {
        $nextState = ($session->activeOrder && $session->activeOrder->status === OrderStatus::DRAFT)
            ? 'AWAITING_OPTIONS'
            : 'IDLE';

        $session->update([
            'state' => $nextState,
            'handoff_until' => null,
        ]);
    }

    protected function isHumanAdminRequest(string $lowerText): bool
    {
        $normalized = trim(preg_replace('/\s+/', ' ', $lowerText) ?? $lowerText);
        $stripped = rtrim($normalized, " \t\n\r\0\x0B?!.,");

        $exact = [
            '5', 'no 5', 'nomor 5', 'admin', 'min', 'cs', 'operator',
            'chat admin', 'chat dengan admin', 'chat sama admin',
            'hubungi admin', 'bicara dengan admin', 'tanya admin', 'live chat',
        ];

        if (in_array($stripped, $exact, true)) {
            return true;
        }

        if (str_starts_with($normalized, 'admin ') || str_starts_with($normalized, 'cs ')) {
            return true;
        }

        return (bool) preg_match(
            '/\b(chat|hubungi|hubungin|bicara|ngobrol|minta|mau|butuh|pilih|sambung\w*|terhubung)\b.{0,25}\b(admin|cs|operator|penjual)\b/i',
            $normalized
        );
    }

    protected function isExactShortGreeting(string $stripped): bool
    {
        return in_array($stripped, [
            '0', 'kembali', 'menu utama', 'daftar menu',
            'halo', 'hi', 'hai', 'p', 'tes', 'test',
            'menu', 'help', '/start', '/menu', 'start',
            'assalamualaikum', 'pagi', 'siang', 'sore', 'malam',
        ], true);
    }

    protected function isGreeting(string $lowerText, string $stripped): bool
    {
        return $this->isExactShortGreeting($stripped)
            || str_starts_with($lowerText, 'halo')
            || str_starts_with($lowerText, 'hai')
            || str_starts_with($lowerText, '/start')
            || str_starts_with($lowerText, '/menu')
            || str_starts_with($lowerText, 'assalamualaikum');
    }

    protected function reply(string $phone, ?int $orderId, string $text, array $extra = []): array
    {
        $setting = Setting::current();
        $closedBanner = $setting->closedBannerForBot();
        if ($closedBanner) {
            $bannerKeyword = $setting->is_force_closed
                ? 'TOKO SEDANG TUTUP SEMENTARA'
                : 'CHAT MASUK DI LUAR JAM OPERASIONAL';

            $alreadyNotifiedClosed = ChatLog::where('phone', $phone)
                ->where('direction', 'OUT')
                ->where('created_at', '>=', now()->subMinutes(60))
                ->where('message', 'like', "%{$bannerKeyword}%")
                ->exists();

            if ($alreadyNotifiedClosed) {
                $closedBanner = null;
            }
        }

        $finalText = $closedBanner ? "{$closedBanner}\n\n{$text}" : $text;

        ChatLog::create([
            'phone' => $phone,
            'sender_name' => 'Bot',
            'direction' => 'OUT',
            'message' => $finalText,
            'print_order_id' => $orderId,
        ]);

        return array_merge([
            'ok' => true,
            'reply' => $finalText,
        ], $extra);
    }
}
