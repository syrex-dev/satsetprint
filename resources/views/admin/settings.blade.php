@extends('layouts.admin')

@section('title', 'Pengaturan Toko & Bot')

@section('content')
    @php
        $activeTab = (string) request()->query('tab', old('active_tab', 'toko'));
        if (! in_array($activeTab, ['toko', 'pembayaran', 'whatsapp', 'telegram'], true)) {
            $activeTab = 'toko';
        }
        $storeOpenNow = $setting->isStoreOpen();
        $selectedDays = old('open_days', $setting->open_days ?? [1, 2, 3, 4, 5, 6, 7]);
        if (! is_array($selectedDays)) {
            $selectedDays = [1, 2, 3, 4, 5, 6, 7];
        }
        $selectedDays = array_map('intval', $selectedDays);
        $existingMethods = old('payment_methods', $setting->paymentMethodsList());
        if (empty($existingMethods)) {
            $existingMethods = [
                ['type' => 'BANK', 'provider' => '', 'account_number' => '', 'account_name' => ''],
            ];
        }
    @endphp

    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-[#141619]">Pengaturan Toko &amp; Bot WhatsApp</h1>
            <p class="text-xs sm:text-sm text-[#575B64] mt-0.5">Pilih kategori di bawah agar lebih mudah mengatur profil toko, metode bayar, koneksi WA, atau notifikasi.</p>
        </div>

        <span id="wa-status-pill" class="inline-flex items-center gap-2 self-start sm:self-auto px-3 py-1.5 rounded-full text-xs font-semibold bg-white text-[#4B5058] border border-[#DBD8CE]">
            Memeriksa status WA...
        </span>
    </div>

    <!-- Navigation Tabs -->
    <div class="bg-white border border-[#E3E1DA] rounded-xl p-1.5 flex items-center gap-1.5 overflow-x-auto no-scrollbar text-xs" role="tablist">
        @foreach ([
            ['toko', 'Profil & Jam Buka'],
            ['pembayaran', 'Rekening & QRIS'],
            ['whatsapp', 'Koneksi Bot WA'],
            ['telegram', 'Notif Telegram'],
        ] as [$tKey, $tLabel])
            <button type="button"
                    role="tab"
                    data-settings-tab="{{ $tKey }}"
                    aria-selected="{{ $activeTab === $tKey ? 'true' : 'false' }}"
                    class="settings-tab-btn px-3.5 py-2 rounded-lg font-semibold whitespace-nowrap shrink-0 cursor-pointer transition {{ $activeTab === $tKey ? 'bg-[#141619] text-white shadow-sm' : 'text-[#575B64] hover:text-[#141619] hover:bg-[#F8F7F3]' }}">
                {{ $tLabel }}
            </button>
        @endforeach
    </div>

    <!-- Unified Store & Automation Form -->
    <form id="settings-main-form" action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data" class="space-y-5 text-xs">
        @csrf
        <input type="hidden" id="active-settings-tab" name="active_tab" value="{{ $activeTab }}">

        <!-- TAB 1: Profil & Jam Buka -->
        <section data-tab-panel="toko" class="settings-tab-panel bg-white border border-[#E3E1DA] rounded-xl p-4 sm:p-6 space-y-6 {{ $activeTab === 'toko' ? '' : 'hidden' }}">
            <div class="border-b border-[#EFECE5] pb-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-[#141619]">Identitas &amp; Lokasi Toko</h2>
                    <p class="text-xs text-[#575B64] mt-0.5">Ditampilkan di halaman web pelanggan dan balasan otomatis Bot WhatsApp.</p>
                </div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold border self-start sm:self-auto {{ $storeOpenNow ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-amber-50 text-amber-800 border-amber-200' }}">
                    <span class="w-2 h-2 rounded-full {{ $storeOpenNow ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                    <span>Status: {{ $storeOpenNow ? 'Sedang Buka' : ($setting->is_force_closed ? 'Tutup Sementara' : 'Di Luar Jam Buka') }}</span>
                </span>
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
                    <label for="admin_whatsapp" class="block font-semibold text-[#141619] mb-1.5">Nomor WA Admin (Cadangan)</label>
                    <input id="admin_whatsapp" type="text" name="admin_whatsapp" value="{{ old('admin_whatsapp', $setting->admin_whatsapp) }}" placeholder="62812..." inputmode="tel"
                           class="w-full min-h-[42px] px-3 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] font-mono text-[#141619] focus:bg-white focus:outline-none focus:border-[#141619]">
                </div>
                <div>
                    <label for="business_hours" class="block font-semibold text-[#141619] mb-1.5">Teks Jam Buka (Otomatis Tersinkron)</label>
                    <input id="business_hours" type="text" name="business_hours" value="{{ old('business_hours', $setting->business_hours) }}" placeholder="07.00 - 21.00 WIB"
                           class="w-full min-h-[42px] px-3 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619] focus:bg-white focus:outline-none focus:border-[#141619]">
                </div>
                <div>
                    <label for="store_address" class="block font-semibold text-[#141619] mb-1.5">Alamat Pengambilan Dokumen</label>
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

            <!-- Jadwal Buka & Tutup Otomatis -->
            <div class="pt-5 border-t border-[#EFECE5] space-y-4">
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-[#141619]">Jadwal Buka &amp; Info Tutup Otomatis (WIB)</h3>
                    <p class="text-[11px] text-[#575B64] mt-0.5">Di luar jadwal ini, Bot WA tetap melayani &amp; memasukkan file ke antrean dengan menambahkan info toko sedang tutup.</p>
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
                            <span class="block text-[10px] text-[#717680]">Aktifkan saat libur atau istirahat mendadak.</span>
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
        </section>

        <!-- TAB 2: Rekening & QRIS -->
        <section data-tab-panel="pembayaran" class="settings-tab-panel bg-white border border-[#E3E1DA] rounded-xl p-4 sm:p-6 space-y-5 {{ $activeTab === 'pembayaran' ? '' : 'hidden' }}">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-[#EFECE5] pb-3">
                <div>
                    <h2 class="text-sm font-bold text-[#141619]">Rekening Transfer Bank / m-Banking &amp; E-Wallet</h2>
                    <p class="text-xs text-[#575B64] mt-0.5">Tampil otomatis di halaman utama dan dikirim bersama gambar QRIS saat pelanggan pilih menu Bayar.</p>
                </div>
                <button type="button" id="btn-add-payment-method"
                        class="min-h-[36px] inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#F8F7F3] hover:bg-[#EFEDE6] border border-[#DBD8CE] text-xs font-semibold text-[#141619] cursor-pointer transition self-start sm:self-auto">
                    <span>+ Tambah Rekening / E-Wallet</span>
                </button>
            </div>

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

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-start pt-3 border-t border-[#EFECE5]">
                <div>
                    <label for="bank_account_info" class="block font-semibold text-[#141619] mb-1.5">Catatan Pembayaran Tambahan (Opsional)</label>
                    <textarea id="bank_account_info" name="bank_account_info" rows="3" placeholder="Misal: Transfer sesuai nominal kode unik atau bayar tunai saat pengambilan."
                              class="w-full px-3 py-2.5 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619] placeholder:text-[#8B909B] focus:bg-white focus:outline-none focus:border-[#141619]">{{ old('bank_account_info', $setting->bank_account_info) }}</textarea>
                </div>

                <div class="space-y-2">
                    <label for="qris_image" class="block font-semibold text-[#141619]">Gambar QRIS Toko (Tampil di Web &amp; Bot WA)</label>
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
        </section>

        <!-- TAB 3: Koneksi Bot WA -->
        <section data-tab-panel="whatsapp" class="settings-tab-panel bg-white border border-[#E3E1DA] rounded-xl p-4 sm:p-6 space-y-5 {{ $activeTab === 'whatsapp' ? '' : 'hidden' }}">
            <div class="border-b border-[#EFECE5] pb-3">
                <h2 class="text-sm font-bold text-[#141619]">Perangkat &amp; Otomasi Bot WhatsApp</h2>
                <p class="text-xs text-[#575B64] mt-0.5">Tautkan WhatsApp toko lewat scan QR dan atur balasan otomatis untuk pelanggan.</p>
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
                    <p>1. Buka WhatsApp di ponsel toko &rarr; <strong>Perangkat Tertaut</strong> &rarr; <strong>Tautkan Perangkat</strong>.</p>
                    <p>2. Arahkan kamera ke QR Code di samping hingga status berubah menjadi Terhubung.</p>
                    <button type="button" id="btn-refresh-qr" class="min-h-[38px] px-4 py-1.5 rounded-lg bg-[#141619] hover:bg-[#272A30] text-white text-xs font-semibold cursor-pointer transition">
                        Muat Ulang QR
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <label class="flex items-center justify-between gap-3 p-3.5 rounded-xl bg-[#F8F7F3] border border-[#E3E1DA] cursor-pointer select-none">
                    <div>
                        <span class="block font-semibold text-[#141619]">Aktifkan Auto-Reply Bot WA</span>
                        <span class="block text-[10px] text-[#717680]">Bot otomatis membalas chat &amp; menghitung estimasi PDF.</span>
                    </div>
                    <input type="checkbox" name="whatsapp_auto_reply" value="1" @checked($setting->whatsapp_auto_reply)
                           class="w-4 h-4 rounded border-[#DBD8CE] text-[#141619] focus:ring-[#141619] shrink-0">
                </label>
                <label class="flex items-center justify-between gap-3 p-3.5 rounded-xl bg-[#F8F7F3] border border-[#E3E1DA] cursor-pointer select-none">
                    <div>
                        <span class="block font-semibold text-[#141619]">Kirim Notif Status Cetak via WA</span>
                        <span class="block text-[10px] text-[#717680]">Otomatis kabari pelanggan saat file sedang diprint/siap diambil.</span>
                    </div>
                    <input type="checkbox" name="whatsapp_status_notify" value="1" @checked($setting->whatsapp_status_notify)
                           class="w-4 h-4 rounded border-[#DBD8CE] text-[#141619] focus:ring-[#141619] shrink-0">
                </label>
            </div>

            <!-- Gemini Cloud AI Assistant Settings -->
            <div class="pt-4 border-t border-[#EFECE5] space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <span class="block text-sm font-bold text-[#141619]">Asisten AI Pintar (Google Gemini API)</span>
                        <p class="text-[11px] text-[#575B64] mt-0.5">Membuat balasan Bot WA lebih hidup &amp; luwes membaca bahasa sehari-hari sambil tetap patuh pada alur order, tarif resmi, dan fallback otomatis jika API tidak aktif.</p>
                    </div>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold border self-start sm:self-auto shrink-0 {{ $setting->hasGeminiEnabled() ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-[#F8F7F3] text-[#575B64] border-[#DBD8CE]' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $setting->hasGeminiEnabled() ? 'bg-emerald-500' : 'bg-[#8F949C]' }}"></span>
                        <span>{{ $setting->hasGeminiEnabled() ? 'AI Aktif' : ($setting->resolvedGeminiApiKey() !== '' ? 'Key Tersimpan (Nonaktif)' : 'Mode Aturan Baku') }}</span>
                    </span>
                </div>

                <label class="flex items-center justify-between gap-3 p-3.5 rounded-xl bg-[#F8F7F3] border border-[#E3E1DA] cursor-pointer select-none">
                    <div>
                        <span class="block font-semibold text-[#141619]">Aktifkan Otak AI Gemini pada Bot WhatsApp</span>
                        <span class="block text-[10px] text-[#717680]">Berjalan lewat Cloud API Google (aman, terenkripsi di server, dan tidak membebani RAM VPS).</span>
                    </div>
                    <input type="checkbox" name="ai_enabled" value="1" @checked($setting->ai_enabled)
                           class="w-4 h-4 rounded border-[#DBD8CE] text-[#141619] focus:ring-[#141619] shrink-0">
                </label>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="gemini_api_key" class="block font-semibold text-[#141619] mb-1.5">Gemini API Key (dari Google AI Studio)</label>
                        <input id="gemini_api_key" type="password" name="gemini_api_key" autocomplete="new-password"
                               placeholder="{{ $setting->gemini_api_key ? '•••••••• (Tersimpan terenkripsi)' : 'AIzaSy...' }}"
                               class="w-full min-h-[42px] px-3 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] font-mono text-[#141619] focus:bg-white focus:outline-none focus:border-[#141619]">
                        @if ($setting->gemini_api_key)
                            <label class="inline-flex items-center gap-1.5 mt-1.5 text-[11px] text-rose-700 cursor-pointer select-none">
                                <input type="checkbox" name="remove_gemini_key" value="1" class="rounded border-[#DBD8CE] text-rose-600 focus:ring-rose-500">
                                <span>Hapus API key tersimpan</span>
                            </label>
                        @endif
                    </div>
                    <div>
                        <label for="gemini_model" class="block font-semibold text-[#141619] mb-1.5">Model Gemini</label>
                        <select id="gemini_model" name="gemini_model"
                                class="w-full min-h-[42px] px-3 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619] focus:bg-white focus:outline-none focus:border-[#141619]">
                            @foreach ($geminiModels as $modelId => $modelLabel)
                                <option value="{{ $modelId }}" @selected(old('gemini_model', $setting->resolvedGeminiModel()) === $modelId)>{{ $modelLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center gap-2.5">
                    <button type="button" id="btn-test-gemini"
                            class="min-h-[38px] px-4 py-1.5 rounded-lg bg-[#F8F7F3] hover:bg-[#EFEDE6] border border-[#DBD8CE] font-semibold text-[#141619] cursor-pointer transition self-start sm:self-auto">
                        Tes Koneksi Gemini
                    </button>
                    <span id="gemini-test-result" class="text-[11px] text-[#575B64]">Bisa langsung dites dengan API key yang baru diketik atau yang sudah tersimpan.</span>
                </div>
            </div>

            <!-- Test Send WA -->
            <div class="pt-3 border-t border-[#EFECE5] space-y-2">
                <span class="block font-semibold text-[#141619]">Uji Coba Kirim Pesan WhatsApp</span>
                <div class="flex flex-col sm:flex-row sm:items-center gap-2.5 text-xs">
                    <input id="wa-test-phone" type="text" placeholder="No. WA tujuan tes, misal: 62812..." inputmode="tel"
                           class="sm:w-64 min-h-[38px] px-3 py-1.5 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] font-mono text-[#141619] focus:bg-white focus:outline-none focus:border-[#141619]">
                    <button type="button" id="btn-test-wa"
                            class="min-h-[38px] px-4 py-1.5 rounded-lg bg-[#F8F7F3] hover:bg-[#EFEDE6] border border-[#DBD8CE] font-semibold text-[#141619] cursor-pointer transition">
                        Kirim Pesan Tes WA
                    </button>
                    <span id="wa-test-result" class="text-[11px] text-[#575B64]"></span>
                </div>
            </div>

            <!-- Collapsible Technical Info -->
            <details class="rounded-xl border border-[#E3E1DA] bg-[#F8F7F3]/70">
                <summary class="px-4 py-3 text-xs font-semibold text-[#4B5058] hover:text-[#141619] cursor-pointer select-none flex items-center justify-between">
                    <span>Info Teknis Gateway &amp; Kata Kunci Bot (Developer)</span>
                    <span class="text-[10px] text-[#717680]">Klik untuk lihat/tutup</span>
                </summary>
                <div class="px-4 pb-4 pt-1 space-y-3 border-t border-[#E3E1DA]">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-[11px] font-mono">
                        <div class="p-3 rounded-lg bg-white border border-[#E3E1DA] text-[#141619] break-all">
                            <span class="block text-[#717680] uppercase font-sans font-bold text-[10px] mb-0.5">Daemon Host</span>
                            {{ $daemonUrl }}
                        </div>
                        <div class="p-3 rounded-lg bg-white border border-[#E3E1DA] text-[#141619] break-all flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <span class="block text-[#717680] uppercase font-sans font-bold text-[10px] mb-0.5">Webhook Laravel</span>
                                <span>{{ $webhookUrl }}</span>
                            </div>
                            <button type="button" onclick="copySettingValue('{{ $webhookUrl }}', this)"
                                    class="font-sans px-2 py-1 rounded bg-[#F8F7F3] border border-[#DBD8CE] hover:bg-[#EFEDE6] text-[10px] font-semibold text-[#141619] shrink-0 cursor-pointer">
                                Salin
                            </button>
                        </div>
                    </div>
                    <div class="p-3 rounded-lg bg-white border border-[#E3E1DA] text-[11px] text-[#4B5058]">
                        <span class="font-bold text-[#141619]">Kata kunci bot aktif:</span>
                        <span class="font-mono">0 / MENU</span>, <span class="font-mono">1 / ORDER</span>, <span class="font-mono">2 / HARGA</span>, <span class="font-mono">3 / CEK</span>, <span class="font-mono">4 / BAYAR</span>, <span class="font-mono">5 / CHAT ADMIN</span>, dan <span class="font-mono">/bot</span> (dari WA admin).
                    </div>
                </div>
            </details>
        </section>

        <!-- TAB 4: Notif Telegram -->
        <section data-tab-panel="telegram" class="settings-tab-panel bg-white border border-[#E3E1DA] rounded-xl p-4 sm:p-6 space-y-5 {{ $activeTab === 'telegram' ? '' : 'hidden' }}">
            <div class="border-b border-[#EFECE5] pb-3">
                <h2 class="text-sm font-bold text-[#141619]">Notifikasi Order Baru ke Telegram Admin</h2>
                <p class="text-xs text-[#575B64] mt-0.5">Terima pemberitahuan instan di Telegram setiap kali ada order masuk, bukti bayar, atau permintaan chat admin.</p>
            </div>

            <label class="flex items-center justify-between gap-3 p-3.5 rounded-xl bg-[#F8F7F3] border border-[#E3E1DA] cursor-pointer select-none">
                <div>
                    <span class="block font-semibold text-[#141619]">Aktifkan Alert Telegram Admin</span>
                    <span class="block text-[10px] text-[#717680]">Matikan sementara jika tidak ingin menerima notifikasi Telegram.</span>
                </div>
                <input type="checkbox" name="telegram_notify_active" value="1" @checked($setting->telegram_notify_active)
                       class="w-4 h-4 rounded border-[#DBD8CE] text-[#141619] focus:ring-[#141619] shrink-0">
            </label>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="telegram_bot_token" class="block font-semibold text-[#141619] mb-1.5">Telegram Bot Token (dari @BotFather)</label>
                    <input id="telegram_bot_token" type="text" name="telegram_bot_token" placeholder="{{ $setting->telegram_bot_token ? '•••••••• (Tersimpan aman)' : 'Masukkan token bot Telegram...' }}"
                           class="w-full min-h-[42px] px-3 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] font-mono text-[#141619] focus:bg-white focus:outline-none focus:border-[#141619]">
                </div>
                <div>
                    <label for="telegram_chat_id" class="block font-semibold text-[#141619] mb-1.5">Telegram Chat ID Admin (dari @userinfobot)</label>
                    <input id="telegram_chat_id" type="text" name="telegram_chat_id" value="{{ old('telegram_chat_id', $setting->telegram_chat_id) }}"
                           class="w-full min-h-[42px] px-3 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] font-mono text-[#141619] focus:bg-white focus:outline-none focus:border-[#141619]">
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center gap-2.5 pt-2">
                <button type="button" id="btn-test-telegram"
                        class="min-h-[38px] px-4 py-1.5 rounded-lg bg-[#F8F7F3] hover:bg-[#EFEDE6] border border-[#DBD8CE] font-semibold text-[#141619] cursor-pointer transition self-start sm:self-auto">
                    Kirim Pesan Tes Telegram
                </button>
                <span id="telegram-test-result" class="text-[11px] text-[#575B64]">Bisa langsung dites dengan token/chat ID yang diketik atau yang sudah tersimpan.</span>
            </div>
        </section>

        <!-- Sticky Save Bar -->
        <div class="sticky bottom-20 lg:bottom-4 z-10 bg-white/95 backdrop-blur border border-[#DBD8CE] shadow-[0_10px_28px_-12px_rgba(20,22,25,0.18)] rounded-xl px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
            <span class="text-[11px] text-[#575B64]">Perubahan di semua tab disimpan sekaligus saat Anda menekan tombol simpan.</span>
            <button type="submit" class="w-full sm:w-auto min-h-[40px] px-6 py-2 rounded-lg bg-[#141619] hover:bg-[#272A30] text-white font-semibold cursor-pointer transition shrink-0">
                Simpan Pengaturan
            </button>
        </div>
    </form>
@endsection

@push('scripts')
<script>
(() => {
    // Tab switching
    const tabBtns = document.querySelectorAll('.settings-tab-btn');
    const tabPanels = document.querySelectorAll('.settings-tab-panel');
    const activeTabInput = document.getElementById('active-settings-tab');

    function activateSettingsTab(tabKey) {
        if (!tabKey) return;
        if (activeTabInput) activeTabInput.value = tabKey;
        tabBtns.forEach((btn) => {
            const isMatch = btn.dataset.settingsTab === tabKey;
            btn.setAttribute('aria-selected', isMatch ? 'true' : 'false');
            btn.className = 'settings-tab-btn px-3.5 py-2 rounded-lg font-semibold whitespace-nowrap shrink-0 cursor-pointer transition '
                + (isMatch ? 'bg-[#141619] text-white shadow-sm' : 'text-[#575B64] hover:text-[#141619] hover:bg-[#F8F7F3]');
        });
        tabPanels.forEach((panel) => {
            panel.classList.toggle('hidden', panel.dataset.tabPanel !== tabKey);
        });
    }

    tabBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            const key = btn.dataset.settingsTab;
            activateSettingsTab(key);
            const url = new URL(window.location.href);
            url.searchParams.set('tab', key);
            window.history.replaceState({}, '', url.toString());
        });
    });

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
                    pill.innerHTML = `<span class="w-2 h-2 rounded-full bg-emerald-500"></span><span>WA Terhubung (+${data.phone})</span>`;
                    pill.className = 'inline-flex items-center gap-2 self-start sm:self-auto px-3 py-1.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200';
                    document.getElementById('wa-connected-phone').textContent = `+${data.phone}`;
                    document.getElementById('wa-connected-name').textContent = `Akun: ${data.name || 'Sat Set Print Bot'}`;
                    connBox.classList.remove('hidden');
                    qrBox.classList.add('hidden');
                    if (firstSyncDone && !wasConnected && typeof window.satsetToast === 'function') {
                        window.satsetToast(`Perangkat WhatsApp terhubung (+${data.phone}).`, 'success', 'Status WhatsApp');
                    }
                } else {
                    pill.innerHTML = `<span class="w-2 h-2 rounded-full bg-amber-500"></span><span>${data.qrAvailable ? 'WA Menunggu Scan QR' : 'WA Offline / Terputus'}</span>`;
                    pill.className = 'inline-flex items-center gap-2 self-start sm:self-auto px-3 py-1.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200';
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
            pill.innerHTML = '<span class="w-2 h-2 rounded-full bg-rose-500"></span><span>Gagal Memeriksa Status WA</span>';
            pill.className = 'inline-flex items-center gap-2 self-start sm:self-auto px-3 py-1.5 rounded-full text-xs font-semibold bg-rose-50 text-rose-800 border border-rose-200';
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

    document.getElementById('btn-test-gemini')?.addEventListener('click', async () => {
        const keyInput = document.getElementById('gemini_api_key');
        const modelSelect = document.getElementById('gemini_model');
        const resultEl = document.getElementById('gemini-test-result');
        if (resultEl) {
            resultEl.textContent = 'Menguji koneksi ke Gemini API...';
            resultEl.className = 'text-[11px] text-[#575B64]';
        }
        try {
            const res = await fetch('{{ route('admin.settings.gemini.test', [], false) }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({
                    gemini_api_key: keyInput?.value.trim() || '',
                    gemini_model: modelSelect?.value || ''
                })
            });
            const data = await res.json();
            if (resultEl) resultEl.textContent = data.message || '';
            if (res.ok && data.ok) {
                if (resultEl) resultEl.className = 'text-[11px] text-emerald-700 font-semibold';
                if (typeof window.satsetToast === 'function') {
                    window.satsetToast(data.message || 'Koneksi Gemini berhasil.', 'success', 'Tes Gemini Berhasil');
                }
            } else {
                if (resultEl) resultEl.className = 'text-[11px] text-rose-700 font-semibold';
                if (typeof window.satsetToast === 'function') {
                    window.satsetToast(data.message || 'Gagal terhubung ke Gemini.', 'error', 'Tes Gemini Gagal');
                }
            }
        } catch {
            if (resultEl) {
                resultEl.textContent = 'Tidak dapat terhubung ke server.';
                resultEl.className = 'text-[11px] text-rose-700 font-semibold';
            }
            if (typeof window.satsetToast === 'function') {
                window.satsetToast('Tidak dapat terhubung ke server.', 'error', 'Tes Gemini Gagal');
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
