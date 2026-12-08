# Sat Set Print — Asisten Order Print WhatsApp & Dashboard Solo-Admin

Sistem layanan cetak dokumen **Sat Set Print** yang dirancang khusus untuk dikelola oleh **1 orang (solo operator)**:
- **Sisi Pelanggan (100% di WhatsApp):** Cukup chat dan kirim file PDF/DOCX/gambar langsung ke WhatsApp. Bot otomatis menyimpan file, menghitung halaman PDF, menanyakan spesifikasi cetak (BW/Warna, kertas, rangkap, jilid), menghitung estimasi harga, dan menerima foto bukti transfer.
- **Sisi Admin (Web Dashboard Ringan):** Semua file dari WhatsApp tersusun rapi per kode order (`#SSP-...`), bisa di-preview/download langsung di komputer printer, ubah status cetak dalam 1 klik (otomatis kirim notif WA ke pelanggan), atur tarif, dan pantau/balas chat WA termasuk mode jeda bot (*Human Handoff*).

---

## Struktur Proyek

- `app/Services/PdfPageCounterService.php` — Penghitung halaman otomatis untuk PDF (`smalot/pdfparser` + fallback parser) dan penanda estimasi untuk file Office/DOCX.
- `app/Services/PriceCalculatorService.php` — Kalkulator estimasi biaya cetak & finishing berdasarkan tabel `print_tariffs`.
- `app/Services/WhatsAppBotService.php` — Alur chat bot WA, penyimpanan file/bukti bayar, mode *Chat Admin* (jeda bot), dan pengiriman notifikasi status cetak.
- `app/Http/Controllers/Api/WhatsAppWebhookController.php` — Endpoint `GET/POST /api/whatsapp/webhook` yang menerima JSON teks maupun `multipart/form-data` lampiran file dari `wa-service`.
- `app/Http/Controllers/Admin/` — Dashboard Antrean Print, Detail Order & Download File, Monitor Chat WA, Tarif, dan Pengaturan Gateway WA.
- `wa-service/` — Microservice Node.js Baileys (port `3200`) yang otomatis mengunduh dokumen/gambar dari WhatsApp dan meneruskannya ke Laravel webhook.

---

## Skema Database Utama

1. **`settings`** — Nama toko, jam buka, alamat ambil, rekening/QRIS, token Telegram alert, dan status gateway WA.
2. **`print_tariffs`** — Tarif cetak per halaman (`BW_A4`, `COLOR_A4`, `BW_F4`, `COLOR_F4`, `BW_A3`, `COLOR_A3`) dan finishing (`BIND_LAKBAN`, `BIND_SPIRAL`, `LAMINATING`).
3. **`print_orders`** — Data order (`order_code`, `customer_name`, `customer_phone`, `paper_size`, `color_mode`, `copies`, `binding_type`, `total_pages`, `estimated_price`, `final_price`, `payment_status`, `payment_proof_path`, `status`).
4. **`print_files`** — Daftar file lampiran tiap order (`original_name`, `stored_path`, `page_count`, `is_page_count_estimated`).
5. **`wa_chat_sessions`** — State percakapan per nomor WA (`IDLE`, `AWAITING_OPTIONS`, `AWAITING_PAYMENT_PROOF`, `HUMAN_HANDOFF`) + referensi `active_order_id`.
6. **`chat_logs`** — Riwayat pesan masuk/keluar/balasan admin.

---

## Cara Menjalankan di Lokal

### 1. Backend & Dashboard Laravel
```bash
cd SatSetPrint
composer install
php artisan migrate --seed
php artisan storage:link
php artisan serve --port=8000
```
Login default admin (dari `.env`):
- **URL:** `http://127.0.0.1:8000/login`
- **Email:** `admin@satsetprint.local`
- **Password:** `satset12345`

### 2. Microservice WhatsApp (`wa-service`)
```bash
cd SatSetPrint/wa-service
cp .env.example .env
npm install
npm start
```
Lalu buka menu **Bot WA & Pengaturan** di dashboard admin untuk scan QR Code WhatsApp.
