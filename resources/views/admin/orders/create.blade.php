@extends('layouts.admin')

@section('title', 'Buat Order Baru')

@section('content')
    <div class="space-y-1.5">
        <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#575B64] hover:text-[#141619] transition">
            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="m15 18-6-6 6-6"/>
            </svg>
            <span>Kembali ke Antrean</span>
        </a>
        <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-[#141619]">Buat Order Walk-in / Manual</h1>
        <p class="text-xs sm:text-sm text-[#575B64]">Catat order pelanggan yang datang langsung ke toko atau kirim file di luar WhatsApp bot.</p>
    </div>

    <form action="{{ route('admin.orders.store') }}" method="POST" enctype="multipart/form-data"
          class="bg-white border border-[#E3E1DA] rounded-xl p-4 sm:p-6 space-y-5 text-xs">
        @csrf

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="customer_name" class="block font-semibold text-[#141619] mb-1.5">Nama Pelanggan *</label>
                <input id="customer_name" type="text" name="customer_name" value="{{ old('customer_name', request('name')) }}" required placeholder="Misal: Rina / Walk-in"
                       class="w-full min-h-[42px] px-3 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619] focus:bg-white focus:outline-none focus:border-[#141619]">
            </div>
            <div>
                <label for="customer_phone" class="block font-semibold text-[#141619] mb-1.5">No. WhatsApp (Opsional untuk Walk-in)</label>
                <input id="customer_phone" type="text" name="customer_phone" value="{{ old('customer_phone', request('phone')) }}" placeholder="0812... atau 62812..." inputmode="tel"
                       class="w-full min-h-[42px] px-3 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] font-mono text-[#141619] focus:bg-white focus:outline-none focus:border-[#141619]">
            </div>
        </div>

        <div class="pt-2 border-t border-[#EFECE5] space-y-2">
            <label for="files" class="block font-semibold text-[#141619]">Upload File Dokumen (PDF, DOCX, JPG/PNG — Opsional)</label>
            <input id="files" type="file" name="files[]" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.webp,.txt"
                   class="w-full px-3 py-2.5 rounded-lg bg-[#F8F7F3] border border-dashed border-[#C9C5B9] text-xs text-[#4B5058] file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-[#141619] file:text-white cursor-pointer">
            <div id="selected-files-list" class="hidden space-y-1 pt-1"></div>
            <p class="text-[11px] text-[#717680]">Halaman PDF otomatis terhitung di server. Jika tanpa file (misal fotokopi fisik) atau ingin mengunci total halaman, isi Total Halaman Manual di bawah.</p>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-2 border-t border-[#EFECE5]">
            <div>
                <label for="paper_size" class="block font-semibold text-[#141619] mb-1.5">Ukuran Kertas</label>
                <select id="paper_size" name="paper_size" class="w-full min-h-[42px] px-3 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619]">
                    @forelse (($paperOptions ?? collect()) as $opt)
                        <option value="{{ $opt->code }}" @selected(old('paper_size') === $opt->code)>{{ $opt->label }}</option>
                    @empty
                        <option value="A4" @selected(old('paper_size') === 'A4')>A4</option>
                        <option value="F4" @selected(old('paper_size') === 'F4')>F4</option>
                        <option value="A3" @selected(old('paper_size') === 'A3')>A3</option>
                    @endforelse
                </select>
            </div>
            <div>
                <label for="color_mode" class="block font-semibold text-[#141619] mb-1.5">Warna</label>
                <select id="color_mode" name="color_mode" class="w-full min-h-[42px] px-3 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619]">
                    @forelse (($colorOptions ?? collect()) as $opt)
                        <option value="{{ $opt->code }}" @selected(old('color_mode') === $opt->code)>{{ $opt->label }}</option>
                    @empty
                        <option value="BW" @selected(old('color_mode') === 'BW')>Hitam Putih</option>
                        <option value="COLOR" @selected(old('color_mode') === 'COLOR')>Warna</option>
                    @endforelse
                </select>
            </div>
            <div>
                <label for="copies" class="block font-semibold text-[#141619] mb-1.5">Rangkap (Copy)</label>
                <input id="copies" type="number" name="copies" min="1" value="{{ old('copies', 1) }}" inputmode="numeric"
                       class="w-full min-h-[42px] px-3 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] font-mono tabular-nums text-[#141619]">
            </div>
            <div>
                <label for="binding_type" class="block font-semibold text-[#141619] mb-1.5">Finishing / Jilid</label>
                <select id="binding_type" name="binding_type" class="w-full min-h-[42px] px-3 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619]">
                    @forelse (($bindingOptions ?? collect()) as $opt)
                        <option value="{{ $opt->code }}" @selected(old('binding_type') === $opt->code)>{{ $opt->label }}</option>
                    @empty
                        <option value="NONE">Tanpa Jilid</option>
                        <option value="LAKBAN">Jilid Lakban</option>
                        <option value="SPIRAL">Jilid Spiral</option>
                        <option value="LAMINATING">Laminating</option>
                    @endforelse
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div>
                <label for="manual_pages" class="block font-semibold text-[#141619] mb-1.5">Total Halaman Manual (Opsional)</label>
                <input id="manual_pages" type="number" name="manual_pages" min="1" value="{{ old('manual_pages') }}" placeholder="Otomatis dari PDF (estimasi 1 hal)" inputmode="numeric"
                       class="w-full min-h-[42px] px-3 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] font-mono tabular-nums text-[#141619]">
            </div>
            <div>
                <label for="final_price" class="block font-semibold text-[#141619] mb-1.5">Harga Final (Opsional)</label>
                <input id="final_price" type="number" name="final_price" min="0" value="{{ old('final_price') }}" placeholder="Otomatis sesuai tarif" inputmode="numeric"
                       class="w-full min-h-[42px] px-3 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] font-mono tabular-nums text-[#141619]">
            </div>
            <div>
                <label for="final_cost" class="block font-semibold text-[#141619] mb-1.5">HPP / Modal Manual (Opsional)</label>
                <input id="final_cost" type="number" name="final_cost" min="0" value="{{ old('final_cost') }}" placeholder="Otomatis dari HPP tarif" inputmode="numeric"
                       class="w-full min-h-[42px] px-3 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] font-mono tabular-nums text-[#141619]">
            </div>
            <div>
                <label for="pickup_method" class="block font-semibold text-[#141619] mb-1.5">Pengambilan</label>
                <select id="pickup_method" name="pickup_method" onchange="toggleDeliveryFields(this.value)"
                        class="w-full min-h-[42px] px-3 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619]">
                    <option value="PICKUP">Ambil di Toko</option>
                    <option value="DELIVERY">Antar ke Kampus / Alamat</option>
                </select>
            </div>
        </div>

        <div id="delivery-address-wrap" class="hidden grid grid-cols-1 sm:grid-cols-3 gap-3 p-3.5 rounded-xl bg-[#F8F7F3] border border-[#E3E1DA]">
            <div>
                <label for="delivery_campus" class="block font-semibold text-[#141619] mb-1.5">Tujuan Kampus / Area</label>
                <select id="delivery_campus" name="delivery_campus" class="w-full min-h-[40px] px-3 py-2 rounded-lg bg-white border border-[#DBD8CE] text-[#141619]">
                    @foreach (\App\Models\PrintOrder::campusOptions() as $cKey => $cLabel)
                        <option value="{{ $cKey }}" @selected(old('delivery_campus') === $cKey)>{{ $cLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="delivery_address" class="block font-semibold text-[#141619] mb-1.5">Titik Temu / Gedung / Ruangan</label>
                <input id="delivery_address" type="text" name="delivery_address" value="{{ old('delivery_address') }}" placeholder="Misal: Gedung A / Pos Satpam / Lobby..."
                       class="w-full min-h-[40px] px-3 py-2 rounded-lg bg-white border border-[#DBD8CE] text-[#141619]">
            </div>
            <div>
                <label for="delivery_fee" class="block font-semibold text-[#141619] mb-1.5">Ongkir (Rp, opsional)</label>
                <input id="delivery_fee" type="number" name="delivery_fee" min="0" value="{{ old('delivery_fee') }}" placeholder="Otomatis dari tarif" inputmode="numeric"
                       class="w-full min-h-[40px] px-3 py-2 rounded-lg bg-white border border-[#DBD8CE] font-mono tabular-nums text-[#141619]">
            </div>
        </div>

        <!-- Live Price Preview -->
        <div class="p-3.5 rounded-xl bg-[#F8F7F3] border border-[#E3E1DA] flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <div class="text-[11px] font-semibold uppercase tracking-wider text-[#575B64]">Perkiraan Biaya &amp; Laba (Berdasarkan Tarif Aktif)</div>
                <div id="create-estimate-breakdown" class="text-[11px] text-[#717680] mt-0.5">Hitam Putih A4 &bull; 1 hal &times; 1x</div>
            </div>
            <div class="text-right font-mono tabular-nums">
                <div id="create-estimate-total" class="text-lg font-bold text-[#141619]">Rp 500</div>
                <div id="create-estimate-profit" class="text-[11px] font-semibold text-emerald-700">HPP: Rp 150 &bull; Laba: +Rp 350</div>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label for="status" class="block font-semibold text-[#141619] mb-1.5">Status Awal</label>
                <select id="status" name="status" class="w-full min-h-[42px] px-3 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619]">
                    <option value="QUEUED" selected>Antre Print</option>
                    <option value="PRINTING">Sedang Diprint</option>
                    <option value="PENDING_CONFIRMATION">Menunggu Konfirmasi</option>
                    <option value="READY">Siap Diambil</option>
                </select>
            </div>
            <div>
                <label for="payment_status" class="block font-semibold text-[#141619] mb-1.5">Status Pembayaran</label>
                <select id="payment_status" name="payment_status" class="w-full min-h-[42px] px-3 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619]">
                    <option value="UNPAID">Belum Bayar</option>
                    <option value="PAID">Lunas</option>
                </select>
            </div>
        </div>

        <div>
            <label for="admin_note" class="block font-semibold text-[#141619] mb-1.5">Catatan Operator (Opsional)</label>
            <textarea id="admin_note" name="admin_note" rows="2" placeholder="Catatan pengerjaan atau permintaan khusus..."
                      class="w-full px-3 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619]">{{ old('admin_note') }}</textarea>
        </div>

        <label class="inline-flex items-center gap-2 text-xs text-[#4B5058] cursor-pointer select-none">
            <input type="checkbox" name="notify_wa" value="1" class="w-4 h-4 rounded border-[#DBD8CE] text-[#141619]">
            <span>Kirim notifikasi status order ke WhatsApp pelanggan (jika nomor WA diisi dan bot aktif)</span>
        </label>

        <div class="flex flex-col sm:flex-row gap-2.5 pt-2">
            <button type="submit" class="min-h-[44px] px-6 py-2.5 rounded-lg bg-[#141619] hover:bg-[#272A30] text-white font-semibold cursor-pointer transition">
                Simpan &amp; Masukkan Antrean
            </button>
            <a href="{{ route('admin.dashboard') }}" class="min-h-[44px] inline-flex items-center justify-center px-5 py-2.5 rounded-lg bg-[#F8F7F3] hover:bg-[#EFEDE6] border border-[#DBD8CE] font-semibold text-[#4B5058] transition">
                Batal
            </a>
        </div>
    </form>
@endsection

@push('scripts')
@php
    $tariffPriceMap = isset($tariffs) ? $tariffs->mapWithKeys(fn ($t) => [$t->code => (int) $t->price]) : collect();
    $tariffCostMap = isset($tariffs) ? $tariffs->mapWithKeys(fn ($t) => [$t->code => (int) ($t->cost_price ?? 0)]) : collect();
    $tariffUnitMap = isset($tariffs) ? $tariffs->mapWithKeys(fn ($t) => [$t->code => strtolower((string) $t->unit_label)]) : collect();
    $printPriceMatrix = isset($tariffs) ? $tariffs->where('category', 'PRINT')->mapWithKeys(fn ($t) => ["{$t->color_mode}_{$t->paper_size}" => (int) $t->price]) : collect();
    $printCostMatrix = isset($tariffs) ? $tariffs->where('category', 'PRINT')->mapWithKeys(fn ($t) => ["{$t->color_mode}_{$t->paper_size}" => (int) ($t->cost_price ?? 0)]) : collect();
@endphp
<script>
(() => {
    const filesInput = document.getElementById('files');
    const filesList = document.getElementById('selected-files-list');
    filesInput?.addEventListener('change', () => {
        const files = Array.from(filesInput.files || []);
        if (!files.length) {
            filesList.classList.add('hidden');
            filesList.innerHTML = '';
            return;
        }
        filesList.classList.remove('hidden');
        filesList.innerHTML = files.map((f) => {
            const kb = (f.size / 1024).toFixed(1);
            return `<div class="flex items-center justify-between px-3 py-1.5 rounded-lg bg-[#F8F7F3] border border-[#E3E1DA] text-[11px]">
                <span class="font-medium text-[#141619] truncate pr-2">${f.name}</span>
                <span class="font-mono text-[#717680] shrink-0">${kb} KB</span>
            </div>`;
        }).join('');
    });

    const tariffMap = @json($tariffPriceMap);
    const costMap = @json($tariffCostMap);
    const unitMap = @json($tariffUnitMap);
    const printPriceMatrix = @json($printPriceMatrix);
    const printCostMatrix = @json($printCostMatrix);
    const paperEl = document.getElementById('paper_size');
    const colorEl = document.getElementById('color_mode');
    const copiesEl = document.getElementById('copies');
    const bindingEl = document.getElementById('binding_type');
    const pagesEl = document.getElementById('manual_pages');
    const finalEl = document.getElementById('final_price');
    const finalCostEl = document.getElementById('final_cost');
    const pickupEl = document.getElementById('pickup_method');
    const campusEl = document.getElementById('delivery_campus');
    const deliveryFeeEl = document.getElementById('delivery_fee');
    const totalEl = document.getElementById('create-estimate-total');
    const profitEl = document.getElementById('create-estimate-profit');
    const breakdownEl = document.getElementById('create-estimate-breakdown');

    window.toggleDeliveryFields = function (method) {
        document.getElementById('delivery-address-wrap')?.classList.toggle('hidden', method !== 'DELIVERY');
        updateEstimate();
    };

    function updateEstimate() {
        const paper = paperEl.value;
        const color = colorEl.value;
        const copies = Math.max(1, parseInt(copiesEl.value || '1', 10));
        const pages = Math.max(1, parseInt(pagesEl.value || '1', 10));
        const binding = bindingEl.value;
        const finalOverride = finalEl.value !== '' ? Math.max(0, parseInt(finalEl.value, 10)) : null;
        const costOverride = finalCostEl && finalCostEl.value !== '' ? Math.max(0, parseInt(finalCostEl.value, 10)) : null;

        const printCode = `${color}_${paper}`;
        const perPage = tariffMap[paper] ?? tariffMap[color] ?? printPriceMatrix[printCode] ?? tariffMap[printCode] ?? (color === 'COLOR' ? 1500 : 500);
        const perPageCost = costMap[paper] ?? costMap[color] ?? printCostMatrix[printCode] ?? costMap[printCode] ?? 0;
        let calc = pages * copies * perPage;
        let costCalc = pages * copies * perPageCost;
        if (binding && binding !== 'NONE') {
            const bindKey = tariffMap[binding] !== undefined ? binding : (tariffMap[`BIND_${binding}`] !== undefined ? `BIND_${binding}` : null);
            if (bindKey) {
                const isPerPage = binding === 'LAMINATING' || (unitMap[bindKey] || '').includes('lembar');
                calc += isPerPage ? (tariffMap[bindKey] * pages * copies) : (tariffMap[bindKey] * copies);
                costCalc += isPerPage ? ((costMap[bindKey] ?? 0) * pages * copies) : ((costMap[bindKey] ?? 0) * copies);
            }
        }

        let deliveryFee = 0;
        if (pickupEl && pickupEl.value === 'DELIVERY') {
            if (deliveryFeeEl && deliveryFeeEl.value !== '') {
                deliveryFee = Math.max(0, parseInt(deliveryFeeEl.value, 10));
            } else if (campusEl && campusEl.value !== 'OTHER') {
                const delivKey = tariffMap[campusEl.value] !== undefined ? campusEl.value : `DELIVERY_${campusEl.value}`;
                deliveryFee = tariffMap[delivKey] ?? 0;
                costCalc += costMap[delivKey] ?? 0;
            }
            calc += deliveryFee;
        }

        const shown = finalOverride !== null ? finalOverride : calc;
        const shownCost = costOverride !== null ? costOverride : costCalc;
        const profit = shown - shownCost;

        totalEl.textContent = 'Rp ' + shown.toLocaleString('id-ID');
        if (profitEl) {
            profitEl.textContent = `HPP: Rp ${shownCost.toLocaleString('id-ID')} • ${profit >= 0 ? 'Laba: +Rp ' : 'Rugi: -Rp '}${Math.abs(profit).toLocaleString('id-ID')}`;
            profitEl.className = 'text-[11px] font-semibold ' + (profit >= 0 ? 'text-emerald-700' : 'text-rose-700');
        }
        breakdownEl.textContent = `${color === 'COLOR' ? 'Warna' : 'Hitam Putih'} ${paper} • ${pages} hal × ${copies}x`
            + (binding !== 'NONE' ? ` • ${binding}` : '')
            + (pickupEl && pickupEl.value === 'DELIVERY' ? ` • Antar (${deliveryFee > 0 ? 'Ongkir Rp ' + deliveryFee.toLocaleString('id-ID') : 'Gratis'})` : '')
            + (finalOverride !== null ? ' (Harga Final Manual)' : '');
    }

    [paperEl, colorEl, copiesEl, bindingEl, pagesEl, finalEl, finalCostEl, pickupEl, campusEl, deliveryFeeEl].forEach((el) => {
        el?.addEventListener('input', updateEstimate);
        el?.addEventListener('change', updateEstimate);
    });
    updateEstimate();
})();
</script>
@endpush
