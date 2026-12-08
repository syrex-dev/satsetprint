@extends('layouts.admin')

@section('title', 'Pilihan Dropdown Cetak')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-[#141619]">Pilihan Dropdown Cetak</h1>
            <p class="text-xs sm:text-sm text-[#575B64] mt-0.5">Kelola daftar pilihan Kertas, Warna, Finishing/Jilid, dan Tujuan Antar yang muncul di Kalkulator Web, Form Order, dan Bot WhatsApp.</p>
        </div>

        <a href="{{ route('admin.tariffs.index') }}"
           class="min-h-[38px] inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-white hover:bg-[#F8F7F3] border border-[#DBD8CE] text-xs font-semibold text-[#141619] transition self-start sm:self-auto">
            <span>Atur Harga &amp; HPP di Tarif</span>
            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
        </a>
    </div>

    <!-- Group Tabs -->
    <div class="bg-white border border-[#E3E1DA] rounded-xl p-1.5 flex items-center gap-1.5 overflow-x-auto no-scrollbar text-xs" role="tablist">
        @foreach ($groupMeta as $gKey => $meta)
            @php
                $count = ($optionsByGroup->get($gKey) ?? collect())->count();
                $isActive = $activeGroup === $gKey;
            @endphp
            <button type="button"
                    role="tab"
                    data-opt-tab="{{ $gKey }}"
                    aria-selected="{{ $isActive ? 'true' : 'false' }}"
                    class="opt-tab-btn inline-flex items-center gap-2 px-3.5 py-2 rounded-lg font-semibold whitespace-nowrap shrink-0 cursor-pointer transition {{ $isActive ? 'bg-[#141619] text-white shadow-sm' : 'text-[#575B64] hover:text-[#141619] hover:bg-[#F8F7F3]' }}">
                <span>{{ $meta['title'] }}</span>
                <span class="px-1.5 py-0.2 rounded-full text-[10px] font-mono {{ $isActive ? 'bg-white/20 text-white' : 'bg-[#F8F7F3] text-[#575B64] border border-[#E3E1DA]' }}">
                    {{ $count }}
                </span>
            </button>
        @endforeach
    </div>

    @foreach ($groupMeta as $gKey => $meta)
        @php $groupItems = $optionsByGroup->get($gKey) ?? collect(); @endphp
        <div data-opt-panel="{{ $gKey }}" class="opt-tab-panel space-y-4 {{ $activeGroup === $gKey ? '' : 'hidden' }}">
            <!-- Add New Option Card -->
            <section class="bg-white border border-[#E3E1DA] rounded-xl p-4 sm:p-5 space-y-3.5 text-xs">
                <div class="border-b border-[#EFECE5] pb-2.5">
                    <h2 class="text-sm font-bold text-[#141619]">Tambah {{ $meta['title'] }}</h2>
                    <p class="text-[11px] text-[#575B64] mt-0.5">{{ $meta['desc'] }}</p>
                </div>

                <form action="{{ route('admin.options.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                    @csrf
                    <input type="hidden" name="group" value="{{ $gKey }}">

                    <div class="sm:col-span-3">
                        <label for="add-code-{{ $gKey }}" class="block font-semibold text-[#141619] mb-1">Kode Unik *</label>
                        <input id="add-code-{{ $gKey }}" type="text" name="code" required placeholder="{{ $meta['placeholder_code'] }}"
                               class="w-full min-h-[40px] px-3 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] font-mono uppercase text-[#141619] focus:bg-white focus:outline-none focus:border-[#141619]">
                    </div>
                    <div class="sm:col-span-4">
                        <label for="add-label-{{ $gKey }}" class="block font-semibold text-[#141619] mb-1">Nama Tampil di Dropdown *</label>
                        <input id="add-label-{{ $gKey }}" type="text" name="label" required placeholder="{{ $meta['placeholder_label'] }}"
                               class="w-full min-h-[40px] px-3 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619] focus:bg-white focus:outline-none focus:border-[#141619]">
                    </div>
                    <div class="sm:col-span-3">
                        <label for="add-kw-{{ $gKey }}" class="block font-semibold text-[#141619] mb-1">Kata Kunci Bot WA (Opsional)</label>
                        <input id="add-kw-{{ $gKey }}" type="text" name="keywords" placeholder="Pisah koma, misal: 4r,foto 4r"
                               class="w-full min-h-[40px] px-3 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619] focus:bg-white focus:outline-none focus:border-[#141619]">
                    </div>
                    <div class="sm:col-span-2">
                        <button type="submit" class="w-full min-h-[40px] px-4 py-2 rounded-lg bg-[#141619] hover:bg-[#272A30] text-white font-semibold cursor-pointer transition">
                            + Tambah
                        </button>
                    </div>
                </form>
            </section>

            <!-- Bulk Edit Existing Options -->
            <form action="{{ route('admin.options.bulk-update') }}" method="POST" class="bg-white border border-[#E3E1DA] rounded-xl overflow-hidden text-xs">
                @csrf
                @method('PATCH')
                <input type="hidden" name="active_group" value="{{ $gKey }}">

                <div class="hidden md:grid md:grid-cols-[72px_135px_minmax(180px,1fr)_minmax(180px,1fr)_90px] gap-3 px-4 py-3 border-b border-[#E3E1DA] bg-[#F8F7F3] text-[#575B64] uppercase tracking-wider text-[10px] font-semibold">
                    <div>Urut</div>
                    <div>Kode</div>
                    <div>Nama di Dropdown</div>
                    <div>Kata Kunci Bot WA</div>
                    <div class="text-right">Aktif / Hapus</div>
                </div>

                <div class="divide-y divide-[#EFECE5]">
                    @forelse ($groupItems as $opt)
                        <div class="p-4 md:px-4 md:py-3 hover:bg-[#FAF9F5] transition">
                            <div class="grid grid-cols-1 md:grid-cols-[72px_135px_minmax(180px,1fr)_minmax(180px,1fr)_90px] gap-3 md:items-center">
                                <div class="flex items-center justify-between md:block gap-2">
                                    <div>
                                        <label class="md:hidden block text-[11px] font-semibold text-[#575B64] mb-1">Urutan</label>
                                        <input type="number" name="options[{{ $opt->id }}][sort_order]" min="0" value="{{ $opt->sort_order }}"
                                               class="w-16 min-h-[36px] px-2.5 py-1 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] font-mono text-center text-[#141619] focus:bg-white focus:outline-none focus:border-[#141619]">
                                    </div>
                                    <label class="md:hidden inline-flex items-center gap-2 text-xs font-medium text-[#4B5058] cursor-pointer">
                                        <input type="checkbox" class="opt-mobile-active w-4 h-4 rounded border-[#DBD8CE] text-[#141619]"
                                               data-sync-target="opt-active-{{ $opt->id }}" @checked($opt->is_active)>
                                        <span>Aktif</span>
                                    </label>
                                </div>

                                <div>
                                    <span class="px-2.5 py-1 rounded-md bg-[#F5F4EF] border border-[#E3E1DA] font-mono text-[11px] font-semibold text-[#141619] inline-block">
                                        {{ $opt->code }}
                                    </span>
                                </div>

                                <div>
                                    <label class="md:hidden block text-[11px] font-semibold text-[#575B64] mb-1">Nama di Dropdown</label>
                                    <input type="text" name="options[{{ $opt->id }}][label]" value="{{ $opt->label }}" required
                                           class="w-full min-h-[38px] px-3 py-1.5 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619] focus:bg-white focus:outline-none focus:border-[#141619]">
                                </div>

                                <div>
                                    <label class="md:hidden block text-[11px] font-semibold text-[#575B64] mb-1">Kata Kunci Bot WA</label>
                                    <input type="text" name="options[{{ $opt->id }}][keywords]" value="{{ $opt->keywords }}" placeholder="koma, opsional"
                                           class="w-full min-h-[38px] px-3 py-1.5 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619] focus:bg-white focus:outline-none focus:border-[#141619]">
                                </div>

                                <div class="flex items-center justify-between md:justify-end gap-2.5">
                                    <label class="hidden md:inline-flex items-center cursor-pointer" title="Aktifkan {{ $opt->label }}">
                                        <input id="opt-active-{{ $opt->id }}" type="checkbox" name="options[{{ $opt->id }}][is_active]" value="1" @checked($opt->is_active)
                                               class="w-4 h-4 rounded border-[#DBD8CE] text-[#141619] focus:ring-[#141619] cursor-pointer">
                                    </label>
                                    <button type="submit" form="delete-option-{{ $opt->id }}"
                                            data-confirm="Hapus pilihan &quot;{{ $opt->label }}&quot; ({{ $opt->code }}) dari dropdown?"
                                            data-confirm-title="Hapus Pilihan Dropdown"
                                            data-confirm-ok="Ya, Hapus"
                                            data-confirm-danger="1"
                                            title="Hapus pilihan"
                                            aria-label="Hapus pilihan {{ $opt->label }}"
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
                    @empty
                        <div class="p-8 text-center text-xs text-[#717680]">Belum ada pilihan pada kategori ini. Tambahkan di form atas.</div>
                    @endforelse
                </div>

                @if ($groupItems->isNotEmpty())
                    <div class="px-4 py-3.5 border-t border-[#E3E1DA] bg-[#F8F7F3] flex items-center justify-between gap-3">
                        <span class="text-[11px] text-[#575B64]">Perubahan langsung memperbarui semua dropdown di Kalkulator Web, Order, dan Bot WA.</span>
                        <button type="submit" class="min-h-[40px] px-5 py-2 rounded-lg bg-[#141619] hover:bg-[#272A30] text-white font-semibold cursor-pointer transition shrink-0">
                            Simpan Perubahan
                        </button>
                    </div>
                @endif
            </form>
        </div>
    @endforeach

    @foreach ($optionsByGroup->flatten() as $opt)
        <form id="delete-option-{{ $opt->id }}" action="{{ route('admin.options.destroy', $opt) }}" method="POST" class="hidden">
            @csrf
            @method('DELETE')
        </form>
    @endforeach
@endsection

@push('scripts')
<script>
(() => {
    const tabBtns = document.querySelectorAll('.opt-tab-btn');
    const tabPanels = document.querySelectorAll('.opt-tab-panel');

    tabBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            const key = btn.dataset.optTab;
            tabBtns.forEach((b) => {
                const match = b.dataset.optTab === key;
                b.setAttribute('aria-selected', match ? 'true' : 'false');
                b.className = 'opt-tab-btn inline-flex items-center gap-2 px-3.5 py-2 rounded-lg font-semibold whitespace-nowrap shrink-0 cursor-pointer transition '
                    + (match ? 'bg-[#141619] text-white shadow-sm' : 'text-[#575B64] hover:text-[#141619] hover:bg-[#F8F7F3]');
            });
            tabPanels.forEach((panel) => {
                panel.classList.toggle('hidden', panel.dataset.optPanel !== key);
            });
            const url = new URL(window.location.href);
            url.searchParams.set('group', key);
            window.history.replaceState({}, '', url.toString());
        });
    });

    document.querySelectorAll('.opt-mobile-active').forEach((cb) => {
        cb.addEventListener('change', () => {
            const target = document.getElementById(cb.dataset.syncTarget);
            if (target) target.checked = cb.checked;
        });
    });
})();
</script>
@endpush
