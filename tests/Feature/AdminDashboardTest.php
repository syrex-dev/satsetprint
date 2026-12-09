<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\PrintFile;
use App\Models\PrintOption;
use App\Models\PrintOrder;
use App\Models\PrintTariff;
use App\Models\Setting;
use App\Models\User;
use App\Models\WaChatSession;
use Database\Seeders\PrintTariffSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seed(PrintTariffSeeder::class);

        Setting::current()->update([
            'store_name' => 'Sat Set Print',
            'whatsapp_bot_active' => true,
            'whatsapp_status_notify' => true,
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_admin_can_view_dashboard_update_order_status_and_download_file(): void
    {
        $admin = User::factory()->create();

        Http::fake([
            'http://127.0.0.1:3200/send' => Http::response(['ok' => true], 200),
        ]);

        $order = PrintOrder::create([
            'order_code' => 'SSP-261208-001',
            'customer_name' => 'Rina',
            'customer_phone' => '628123450001',
            'paper_size' => 'A4',
            'color_mode' => 'BW',
            'copies' => 1,
            'total_pages' => 10,
            'estimated_price' => 5000,
            'status' => OrderStatus::QUEUED,
            'payment_status' => PaymentStatus::UNPAID,
        ]);

        Storage::disk('local')->put('print-files/SSP-261208-001/doc.pdf', '%PDF-1.4 sample');
        $file = PrintFile::create([
            'print_order_id' => $order->id,
            'original_name' => 'tugas-akhir.pdf',
            'stored_path' => 'print-files/SSP-261208-001/doc.pdf',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'file_size' => 15,
            'page_count' => 10,
        ]);

        $this->actingAs($admin)->get('/admin')->assertStatus(200)->assertSee('SSP-261208-001');
        $this->actingAs($admin)->get("/admin/orders/{$order->id}")->assertStatus(200)->assertSee('tugas-akhir.pdf');
        $this->actingAs($admin)->get("/admin/files/{$file->id}/download")->assertStatus(200);

        // Update status to READY -> triggers WA notification
        $this->actingAs($admin)->post("/admin/orders/{$order->id}/status", [
            'status' => 'READY',
            'notify_wa' => true,
        ])->assertRedirect();

        $order->refresh();
        $this->assertSame(OrderStatus::READY, $order->status);

        Http::assertSent(fn ($req) => str_contains($req->url(), '/send')
            && $req['to'] === '628123450001'
            && str_contains($req['message'], 'SIAP DIAMBIL'));
    }

    public function test_admin_can_reply_in_chat_monitor_and_resume_bot(): void
    {
        $admin = User::factory()->create();

        Http::fake([
            'http://127.0.0.1:3200/send' => Http::response(['ok' => true], 200),
        ]);

        $session = WaChatSession::create([
            'phone' => '628555666777',
            'customer_name' => 'Doni',
            'state' => 'HUMAN_HANDOFF',
            'handoff_until' => now()->addHours(2),
            'last_message_at' => now(),
        ]);

        $this->actingAs($admin)->get('/admin/chats')->assertStatus(200)->assertSee('Doni');

        $this->actingAs($admin)->post("/admin/chats/{$session->id}/reply", [
            'message' => 'Siap kak, ini sedang kami bantu edit marginnya.',
        ])->assertRedirect();

        $this->actingAs($admin)->post("/admin/chats/{$session->id}/resume-bot")->assertRedirect();
        $session->refresh();
        $this->assertFalse($session->isHumanHandoffActive());
    }

    public function test_updating_total_pages_recalculates_estimated_price_and_manual_order_and_receipt_work(): void
    {
        $admin = User::factory()->create();

        // Create manual walk-in order with 2 pages
        $pdf = UploadedFile::fake()->createWithContent(
            'nota-uji.pdf',
            "%PDF-1.4\n1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n2 0 obj << /Type /Pages /Kids [3 0 R 4 0 R] /Count 2 >> endobj\n3 0 obj << /Type /Page /Parent 2 0 R >> endobj\n4 0 obj << /Type /Page /Parent 2 0 R >> endobj\n%%EOF"
        );

        $this->actingAs($admin)->post('/admin/orders', [
            'customer_name' => 'Walkin User',
            'customer_phone' => '',
            'paper_size' => 'A4',
            'color_mode' => 'BW',
            'copies' => 1,
            'binding_type' => 'NONE',
            'pickup_method' => 'PICKUP',
            'status' => 'QUEUED',
            'payment_status' => 'UNPAID',
            'files' => [$pdf],
        ])->assertRedirect();

        $order = PrintOrder::where('customer_name', 'Walkin User')->firstOrFail();
        $this->assertSame('WALKIN', $order->customer_phone);

        // Admin manually corrects total_pages to 10 (e.g. DOCX estimate) -> price must recalculate (10 * 500 = 5000)
        $this->actingAs($admin)->post("/admin/orders/{$order->id}/details", [
            'paper_size' => 'A4',
            'color_mode' => 'BW',
            'copies' => 1,
            'binding_type' => 'NONE',
            'pickup_method' => 'PICKUP',
            'total_pages' => 10,
        ])->assertRedirect();

        $order->refresh();
        $this->assertSame(10, $order->total_pages);
        $this->assertSame(5000, $order->estimated_price);

        // Receipt renders
        $this->actingAs($admin)->get("/admin/orders/{$order->id}/receipt")
            ->assertStatus(200)
            ->assertSee($order->order_code);

        // Public tracker shows order status without exposing phone
        $this->get('/?code='.$order->order_code)
            ->assertStatus(200)
            ->assertSee($order->order_code)
            ->assertSee('Antre Print');
    }

    public function test_preview_non_inline_file_forces_download_and_webhook_rejects_unsafe_files(): void
    {
        $admin = User::factory()->create();

        $order = PrintOrder::create([
            'order_code' => 'SSP-261208-099',
            'customer_name' => 'Budi',
            'customer_phone' => '628123450099',
            'status' => OrderStatus::QUEUED,
            'payment_status' => PaymentStatus::UNPAID,
        ]);

        Storage::disk('local')->put('print-files/SSP-261208-099/payload.html', '<script>alert(1)</script>');
        $file = PrintFile::create([
            'print_order_id' => $order->id,
            'original_name' => 'payload.html',
            'stored_path' => 'print-files/SSP-261208-099/payload.html',
            'mime_type' => 'text/html',
            'extension' => 'html',
            'file_size' => 25,
            'page_count' => 1,
        ]);

        $res = $this->actingAs($admin)->get("/admin/files/{$file->id}/preview");
        $res->assertStatus(200);
        $this->assertStringContainsString('attachment', (string) $res->headers->get('content-disposition'));

        // Webhook rejects HTML file upload
        $badUpload = UploadedFile::fake()->createWithContent('evil.html', '<html><script>alert(1)</script></html>');
        $this->postJson('/api/whatsapp/webhook', [
            'from' => '628123450099',
            'name' => 'Budi',
            'media_type' => 'document',
            'media' => $badUpload,
        ])->assertStatus(422);
    }

    public function test_destroy_file_recalculates_order_and_destroy_order_cleans_payment_proof(): void
    {
        $admin = User::factory()->create();
        Storage::fake('public');

        $order = PrintOrder::create([
            'order_code' => 'SSP-261208-055',
            'customer_name' => 'Dina',
            'customer_phone' => '628123450055',
            'paper_size' => 'A4',
            'color_mode' => 'BW',
            'copies' => 1,
            'status' => OrderStatus::PENDING_CONFIRMATION,
            'payment_status' => PaymentStatus::WAITING_VERIFICATION,
            'payment_proof_path' => 'payment-proofs/proof.jpg',
        ]);

        Storage::disk('public')->put('payment-proofs/proof.jpg', 'fake-image');
        Storage::disk('local')->put('print-files/SSP-261208-055/a.pdf', 'a');
        Storage::disk('local')->put('print-files/SSP-261208-055/b.pdf', 'b');

        $fileA = PrintFile::create([
            'print_order_id' => $order->id,
            'original_name' => 'a.pdf',
            'stored_path' => 'print-files/SSP-261208-055/a.pdf',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'file_size' => 10,
            'page_count' => 4,
        ]);

        $fileB = PrintFile::create([
            'print_order_id' => $order->id,
            'original_name' => 'b.pdf',
            'stored_path' => 'print-files/SSP-261208-055/b.pdf',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'file_size' => 10,
            'page_count' => 6,
        ]);

        // Dashboard verification filter shows the order
        $this->actingAs($admin)->get('/admin?status=WAITING_VERIFICATION')
            ->assertStatus(200)
            ->assertSee('SSP-261208-055');

        // Delete fileA -> 6 pages left -> Rp 3.000
        $this->actingAs($admin)->delete("/admin/orders/{$order->id}/files/{$fileA->id}")->assertRedirect();
        Storage::disk('local')->assertMissing('print-files/SSP-261208-055/a.pdf');

        $order->refresh();
        $this->assertSame(6, $order->total_pages);
        $this->assertSame(3000, $order->estimated_price);

        // Destroy whole order -> cleans up fileB and public payment proof
        $this->actingAs($admin)->delete("/admin/orders/{$order->id}")->assertRedirect('/admin');
        Storage::disk('local')->assertMissing('print-files/SSP-261208-055/b.pdf');
        Storage::disk('public')->assertMissing('payment-proofs/proof.jpg');
    }

    public function test_reports_account_settings_and_login_rate_limiting(): void
    {
        $admin = User::factory()->create([
            'email' => 'operator@satsetprint.local',
            'password' => bcrypt('secret1234'),
        ]);

        PrintOrder::create([
            'order_code' => 'SSP-261208-077',
            'customer_name' => 'Eko',
            'customer_phone' => '628123450077',
            'total_pages' => 10,
            'estimated_price' => 5000,
            'status' => OrderStatus::COMPLETED,
            'payment_status' => PaymentStatus::PAID,
        ]);

        // Reports index + CSV export
        $this->actingAs($admin)->get('/admin/reports?period=today')
            ->assertStatus(200)
            ->assertSee('SSP-261208-077');

        $csv = $this->actingAs($admin)->get('/admin/reports/export?period=today');
        $csv->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $csv->headers->get('content-type'));

        // Account profile & password update
        $this->actingAs($admin)->get('/admin/account')->assertStatus(200);
        $this->actingAs($admin)->post('/admin/account/profile', [
            'name' => 'Operator Utama',
            'email' => 'operator@satsetprint.local',
        ])->assertRedirect();
        $this->assertSame('Operator Utama', $admin->fresh()->name);

        $this->actingAs($admin)->post('/admin/account/password', [
            'current_password' => 'secret1234',
            'password' => 'newpass1234',
            'password_confirmation' => 'newpass1234',
        ])->assertRedirect();

        // Login rate limiter after 5 failed attempts
        $this->actingAs($admin)->post('/logout');
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'throttle@satsetprint.local',
                'password' => 'wrong-pass',
            ])->assertSessionHasErrors('email');
        }
        $limited = $this->post('/login', [
            'email' => 'throttle@satsetprint.local',
            'password' => 'wrong-pass',
        ]);
        $limited->assertSessionHasErrors('email');
        $this->assertStringContainsString('Terlalu banyak percobaan masuk', session('errors')->first('email'));
    }

    public function test_admin_can_create_filter_and_notify_campus_delivery_order(): void
    {
        $admin = User::factory()->create();

        Http::fake([
            'http://127.0.0.1:3200/send' => Http::response(['ok' => true], 200),
        ]);

        $this->actingAs($admin)->post('/admin/orders', [
            'customer_name' => 'Fajar Mahasiswa',
            'customer_phone' => '081234000111',
            'paper_size' => 'A4',
            'color_mode' => 'BW',
            'copies' => 1,
            'binding_type' => 'NONE',
            'pickup_method' => 'DELIVERY',
            'delivery_campus' => 'POLMAN',
            'delivery_address' => 'Pos Satpam Utama',
            'delivery_fee' => 2500,
            'manual_pages' => 4,
            'status' => 'QUEUED',
            'payment_status' => 'UNPAID',
        ])->assertRedirect();

        $order = PrintOrder::where('customer_name', 'Fajar Mahasiswa')->firstOrFail();
        $this->assertSame('DELIVERY', $order->pickup_method);
        $this->assertSame('POLMAN', $order->delivery_campus);
        $this->assertSame(2500, $order->delivery_fee);
        $this->assertSame(4500, $order->estimated_price); // 4*500 + 2500

        // Dashboard filter DELIVERY shows this order
        $this->actingAs($admin)->get('/admin?status=DELIVERY')
            ->assertStatus(200)
            ->assertSee($order->order_code)
            ->assertSee('Polman Majalengka');

        // Receipt & public tracker display campus info
        $this->actingAs($admin)->get("/admin/orders/{$order->id}/receipt")
            ->assertStatus(200)
            ->assertSee('Politeknik Manufaktur Bandung (Majalengka)')
            ->assertSee('Pos Satpam Utama');

        $this->get('/?code='.$order->order_code)
            ->assertStatus(200)
            ->assertSee('Politeknik Manufaktur Bandung (Majalengka)');

        // Status READY sends SIAP DIANTAR notification
        $this->actingAs($admin)->post("/admin/orders/{$order->id}/status", [
            'status' => 'READY',
            'notify_wa' => true,
        ])->assertRedirect();

        Http::assertSent(fn ($req) => str_contains($req->url(), '/send')
            && str_contains($req['message'], 'SIAP DIANTAR')
            && str_contains($req['message'], 'Politeknik Manufaktur Bandung'));
    }

    public function test_prune_files_command_and_webhook_secret_header_work(): void
    {
        $oldOrder = PrintOrder::create([
            'order_code' => 'SSP-261101-001',
            'customer_name' => 'Lama',
            'customer_phone' => '628111111111',
            'status' => OrderStatus::COMPLETED,
            'payment_status' => PaymentStatus::PAID,
        ]);
        PrintOrder::whereKey($oldOrder->id)->update(['updated_at' => now()->subHours(26)]);

        $recentOrder = PrintOrder::create([
            'order_code' => 'SSP-261101-002',
            'customer_name' => 'Baru Selesai',
            'customer_phone' => '628111111112',
            'status' => OrderStatus::COMPLETED,
            'payment_status' => PaymentStatus::PAID,
        ]);
        PrintOrder::whereKey($recentOrder->id)->update(['completed_at' => now()->subHours(3), 'updated_at' => now()->subHours(3)]);

        Storage::disk('local')->put('print-files/SSP-261101-001/old.pdf', '%PDF-1.4');
        PrintFile::create([
            'print_order_id' => $oldOrder->id,
            'original_name' => 'old.pdf',
            'stored_path' => 'print-files/SSP-261101-001/old.pdf',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'file_size' => 8,
            'page_count' => 1,
        ]);

        Storage::disk('local')->put('print-files/SSP-261101-002/recent.pdf', '%PDF-1.4');
        PrintFile::create([
            'print_order_id' => $recentOrder->id,
            'original_name' => 'recent.pdf',
            'stored_path' => 'print-files/SSP-261101-002/recent.pdf',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'file_size' => 8,
            'page_count' => 1,
        ]);

        $this->artisan('satset:prune-files')->assertExitCode(0);
        Storage::disk('local')->assertMissing('print-files/SSP-261101-001/old.pdf');
        Storage::disk('local')->assertExists('print-files/SSP-261101-002/recent.pdf');

        // Webhook secret via header
        config(['satset.whatsapp.webhook_secret' => 'rahasia-prod']);
        $this->postJson('/api/whatsapp/webhook', [
            'from' => '628111111111',
            'message' => 'halo',
        ])->assertStatus(401);

        $this->withHeaders(['X-Webhook-Secret' => 'rahasia-prod'])
            ->postJson('/api/whatsapp/webhook', [
                'from' => '628111111111',
                'message' => 'halo',
            ])->assertStatus(200);
    }

    public function test_admin_can_bulk_update_multiple_tariffs_at_once(): void
    {
        $admin = User::factory()->create();
        $poltekmi = PrintTariff::where('code', 'DELIVERY_POLTEKMI')->firstOrFail();
        $polman = PrintTariff::where('code', 'DELIVERY_POLMAN')->firstOrFail();

        $this->actingAs($admin)->get('/admin/tariffs')->assertStatus(200);

        $this->actingAs($admin)->patch('/admin/tariffs', [
            'tariffs' => [
                $poltekmi->id => [
                    'name' => $poltekmi->name,
                    'price' => 2000,
                    'unit_label' => 'order',
                    'is_active' => '1',
                ],
                $polman->id => [
                    'name' => $polman->name,
                    'price' => 3000,
                    'unit_label' => 'order',
                    'is_active' => '1',
                ],
            ],
        ])->assertRedirect();

        $this->assertSame(2000, $poltekmi->fresh()->price);
        $this->assertSame(3000, $polman->fresh()->price);
    }

    public function test_admin_can_send_telegram_test_message(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)->postJson('/admin/settings/telegram/test', [])
            ->assertStatus(400)
            ->assertJson(['ok' => false]);

        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]], 200),
        ]);

        $this->actingAs($admin)->postJson('/admin/settings/telegram/test', [
            'telegram_bot_token' => '123456:ABC-DEF',
            'telegram_chat_id' => '987654321',
        ])->assertStatus(200)
            ->assertJson(['ok' => true]);
    }

    public function test_admin_can_send_whatsapp_test_message_without_custom_message(): void
    {
        $admin = User::factory()->create();

        Http::fake([
            'http://127.0.0.1:3200/send' => Http::response(['ok' => true], 200),
        ]);

        $this->actingAs($admin)->postJson('/admin/settings/whatsapp/test', [
            'phone' => '6283126005188',
        ])->assertStatus(200)
            ->assertJson(['ok' => true]);
    }

    public function test_admin_can_save_store_maps_url_and_public_page_renders_gmaps_link(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)->post('/admin/settings', [
            'store_name' => 'Sat Set Print',
            'store_address' => 'Jl. KH Abdul Halim No. 10, Majalengka',
            'store_maps_url' => 'https://maps.app.goo.gl/SatSetMajalengka',
            'payment_methods' => [
                [
                    'type' => 'BANK',
                    'provider' => 'BCA',
                    'account_number' => '1234567890',
                    'account_name' => 'Sat Set Print',
                ],
                [
                    'type' => 'EWALLET',
                    'provider' => 'DANA',
                    'account_number' => '083126005188',
                    'account_name' => 'Sat Set Print',
                ],
            ],
        ])->assertRedirect();

        $setting = Setting::current()->fresh();
        $this->assertSame('https://maps.app.goo.gl/SatSetMajalengka', $setting->mapsLink());
        $this->assertCount(2, $setting->paymentMethodsList());

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('https://maps.app.goo.gl/SatSetMajalengka', false)
            ->assertSee('Buka di Google Maps')
            ->assertSee('BCA')
            ->assertSee('1234567890')
            ->assertSee('DANA')
            ->assertSee('083126005188');
    }

    public function test_security_headers_and_defensive_protections(): void
    {
        $admin = User::factory()->create();

        $this->get('/login')
            ->assertStatus(200)
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        // Reject dangerous javascript: URI in store_maps_url
        $this->actingAs($admin)->post('/admin/settings', [
            'store_name' => 'Sat Set Print',
            'store_maps_url' => 'javascript:alert(1)',
        ])->assertSessionHasErrors('store_maps_url');

        // Even if corrupted in DB directly, mapsLink refuses non-http/https schemes
        $setting = Setting::current();
        $setting->update(['store_maps_url' => 'javascript:alert(1)', 'store_address' => 'Majalengka']);
        $this->assertStringStartsWith('https://www.google.com/maps/search/', (string) $setting->fresh()->mapsLink());

        // CSV Formula Injection neutralization
        PrintOrder::create([
            'order_code' => 'SSP-261208-888',
            'customer_name' => '=CMD|\' /C calc\'!A0',
            'customer_phone' => '628123456789',
            'paper_size' => 'A4',
            'color_mode' => 'BW',
            'copies' => 1,
            'binding_type' => 'NONE',
            'total_pages' => 2,
            'estimated_price' => 1000,
            'status' => OrderStatus::QUEUED,
            'payment_status' => PaymentStatus::PAID,
        ]);

        $csvResponse = $this->actingAs($admin)->get('/admin/reports/export?period=today')
            ->assertStatus(200);
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringContainsString("'=CMD|", $csvContent);

        // Daemon requests include X-Daemon-Secret when configured
        config(['satset.whatsapp.webhook_secret' => 'rahasia-daemon-123']);
        Http::fake([
            'http://127.0.0.1:3200/status' => Http::response(['connected' => true, 'phone' => '628111'], 200),
        ]);

        $this->actingAs($admin)->getJson('/admin/settings/whatsapp/status')->assertStatus(200);
        Http::assertSent(fn ($req) => $req->hasHeader('X-Daemon-Secret', 'rahasia-daemon-123'));
    }

    public function test_hpp_cost_and_profit_loss_reporting_and_in_app_popups(): void
    {
        $admin = User::factory()->create();
        $bwTariff = PrintTariff::where('code', 'BW_A4')->firstOrFail();

        // Update HPP via bulk tariffs endpoint
        $this->actingAs($admin)->patch('/admin/tariffs', [
            'tariffs' => [
                $bwTariff->id => [
                    'name' => $bwTariff->name,
                    'price' => 500,
                    'cost_price' => 200,
                    'unit_label' => 'lembar',
                    'is_active' => 1,
                ],
            ],
        ])->assertRedirect();

        $this->assertSame(200, $bwTariff->fresh()->cost_price);

        // Manual order with 10 pages BW A4 -> Revenue 5.000, HPP 2.000, Laba +3.000
        $this->actingAs($admin)->post('/admin/orders', [
            'customer_name' => 'Siti Laba',
            'paper_size' => 'A4',
            'color_mode' => 'BW',
            'copies' => 1,
            'binding_type' => 'NONE',
            'pickup_method' => 'PICKUP',
            'status' => 'QUEUED',
            'payment_status' => 'PAID',
            'manual_pages' => 10,
        ])->assertRedirect();

        $order = PrintOrder::where('customer_name', 'Siti Laba')->firstOrFail();
        $this->assertSame(5000, $order->effectivePrice());
        $this->assertSame(2000, $order->effectiveCost());
        $this->assertSame(3000, $order->profit());

        // Reports page shows Omzet, Total HPP, Laba Bersih & layout includes global in-app modal/toast
        $this->actingAs($admin)->get('/admin/reports?period=today')
            ->assertStatus(200)
            ->assertSee('Total HPP (Modal)')
            ->assertSee('Laba Bersih')
            ->assertSee('5.000')
            ->assertSee('2.000')
            ->assertSee('+Rp 3.000')
            ->assertSee('id="satset-toast-container"', false)
            ->assertSee('id="satset-confirm-modal"', false);

        // CSV includes HPP & Laba/Rugi columns
        $csv = $this->actingAs($admin)->get('/admin/reports/export?period=today')->streamedContent();
        $this->assertStringContainsString('HPP / Modal (Rp)', $csv);
        $this->assertStringContainsString('Laba / Rugi (Rp)', $csv);
        $this->assertStringContainsString('3000', $csv);
    }

    public function test_admin_can_drag_reorder_tariffs_affecting_public_and_whatsapp(): void
    {
        $admin = User::factory()->create();
        $bw = PrintTariff::where('code', 'BW_A4')->firstOrFail();
        $color = PrintTariff::where('code', 'COLOR_A4')->firstOrFail();
        $spiral = PrintTariff::where('code', 'BIND_SPIRAL')->firstOrFail();

        $this->actingAs($admin)->get('/admin/tariffs')
            ->assertStatus(200)
            ->assertSee('tariff-drag-handle')
            ->assertSee('/admin/tariffs/reorder');

        // Reorder so BIND_SPIRAL comes before BW_A4 and COLOR_A4
        $restIds = PrintTariff::whereNotIn('id', [$spiral->id, $color->id, $bw->id])->orderBy('sort_order')->pluck('id')->all();
        $newOrder = array_merge([$spiral->id, $color->id, $bw->id], $restIds);

        $this->actingAs($admin)->patchJson('/admin/tariffs/reorder', [
            'order' => $newOrder,
        ])->assertStatus(200)->assertJson(['ok' => true]);

        $this->assertSame(1, $spiral->fresh()->sort_order);
        $this->assertSame(2, $color->fresh()->sort_order);
        $this->assertSame(3, $bw->fresh()->sort_order);

        // Public page respects the new order
        $publicHtml = $this->get('/')->assertStatus(200)->getContent();
        $this->assertLessThan(
            strpos($publicHtml, 'Print Warna A4'),
            strpos($publicHtml, 'Jilid Spiral Kawat')
        );
        $this->assertLessThan(
            strpos($publicHtml, 'Print Hitam Putih A4'),
            strpos($publicHtml, 'Print Warna A4')
        );

        // WhatsApp Bot HARGA reply respects the new order too
        $waReply = $this->postJson('/api/whatsapp/webhook', [
            'from' => '6281234567890',
            'name' => 'Buyer Urutan',
            'message' => 'HARGA',
        ])->assertStatus(200)->json('reply');

        $this->assertLessThan(
            strpos($waReply, 'Print Warna A4'),
            strpos($waReply, 'Jilid Spiral Kawat')
        );
        $this->assertLessThan(
            strpos($waReply, 'Print Hitam Putih A4'),
            strpos($waReply, 'Print Warna A4')
        );
    }

    public function test_admin_can_customize_operational_hours_schedule_and_force_closed_notice(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)->get('/admin/settings')
            ->assertStatus(200)
            ->assertSee('Jadwal Buka')
            ->assertSee('Jam Buka (WIB)')
            ->assertSee('Jam Tutup (WIB)');

        $this->actingAs($admin)->post('/admin/settings', [
            'store_name' => 'Sat Set Print',
            'business_hours' => '07.00 - 21.00 WIB',
            'open_time' => '08:00',
            'close_time' => '20:00',
            'open_days' => [1, 2, 3, 4, 5, 6],
            'is_force_closed' => 1,
            'closed_notice' => 'Admin sedang keluar sebentar, order masuk antrean jam 08.00.',
        ])->assertRedirect();

        $setting = Setting::current()->fresh();
        $this->assertSame('08:00', $setting->open_time);
        $this->assertSame('20:00', $setting->close_time);
        $this->assertSame([1, 2, 3, 4, 5, 6], $setting->open_days);
        $this->assertSame('08.00 - 20.00 WIB', $setting->business_hours);
        $this->assertTrue($setting->is_force_closed);
        $this->assertFalse($setting->isStoreOpen());
    }

    public function test_admin_can_crud_dropdown_options_and_use_them_in_orders_and_public_calculator(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)->get('/admin/options')->assertStatus(200)->assertSee('F4 / Folio');

        // Create custom paper, color, binding, and delivery options
        $this->actingAs($admin)->post('/admin/options', [
            'group' => 'PAPER',
            'code' => '4R',
            'label' => 'Cetak Foto 4R',
            'keywords' => '4r,foto 4r',
        ])->assertRedirect();

        $this->actingAs($admin)->post('/admin/options', [
            'group' => 'COLOR',
            'code' => 'GLOSSY',
            'label' => 'Kertas Glossy',
        ])->assertRedirect();

        $this->actingAs($admin)->post('/admin/options', [
            'group' => 'BINDING',
            'code' => 'STAPLES',
            'label' => 'Steples Tengah',
        ])->assertRedirect();

        $this->actingAs($admin)->post('/admin/options', [
            'group' => 'DELIVERY',
            'code' => 'UNMA',
            'label' => 'Antar ke Universitas Majalengka',
            'keywords' => 'unma',
        ])->assertRedirect();

        // Newly added options appear dynamically in public calculator, tariffs, and order creation
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Cetak Foto 4R')
            ->assertSee('Kertas Glossy')
            ->assertSee('Steples Tengah')
            ->assertSee('Antar ke Universitas Majalengka');

        $this->actingAs($admin)->get('/admin/tariffs')->assertStatus(200)->assertSee('Cetak Foto 4R');
        $this->actingAs($admin)->get('/admin/orders/create')->assertStatus(200)->assertSee('Steples Tengah');

        // Matching tariff + creating order with dynamic custom options works cleanly
        PrintTariff::create([
            'code' => 'GLOSSY_4R',
            'name' => 'Foto Glossy 4R',
            'category' => 'PRINT',
            'paper_size' => '4R',
            'color_mode' => 'GLOSSY',
            'unit_label' => 'lembar',
            'price' => 3500,
            'cost_price' => 1000,
            'is_active' => true,
            'sort_order' => 40,
        ]);

        $this->actingAs($admin)->post('/admin/orders', [
            'customer_name' => 'Pembeli Foto',
            'paper_size' => '4R',
            'color_mode' => 'GLOSSY',
            'copies' => 2,
            'binding_type' => 'STAPLES',
            'pickup_method' => 'DELIVERY',
            'delivery_campus' => 'UNMA',
            'status' => 'QUEUED',
            'payment_status' => 'UNPAID',
            'manual_pages' => 1,
        ])->assertRedirect();

        $order = PrintOrder::where('customer_name', 'Pembeli Foto')->firstOrFail();
        $this->assertSame('4R', $order->paper_size);
        $this->assertSame(7000, $order->effectivePrice());
        $this->assertSame('Kertas Glossy', $order->colorLabel());
        $this->assertSame('Steples Tengah', $order->bindingLabel());
        $this->assertSame('Antar ke Universitas Majalengka', $order->campusLabel());

        // Bulk update & delete option
        $opt = PrintOption::where('group', 'PAPER')->where('code', '4R')->firstOrFail();
        $this->actingAs($admin)->patch('/admin/options', [
            'active_group' => 'PAPER',
            'options' => [
                $opt->id => [
                    'label' => 'Cetak Foto 4R Pro',
                    'keywords' => '4r,foto',
                    'sort_order' => 5,
                    'is_active' => 1,
                ],
            ],
        ])->assertRedirect();
        $this->assertSame('Cetak Foto 4R Pro', $opt->fresh()->label);

        $this->actingAs($admin)->delete("/admin/options/{$opt->id}")->assertRedirect();
        $this->assertDatabaseMissing('print_options', ['id' => $opt->id]);
    }

    public function test_admin_can_preview_upload_verify_and_reject_payment_proof(): void
    {
        Storage::fake('public');
        Http::fake([
            'http://127.0.0.1:3200/*' => Http::response(['ok' => true], 200),
        ]);

        $admin = User::factory()->create();
        $order = PrintOrder::create([
            'order_code' => 'SSP-261209-101',
            'customer_name' => 'Rizki',
            'customer_phone' => '6281234567890',
            'status' => OrderStatus::PENDING_CONFIRMATION,
            'payment_status' => PaymentStatus::UNPAID,
            'total_pages' => 10,
            'estimated_price' => 10000,
        ]);

        // Show page renders empty payment proof state
        $this->actingAs($admin)->get("/admin/orders/{$order->id}")
            ->assertStatus(200)
            ->assertSee('Pembayaran & Bukti Bayar')
            ->assertSee('Belum ada file bukti pembayaran terlampir');

        // Upload manual proof without immediate PAID flag -> sets WAITING_VERIFICATION
        $img = UploadedFile::fake()->image('struk.jpg', 400, 600);
        $this->actingAs($admin)->post("/admin/orders/{$order->id}/payment-proof", [
            'proof' => $img,
        ])->assertRedirect();

        $order->refresh();
        $this->assertSame(PaymentStatus::WAITING_VERIFICATION, $order->payment_status);
        $this->assertNotNull($order->payment_proof_path);
        Storage::disk('public')->assertExists($order->payment_proof_path);

        // Protected preview & download route works
        $this->actingAs($admin)->get("/admin/orders/{$order->id}/payment-proof")
            ->assertStatus(200);
        $this->actingAs($admin)->get("/admin/orders/{$order->id}/payment-proof?download=1")
            ->assertStatus(200);

        // Dashboard shows "Cek Bukti" button & show page shows "Cek Bukti Bayar"
        $this->actingAs($admin)->get('/admin?status=WAITING_VERIFICATION')
            ->assertStatus(200)
            ->assertSee('Cek Bukti');
        $this->actingAs($admin)->get("/admin/orders/{$order->id}")
            ->assertStatus(200)
            ->assertSee('Cek Bukti Bayar');

        // Reject proof deletes file, resets status to UNPAID, and notifies customer via WA
        $oldPath = $order->payment_proof_path;
        $this->actingAs($admin)->post("/admin/orders/{$order->id}/payment-reject", [
            'reason' => 'Foto buram',
            'notify_wa' => '1',
        ])->assertRedirect();

        $order->refresh();
        $this->assertSame(PaymentStatus::UNPAID, $order->payment_status);
        $this->assertNull($order->payment_proof_path);
        Storage::disk('public')->assertMissing($oldPath);
        Http::assertSent(fn ($req) => str_contains($req->url(), '/send') && str_contains((string) $req['message'], 'Foto buram'));

        // Re-upload & verify paid with WA confirmation
        $img2 = UploadedFile::fake()->image('struk-jelas.png', 500, 700);
        $this->actingAs($admin)->post("/admin/orders/{$order->id}/payment-proof", [
            'proof' => $img2,
            'mark_paid' => '1',
        ])->assertRedirect();

        $this->assertSame(PaymentStatus::PAID, $order->fresh()->payment_status);

        // Mark paid endpoint also supports optional notify_wa
        $order->update(['payment_status' => PaymentStatus::WAITING_VERIFICATION]);
        $this->actingAs($admin)->post("/admin/orders/{$order->id}/paid", [
            'notify_wa' => '1',
        ])->assertRedirect();
        $this->assertSame(PaymentStatus::PAID, $order->fresh()->payment_status);
        Http::assertSent(fn ($req) => str_contains($req->url(), '/send') && str_contains((string) $req['message'], 'LUNAS'));
    }

    public function test_new_tariffs_auto_link_with_options_calculator_and_wa_price_list_without_duplicate_headers(): void
    {
        $admin = User::factory()->create();

        // Add standalone PRINT service & new FINISHING service at higher sort_order (after DELIVERY)
        $this->actingAs($admin)->post('/admin/tariffs', [
            'code' => 'PP_2X3',
            'name' => 'Pass Photo Ukuran 2x3 (Isi 5)',
            'category' => 'PRINT',
            'paper_size' => 'ANY',
            'color_mode' => 'ANY',
            'unit_label' => 'lembar',
            'price' => 5000,
            'cost_price' => 1500,
        ])->assertRedirect();

        $this->actingAs($admin)->post('/admin/tariffs', [
            'code' => 'SCAN',
            'name' => 'Scan Dokumen A4',
            'category' => 'FINISHING',
            'paper_size' => 'ANY',
            'color_mode' => 'ANY',
            'unit_label' => 'lembar',
            'price' => 1000,
            'cost_price' => 200,
        ])->assertRedirect();

        // PrintOption entries automatically linked
        $this->assertDatabaseHas('print_options', [
            'group' => 'PAPER',
            'code' => 'PP_2X3',
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('print_options', [
            'group' => 'BINDING',
            'code' => 'SCAN',
            'is_active' => true,
        ]);

        // Public website & admin order creation see new options automatically
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Pass Photo Ukuran 2x3 (Isi 5)')
            ->assertSee('Scan Dokumen A4');
        $this->actingAs($admin)->get('/admin/orders/create')
            ->assertStatus(200)
            ->assertSee('Pass Photo Ukuran 2x3 (Isi 5)')
            ->assertSee('Scan Dokumen A4');

        // Creating order with auto-linked PP_2X3 calculates exact Rp 5.000/lembar (2x = Rp 10.000)
        $this->actingAs($admin)->post('/admin/orders', [
            'customer_name' => 'Pembeli Pas Foto',
            'paper_size' => 'PP_2X3',
            'color_mode' => 'COLOR',
            'copies' => 2,
            'binding_type' => 'NONE',
            'pickup_method' => 'PICKUP',
            'status' => 'QUEUED',
            'payment_status' => 'UNPAID',
            'manual_pages' => 1,
        ])->assertRedirect();

        $photoOrder = PrintOrder::where('customer_name', 'Pembeli Pas Foto')->firstOrFail();
        $this->assertSame(10000, $photoOrder->estimated_price);
        $this->assertSame(3000, $photoOrder->cost_total);

        // WA "harga" command groups categories cleanly without duplicate headers
        $waPrices = $this->postJson('/api/whatsapp/webhook', [
            'from' => '628123450001',
            'name' => 'Tami',
            'message' => 'harga',
        ])->assertStatus(200);

        $reply = (string) $waPrices->json('reply');
        $this->assertSame(1, substr_count($reply, '*Cetak & Foto*'));
        $this->assertSame(1, substr_count($reply, '*Finishing & Jilid*'));
        $this->assertSame(1, substr_count($reply, '*Antar Kampus*'));
        $this->assertStringContainsString('Pass Photo Ukuran 2x3 (Isi 5)', $reply);
        $this->assertStringContainsString('Scan Dokumen A4', $reply);
    }

    public function test_prune_abandoned_drafts_dashboard_delivery_search_and_chat_order_link(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create();

        // 1. Stale DRAFT older than 3 days gets pruned and resets WA session
        $staleDraft = PrintOrder::create([
            'order_code' => 'SSP-261201-999',
            'customer_name' => 'Draft Lama',
            'customer_phone' => '6289988776655',
            'status' => OrderStatus::DRAFT,
            'payment_status' => PaymentStatus::UNPAID,
        ]);
        Storage::disk('local')->put('print-files/SSP-261201-999/old.pdf', 'dummy');
        PrintFile::create([
            'print_order_id' => $staleDraft->id,
            'original_name' => 'old.pdf',
            'stored_path' => 'print-files/SSP-261201-999/old.pdf',
            'extension' => 'pdf',
            'file_size' => 5,
            'page_count' => 1,
        ]);
        \DB::table('print_orders')->where('id', $staleDraft->id)->update(['updated_at' => now()->subDays(5)]);

        $session = WaChatSession::create([
            'phone' => '6289988776655',
            'customer_name' => 'Draft Lama',
            'state' => 'AWAITING_OPTIONS',
            'active_order_id' => $staleDraft->id,
            'last_message_at' => now()->subDays(5),
        ]);

        $this->artisan('satset:prune-files --days=1 --draft-days=3')->assertExitCode(0);
        Storage::disk('local')->assertMissing('print-files/SSP-261201-999/old.pdf');
        $this->assertSame(OrderStatus::CANCELLED, $staleDraft->fresh()->status);
        $this->assertSame('IDLE', $session->fresh()->state);
        $this->assertNull($session->fresh()->active_order_id);

        // 2. Dashboard search matches delivery_campus & delivery_address + Chat Monitor shows readable state & order link
        $activeOrder = PrintOrder::create([
            'order_code' => 'SSP-261209-888',
            'customer_name' => 'Surya',
            'customer_phone' => '6285544332211',
            'status' => OrderStatus::PENDING_CONFIRMATION,
            'payment_status' => PaymentStatus::UNPAID,
            'pickup_method' => 'DELIVERY',
            'delivery_campus' => 'POLMAN',
            'delivery_address' => 'Bengkel Mesin Gedung B',
        ]);
        WaChatSession::create([
            'phone' => '6285544332211',
            'customer_name' => 'Surya',
            'state' => 'AWAITING_FINAL_CONFIRM',
            'active_order_id' => $activeOrder->id,
            'last_message_at' => now(),
        ]);

        $this->actingAs($admin)->get('/admin?q=Bengkel')
            ->assertStatus(200)
            ->assertSee('SSP-261209-888');

        $this->actingAs($admin)->get('/admin/chats?phone=6285544332211')
            ->assertStatus(200)
            ->assertSee('Menunggu Konfirmasi Final')
            ->assertSee('Order #SSP-261209-888');
    }
}
