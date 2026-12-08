@extends('layouts.admin')

@section('title', 'Bot WA & Pengaturan')

@section('content')
    <div>
        <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-[#141619]">Pengaturan Toko &amp; Bot WhatsApp</h1>
        <p class="text-xs sm:text-sm text-[#575B64] mt-0.5">Tautkan perangkat WhatsApp Gateway, atur rekening pembayaran, jam operasional, dan alert Telegram.</p>
    </div>

    <!-- WhatsApp Gateway -->
    <section class="bg-white border border-[#E3E1DA] rounded-xl p-4 sm:p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-[#EFECE5] pb-3.5">
            <div>
                <h2 class="text-sm font-bold text-[#141619]">WhatsApp Bot Gateway (Baileys Self-Hosted)</h2>
                <p class="text-xs text-[#575B64] mt-0.5">Scan QR Code menggunakan aplikasi WhatsApp di ponsel toko. Pemantauan status berjalan otomatis di latar belakang.</p>
            </div>
            <span id="wa-status-pill" class="inline-flex items-center gap-2 self-start sm:self-auto px-3 py-1 rounded-full text-xs font-semibold bg-[#F8F7F3] text-[#4B5058] border border-[#DBD8CE]">
                Memeriksa status...
            </span>
        </div>

        <div id="wa-connected-box" class="hidden bg-[#F8F7F3] border border-[#E3E1DA] rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <div id="wa-connected-phone" class="font-mono font-bold text-[#141619] text-sm"></div>
                <div id="wa-connected-name" class="text-xs text-[#575B64] mt-0.5"></div>
            </div>
            <div class="grid grid-cols-2 sm:flex gap-2">
                <button type="button" id="btn-refresh-wa" class="min-h-[38px] px-3.5 py-1.5 rounded-lg bg-white hover:bg-[#EFEDE6] border border-[#DBD8CE] text-xs font-semibold text-[#141619] cursor-pointer transition">
                    Segarkan Status
                </button>
                <button type="button" id="btn-logout-wa" class="min-h-[38px] px-3.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-800 border border-rose-200 text-xs font-bold cursor-pointer transition">
                    Putuskan Perangkat
                </button>
            </div>
        </div>

        <div id="wa-qr-box" class="hidden flex flex-col sm:flex-row items-center gap-5 bg-[#F8F7F3] border border-[#E3E1DA] rounded-xl p-4 sm:p-5">
            <div class="w-48 h-48 bg-white border border-[#DBD8CE] rounded-xl p-2.5 flex items-center justify-center shrink-0">
                <img id="wa-qr-img" src="" alt="QR WhatsApp" class="w-full h-full object-contain hidden">
                <span id="wa-qr-placeholder" class="text-xs text-[#717680] text-center px-2">Menunggu QR Code dari daemon ({{ $daemonUrl }})...</span>
            </div>
            <div class="text-xs text-[#4B5058] space-y-2.5 text-center sm:text-left">
                <div class="font-bold text-[#141619] text-sm">Langkah Tautkan Nomor WhatsApp</div>
                <p>1. Pastikan microservice <code class="px-1.5 py-0.5 rounded bg-white border border-[#E3E1DA] font-mono text-[#141619]">wa-service</code> aktif di port <span class="font-mono">3200</span>.</p>
                <p>2. Di WhatsApp ponsel, buka <strong>Perangkat Tertaut</strong> &rarr; <strong>Tautkan Perangkat</strong> lalu scan QR di samping.</p>
                <button type="button" id="btn-refresh-qr" class="min-h-[38px] px-4 py-1.5 rounded-lg bg-[#141619] hover:bg-[#272A30] text-white text-xs font-semibold cursor-pointer transition">
                    Muat Ulang QR
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-[11px] font-mono">
            <div class="p-3 rounded-lg bg-[#F8F7F3] border border-[#E3E1DA] text-[#141619] break-all">
                <span class="block text-[#717680] uppercase font-sans font-bold text-[10px] mb-0.5">Daemon Host</span>
                {{ $daemonUrl }}
            </div>
            <div class="p-3 rounded-lg bg-[#F8F7F3] border border-[#E3E1DA] text-[#141619] break-all flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <span class="block text-[#717680] uppercase font-sans font-bold text-[10px] mb-0.5">Webhook Laravel</span>
                    <span>{{ $webhookUrl }}</span>
                </div>
                <button type="button" onclick="copySettingValue('{{ $webhookUrl }}', this)"
                        class="font-sans px-2 py-1 rounded bg-white border border-[#DBD8CE] hover:bg-[#EFEDE6] text-[10px] font-semibold text-[#141619] shrink-0 cursor-pointer">
                    Salin
                </button>
            </div>
        </div>

        <div class="p-3 rounded-lg bg-[#F8F7F3] border border-[#E3E1DA] text-[11px] text-[#4B5058]">
            <span class="font-bold text-[#141619]">Kata kunci bot WA aktif:</span>
            <span class="font-mono">MENU</span>, <span class="font-mono">HARGA</span>, <span class="font-mono">CEK</span>, <span class="font-mono">CHAT ADMIN</span>, dan <span class="font-mono">/bot</span> (dari WA admin untuk mengaktifkan bot kembali setelah mode manual).
        </div>

        <!-- Test Send WA -->
        <div class="pt-3 border-t border-[#EFECE5] flex flex-col sm:flex-row sm:items-center gap-2.5 text-xs">
            <input id="wa-test-phone" type="text" placeholder="No. WA tujuan tes, misal: 62812..." inputmode="tel"
                   class="sm:w-60 min-h-[38px] px-3 py-1.5 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] font-mono text-[#141619] focus:bg-white focus:outline-none focus:border-[#141619]">
            <button type="button" id="btn-test-wa"
                    class="min-h-[38px] px-4 py-1.5 rounded-lg bg-[#F8F7F3] hover:bg-[#EFEDE6] border border-[#DBD8CE] font-semibold text-[#141619] cursor-pointer transition">
                Kirim Pesan Tes WA
            </button>
            <span id="wa-test-result" class="text-[11px] text-[#575B64]"></span>
        </div>
    </section>

    <!-- Store & Notification Form -->
    <form action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data" class="bg-white border border-[#E3E1DA] rounded-xl p-4 sm:p-5 space-y-5 text-xs">
        @csrf
        <div class="border-b border-[#EFECE5] pb-3">
            <h2 class="text-sm font-bold text-[#141619]">Profil Toko, Pembayaran &amp; Otomasi</h2>
            <p class="text-xs text-[#575B64] mt-0.5">Informasi ini dipakai langsung dalam pesan balasan otomatis bot ke pelanggan.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="store_name" class="block font-semibold text-[#141619] mb-1.5">Nama Toko</label>
                <input id="store_name" type="text" name="store_name" value="{{ old('store_name', $setting->store_name) }}" required
                       class="w-full min-h-[42px] px-3 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619] focus:bg-white focus:outline-none focus:border-[#141619]">
            </div>
            <div>
                <label for="store_tagline" class="block font-semibold text-[#141619] mb-1.5">Tagline Halaman Publik</label>
                <input id="store_tagline" type="text" name="store_tagline" value="{{ old('store_tagline', $setting->store_tagline) }}" placeholder="Cetak Dokumen Cepat & Rapi via WhatsApp"
                       class="w-full min-h-[42px] px-3 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619] focus:bg-white focus:outline-none focus:border-[#141619]">
            </div>
            <div>
                <label for="business_hours" class="block font-semibold text-[#141619] mb-1.5">Teks Jam Operasional (Tampilan)</label>
                <input id="business_hours" type="text" name="business_hours" value="{{ old('business_hours', $setting->business_hours) }}" placeholder="07.00 - 21.00 WIB"
                       class="w-full min-h-[42px] px-3 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619] focus:bg-white focus:outline-none focus:border-[#141619]">
            </div>
            <div>
                <label for="admin_whatsapp" class="block font-semibold text-[#141619] mb-1.5">Nomor WA Admin</label>
                <input id="admin_whatsapp" type="text" name="admin_whatsapp" value="{{ old('admin_whatsapp', $setting->admin_whatsapp) }}" placeholder="62812..." inputmode="tel"
                       class="w-full min-h-[42px] px-3 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] font-mono text-[#141619] focus:bg-white focus:outline-none focus:border-[#141619]">
            </div>
            <div>
                <label for="store_address" class="block font-semibold text-[#141619] mb-1.5">Alamat Pengambilan</label>
                <input id="store_address" type="text" name="store_address" value="{{ old('store_address', $setting->store_address) }}" placeholder="Jl. ... Majalengka"
                       class="w-full min-h-[42px] px-3 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619] focus:bg-white focus:outline-none focus:border-[#141619]">
            </div>
            <div>
                <div class="flex items-center justify-between gap-2 mb-1.5">
                    <label for="store_maps_url" class="block font-semibold text-[#141619]">Link Google Maps Lokasi Toko (Opsional)</label>
                    @if ($setting->mapsLink())
                        <a href="{{ $setting->mapsLink() }}" target="_blank" rel="noopener" class="text-[11px] font-semibold text-[#0F62FE] hover:underline">
                            Buka Maps
                        </a>
                    @endif
                </div>
                <input id="store_maps_url" type="url" name="store_maps_url" value="{{ old('store_maps_url', $setting->store_maps_url) }}" placeholder="https://maps.app.goo.gl/..."
                       class="w-full min-h-[42px] px-3 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] font-mono text-[#141619] focus:bg-white focus:outline-none focus:border-[#141619]">
            </div>
        </div>

        <!-- Jadwal Buka & Tutup Otomatis (WIB) -->
        @php
            $storeOpenNow = $setting->isStoreOpen();
            $selectedDays = old('open_days', $setting->open_days ?? [1, 2, 3, 4, 5, 6, 7]);
            if (! is_array($selectedDays)) {
                $selectedDays = [1, 2, 3, 4, 5, 6, 7];
            }
            $selectedDays = array_map('intval', $selectedDays);
        @endphp
        <div class="pt-4 border-t border-[#EFECE5] space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-[#141619]">Jadwal Buka &amp; Info Tutup Otomatis (WIB)</h3>
                    <p class="text-[11px] text-[#575B64]">Di luar jam/hari buka, Bot WA tetap menerima file &amp; antrean dengan menyertakan pemberitahuan toko sedang tutup.</p>
                </div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold border self-start sm:self-auto {{ $storeOpenNow ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-amber-50 text-amber-800 border-amber-200' }}">
                    <span class="w-2 h-2 rounded-full {{ $storeOpenNow ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                    <span>Status Sekarang: {{ $storeOpenNow ? 'Sedang Buka' : ($setting->is_force_closed ? 'Tutup Sementara' : 'Di Luar Jam Buka') }}</span>
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                <div class="sm:col-span-3">
                    <label for="open_time" class="block font-semibold text-[#141619] mb-1.5">Jam Buka (WIB)</label>
                    <input id="open_time" type="time" name="open_time" value="{{ old('open_time', $setting->open_time ?: '07:00') }}"
                           class="w-full min-h-[40px] px-3 py-1.5 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] font-mono text-[#141619] focus:bg-white focus:outline-none focus:border-[#141619]">
                </div>
                <div class="sm:col-span-3">
                    <label for="close_time" class="block font-semibold text-[#141619] mb-1.5">Jam Tutup (WIB)</label>
                    <input id="close_time" type="time" name="close_time" value="{{ old('close_time', $setting->close_time ?: '21:00') }}"
                           class="w-full min-h-[40px] px-3 py-1.5 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] font-mono text-[#141619] focus:bg-white focus:outline-none focus:border-[#141619]">
                </div>
                <div class="sm:col-span-6">
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                        <span class="block font-semibold text-[#141619]">Hari Operasional</span>
                        <div class="flex items-center gap-1.5 text-[10px]">
                            <button type="button" data-day-preset="1,2,3,4,5,6,7" class="px-2 py-0.5 rounded bg-[#EFEDE6] hover:bg-[#E3E1DA] font-semibold text-[#141619] cursor-pointer">Setiap Hari</button>
                            <button type="button" data-day-preset="1,2,3,4,5,6" class="px-2 py-0.5 rounded bg-[#EFEDE6] hover:bg-[#E3E1DA] font-semibold text-[#141619] cursor-pointer">Sen–Sab</button>
                            <button type="button" data-day-preset="1,2,3,4,5" class="px-2 py-0.5 rounded bg-[#EFEDE6] hover:bg-[#E3E1DA] font-semibold text-[#141619] cursor-pointer">Sen–Jum</button>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ([1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 7 => 'Min'] as $dNum => $dLabel)
                            <label class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[11px] font-semibold text-[#141619] cursor-pointer select-none">
                                <input type="checkbox" name="open_days[]" value="{{ $dNum }}" @checked(in_array($dNum, $selectedDays, true))
                                       class="open-day-checkbox w-3.5 h-3.5 rounded border-[#DBD8CE] text-[#141619] focus:ring-[#141619]">
                                <span>{{ $dLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-start">
                <label class="sm:col-span-4 flex items-center justify-between gap-3 p-3 rounded-lg bg-[#F8F7F3] border border-[#E3E1DA] cursor-pointer select-none">
                    <div>
                        <span class="block font-semibold text-[#141619]">Tutup Sementara (Manual)</span>
                        <span class="block text-[10px] text-[#717680]">Aktifkan saat libur / istirahat mendadak.</span>
                    </div>
                    <input type="checkbox" name="is_force_closed" value="1" @checked(old('is_force_closed', $setting->is_force_closed))
                           class="w-4 h-4 rounded border-[#DBD8CE] text-[#141619] focus:ring-[#141619] shrink-0">
                </label>
                <div class="sm:col-span-8">
                    <label for="closed_notice" class="block font-semibold text-[#141619] mb-1">Pesan Tambahan Saat Tutup (Opsional)</label>
                    <input id="closed_notice" type="text" name="closed_notice" value="{{ old('closed_notice', $setting->closed_notice) }}"
                           placeholder="Pesanan & file Anda tetap kami terima untuk antrean dan akan segera diproses saat toko buka kembali."
                           class="w-full min-h-[40px] px-3 py-1.5 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619] focus:bg-white focus:outline-none focus:border-[#141619]">
                </div>
            </div>
        </div>

        <!-- Structured Payment Methods: m-Banking & E-Wallet -->
        <div class="pt-4 border-t border-[#EFECE5] space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-[#141619]">Daftar Transfer Bank / m-Banking &amp; E-Wallet</h3>
                    <p class="text-[11px] text-[#575B64]">Ditampilkan rapi di halaman publik dan dikirim otomatis oleh Bot WhatsApp bersama gambar QRIS.</p>
                </div>
                <button type="button" id="btn-add-payment-method"
                        class="min-h-[36px] inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#F8F7F3] hover:bg-[#EFEDE6] border border-[#DBD8CE] text-xs font-semibold text-[#141619] cursor-pointer transition self-start sm:self-auto">
                    <span>+ Tambah Rekening / E-Wallet</span>
                </button>
            </div>

            @php
                $existingMethods = old('payment_methods', $setting->paymentMethodsList());
                if (empty($existingMethods)) {
                    $existingMethods = [
                        ['type' => 'BANK', 'provider' => '', 'account_number' => '', 'account_name' => ''],
                    ];
                }
            @endphp

            <div id="payment-methods-list" class="space-y-2.5">
                @foreach ($existingMethods as $idx => $pm)
                    <div class="pm-row grid grid-cols-1 sm:grid-cols-12 gap-2.5 p-3 rounded-xl bg-[#F8F7F3] border border-[#E3E1DA] items-center">
                        <div class="sm:col-span-3">
                            <select name="payment_methods[{{ $idx }}][type]" class="w-full min-h-[38px] px-2.5 py-1.5 rounded-lg bg-white border border-[#DBD8CE] text-[#141619]">
                                <option value="BANK" @selected(($pm['type'] ?? 'BANK') === 'BANK')>Bank / m-Banking</option>
                                <option value="EWALLET" @selected(($pm['type'] ?? 'BANK') === 'EWALLET')>E-Wallet</option>
                            </select>
                        </div>
                        <div class="sm:col-span-3">
                            <input type="text" name="payment_methods[{{ $idx }}][provider]" value="{{ $pm['provider'] ?? '' }}" placeholder="BCA / BRI / DANA / GoPay"
                                   class="w-full min-h-[38px] px-3 py-1.5 rounded-lg bg-white border border-[#DBD8CE] text-[#141619]">
                        </div>
                        <div class="sm:col-span-3">
                            <input type="text" name="payment_methods[{{ $idx }}][account_number]" value="{{ $pm['account_number'] ?? '' }}" placeholder="No. Rekening / HP"
                                   class="w-full min-h-[38px] px-3 py-1.5 rounded-lg bg-white border border-[#DBD8CE] font-mono text-[#141619]">
                        </div>
                        <div class="sm:col-span-2">
                            <input type="text" name="payment_methods[{{ $idx }}][account_name]" value="{{ $pm['account_name'] ?? '' }}" placeholder="Atas nama"
                                   class="w-full min-h-[38px] px-3 py-1.5 rounded-lg bg-white border border-[#DBD8CE] text-[#141619]">
                        </div>
                        <div class="sm:col-span-1 flex justify-end">
                            <button type="button" onclick="this.closest('.pm-row').remove()" aria-label="Hapus metode"
                                    class="min-h-[38px] px-2.5 py-1.5 rounded-lg bg-white hover:bg-rose-50 border border-[#DBD8CE] hover:border-rose-200 text-[#717680] hover:text-rose-700 cursor-pointer">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-start pt-2">
            <div>
                <label for="bank_account_info" class="block font-semibold text-[#141619] mb-1.5">Catatan Pembayaran Tambahan (Opsional)</label>
                <textarea id="bank_account_info" name="bank_account_info" rows="3" placeholder="Misal: Transfer sesuai nominal kode unik atau bayar tunai saat pengambilan."
                          class="w-full px-3 py-2.5 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619] placeholder:text-[#8B909B] focus:bg-white focus:outline-none focus:border-[#141619]">{{ old('bank_account_info', $setting->bank_account_info) }}</textarea>
            </div>

            <div class="space-y-2">
                <label for="qris_image" class="block font-semibold text-[#141619]">Gambar QRIS Toko (tampil di halaman publik)</label>
                @if ($setting->qris_image_path)
                    <div class="flex items-center gap-3 p-2.5 rounded-lg bg-[#F8F7F3] border border-[#E3E1DA]">
                        <img src="{{ asset('storage/' . $setting->qris_image_path) }}" alt="QRIS" class="w-16 h-16 object-contain rounded bg-white border border-[#DBD8CE]">
                        <label class="inline-flex items-center gap-2 text-xs text-rose-700 font-semibold cursor-pointer">
                            <input type="checkbox" name="remove_qris" value="1" class="w-4 h-4 rounded border-rose-300 text-rose-600">
                            <span>Hapus gambar QRIS</span>
                        </label>
                    </div>
                @endif
                <input id="qris_image" type="file" name="qris_image" accept=".jpg,.jpeg,.png,.webp"
                       class="w-full px-3 py-2 rounded-lg bg-[#F8F7F3] border border-dashed border-[#C9C5B9] text-xs text-[#4B5058] file:mr-3 file:py-1 file:px-2.5 file:rounded file:border-0 file:text-xs file:font-semibold file:bg-[#141619] file:text-white cursor-pointer">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-4 border-t border-[#EFECE5]">
            <div>
                <label for="telegram_bot_token" class="block font-semibold text-[#141619] mb-1.5">Telegram Bot Token (Alert Admin)</label>
                <input id="telegram_bot_token" type="text" name="telegram_bot_token" placeholder="{{ $setting->telegram_bot_token ? '•••••••• (Tersimpan)' : 'Masukkan token bot Telegram...' }}"
                       class="w-full min-h-[42px] px-3 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] font-mono text-[#141619] focus:bg-white focus:outline-none focus:border-[#141619]">
            </div>
            <div>
                <label for="telegram_chat_id" class="block font-semibold text-[#141619] mb-1.5">Telegram Chat ID Admin</label>
                <input id="telegram_chat_id" type="text" name="telegram_chat_id" value="{{ old('telegram_chat_id', $setting->telegram_chat_id) }}"
                       class="w-full min-h-[42px] px-3 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] font-mono text-[#141619] focus:bg-white focus:outline-none focus:border-[#141619]">
            </div>
            <div class="sm:col-span-2 flex flex-col sm:flex-row sm:items-center gap-2.5">
                <button type="button" id="btn-test-telegram"
                        class="min-h-[38px] px-4 py-1.5 rounded-lg bg-[#F8F7F3] hover:bg-[#EFEDE6] border border-[#DBD8CE] font-semibold text-[#141619] cursor-pointer transition self-start sm:self-auto">
                    Kirim Pesan Tes Telegram
                </button>
                <span id="telegram-test-result" class="text-[11px] text-[#575B64]">Bisa langsung dites dengan token/chat ID yang diketik atau yang sudah tersimpan.</span>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2">
            <label class="flex items-center justify-between gap-3 p-3 rounded-lg bg-[#F8F7F3] border border-[#E3E1DA] cursor-pointer select-none">
                <span class="font-semibold text-[#141619]">Auto-Reply Bot WA</span>
                <input type="checkbox" name="whatsapp_auto_reply" value="1" @checked($setting->whatsapp_auto_reply)
                       class="w-4 h-4 rounded border-[#DBD8CE] text-[#141619] focus:ring-[#141619]">
            </label>
            <label class="flex items-center justify-between gap-3 p-3 rounded-lg bg-[#F8F7F3] border border-[#E3E1DA] cursor-pointer select-none">
                <span class="font-semibold text-[#141619]">Notif Status Cetak via WA</span>
                <input type="checkbox" name="whatsapp_status_notify" value="1" @checked($setting->whatsapp_status_notify)
                       class="w-4 h-4 rounded border-[#DBD8CE] text-[#141619] focus:ring-[#141619]">
            </label>
            <label class="flex items-center justify-between gap-3 p-3 rounded-lg bg-[#F8F7F3] border border-[#E3E1DA] cursor-pointer select-none">
                <span class="font-semibold text-[#141619]">Alert Telegram Admin</span>
                <input type="checkbox" name="telegram_notify_active" value="1" @checked($setting->telegram_notify_active)
                       class="w-4 h-4 rounded border-[#DBD8CE] text-[#141619] focus:ring-[#141619]">
            </label>
        </div>

        <div class="pt-1">
            <button type="submit" class="w-full sm:w-auto min-h-[42px] px-6 py-2.5 rounded-lg bg-[#141619] hover:bg-[#272A30] text-white font-semibold cursor-pointer transition">
                Simpan Pengaturan
            </button>
        </div>
    </form>
@endsection

@push('scripts')
<script>
(() => {
    const pill = document.getElementById('wa-status-pill');
    const connBox = document.getElementById('wa-connected-box');
    const qrBox = document.getElementById('wa-qr-box');
    const qrImg = document.getElementById('wa-qr-img');
    const qrPlaceholder = document.getElementById('wa-qr-placeholder');
    let lastStateKey = '';
    let isConnected = false;
    let firstSyncDone = false;

    async function syncWa(manualTrigger = false) {
        if (!manualTrigger && document.visibilityState !== 'visible') return;
        try {
            const res = await fetch('{{ route('admin.settings.whatsapp.status', [], false) }}', { headers: { Accept: 'application/json' } });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const data = await res.json();
            const stateKey = `${data.connected}|${data.phone}|${data.qrAvailable}|${data.error}`;
            const wasConnected = isConnected;
            isConnected = Boolean(data.connected);

            if (stateKey !== lastStateKey) {
                lastStateKey = stateKey;
                if (data.connected) {
                    pill.innerHTML = `<span class="w-2 h-2 rounded-full bg-emerald-500"></span><span>Terhubung (+${data.phone})</span>`;
                    pill.className = 'inline-flex items-center gap-2 self-start sm:self-auto px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200';
                    document.getElementById('wa-connected-phone').textContent = `+${data.phone}`;
                    document.getElementById('wa-connected-name').textContent = `Akun: ${data.name || 'Sat Set Print Bot'}`;
                    connBox.classList.remove('hidden');
                    qrBox.classList.add('hidden');
                    if (firstSyncDone && !wasConnected && typeof window.satsetToast === 'function') {
                        window.satsetToast(`Perangkat WhatsApp terhubung (+${data.phone}).`, 'success', 'Status WhatsApp');
                    }
                } else {
                    pill.innerHTML = `<span class="w-2 h-2 rounded-full bg-amber-500"></span><span>${data.qrAvailable ? 'Menunggu Scan QR' : 'Daemon Offline / Terputus'}</span>`;
                    pill.className = 'inline-flex items-center gap-2 self-start sm:self-auto px-3 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200';
                    connBox.classList.add('hidden');
                    qrBox.classList.remove('hidden');
                    if (firstSyncDone && wasConnected && typeof window.satsetToast === 'function') {
                        window.satsetToast('Koneksi perangkat WhatsApp terputus.', 'warning', 'Status WhatsApp');
                    }
                }
            }

            if (manualTrigger && typeof window.satsetToast === 'function') {
                if (data.connected) {
                    window.satsetToast(`Status aktif & terhubung ke +${data.phone} (${data.name || 'Bot WA'}).`, 'success', 'Status WhatsApp');
                } else if (data.qrAvailable) {
                    window.satsetToast('Menunggu scan QR Code dari aplikasi WhatsApp.', 'info', 'Status WhatsApp');
                } else {
                    window.satsetToast('Daemon WhatsApp belum terhubung ke akun.', 'warning', 'Status WhatsApp');
                }
            }

            firstSyncDone = true;

            if (!isConnected) {
                const qrRes = await fetch('{{ route('admin.settings.whatsapp.qr', [], false) }}', { headers: { Accept: 'application/json' } });
                if (qrRes.ok) {
                    const qrData = await qrRes.json();
                    if (qrData.ok && qrData.qr) {
                        if (qrImg.src !== qrData.qr) qrImg.src = qrData.qr;
                        qrImg.classList.remove('hidden');
                        qrPlaceholder.classList.add('hidden');
                    } else {
                        qrImg.classList.add('hidden');
                        qrPlaceholder.textContent = qrData.message || 'Menunggu QR Code dari daemon ({{ $daemonUrl }})...';
                        qrPlaceholder.classList.remove('hidden');
                    }
                }
            }
        } catch {
            pill.innerHTML = '<span class="w-2 h-2 rounded-full bg-rose-500"></span><span>Gagal Memeriksa Status</span>';
            pill.className = 'inline-flex items-center gap-2 self-start sm:self-auto px-3 py-1 rounded-full text-xs font-semibold bg-rose-50 text-rose-800 border border-rose-200';
            connBox.classList.add('hidden');
            qrBox.classList.remove('hidden');
            if (manualTrigger && typeof window.satsetToast === 'function') {
                window.satsetToast('Gagal memeriksa status daemon WhatsApp.', 'error', 'Status WhatsApp');
            }
        }
    }

    document.getElementById('btn-refresh-wa')?.addEventListener('click', () => syncWa(true));
    document.getElementById('btn-refresh-qr')?.addEventListener('click', () => syncWa(true));
    document.getElementById('btn-logout-wa')?.addEventListener('click', async () => {
        const ok = typeof window.satsetConfirm === 'function'
            ? await window.satsetConfirm({
                title: 'Putuskan Perangkat WhatsApp',
                message: 'Sesi WhatsApp bot akan dikeluarkan dan perlu scan QR ulang untuk aktif kembali.',
                confirmText: 'Ya, Putuskan',
                danger: true,
            })
            : true;
        if (!ok) return;

        await fetch('{{ route('admin.settings.whatsapp.logout', [], false) }}', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }
        });
        if (typeof window.satsetToast === 'function') {
            window.satsetToast('Perangkat WhatsApp berhasil diputuskan.', 'info', 'WhatsApp Terputus');
        }
        lastStateKey = '';
        syncWa(false);
    });

    document.getElementById('btn-test-wa')?.addEventListener('click', async () => {
        const phoneInput = document.getElementById('wa-test-phone');
        const resultEl = document.getElementById('wa-test-result');
        const phone = phoneInput?.value.trim() || '';
        if (!phone) {
            if (resultEl) resultEl.textContent = '';
            if (typeof window.satsetToast === 'function') {
                window.satsetToast('Isi nomor WhatsApp tujuan tes terlebih dahulu.', 'warning', 'Tes WhatsApp');
            }
            return;
        }
        if (resultEl) {
            resultEl.textContent = 'Mengirim...';
            resultEl.className = 'text-[11px] text-[#575B64]';
        }
        try {
            const res = await fetch('{{ route('admin.settings.whatsapp.test', [], false) }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({ phone })
            });
            const data = await res.json();
            if (resultEl) resultEl.textContent = '';
            if (res.ok && data.ok) {
                if (typeof window.satsetToast === 'function') {
                    window.satsetToast(`Pesan tes WhatsApp berhasil dikirim ke +${phone}.`, 'success', 'Tes WhatsApp Berhasil');
                }
            } else {
                if (typeof window.satsetToast === 'function') {
                    window.satsetToast(data.message || 'Gagal mengirim pesan tes WhatsApp.', 'error', 'Tes WhatsApp Gagal');
                }
            }
        } catch {
            if (resultEl) resultEl.textContent = '';
            if (typeof window.satsetToast === 'function') {
                window.satsetToast('Tidak dapat terhubung ke server.', 'error', 'Tes WhatsApp Gagal');
            }
        }
    });

    document.getElementById('btn-test-telegram')?.addEventListener('click', async () => {
        const tokenInput = document.getElementById('telegram_bot_token');
        const chatIdInput = document.getElementById('telegram_chat_id');
        const resultEl = document.getElementById('telegram-test-result');
        if (resultEl) {
            resultEl.textContent = 'Mengirim pesan tes Telegram...';
            resultEl.className = 'text-[11px] text-[#575B64]';
        }
        try {
            const res = await fetch('{{ route('admin.settings.telegram.test', [], false) }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({
                    telegram_bot_token: tokenInput?.value.trim() || '',
                    telegram_chat_id: chatIdInput?.value.trim() || ''
                })
            });
            const data = await res.json();
            if (resultEl) resultEl.textContent = '';
            if (res.ok && data.ok) {
                if (typeof window.satsetToast === 'function') {
                    window.satsetToast(data.message || 'Pesan tes Telegram berhasil dikirim.', 'success', 'Tes Telegram Berhasil');
                }
            } else {
                if (typeof window.satsetToast === 'function') {
                    window.satsetToast(data.message || 'Gagal mengirim pesan tes Telegram.', 'error', 'Tes Telegram Gagal');
                }
            }
        } catch {
            if (resultEl) resultEl.textContent = '';
            if (typeof window.satsetToast === 'function') {
                window.satsetToast('Tidak dapat terhubung ke server.', 'error', 'Tes Telegram Gagal');
            }
        }
    });

    syncWa(false);
    setInterval(() => syncWa(false), 8000);
})();

async function copySettingValue(text, btn) {
    try {
        await navigator.clipboard.writeText(text);
        const orig = btn.textContent;
        btn.textContent = 'Tersalin';
        if (typeof window.satsetToast === 'function') {
            window.satsetToast('Teks berhasil disalin ke clipboard.', 'success', 'Tersalin', 2600);
        }
        setTimeout(() => { btn.textContent = orig; }, 1500);
    } catch {}
}

(() => {
    const list = document.getElementById('payment-methods-list');
    const addBtn = document.getElementById('btn-add-payment-method');
    let nextIdx = {{ count($existingMethods ?? []) }};

    addBtn?.addEventListener('click', () => {
        const idx = nextIdx++;
        const row = document.createElement('div');
        row.className = 'pm-row grid grid-cols-1 sm:grid-cols-12 gap-2.5 p-3 rounded-xl bg-[#F8F7F3] border border-[#E3E1DA] items-center';
        row.innerHTML = `
            <div class="sm:col-span-3">
                <select name="payment_methods[${idx}][type]" class="w-full min-h-[38px] px-2.5 py-1.5 rounded-lg bg-white border border-[#DBD8CE] text-[#141619]">
                    <option value="BANK">Bank / m-Banking</option>
                    <option value="EWALLET">E-Wallet</option>
                </select>
            </div>
            <div class="sm:col-span-3">
                <input type="text" name="payment_methods[${idx}][provider]" placeholder="BCA / BRI / DANA / GoPay"
                       class="w-full min-h-[38px] px-3 py-1.5 rounded-lg bg-white border border-[#DBD8CE] text-[#141619]">
            </div>
            <div class="sm:col-span-3">
                <input type="text" name="payment_methods[${idx}][account_number]" placeholder="No. Rekening / HP"
                       class="w-full min-h-[38px] px-3 py-1.5 rounded-lg bg-white border border-[#DBD8CE] font-mono text-[#141619]">
            </div>
            <div class="sm:col-span-2">
                <input type="text" name="payment_methods[${idx}][account_name]" placeholder="Atas nama"
                       class="w-full min-h-[38px] px-3 py-1.5 rounded-lg bg-white border border-[#DBD8CE] text-[#141619]">
            </div>
            <div class="sm:col-span-1 flex justify-end">
                <button type="button" onclick="this.closest('.pm-row').remove()" aria-label="Hapus metode"
                        class="min-h-[38px] px-2.5 py-1.5 rounded-lg bg-white hover:bg-rose-50 border border-[#DBD8CE] hover:border-rose-200 text-[#717680] hover:text-rose-700 cursor-pointer">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                </button>
            </div>
        `;
        list?.appendChild(row);
        if (typeof window.initSatSetSelects === 'function') {
            window.initSatSetSelects();
        }
    });

    // Auto-sync business_hours display text when Jam Buka/Tutup change & handle day presets
    const openTimeEl = document.getElementById('open_time');
    const closeTimeEl = document.getElementById('close_time');
    const hoursTextEl = document.getElementById('business_hours');
    const standardHoursPattern = /^\d{2}\.\d{2}\s*-\s*\d{2}\.\d{2}\s*WIB$/i;

    function syncHoursLabel() {
        if (!openTimeEl || !closeTimeEl || !hoursTextEl) return;
        const val = hoursTextEl.value.trim();
        if (val === '' || standardHoursPattern.test(val)) {
            hoursTextEl.value = `${openTimeEl.value.replace(':', '.')} - ${closeTimeEl.value.replace(':', '.')} WIB`;
        }
    }
    openTimeEl?.addEventListener('change', syncHoursLabel);
    closeTimeEl?.addEventListener('change', syncHoursLabel);

    document.querySelectorAll('[data-day-preset]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const set = new Set(btn.dataset.dayPreset.split(','));
            document.querySelectorAll('.open-day-checkbox').forEach((cb) => {
                cb.checked = set.has(cb.value);
            });
        });
    });
})();
</script>
@endpush
