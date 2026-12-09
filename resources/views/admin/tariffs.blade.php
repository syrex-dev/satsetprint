@extends('layouts.admin')

@section('title', 'Tarif & Finishing')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-[#141619]">Tarif Cetak &amp; Finishing</h1>
            <p class="text-xs sm:text-sm text-[#575B64] mt-0.5">Seret ikon <strong>&#8942;&#8942;</strong> di kiri baris untuk mengatur urutan tampil di Bot WA &amp; web publik, atau edit tarif lalu klik <strong>Simpan Semua</strong>.</p>
        </div>

        <div class="flex items-center gap-2 self-start sm:self-auto flex-wrap">
            <a href="{{ route('admin.options.index') }}"
               class="min-h-[40px] inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-lg bg-white hover:bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619] text-xs font-semibold transition">
                <span>Kelola Pilihan Kertas &amp; Warna</span>
            </a>
            <button type="button" onclick="document.getElementById('add-tariff-panel').classList.toggle('hidden')"
                    class="min-h-[40px] inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-lg bg-white hover:bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619] text-xs font-semibold cursor-pointer transition">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="12" y1="5" x2="12" y2="19"/>
                    <line x1="5" y1="12" x2="19" y2="12"/>
                </svg>
                <span>Tambah Tarif</span>
            </button>

            <button type="submit" form="bulk-tariffs-form"
                    class="bulk-save-btn min-h-[40px] inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-lg bg-[#141619] hover:bg-[#272A30] text-white text-xs font-semibold cursor-pointer transition">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
                    <polyline points="17 21 17 13 7 13 7 21"/>
                    <polyline points="7 3 7 8 15 8"/>
                </svg>
                <span class="bulk-save-label">Simpan Semua</span>
            </button>
        </div>
    </div>

    <!-- Collapsible Add Tariff Form -->
    <section id="add-tariff-panel" class="hidden bg-white border border-[#E3E1DA] rounded-xl p-4 sm:p-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1 mb-3.5">
            <h2 class="text-xs font-bold uppercase text-[#575B64] tracking-wider">Tambah Tarif Baru</h2>
            <span class="text-[11px] text-[#717680]">Opsi dropdown Kalkulator Web, Form Order, dan kata kunci Bot WA otomatis ditautkan saat disimpan.</span>
        </div>
        <form action="{{ route('admin.tariffs.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
            @csrf
            <div>
                <label for="new-code" class="block font-semibold text-[#141619] mb-1">Kode Tarif</label>
                <input id="new-code" type="text" name="code" required placeholder="Misal: COLOR_A3_GLOSSY"
                       class="w-full min-h-[40px] px-3 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] font-mono uppercase text-[#141619] focus:bg-white focus:outline-none focus:border-[#141619]">
            </div>
            <div>
                <label for="new-name" class="block font-semibold text-[#141619] mb-1">Nama Layanan</label>
                <input id="new-name" type="text" name="name" required placeholder="Print Warna A3 Art Paper"
                       class="w-full min-h-[40px] px-3 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619] focus:bg-white focus:outline-none focus:border-[#141619]">
            </div>
            <div>
                <label for="new-category" class="block font-semibold text-[#141619] mb-1">Kategori</label>
                <select id="new-category" name="category" class="w-full min-h-[40px] px-3 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619] focus:bg-white focus:outline-none focus:border-[#141619]">
                    <option value="PRINT">Cetak (PRINT)</option>
                    <option value="FINISHING">Finishing / Jilid</option>
                    <option value="DELIVERY">Antar Kampus (DELIVERY)</option>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label for="new-paper" class="block font-semibold text-[#141619] mb-1">Kertas</label>
                    <select id="new-paper" name="paper_size" class="w-full min-h-[40px] px-2.5 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619]">
                        <option value="ANY">Semua</option>
                        @foreach (($paperOptions ?? collect()) as $opt)
                            <option value="{{ $opt->code }}">{{ $opt->label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="new-color" class="block font-semibold text-[#141619] mb-1">Warna</label>
                    <select id="new-color" name="color_mode" class="w-full min-h-[40px] px-2.5 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619]">
                        <option value="ANY">Semua</option>
                        @foreach (($colorOptions ?? collect()) as $opt)
                            <option value="{{ $opt->code }}">{{ $opt->label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-3 gap-2 sm:col-span-2 lg:col-span-2">
                <div>
                    <label for="new-price" class="block font-semibold text-[#141619] mb-1">Harga Jual (Rp)</label>
                    <input id="new-price" type="number" name="price" min="0" required placeholder="2500" inputmode="numeric"
                           class="w-full min-h-[40px] px-3 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] font-mono tabular-nums text-[#141619] focus:bg-white focus:outline-none focus:border-[#141619]">
                </div>
                <div>
                    <label for="new-cost-price" class="block font-semibold text-[#141619] mb-1">HPP / Modal (Rp)</label>
                    <input id="new-cost-price" type="number" name="cost_price" min="0" value="0" placeholder="1000" inputmode="numeric"
                           class="w-full min-h-[40px] px-3 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] font-mono tabular-nums text-[#141619] focus:bg-white focus:outline-none focus:border-[#141619]">
                </div>
                <div>
                    <label for="new-unit" class="block font-semibold text-[#141619] mb-1">Satuan</label>
                    <input id="new-unit" type="text" name="unit_label" required value="lembar"
                           class="w-full min-h-[40px] px-3 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619] focus:bg-white focus:outline-none focus:border-[#141619]">
                </div>
            </div>
            <div class="sm:col-span-2 lg:col-span-2 flex items-end justify-end">
                <button type="submit" class="min-h-[40px] px-5 py-2 rounded-lg bg-[#141619] hover:bg-[#272A30] text-white font-semibold cursor-pointer transition">
                    Simpan Tarif Baru
                </button>
            </div>
        </form>
    </section>

    <!-- Category Filter Pills -->
    <div class="bg-white border border-[#E3E1DA] rounded-xl p-1.5 flex items-center gap-1.5 overflow-x-auto no-scrollbar text-xs">
        @php
            $adminCatCounts = [
                'ALL' => $tariffs->count(),
                'PRINT' => $tariffs->where('category', 'PRINT')->count(),
                'FINISHING' => $tariffs->where('category', 'FINISHING')->count(),
                'DELIVERY' => $tariffs->where('category', 'DELIVERY')->count(),
            ];
        @endphp
        @foreach ([
            ['ALL', 'Semua Tarif'],
            ['PRINT', 'Cetak'],
            ['FINISHING', 'Jilid / Finishing'],
            ['DELIVERY', 'Antar Kampus'],
        ] as [$aKey, $aLabel])
            <button type="button"
                    data-admin-tariff-filter="{{ $aKey }}"
                    class="admin-tariff-filter-btn px-3.5 py-2 rounded-lg font-semibold whitespace-nowrap shrink-0 cursor-pointer transition {{ $aKey === 'ALL' ? 'bg-[#141619] text-white shadow-sm' : 'text-[#575B64] hover:text-[#141619] hover:bg-[#F8F7F3]' }}">
                {{ $aLabel }} ({{ $adminCatCounts[$aKey] }})
            </button>
        @endforeach
    </div>

    <!-- Unified Bulk Tariff Form -->
    <form id="bulk-tariffs-form" action="{{ route('admin.tariffs.bulk-update') }}" method="POST"
          class="bg-white border border-[#E3E1DA] rounded-xl overflow-hidden">
        @csrf
        @method('PATCH')

        <!-- Desktop Header -->
        <div class="hidden md:grid md:grid-cols-[58px_150px_minmax(170px,1fr)_105px_105px_94px_86px_84px] gap-2.5 px-4 py-3 border-b border-[#E3E1DA] bg-[#F8F7F3] text-[#575B64] uppercase tracking-wider text-[10px] font-semibold">
            <div>Urut</div>
            <div>Kode</div>
            <div>Nama Layanan</div>
            <div>Harga Jual</div>
            <div>HPP / Modal</div>
            <div>Laba / Satuan</div>
            <div>Satuan</div>
            <div class="text-right">Aktif / Hapus</div>
        </div>

        <div id="tariff-list-body" class="divide-y divide-[#EFECE5]">
            @foreach ($tariffs as $tariff)
                @php $unitProfit = $tariff->profitPerUnit(); @endphp
                <div data-tariff-row="{{ $tariff->id }}" data-tariff-category="{{ $tariff->category }}" class="tariff-row p-4 md:px-4 md:py-3 hover:bg-[#FAF9F5] transition">
                    <div class="grid grid-cols-1 md:grid-cols-[58px_150px_minmax(170px,1fr)_105px_105px_94px_86px_84px] gap-2.5 md:items-center text-xs">
                        <!-- Drag Handle + Order Number -->
                        <div class="flex items-center justify-between md:justify-start gap-2">
                            <div class="tariff-drag-handle inline-flex items-center gap-1.5 px-2 py-1.5 rounded-lg bg-[#F8F7F3] hover:bg-[#EFEDE6] border border-[#E3E1DA] text-[#575B64] hover:text-[#141619] cursor-grab active:cursor-grabbing select-none touch-none transition"
                                 title="Seret untuk ubah urutan tampil di WA & web publik">
                                <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <circle cx="9" cy="6" r="1.75"/>
                                    <circle cx="15" cy="6" r="1.75"/>
                                    <circle cx="9" cy="12" r="1.75"/>
                                    <circle cx="15" cy="12" r="1.75"/>
                                    <circle cx="9" cy="18" r="1.75"/>
                                    <circle cx="15" cy="18" r="1.75"/>
                                </svg>
                                <span class="tariff-order-num font-mono text-[11px] font-bold text-[#141619]">{{ $loop->iteration }}</span>
                            </div>
                            <input type="hidden" name="tariffs[{{ $tariff->id }}][sort_order]" value="{{ $loop->iteration }}" class="tariff-sort-input">

                            <label class="md:hidden inline-flex items-center gap-2 text-xs font-medium text-[#4B5058] cursor-pointer">
                                <input type="checkbox" class="tariff-input-mobile-active w-4 h-4 rounded border-[#DBD8CE] text-[#141619] focus:ring-[#141619]"
                                       data-sync-target="active-{{ $tariff->id }}" @checked($tariff->is_active)>
                                <span>Aktif</span>
                            </label>
                        </div>

                        <!-- Code -->
                        <div class="flex flex-col gap-1 min-w-0">
                            <span class="px-2.5 py-1 rounded-md bg-[#F5F4EF] border border-[#E3E1DA] font-mono text-[11px] font-semibold text-[#141619] w-fit">
                                {{ $tariff->code }}
                            </span>
                            <span class="text-[10px] font-semibold text-[#717680]">
                                {{ $tariff->category === 'FINISHING' ? 'Finishing' : ($tariff->category === 'DELIVERY' ? 'Antar Kampus' : 'Cetak') }}
                                @if ($tariff->category === 'DELIVERY' && $tariff->price === 0)
                                    &bull; Gratis
                                @endif
                            </span>
                        </div>

                        <!-- Name -->
                        <div>
                            <label class="md:hidden block text-[11px] font-semibold text-[#575B64] mb-1">Nama Layanan</label>
                            <input type="text" name="tariffs[{{ $tariff->id }}][name]" value="{{ $tariff->name }}" required
                                   class="tariff-track w-full min-h-[38px] px-3 py-1.5 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619] focus:bg-white focus:outline-none focus:border-[#141619]">
                        </div>

                        <!-- Price, HPP, Profit & Unit -->
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 md:contents">
                            <div>
                                <label class="md:hidden block text-[11px] font-semibold text-[#575B64] mb-1">Harga Jual (Rp)</label>
                                <div class="relative">
                                    <span class="md:hidden absolute left-2.5 top-1/2 -translate-y-1/2 font-mono text-[11px] text-[#717680]">Rp</span>
                                    <input type="number" name="tariffs[{{ $tariff->id }}][price]" min="0" value="{{ $tariff->price }}" required inputmode="numeric"
                                           class="tariff-track tariff-price-input w-full min-h-[38px] pl-8 md:pl-2.5 pr-2 py-1.5 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619] font-mono tabular-nums focus:bg-white focus:outline-none focus:border-[#141619]">
                                </div>
                            </div>
                            <div>
                                <label class="md:hidden block text-[11px] font-semibold text-[#575B64] mb-1">HPP / Modal (Rp)</label>
                                <div class="relative">
                                    <span class="md:hidden absolute left-2.5 top-1/2 -translate-y-1/2 font-mono text-[11px] text-[#717680]">Rp</span>
                                    <input type="number" name="tariffs[{{ $tariff->id }}][cost_price]" min="0" value="{{ $tariff->cost_price ?? 0 }}" inputmode="numeric"
                                           class="tariff-track tariff-cost-input w-full min-h-[38px] pl-8 md:pl-2.5 pr-2 py-1.5 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619] font-mono tabular-nums focus:bg-white focus:outline-none focus:border-[#141619]">
                                </div>
                            </div>
                            <div class="flex flex-col justify-center">
                                <span class="md:hidden block text-[11px] font-semibold text-[#575B64] mb-1">Laba / Satuan</span>
                                <span class="tariff-profit-badge inline-flex items-center w-fit px-2 py-1 rounded-md border font-mono text-[11px] font-bold tabular-nums {{ $unitProfit >= 0 ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200' }}">
                                    {{ $unitProfit >= 0 ? '+Rp ' . number_format($unitProfit, 0, ',', '.') : '-Rp ' . number_format(abs($unitProfit), 0, ',', '.') }}
                                </span>
                            </div>
                            <div>
                                <label class="md:hidden block text-[11px] font-semibold text-[#575B64] mb-1">Satuan</label>
                                <input type="text" name="tariffs[{{ $tariff->id }}][unit_label]" value="{{ $tariff->unit_label }}" required
                                       class="tariff-track w-full min-h-[38px] px-2.5 py-1.5 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619] focus:bg-white focus:outline-none focus:border-[#141619]">
                            </div>
                        </div>

                        <!-- Active & Delete -->
                        <div class="flex items-center justify-between md:justify-end gap-2.5">
                            <label class="hidden md:inline-flex items-center cursor-pointer" title="Aktifkan tarif {{ $tariff->name }}">
                                <input id="active-{{ $tariff->id }}" type="checkbox" name="tariffs[{{ $tariff->id }}][is_active]" value="1" @checked($tariff->is_active)
                                       class="tariff-track w-4 h-4 rounded border-[#DBD8CE] text-[#141619] focus:ring-[#141619] cursor-pointer">
                            </label>
                            <button type="submit" form="delete-tariff-{{ $tariff->id }}"
                                    data-confirm="Hapus tarif {{ $tariff->code }} ({{ $tariff->name }})?"
                                    data-confirm-title="Hapus Tarif"
                                    data-confirm-ok="Ya, Hapus"
                                    data-confirm-danger="1"
                                    title="Hapus tarif"
                                    aria-label="Hapus tarif {{ $tariff->name }}"
                                    class="w-full md:w-auto min-h-[38px] inline-flex items-center justify-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-white hover:bg-rose-50 border border-[#DBD8CE] hover:border-rose-200 text-[#717680] hover:text-rose-700 cursor-pointer transition">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <polyline points="3 6 5 6 21 6"/>
                                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                </svg>
                                <span class="md:hidden text-xs font-semibold">Hapus</span>
                            </button>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Bottom Save Bar -->
        <div class="px-4 py-3.5 border-t border-[#E3E1DA] bg-[#F8F7F3] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <span id="tariff-dirty-status" class="text-xs text-[#575B64]">
                Ubah baris mana saja, lalu klik <strong>Simpan Semua Perubahan</strong> di kanan.
            </span>
            <button type="submit"
                    class="bulk-save-btn w-full sm:w-auto min-h-[42px] inline-flex items-center justify-center gap-2 px-5 py-2 rounded-lg bg-[#141619] hover:bg-[#272A30] text-white text-xs font-semibold cursor-pointer transition">
                <span class="bulk-save-label">Simpan Semua Perubahan</span>
            </button>
        </div>
    </form>

    @foreach ($tariffs as $tariff)
        <form id="delete-tariff-{{ $tariff->id }}" action="{{ route('admin.tariffs.destroy', $tariff) }}" method="POST" class="hidden">
            @csrf
            @method('DELETE')
        </form>
    @endforeach
@endsection

@push('scripts')
<script>
(() => {
    const form = document.getElementById('bulk-tariffs-form');
    const statusEl = document.getElementById('tariff-dirty-status');
    const dirtyRows = new Set();

    document.querySelectorAll('.tariff-input-mobile-active').forEach((mobileCb) => {
        mobileCb.addEventListener('change', () => {
            const desktopCb = document.getElementById(mobileCb.dataset.syncTarget);
            if (desktopCb) {
                desktopCb.checked = mobileCb.checked;
                desktopCb.dispatchEvent(new Event('change', { bubbles: true }));
            }
        });
    });

    function refreshDirtyUI() {
        const count = dirtyRows.size;
        document.querySelectorAll('.bulk-save-label').forEach((el) => {
            el.textContent = count > 0 ? `Simpan Semua (${count} diubah)` : 'Simpan Semua Perubahan';
        });
        if (statusEl) {
            statusEl.innerHTML = count > 0
                ? `<strong class="text-amber-800">${count} baris tarif telah diubah</strong> — klik Simpan Semua untuk menyimpan sekaligus.`
                : 'Ubah baris mana saja, lalu klik <strong>Simpan Semua Perubahan</strong> di kanan.';
        }
    }

    form?.querySelectorAll('.tariff-track').forEach((input) => {
        const markDirty = () => {
            const row = input.closest('.tariff-row');
            if (!row) return;
            row.classList.add('bg-amber-50/60');
            dirtyRows.add(row.dataset.tariffRow);

            const priceEl = row.querySelector('.tariff-price-input');
            const costEl = row.querySelector('.tariff-cost-input');
            const profitBadge = row.querySelector('.tariff-profit-badge');
            if (priceEl && costEl && profitBadge) {
                const diff = (parseInt(priceEl.value || '0', 10) || 0) - (parseInt(costEl.value || '0', 10) || 0);
                profitBadge.textContent = (diff >= 0 ? '+Rp ' : '-Rp ') + Math.abs(diff).toLocaleString('id-ID');
                profitBadge.className = 'tariff-profit-badge inline-flex items-center w-fit px-2 py-1 rounded-md border font-mono text-[11px] font-bold tabular-nums '
                    + (diff >= 0 ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200');
            }
            refreshDirtyUI();
        };
        input.addEventListener('input', markDirty);
        input.addEventListener('change', markDirty);
    });

    // Drag & Drop Sorting for WA & Public Display Order
    const listBody = document.getElementById('tariff-list-body');
    const reorderUrl = '{{ route('admin.tariffs.reorder', [], false) }}';
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    let draggedRow = null;
    let savedOrderSnapshot = getOrderIds().join(',');

    function getOrderIds() {
        return Array.from(listBody?.querySelectorAll('.tariff-row') || []).map((row) => Number(row.dataset.tariffRow));
    }

    function syncOrderNumbers() {
        listBody?.querySelectorAll('.tariff-row').forEach((row, idx) => {
            const numEl = row.querySelector('.tariff-order-num');
            const inputEl = row.querySelector('.tariff-sort-input');
            if (numEl) numEl.textContent = String(idx + 1);
            if (inputEl) inputEl.value = String(idx + 1);
        });
    }

    async function persistReorderIfChanged() {
        syncOrderNumbers();
        const currentIds = getOrderIds();
        const snapshot = currentIds.join(',');
        if (snapshot === savedOrderSnapshot || !currentIds.length) return;

        try {
            const res = await fetch(reorderUrl, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ order: currentIds })
            });
            const data = await res.json();
            if (res.ok && data.ok) {
                savedOrderSnapshot = snapshot;
                if (typeof window.satsetToast === 'function') {
                    window.satsetToast(data.message || 'Urutan tarif diperbarui.', 'success', 'Urutan Tersimpan', 2800);
                }
            } else if (typeof window.satsetToast === 'function') {
                window.satsetToast(data.message || 'Gagal menyimpan urutan tarif.', 'error', 'Urutan Gagal');
            }
        } catch {
            if (typeof window.satsetToast === 'function') {
                window.satsetToast('Gagal terhubung ke server saat menyimpan urutan.', 'error', 'Urutan Gagal');
            }
        }
    }

    function moveDraggedRowByY(clientY) {
        if (!draggedRow || !listBody) return;
        const rows = Array.from(listBody.querySelectorAll('.tariff-row')).filter((r) => !r.classList.contains('hidden'));
        for (const candidate of rows) {
            if (candidate === draggedRow) continue;
            const rect = candidate.getBoundingClientRect();
            const mid = rect.top + rect.height / 2;
            if (clientY >= rect.top && clientY <= rect.bottom) {
                if (clientY < mid) {
                    listBody.insertBefore(draggedRow, candidate);
                } else {
                    listBody.insertBefore(draggedRow, candidate.nextSibling);
                }
                syncOrderNumbers();
                break;
            }
        }
    }

    // Desktop HTML5 Drag via Grip Handle
    listBody?.querySelectorAll('.tariff-drag-handle').forEach((handle) => {
        const row = handle.closest('.tariff-row');
        if (!row) return;

        handle.addEventListener('mousedown', () => {
            row.setAttribute('draggable', 'true');
        });
        handle.addEventListener('mouseup', () => {
            if (!draggedRow) row.removeAttribute('draggable');
        });

        row.addEventListener('dragstart', (e) => {
            draggedRow = row;
            row.classList.add('opacity-60', 'bg-[#F5F4EF]', 'ring-2', 'ring-[#141619]/20');
            if (e.dataTransfer) {
                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/plain', row.dataset.tariffRow || '');
            }
        });

        row.addEventListener('dragend', () => {
            row.removeAttribute('draggable');
            row.classList.remove('opacity-60', 'bg-[#F5F4EF]', 'ring-2', 'ring-[#141619]/20');
            draggedRow = null;
            persistReorderIfChanged();
        });

        // Mobile Touch Drag via Grip Handle
        handle.addEventListener('touchstart', (e) => {
            draggedRow = row;
            row.classList.add('opacity-70', 'bg-[#F5F4EF]', 'ring-2', 'ring-[#141619]/20');
        }, { passive: true });

        handle.addEventListener('touchmove', (e) => {
            if (!draggedRow || !e.touches[0]) return;
            e.preventDefault();
            moveDraggedRowByY(e.touches[0].clientY);
        }, { passive: false });

        handle.addEventListener('touchend', () => {
            if (!draggedRow) return;
            draggedRow.classList.remove('opacity-70', 'bg-[#F5F4EF]', 'ring-2', 'ring-[#141619]/20');
            draggedRow = null;
            persistReorderIfChanged();
        });
    });

    listBody?.addEventListener('dragover', (e) => {
        if (!draggedRow) return;
        e.preventDefault();
        moveDraggedRowByY(e.clientY);
    });

    listBody?.addEventListener('drop', (e) => {
        if (!draggedRow) return;
        e.preventDefault();
        persistReorderIfChanged();
    });

    // Category filter tabs in Admin Tariffs
    const adminFilterBtns = document.querySelectorAll('.admin-tariff-filter-btn');
    const adminTariffRows = document.querySelectorAll('#tariff-list-body .tariff-row');

    adminFilterBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            const cat = btn.dataset.adminTariffFilter || 'ALL';
            adminFilterBtns.forEach((b) => {
                const match = b === btn;
                b.className = 'admin-tariff-filter-btn px-3.5 py-2 rounded-lg font-semibold whitespace-nowrap shrink-0 cursor-pointer transition '
                    + (match ? 'bg-[#141619] text-white shadow-sm' : 'text-[#575B64] hover:text-[#141619] hover:bg-[#F8F7F3]');
            });
            adminTariffRows.forEach((row) => {
                const show = cat === 'ALL' || row.dataset.tariffCategory === cat;
                row.classList.toggle('hidden', !show);
            });
        });
    });
})();
</script>
@endpush
