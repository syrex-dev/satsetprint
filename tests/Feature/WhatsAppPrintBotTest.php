<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\PrintOrder;
use App\Models\PrintTariff;
use App\Models\Setting;
use App\Models\User;
use App\Models\WaChatSession;
use Carbon\Carbon;
use Database\Seeders\PrintTariffSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WhatsAppPrintBotTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        Setting::current()->update([
            'store_name' => 'Sat Set Print Test',
            'whatsapp_bot_active' => true,
            'whatsapp_auto_reply' => true,
            'whatsapp_status_notify' => true,
            'bank_account_info' => 'BCA 123456 a.n Sat Set Print',
        ]);

        $this->seed(PrintTariffSeeder::class);
    }

    protected function sampleTwoPagePdf(): string
    {
        return "%PDF-1.4\n"
            ."1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n"
            ."2 0 obj << /Type /Pages /Kids [3 0 R 4 0 R] /Count 2 >> endobj\n"
            ."3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] >> endobj\n"
            ."4 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] >> endobj\n"
            ."xref\n0 5\n0000000000 65535 f \n"
            ."trailer << /Size 5 /Root 1 0 R >>\nstartxref\n0\n%%EOF";
    }

    public function test_webhook_returns_greeting_menu_and_tariff_list(): void
    {
        $menu = $this->postJson('/api/whatsapp/webhook', [
            'from' => '628123456789',
            'name' => 'Andi',
            'message' => 'Halo',
        ]);

        $menu->assertStatus(200);
        $this->assertStringContainsString('Asisten AI', $menu->json('reply'));
        $this->assertStringNotContainsString('bukan admin', $menu->json('reply'));
        $this->assertStringNotContainsString('Indonesia/Sunda', $menu->json('reply'));
        $this->assertStringContainsString('ngobrol santai', $menu->json('reply'));
        $this->assertStringContainsString('Fungsi web:', $menu->json('reply'));
        $this->assertStringContainsString('[1] Kirim File & Order Print', $menu->json('reply'));
        $this->assertStringContainsString('[4] Pembayaran & Konfirmasi Transfer', $menu->json('reply'));
        $this->assertStringContainsString('[5] Chat dengan Admin', $menu->json('reply'));

        $prices = $this->postJson('/api/whatsapp/webhook', [
            'from' => '628123456789',
            'name' => 'Andi',
            'message' => 'harga',
        ]);

        $prices->assertStatus(200);
        $this->assertStringContainsString('Print Hitam Putih A4', $prices->json('reply'));
        $this->assertStringContainsString('Rp 500', $prices->json('reply'));
        $this->assertStringContainsString('simulasi estimasi', $prices->json('reply'));
        $this->assertStringContainsString('Ketik *0* atau *MENU*', $prices->json('reply'));

        // General fallback message also preserves menu 1-5 alongside AI intro
        $fallback = $this->postJson('/api/whatsapp/webhook', [
            'from' => '628123456789',
            'name' => 'Andi',
            'message' => 'kalau kertas warna warni gimana ya',
        ])->assertStatus(200);
        $this->assertStringContainsString('[1] Kirim File & Order Print', (string) $fallback->json('reply'));
        $this->assertStringContainsString('[5] Chat dengan Admin', (string) $fallback->json('reply'));
        $this->assertStringNotContainsString('bukan admin', (string) $fallback->json('reply'));

        // Choosing option 4 shows payment instructions + back to menu hint
        Setting::current()->update([
            'qris_image_path' => 'qris/toko-qris.png',
            'payment_methods' => [
                ['type' => 'BANK', 'provider' => 'BRI', 'account_number' => '99887766', 'account_name' => 'Sat Set'],
                ['type' => 'EWALLET', 'provider' => 'GoPay', 'account_number' => '0812345000', 'account_name' => 'Sat Set'],
            ],
        ]);

        $payment = $this->postJson('/api/whatsapp/webhook', [
            'from' => '628123456789',
            'name' => 'Andi',
            'message' => '4',
        ]);
        $payment->assertStatus(200);
        $this->assertStringContainsString('BCA 123456 a.n Sat Set Print', $payment->json('reply'));
        $this->assertStringContainsString('BRI: *99887766*', $payment->json('reply'));
        $this->assertStringContainsString('GoPay: *0812345000*', $payment->json('reply'));
        $this->assertStringContainsString('qris/toko-qris.png', (string) $payment->json('reply_image_url'));
        $this->assertStringContainsString('Ketik *0* atau *MENU*', $payment->json('reply'));

        // Typing 0 returns to main menu
        $backToMenu = $this->postJson('/api/whatsapp/webhook', [
            'from' => '628123456789',
            'name' => 'Andi',
            'message' => '0',
        ]);
        $backToMenu->assertStatus(200);
        $this->assertStringContainsString('[1] Kirim File & Order Print', $backToMenu->json('reply'));
    }

    public function test_buyer_can_upload_pdf_specify_options_and_submit_payment_proof(): void
    {
        $pdfFile = UploadedFile::fake()->createWithContent('skripsi-bab1.pdf', $this->sampleTwoPagePdf());

        $uploadRes = $this->post('/api/whatsapp/webhook', [
            'from' => '628129876543',
            'name' => 'Budi',
            'message' => '',
            'media_type' => 'document',
            'media' => $pdfFile,
        ]);

        $uploadRes->assertStatus(200);
        $this->assertStringContainsString('FILE DITERIMA', $uploadRes->json('reply'));
        $this->assertStringContainsString('2', $uploadRes->json('reply'));

        $order = PrintOrder::where('customer_phone', '628129876543')->firstOrFail();
        $this->assertSame(OrderStatus::DRAFT, $order->status);
        $this->assertSame(2, $order->total_pages);

        // Customer picks options: Color A4, 2 copies, Jilid Lakban -> shows preview & asks confirmation first
        $optionRes = $this->postJson('/api/whatsapp/webhook', [
            'from' => '628129876543',
            'name' => 'Budi',
            'message' => 'WARNA A4 2 JILID',
        ]);

        $optionRes->assertStatus(200);
        $this->assertStringContainsString('Apakah sudah ini saja', $optionRes->json('reply'));
        $this->assertStringContainsString('Rp 12.000', $optionRes->json('reply'));
        $this->assertNull($optionRes->json('reply_image_url'));

        $order->refresh();
        $this->assertSame(OrderStatus::DRAFT, $order->status);
        $this->assertSame(12000, $order->estimated_price);
        $this->assertSame('COLOR', $order->color_mode);
        $this->assertSame('LAKBAN', $order->binding_type);
        $this->assertSame(2, $order->copies);

        // Customer confirms ("OKE") -> moves to PENDING_CONFIRMATION & sends RINGKASAN ORDER
        $confirmRes = $this->postJson('/api/whatsapp/webhook', [
            'from' => '628129876543',
            'name' => 'Budi',
            'message' => 'OKE',
        ]);
        $confirmRes->assertStatus(200);
        $this->assertStringContainsString('RINGKASAN ORDER', $confirmRes->json('reply'));
        $this->assertSame(OrderStatus::PENDING_CONFIRMATION, $order->fresh()->status);

        // Customer sends transfer proof image
        $proof = UploadedFile::fake()->image('bukti-tf.jpg');
        $proofRes = $this->post('/api/whatsapp/webhook', [
            'from' => '628129876543',
            'name' => 'Budi',
            'message' => 'sudah transfer kak',
            'media_type' => 'image',
            'media' => $proof,
        ]);

        $proofRes->assertStatus(200);
        $this->assertStringContainsString('BUKTI PEMBAYARAN DITERIMA', $proofRes->json('reply'));

        $order->refresh();
        $this->assertSame(PaymentStatus::WAITING_VERIFICATION, $order->payment_status);
        $this->assertNotNull($order->payment_proof_path);
    }

    public function test_human_handoff_pauses_bot_and_resumes_cleanly(): void
    {
        // Typing "min" or "admin" does NOT bypass the bot into human handoff
        $bareMin = $this->postJson('/api/whatsapp/webhook', [
            'from' => '628111222333',
            'name' => 'Siti',
            'message' => 'min',
        ])->assertStatus(200);
        $this->assertNull($bareMin->json('handoff'));
        $this->assertFalse(WaChatSession::where('phone', '628111222333')->firstOrFail()->isHumanHandoffActive());

        $handoff = $this->postJson('/api/whatsapp/webhook', [
            'from' => '628111222333',
            'name' => 'Siti',
            'message' => 'chat dengan admin',
        ]);

        $handoff->assertStatus(200);
        $handoff->assertJson(['ok' => true, 'handoff' => true]);
        $this->assertStringContainsString('terhubung dengan *Admin Sat Set Print Test*', $handoff->json('reply'));
        $this->assertStringContainsString('ketik *MENU* atau */bot*', $handoff->json('reply'));

        // Follow-up stays silent
        $followUp = $this->postJson('/api/whatsapp/webhook', [
            'from' => '628111222333',
            'name' => 'Siti',
            'message' => 'halo kak mau custom ukuran banner',
        ]);

        $followUp->assertStatus(200);
        $followUp->assertJson(['ok' => true, 'reply' => null, 'handoff' => true]);

        // Admin manually resumes via /bot
        $this->postJson('/api/whatsapp/webhook', [
            'from' => '628111222333',
            'message' => '/bot',
            'from_admin' => true,
        ])->assertStatus(200);

        $session = WaChatSession::where('phone', '628111222333')->firstOrFail();
        $this->assertFalse($session->isHumanHandoffActive());
    }

    public function test_bot_does_not_misread_gsm_or_two_sided_as_copies(): void
    {
        $pdfFile = UploadedFile::fake()->createWithContent('makalah.pdf', $this->sampleTwoPagePdf());

        $this->post('/api/whatsapp/webhook', [
            'from' => '628199988877',
            'name' => 'Tono',
            'message' => '',
            'media_type' => 'document',
            'media' => $pdfFile,
        ])->assertStatus(200);

        $res = $this->postJson('/api/whatsapp/webhook', [
            'from' => '628199988877',
            'name' => 'Tono',
            'message' => 'A4 warna kertas 80 gsm 2 sisi',
        ]);

        $res->assertStatus(200);

        $order = PrintOrder::where('customer_phone', '628199988877')->firstOrFail();
        $this->assertSame(1, $order->copies);
        $this->assertSame('COLOR', $order->color_mode);
        $this->assertSame('A4', $order->paper_size);
    }

    public function test_bot_handles_campus_delivery_for_poltekmi_and_polman_majalengka(): void
    {
        PrintTariff::where('code', 'DELIVERY_POLTEKMI')->update(['price' => 2000]);

        $pdf1 = UploadedFile::fake()->createWithContent('tugas.pdf', $this->sampleTwoPagePdf());
        $this->post('/api/whatsapp/webhook', [
            'from' => '6281333444555',
            'name' => 'Raka',
            'message' => 'BW A4 1 ANTAR POLTEKMI - Gedung A',
            'media_type' => 'document',
            'media' => $pdf1,
        ])->assertStatus(200);

        $poltekmiOrder = PrintOrder::where('customer_phone', '6281333444555')->firstOrFail();
        $this->assertSame('DELIVERY', $poltekmiOrder->pickup_method);
        $this->assertSame('POLTEKMI', $poltekmiOrder->delivery_campus);
        $this->assertSame(2000, $poltekmiOrder->delivery_fee);
        $this->assertSame(3000, $poltekmiOrder->estimated_price); // 2*500 + 2000
        $this->assertStringContainsString('Gedung A', (string) $poltekmiOrder->delivery_address);

        // Second flow: buyer says ANTAR first without campus, then replies with Polman Majalengka
        $pdf2 = UploadedFile::fake()->createWithContent('modul.pdf', $this->sampleTwoPagePdf());
        $this->post('/api/whatsapp/webhook', [
            'from' => '6281444555666',
            'name' => 'Nadia',
            'message' => 'BW A4 1 ANTAR',
            'media_type' => 'document',
            'media' => $pdf2,
        ])->assertStatus(200);

        $locRes = $this->postJson('/api/whatsapp/webhook', [
            'from' => '6281444555666',
            'name' => 'Nadia',
            'message' => 'Polman Majalengka - Lobby Bengkel',
        ]);
        $locRes->assertStatus(200);
        $this->assertStringContainsString('Politeknik Manufaktur Bandung', $locRes->json('reply'));

        $polmanOrder = PrintOrder::where('customer_phone', '6281444555666')->firstOrFail();
        $this->assertSame('POLMAN', $polmanOrder->delivery_campus);
        $this->assertStringContainsString('Lobby Bengkel', (string) $polmanOrder->delivery_address);

        // Third flow: natural Indonesian delivery phrasing ("sama minta anterin ke poltekmi ya min titip disatpam")
        $pdf3 = UploadedFile::fake()->createWithContent('kasus.pdf', $this->sampleTwoPagePdf());
        $this->post('/api/whatsapp/webhook', [
            'from' => '6281444555777',
            'name' => 'Sari',
            'message' => 'warna a4 2 rangkap jilid',
            'media_type' => 'document',
            'media' => $pdf3,
        ])->assertStatus(200);

        $deliverRes = $this->postJson('/api/whatsapp/webhook', [
            'from' => '6281444555777',
            'name' => 'Sari',
            'message' => 'sama minta anterin ke poltekmi ya min titip disatpam',
        ])->assertStatus(200);

        $this->assertStringContainsString('Apakah sudah ini saja', $deliverRes->json('reply'));
        $this->assertStringContainsString('ongkir Rp 2.000', $deliverRes->json('reply'));

        $sariOrder = PrintOrder::where('customer_phone', '6281444555777')->firstOrFail();
        $this->assertSame('DELIVERY', $sariOrder->pickup_method);
        $this->assertSame('POLTEKMI', $sariOrder->delivery_campus);
        $this->assertSame(2000, $sariOrder->delivery_fee);
        $this->assertSame(14000, $sariOrder->estimated_price); // 2*2*1500 + 2*3000 + 2000
        $this->assertStringContainsString('titip disatpam', (string) $sariOrder->delivery_address);

        // Fourth flow: buyer just says "anterin ke kampus ya" without naming campus -> MUST ask which campus & reject junk ("yoii")
        $pdf4 = UploadedFile::fake()->createWithContent('makalah2.pdf', $this->sampleTwoPagePdf());
        $this->post('/api/whatsapp/webhook', [
            'from' => '6281444555888',
            'name' => 'Dika',
            'message' => 'warna a4 1',
            'media_type' => 'document',
            'media' => $pdf4,
        ])->assertStatus(200);

        $askCampusRes = $this->postJson('/api/whatsapp/webhook', [
            'from' => '6281444555888',
            'name' => 'Dika',
            'message' => 'saya minta dokumen nya anterin ke kampus ya',
        ])->assertStatus(200);
        $this->assertStringContainsString('Mau diantar ke kampus mana ya?', $askCampusRes->json('reply'));

        // Filler word "yoii" must NOT be stored as delivery address
        $junkReply = $this->postJson('/api/whatsapp/webhook', [
            'from' => '6281444555888',
            'name' => 'Dika',
            'message' => 'yoii',
        ])->assertStatus(200);
        $this->assertStringContainsString('disebutkan dulu nama kampusnya', $junkReply->json('reply'));
        $dikaOrder = PrintOrder::where('customer_phone', '6281444555888')->firstOrFail();
        $this->assertNull($dikaOrder->delivery_address);

        // Once buyer names Polman Majalengka -> assigns campus cleanly
        $this->postJson('/api/whatsapp/webhook', [
            'from' => '6281444555888',
            'name' => 'Dika',
            'message' => 'Polman Majalengka - depan pos satpam',
        ])->assertStatus(200);
        $this->assertSame('POLMAN', $dikaOrder->fresh()->delivery_campus);
        $this->assertStringContainsString('depan pos satpam', (string) $dikaOrder->fresh()->delivery_address);
    }

    public function test_bot_adds_closed_notice_while_accepting_orders_outside_operational_hours(): void
    {
        $setting = Setting::current();
        $setting->update([
            'open_time' => '07:00',
            'close_time' => '21:00',
            'open_days' => [1, 2, 3, 4, 5, 6, 7],
            'is_force_closed' => false,
            'closed_notice' => 'File Anda tetap masuk antrean dan diproses jam 07.00 WIB besok.',
        ]);

        try {
            // 1. Inside operational hours (10:00 WIB) -> open, no closed banner
            Carbon::setTestNow(Carbon::parse('2026-12-08 10:00:00', 'Asia/Jakarta'));
            $openReply = $this->postJson('/api/whatsapp/webhook', [
                'from' => '6281555666777',
                'name' => 'Rina Pagi',
                'message' => 'Halo',
            ])->assertStatus(200)->json('reply');

            $this->assertStringNotContainsString('DI LUAR JAM OPERASIONAL', $openReply);
            $this->assertStringContainsString('Kiriman', str_replace('Kirim File', 'Kiriman', $openReply));

            // 2. Outside operational hours (22:30 WIB) -> STILL accepts PDF & options for queue, plus closed banner
            Carbon::setTestNow(Carbon::parse('2026-12-08 22:30:00', 'Asia/Jakarta'));
            $pdf = UploadedFile::fake()->createWithContent('lembur.pdf', $this->sampleTwoPagePdf());

            $closedUploadReply = $this->post('/api/whatsapp/webhook', [
                'from' => '6281555888999',
                'name' => 'Budi Malam',
                'message' => 'BW A4 1',
                'media_type' => 'document',
                'media' => $pdf,
            ])->assertStatus(200)->json('reply');

            $this->assertStringContainsString('CHAT MASUK DI LUAR JAM OPERASIONAL', $closedUploadReply);
            $this->assertStringContainsString('File Anda tetap masuk antrean dan diproses jam 07.00 WIB besok.', $closedUploadReply);
            $this->assertStringContainsString('Apakah sudah ini saja', $closedUploadReply);

            // Order still created in queue for tomorrow
            $this->assertDatabaseHas('print_orders', [
                'customer_phone' => '6281555888999',
                'total_pages' => 2,
                'estimated_price' => 1000,
            ]);

            // Follow-up 2 minutes later does NOT repeat the closed banner
            Carbon::setTestNow(Carbon::parse('2026-12-08 22:32:00', 'Asia/Jakarta'));
            $followUpClosedReply = $this->postJson('/api/whatsapp/webhook', [
                'from' => '6281555888999',
                'name' => 'Budi Malam',
                'message' => 'dengan jilid',
            ])->assertStatus(200)->json('reply');

            $this->assertStringNotContainsString('CHAT MASUK DI LUAR JAM OPERASIONAL', $followUpClosedReply);
            $this->assertStringContainsString('Apakah sudah ini saja', $followUpClosedReply);

            // Final confirmation generates final RINGKASAN ORDER
            $finalClosedReply = $this->postJson('/api/whatsapp/webhook', [
                'from' => '6281555888999',
                'name' => 'Budi Malam',
                'message' => 'fix',
            ])->assertStatus(200)->json('reply');
            $this->assertStringContainsString('RINGKASAN ORDER', $finalClosedReply);

            // Public page also displays closed-but-open-for-queue banner
            $this->get('/')->assertStatus(200)
                ->assertSee('di luar jam operasional')
                ->assertSee('File Anda tetap masuk antrean dan diproses jam 07.00 WIB besok.');

            // 3. Force closed during open hours (10:00 WIB) -> also shows temp closed notice
            Carbon::setTestNow(Carbon::parse('2026-12-08 10:00:00', 'Asia/Jakarta'));
            $setting->update(['is_force_closed' => true]);
            $forceClosedReply = $this->postJson('/api/whatsapp/webhook', [
                'from' => '6281555666777',
                'name' => 'Rina Pagi',
                'message' => 'HARGA',
            ])->assertStatus(200)->json('reply');

            $this->assertStringContainsString('TOKO SEDANG TUTUP SEMENTARA', $forceClosedReply);
            $this->assertStringContainsString('DAFTAR HARGA', $forceClosedReply);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_buyer_sees_all_available_options_and_can_revise_or_cancel_after_confirmation(): void
    {
        $pdf = UploadedFile::fake()->createWithContent('laporan.pdf', $this->sampleTwoPagePdf());

        // 1. Upload file without options -> shows full available categories + free-text guidance
        $uploadRes = $this->post('/api/whatsapp/webhook', [
            'from' => '6281777888999',
            'name' => 'Rudi',
            'message' => '',
            'media_type' => 'document',
            'media' => $pdf,
        ])->assertStatus(200);

        $uploadReply = $uploadRes->json('reply');
        $this->assertStringContainsString('Pilihan yang tersedia:', $uploadReply);
        $this->assertStringContainsString('A4, F4 / Folio, A3', $uploadReply);
        $this->assertStringContainsString('Silakan balas bebas sesuai keinginanmu', $uploadReply);

        // 2. Initial choice: "warna a4 1 rangkap" -> shows preview & asks confirmation first
        $firstChoice = $this->postJson('/api/whatsapp/webhook', [
            'from' => '6281777888999',
            'name' => 'Rudi',
            'message' => 'warna a4 1 rangkap',
        ])->assertStatus(200);

        $firstReply = $firstChoice->json('reply');
        $this->assertStringContainsString('Apakah sudah ini saja', $firstReply);

        $order = PrintOrder::where('customer_phone', '6281777888999')->firstOrFail();
        $this->assertSame('COLOR', $order->color_mode);
        $this->assertSame('A4', $order->paper_size);
        $this->assertSame(1, $order->copies);
        $this->assertSame('NONE', $order->binding_type);

        // 3. Buyer realizes binding is missing and replies "dengan jilid"
        // Still asks confirmation before generating QRIS, while preserving COLOR/A4/1x & adding LAKBAN
        $reviseBinding = $this->postJson('/api/whatsapp/webhook', [
            'from' => '6281777888999',
            'name' => 'Rudi',
            'message' => 'dengan jilid',
        ])->assertStatus(200);

        $reviseReply = $reviseBinding->json('reply');
        $this->assertStringContainsString('Apakah sudah ini saja', $reviseReply);
        $order->refresh();
        $this->assertSame('COLOR', $order->color_mode);
        $this->assertSame('A4', $order->paper_size);
        $this->assertSame(1, $order->copies);
        $this->assertSame('LAKBAN', $order->binding_type);
        $this->assertSame(6000, $order->estimated_price); // 2 * 1500 + 3000 jilid lakban

        // 4. Buyer sends pure revision intent ("salah pilih") -> bot asks what to change
        $askRevision = $this->postJson('/api/whatsapp/webhook', [
            'from' => '6281777888999',
            'name' => 'Rudi',
            'message' => 'salah pilih',
        ])->assertStatus(200);
        $this->assertStringContainsString('UBAH PILIHAN', $askRevision->json('reply'));

        // Follow up with "f4 2 rangkap" -> keeps COLOR & LAKBAN
        $this->postJson('/api/whatsapp/webhook', [
            'from' => '6281777888999',
            'name' => 'Rudi',
            'message' => 'f4 2 rangkap',
        ])->assertStatus(200);

        $order->refresh();
        $this->assertSame('COLOR', $order->color_mode);
        $this->assertSame('F4', $order->paper_size);
        $this->assertSame(2, $order->copies);
        $this->assertSame('LAKBAN', $order->binding_type);

        // 4b. Buyer types "ubah" then "rangkap 3" (number AFTER "rangkap") -> updates copies=3
        $this->postJson('/api/whatsapp/webhook', [
            'from' => '6281777888999',
            'name' => 'Rudi',
            'message' => 'ubah',
        ])->assertStatus(200);

        $this->postJson('/api/whatsapp/webhook', [
            'from' => '6281777888999',
            'name' => 'Rudi',
            'message' => 'rangkap 3',
        ])->assertStatus(200);

        $order->refresh();
        $this->assertSame(3, $order->copies);
        $this->assertSame('COLOR', $order->color_mode);
        $this->assertSame('F4', $order->paper_size);

        // 4c. Buyer sends natural negation ("ga warna, ga usah jilid")
        $this->postJson('/api/whatsapp/webhook', [
            'from' => '6281777888999',
            'name' => 'Rudi',
            'message' => 'ga warna, ga usah jilid',
        ])->assertStatus(200);

        $order->refresh();
        $this->assertSame('BW', $order->color_mode);
        $this->assertSame('NONE', $order->binding_type);
        $this->assertSame(3, $order->copies);

        // 4d. Buyer confirms ("OKE") -> finally promotes to PENDING_CONFIRMATION & sends RINGKASAN ORDER
        $confirmRudi = $this->postJson('/api/whatsapp/webhook', [
            'from' => '6281777888999',
            'name' => 'Rudi',
            'message' => 'OKE',
        ])->assertStatus(200);
        $this->assertStringContainsString('RINGKASAN ORDER', $confirmRudi->json('reply'));
        $this->assertSame(OrderStatus::PENDING_CONFIRMATION, $order->fresh()->status);

        // 5. Buyer cancels active unprinted order
        $cancelRes = $this->postJson('/api/whatsapp/webhook', [
            'from' => '6281777888999',
            'name' => 'Rudi',
            'message' => 'batal',
        ])->assertStatus(200);
        $this->assertStringContainsString('telah dibatalkan', $cancelRes->json('reply'));

        $this->assertSame(OrderStatus::CANCELLED, $order->fresh()->status);
    }

    public function test_gemini_ai_handles_natural_workflow_questions_revisions_and_falls_back_gracefully(): void
    {
        $admin = User::factory()->create();

        // 1. Admin saves Gemini API settings -> encrypted in DB and masked in HTML
        $this->actingAs($admin)->post('/admin/settings', [
            'active_tab' => 'whatsapp',
            'store_name' => 'Sat Set Print Test',
            'whatsapp_auto_reply' => '1',
            'whatsapp_status_notify' => '1',
            'ai_enabled' => '1',
            'gemini_api_key' => 'AIzaSyTestSecretKey12345',
            'gemini_model' => 'gemini-3.6-flash',
        ])->assertRedirect();

        $freshSetting = Setting::current()->fresh();
        $this->assertTrue($freshSetting->ai_enabled);
        $this->assertSame('AIzaSyTestSecretKey12345', $freshSetting->resolvedGeminiApiKey());

        // Plaintext API key must never appear in HTML response
        $this->actingAs($admin)->get('/admin/settings?tab=whatsapp')
            ->assertStatus(200)
            ->assertDontSee('AIzaSyTestSecretKey12345')
            ->assertSee('AI Aktif');

        // 2. Test natural greeting + question routed via Gemini + natural revision execution + fallback on 500
        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::sequence()
                ->push([
                    'candidates' => [[
                        'content' => [
                            'parts' => [[
                                'text' => json_encode([
                                    'intent' => 'GENERAL_CHAT',
                                    'options' => [],
                                    'reply_text' => 'Halo Dewi! Ada dong, cetak F4 Warna tersedia Rp 1.500/lembar. Kirim saja filenya di chat ini ya.',
                                ]),
                            ]],
                        ],
                    ]],
                ], 200)
                ->push([
                    'candidates' => [[
                        'content' => [
                            'parts' => [[
                                'text' => json_encode([
                                    'intent' => 'REVISE_ORDER',
                                    'options' => [
                                        'color_code' => null,
                                        'paper_code' => 'F4',
                                        'binding_code' => 'SPIRAL',
                                        'copies' => 2,
                                        'pickup_method' => 'DELIVERY',
                                        'delivery_campus' => 'POLTEKMI',
                                        'delivery_address' => 'titip disatpam',
                                    ],
                                    'reply_text' => 'Siap, saya ubah jadi F4 2 rangkap jilid spiral ya.',
                                ]),
                            ]],
                        ],
                    ]],
                ], 200)
                ->push([
                    'candidates' => [[
                        'content' => [
                            'parts' => [[
                                'text' => json_encode([
                                    'intent' => 'GENERAL_CHAT',
                                    'options' => [],
                                    'reply_text' => 'Muhun tiasa pisan Teh Dewi! Sok bade ngarobih naon tina pesenanana?',
                                ]),
                            ]],
                        ],
                    ]],
                ], 200)
                ->push(['error' => ['message' => 'Rate limited']], 500)
                ->push(['error' => ['message' => 'Quota exceeded']], 429)
                ->push([
                    'candidates' => [[
                        'content' => [
                            'parts' => [[
                                'text' => json_encode([
                                    'intent' => 'GENERAL_CHAT',
                                    'options' => [],
                                    'reply_text' => 'Bisa cash/COD juga kok Kak Dewi saat diantar nanti!',
                                ]),
                            ]],
                        ],
                    ]],
                ], 200)
                ->push(['error' => ['message' => 'Backend down']], 500)
                ->push(['candidates' => [['content' => ['parts' => [['text' => 'OK']]]]]], 200),
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        // Multi-word greeting + question ("Halo min, kertas F4 warna ada?") goes to Gemini, not menu dump
        $qaRes = $this->postJson('/api/whatsapp/webhook', [
            'from' => '6281666777888',
            'name' => 'Dewi',
            'message' => 'Halo min, kertas F4 warna ada gak?',
        ])->assertStatus(200);
        $this->assertStringContainsString('cetak F4 Warna tersedia', $qaRes->json('reply'));

        // Upload PDF + initial options (BW A4 1x)
        $pdf = UploadedFile::fake()->createWithContent('modul.pdf', $this->sampleTwoPagePdf());
        $this->post('/api/whatsapp/webhook', [
            'from' => '6281666777888',
            'name' => 'Dewi',
            'message' => 'BW A4 1',
            'media_type' => 'document',
            'media' => $pdf,
        ])->assertStatus(200);

        // Nuanced request routed via Gemini -> Laravel updates draft & asks confirmation + calculates POLTEKMI ongkir!
        PrintTariff::where('code', 'DELIVERY_POLTEKMI')->update(['price' => 2000]);

        $revRes = $this->postJson('/api/whatsapp/webhook', [
            'from' => '6281666777888',
            'name' => 'Dewi',
            'message' => 'min samain kaya berkas skripsi kemarin ya, terus dianter ke poltekmi titip satpam ya?',
        ])->assertStatus(200);

        $this->assertStringContainsString('Apakah sudah ini saja', $revRes->json('reply'));
        $order = PrintOrder::where('customer_phone', '6281666777888')->firstOrFail();
        $this->assertSame('BW', $order->color_mode); // Preserved from initial choice
        $this->assertSame('F4', $order->paper_size);
        $this->assertSame(2, $order->copies);
        $this->assertSame('SPIRAL', $order->binding_type);
        $this->assertSame('DELIVERY', $order->pickup_method);
        $this->assertSame('POLTEKMI', $order->delivery_campus);
        $this->assertSame(2000, $order->delivery_fee);

        // During AWAITING_REVISION_OPTIONS, Sunda banter without '?' still reaches Gemini instead of reprinting summary
        $this->postJson('/api/whatsapp/webhook', [
            'from' => '6281666777888',
            'name' => 'Dewi',
            'message' => 'ubah',
        ])->assertStatus(200);

        $sundaRes = $this->postJson('/api/whatsapp/webhook', [
            'from' => '6281666777888',
            'name' => 'Dewi',
            'message' => 'maneh bisa bahasa sunda teu min',
        ])->assertStatus(200);
        $this->assertStringContainsString('Muhun tiasa pisan Teh Dewi!', $sundaRes->json('reply'));
        $this->assertStringNotContainsString('Apakah sudah ini saja', $sundaRes->json('reply'));

        // If Gemini errors (HTTP 500) on an ongkir question while revising, bot answers ongkir & doesn't hallucinate an option change
        $fallbackRes = $this->postJson('/api/whatsapp/webhook', [
            'from' => '6281666777888',
            'name' => 'Dewi',
            'message' => 'ongkirnya kalau kesana kena berapa ya min?',
        ])->assertStatus(200);

        $this->assertStringContainsString('Rp 2.000', (string) $fallbackRes->json('reply'));
        $this->assertStringContainsString('OKE', (string) $fallbackRes->json('reply'));
        $this->assertStringNotContainsString('pilihannya sudah saya perbarui', (string) $fallbackRes->json('reply'));

        // Primary model 429 fails over cleanly to backup Flash-Lite model
        $failoverRes = $this->postJson('/api/whatsapp/webhook', [
            'from' => '6281666777888',
            'name' => 'Dewi',
            'message' => 'gamau transfer dulu, bayar nanti pas nyampe bisa?',
        ])->assertStatus(200);
        $this->assertStringContainsString('cash/COD juga kok Kak Dewi', (string) $failoverRes->json('reply'));

        // Even if Gemini is completely down (500) during Sunda banter, fallback responds warmly in Sunda
        $sundaFallbackRes = $this->postJson('/api/whatsapp/webhook', [
            'from' => '6281666777888',
            'name' => 'Dewi',
            'message' => 'maneh bisa bahasa sunda teu min',
        ])->assertStatus(200);
        $this->assertStringContainsString('Muhun tiasa pisan Kang/Teh Dewi', (string) $sundaFallbackRes->json('reply'));
        $this->assertStringNotContainsString('draf order', (string) $sundaFallbackRes->json('reply'));

        // Finalize via Sunda confirmation ("lajengken atuh") — instant fast-path
        $finalizeDewi = $this->postJson('/api/whatsapp/webhook', [
            'from' => '6281666777888',
            'name' => 'Dewi',
            'message' => 'lajengken atuh',
        ])->assertStatus(200);
        $this->assertStringContainsString('RINGKASAN ORDER', $finalizeDewi->json('reply'));
        $this->assertSame(OrderStatus::PENDING_CONFIRMATION, $order->fresh()->status);

        // Instant Sunda status inquiry & thank-you closing (zero Gemini latency)
        $statusDewi = $this->postJson('/api/whatsapp/webhook', [
            'from' => '6281666777888',
            'name' => 'Dewi',
            'message' => 'tos beres teu acan nya pesenan abi?',
        ])->assertStatus(200);
        $this->assertStringContainsString($order->order_code, (string) $statusDewi->json('reply'));

        $thanksDewi = $this->postJson('/api/whatsapp/webhook', [
            'from' => '6281666777888',
            'name' => 'Dewi',
            'message' => 'haturnuhun, nuhunken dikabaran pami tos beres',
        ])->assertStatus(200);
        $this->assertStringContainsString('Sami-sami Kang/Teh Dewi', (string) $thanksDewi->json('reply'));

        // 3. Test Admin Gemini Connection button endpoint
        $this->actingAs($admin)->postJson('/admin/settings/gemini/test', [
            'gemini_model' => 'gemini-3.6-flash',
        ])->assertStatus(200)->assertJson(['ok' => true]);
    }
}
