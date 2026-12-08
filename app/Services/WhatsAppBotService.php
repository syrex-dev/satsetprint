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

        // 5. If waiting for delivery campus / meeting point details
        if ($session->state === 'AWAITING_DELIVERY_LOCATION' && $session->activeOrder) {
            if (! $this->isGreeting($lowerText, $stripped)) {
                return $this->applyDeliveryLocation($session, $session->activeOrder, $cleanFrom, $name, $text);
            }
        }

        // 6. If waiting for print options on active DRAFT order
        if ($session->state === 'AWAITING_OPTIONS' && $session->activeOrder && $session->activeOrder->status === OrderStatus::DRAFT) {
            if (! $this->isGreeting($lowerText, $stripped)) {
                return $this->applyPrintOptions($session, $session->activeOrder, $cleanFrom, $name, $text, $storeName, $setting);
            }
        }

        // 6. Greetings / Menu
        if ($this->isGreeting($lowerText, $stripped)) {
            return $this->reply($cleanFrom, $session->active_order_id, $this->getMainMenuText($name, $storeName, $setting));
        }

        // 7. Fallback
        return $this->reply($cleanFrom, $session->active_order_id, $this->getFallbackText($name, $storeName));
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
        $isPaymentProof = ($session->state === 'AWAITING_PAYMENT_PROOF' && $isRasterImage)
            || (($mediaType === 'image' || $isRasterImage)
                && preg_match('/\b(bayar|tf|transfer|bukti|lunas|qris)\b/i', $lowerCaption));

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

        return $this->reply(
            $phone,
            $order->id,
            "*[FILE DITERIMA • #{$order->order_code}]*\n\n"
            ."{$fileSummary}\n\n"
            ."Mau cetak seperti apa? Balas singkat saja:\n"
            ."• *LANJUT* (standar: Hitam Putih A4, 1x)\n"
            ."• *Warna A4 2x jilid*\n"
            ."• Tambah *antar Poltekmi / Polman + lokasi* jika perlu diantar\n\n"
            .'_Masih ada file lain? Kirim lagi sebelum membalas pilihan di atas._'
        );
    }

    protected function hasPrintOptionKeywords(string $lowerText): bool
    {
        if (preg_match('/\b(bw|hitam putih|warna|color|a4|f4|a3|jilid|spiral|laminating|rangkap|copy|poltekmi|mardira|polman|manufaktur)\b/i', $lowerText)) {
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

    protected function matchDynamicOption(string $group, string $lowerText, string $default): string
    {
        $options = PrintOption::activeFor($group);
        foreach ($options as $option) {
            if ($group === PrintOption::GROUP_BINDING && $option->code === 'NONE') {
                continue;
            }
            foreach ($option->keywordList() as $kw) {
                if (preg_match('/\b'.preg_quote($kw, '/').'\b/i', $lowerText)) {
                    return $option->code;
                }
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
    ): array {
        $lower = strtolower($text);

        if (preg_match('/\b(batal|cancel)\b/i', $lower)) {
            $order->update(['status' => OrderStatus::CANCELLED]);
            $session->update(['state' => 'IDLE', 'active_order_id' => null]);

            return $this->reply($phone, $order->id, "Draf order *#{$order->order_code}* telah dibatalkan. Kirim file baru kapan saja jika ingin mengulang.");
        }

        $colorMode = str_contains($lower, 'warna') || str_contains($lower, 'color')
            ? 'COLOR'
            : $this->matchDynamicOption(PrintOption::GROUP_COLOR, $lower, 'BW');

        $paperSize = 'A4';
        if (str_contains($lower, 'f4') || str_contains($lower, 'folio')) {
            $paperSize = 'F4';
        } elseif (str_contains($lower, 'a3')) {
            $paperSize = 'A3';
        } else {
            $paperSize = $this->matchDynamicOption(PrintOption::GROUP_PAPER, $lower, 'A4');
        }

        $bindingType = 'NONE';
        if (str_contains($lower, 'spiral')) {
            $bindingType = 'SPIRAL';
        } elseif (str_contains($lower, 'laminat')) {
            $bindingType = 'LAMINATING';
        } elseif (str_contains($lower, 'jilid') || str_contains($lower, 'lakban') || str_contains($lower, 'mika')) {
            $bindingType = 'LAKBAN';
        } else {
            $bindingType = $this->matchDynamicOption(PrintOption::GROUP_BINDING, $lower, 'NONE');
        }

        $copies = 1;
        if (preg_match('/\b(\d{1,2})\s*(?:x|rangkap|kali|copy|eksemplar|set)\b/i', $lower, $m)) {
            $copies = max(1, (int) $m[1]);
        } else {
            $cleanedForCopies = preg_replace('/\b(?:a3|a4|f4|\d{2,4}\s*(?:gsm|gram|rb|ribu|k)|\d+\s*(?:sisi|muka|hal|halaman|lembar))\b/i', '', $lower) ?? $lower;
            if (preg_match('/(?:^|\s)(\d{1,2})(?:\s|$)/', $cleanedForCopies, $m)) {
                $copies = max(1, (int) $m[1]);
            }
        }

        [$pickupMethod, $deliveryCampus, $deliveryAddress] = $this->detectDeliveryDetails($text);

        $order->update([
            'customer_name' => $name,
            'paper_size' => $paperSize,
            'color_mode' => $colorMode,
            'copies' => $copies,
            'binding_type' => $bindingType,
            'pickup_method' => $pickupMethod,
            'delivery_campus' => $deliveryCampus,
            'delivery_address' => $deliveryAddress,
            'status' => OrderStatus::PENDING_CONFIRMATION,
            'confirmed_at' => now(),
            'notes' => trim(($order->notes ? $order->notes."\n" : '')."Instruksi buyer: {$text}"),
        ]);

        $calc = $this->priceCalculator->recalculate($order);
        $needsDeliveryDetail = $pickupMethod === 'DELIVERY' && $deliveryCampus === 'OTHER' && empty($deliveryAddress);

        $session->update([
            'state' => $needsDeliveryDetail ? 'AWAITING_DELIVERY_LOCATION' : 'AWAITING_PAYMENT_PROOF',
            'active_order_id' => $order->id,
        ]);

        $priceFormatted = 'Rp '.number_format($calc['estimated_price'], 0, ',', '.');
        $hasEstimatedPages = $order->files()->where('is_page_count_estimated', true)->exists();
        $deliveryLine = $pickupMethod === 'DELIVERY'
            ? $order->campusLabel().($deliveryAddress ? " ({$deliveryAddress})" : '')
            : 'Ambil di Toko';

        $this->adminAlert->send(
            "[ORDER PRINT BARU #{$order->order_code}]\n"
            ."Pelanggan: {$name} (+{$phone})\n"
            ."File: {$order->files()->count()} file | {$calc['total_pages']} hal".($hasEstimatedPages ? ' (estimasi)' : '')."\n"
            ."Spesifikasi: {$order->colorLabel()} {$paperSize} | {$copies}x | {$order->bindingLabel()}\n"
            ."Pengambilan: {$deliveryLine}\n"
            ."Estimasi: {$priceFormatted}\n"
            ."WA: https://wa.me/{$phone}"
        );

        $paymentText = $setting->formattedPaymentText();
        $paymentNote = $paymentText !== ''
            ? "\n\n{$paymentText}\n_Kirim foto bukti transfer di sini, atau bayar saat ambil/antar._"
            : "\n\nBayar saat ambil/antar, atau kirim foto bukti transfer di chat ini.";

        $deliveryPrompt = $needsDeliveryDetail
            ? "\n\n*Info Antar:* Balas dengan nama kampus (*Poltekmi* / *Polman*) dan titik temu (contoh: _Poltekmi - Pos Satpam_)."
            : '';

        $feeNote = ($pickupMethod === 'DELIVERY' && $calc['delivery_fee'] > 0)
            ? ' (termasuk ongkir Rp '.number_format($calc['delivery_fee'], 0, ',', '.').')'
            : '';

        $extra = [];
        if ($setting->qris_image_path) {
            $extra['reply_image_url'] = asset('storage/'.$setting->qris_image_path);
            $extra['reply_image_caption'] = "QRIS {$storeName} (#{$order->order_code}) — {$priceFormatted}";
        }

        return $this->reply(
            $phone,
            $order->id,
            "*[RINGKASAN ORDER • #{$order->order_code}]*\n\n"
            ."{$order->files()->count()} dokumen ({$calc['total_pages']} hal".($hasEstimatedPages ? ' estimasi' : '').")\n"
            ."Cetak: *{$order->colorLabel()} {$paperSize}* ({$copies}x) • {$order->bindingLabel()}\n"
            ."Pengambilan: {$deliveryLine}\n\n"
            ."Estimasi Total: *{$priceFormatted}*{$feeNote}"
            .$paymentNote
            .$deliveryPrompt."\n\n"
            ."Order masuk ke antrean *{$storeName}*.\n"
            .'_Ketik *CEK* untuk pantau status, atau *0* / *MENU*._',
            $extra
        );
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
            || str_contains($lower, 'ojol')
            || str_contains($lower, 'kirim');

        if (! $wantsDelivery) {
            return ['PICKUP', null, null];
        }

        $deliveryCampus = $campus ?? 'OTHER';
        $addressNote = null;

        if (preg_match('/(?:gedung|ruang|lab|bengkel|pos|lobby|gerbang|parkiran|kelas|lantai|lt\.|depan|di\s+[a-z0-9]+|[-:])\s*(.+)$/i', $text, $match)) {
            $candidate = trim($match[0], " -:\t\n\r\0\x0B");
            if ($candidate !== '' && strlen($candidate) >= 3) {
                $addressNote = $candidate;
            }
        }

        return ['DELIVERY', $deliveryCampus, $addressNote];
    }

    protected function applyDeliveryLocation(
        WaChatSession $session,
        PrintOrder $order,
        string $phone,
        string $name,
        string $text,
    ): array {
        [$pickupMethod, $deliveryCampus, $deliveryAddress] = $this->detectDeliveryDetails('antar '.$text);
        $finalAddress = $deliveryAddress ?: trim($text);

        $order->update([
            'pickup_method' => 'DELIVERY',
            'delivery_campus' => $deliveryCampus,
            'delivery_address' => $finalAddress,
        ]);

        $calc = $this->priceCalculator->recalculate($order);
        $session->update(['state' => 'AWAITING_PAYMENT_PROOF']);

        $priceFormatted = 'Rp '.number_format($calc['estimated_price'], 0, ',', '.');

        $this->adminAlert->send(
            "[UPDATE LOKASI ANTAR #{$order->order_code}]\n"
            ."Pelanggan: {$name} (+{$phone})\n"
            ."Tujuan: {$order->campusLabel()}\n"
            ."Titik Temu: {$finalAddress}"
        );

        return $this->reply(
            $phone,
            $order->id,
            "Siap {$name}, tujuan antar *#{$order->order_code}* dicatat ke *{$order->campusLabel()}* ({$finalAddress}).\n\n"
            ."Estimasi Total: *{$priceFormatted}*\n\n"
            .'Kirim foto bukti transfer jika bayar non-tunai, atau ketik *CEK* untuk pantau status.'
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

        return "*[STATUS ORDER • #{$order->order_code}]*\n\n"
            ."Status: *{$order->status->label()}*"
            .($queuePosition > 0 ? " (Antrean #{$queuePosition})" : '')."\n"
            ."Rincian: {$order->colorLabel()} {$order->paper_size} • {$order->total_pages} hal ({$order->copies}x) • {$order->bindingLabel()}\n"
            ."Total: *{$price}* ({$order->payment_status->label()})"
            .($order->status === OrderStatus::READY && $setting->store_address ? "\n\nLokasi ambil: {$setting->store_address}" : '')
            .($order->status === OrderStatus::READY && $order->pickup_method !== 'DELIVERY' && $mapsUrl ? "\nMaps: {$mapsUrl}" : '')
            ."\n\n_Ketik *CHAT ADMIN* jika ada perubahan, atau *0* / *MENU* untuk kembali._";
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
        $prevCategory = null;

        foreach ($tariffs as $tariff) {
            if ($tariff->category !== $prevCategory) {
                $lines[] = '';
                if (isset($categoryLabels[$tariff->category])) {
                    $lines[] = $categoryLabels[$tariff->category];
                }
                $prevCategory = $tariff->category;
            }

            $price = ($tariff->price === 0 && $tariff->category === 'DELIVERY')
                ? 'GRATIS'
                : 'Rp '.number_format($tariff->price, 0, ',', '.').'/'.$tariff->unit_label;
            $lines[] = "• {$tariff->name}: *{$price}*";
        }

        $hours = $setting->operationalHoursLabel();
        $lines[] = '';
        $lines[] = "Jam buka: {$hours}";
        $lines[] = 'Langsung kirim file di chat ini untuk hitung estimasi otomatis.';
        $lines[] = "\n_Ketik *0* atau *MENU* untuk kembali._";

        return implode("\n", $lines);
    }

    protected function getMainMenuText(string $name, string $storeName, Setting $setting): string
    {
        $hours = $setting->operationalHoursLabel();

        return "Halo *{$name}*! Selamat datang di *{$storeName}* ({$hours}).\n\n"
            ."Langsung kirim file *PDF / DOCX / foto* di chat ini, atau pilih menu:\n\n"
            ."*[1] Kirim File & Order Print*\n"
            ."*[2] Cek Daftar Harga*\n"
            ."*[3] Cek Status Antrean*\n"
            ."*[4] Pembayaran & Konfirmasi Transfer*\n"
            ."*[5] Chat dengan Admin*\n\n"
            .'_Balas angka *1–5*, atau ketik *HARGA*, *CEK*, *BAYAR*, *ADMIN*._';
    }

    protected function getFallbackText(string $name, string $storeName): string
    {
        return "Halo {$name}, ada yang bisa dibantu di *{$storeName}*?\n\n"
            ."Langsung kirim *file PDF / DOCX / foto* untuk order print.\n"
            .'Atau ketik *MENU* (daftar menu), *HARGA*, *CEK*, *BAYAR*, atau *ADMIN*.';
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

    protected function isGreeting(string $lowerText, string $stripped): bool
    {
        return in_array($stripped, ['0', 'kembali', 'menu utama', 'daftar menu', 'halo', 'hi', 'hai', 'p', 'tes', 'test', 'menu', 'help', '/start', '/menu', 'start', 'assalamualaikum', 'pagi', 'siang', 'sore', 'malam'], true)
            || str_starts_with($lowerText, 'halo')
            || str_starts_with($lowerText, 'hai')
            || str_starts_with($lowerText, '/start')
            || str_starts_with($lowerText, '/menu')
            || str_starts_with($lowerText, 'assalamualaikum');
    }

    protected function reply(string $phone, ?int $orderId, string $text, array $extra = []): array
    {
        $closedBanner = Setting::current()->closedBannerForBot();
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
