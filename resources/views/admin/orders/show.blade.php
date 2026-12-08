@extends('layouts.admin')

@section('title', 'Order #' . $order->order_code)

@section('content')
    @php
        $statusStyles = [
            'DRAFT' => 'bg-stone-100 text-stone-700 border-stone-200',
            'PENDING_CONFIRMATION' => 'bg-amber-50 text-amber-800 border-amber-200',
            'QUEUED' => 'bg-sky-50 text-sky-800 border-sky-200',
            'PRINTING' => 'bg-indigo-50 text-indigo-800 border-indigo-200',
            'READY' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
            'COMPLETED' => 'bg-teal-50 text-teal-800 border-teal-200',
            'CANCELLED' => 'bg-rose-50 text-rose-800 border-rose-200',
        ];
        $paymentStyles = [
            'UNPAID' => 'bg-stone-100 text-stone-700 border-stone-200',
            'WAITING_VERIFICATION' => 'bg-amber-50 text-amber-800 border-amber-200',
            'PAID' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
        ];
    @endphp

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
        <div class="space-y-1.5">
            <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#575B64] hover:text-[#141619] transition">
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m15 18-6-6 6-6"/>
                </svg>
                <span>Kembali ke Antrean</span>
            </a>

            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-xl sm:text-2xl font-bold font-mono tracking-tight text-[#141619]">#{{ $order->order_code }}</h1>
                <button type="button" onclick="copyText('#{{ $order->order_code }}', this)"
                        class="px-2 py-0.5 rounded-md bg-white border border-[#DBD8CE] hover:bg-[#F8F7F3] text-[11px] font-semibold text-[#4B5058] cursor-pointer transition">
                    Salin Kode
                </button>
                <button type="button" onclick="copyText('{{ url('/?code=' . $order->order_code) }}', this)"
                        class="px-2 py-0.5 rounded-md bg-white border border-[#DBD8CE] hover:bg-[#F8F7F3] text-[11px] font-semibold text-[#4B5058] cursor-pointer transition">
                    Salin Link Lacak
                </button>
                <span class="inline-flex px-2.5 py-0.5 rounded-md text-xs font-semibold border {{ $statusStyles[$order->status->value] ?? '' }}">
                    {{ $order->status->label() }}
                </span>
                <span class="inline-flex px-2.5 py-0.5 rounded-md text-xs font-semibold border {{ $paymentStyles[$order->payment_status->value] ?? '' }}">
                    {{ $order->payment_status->label() }}
                </span>
            </div>

            <div class="flex flex-wrap items-center gap-2 text-xs text-[#4B5058] pt-0.5">
                <span class="px-2 py-0.5 rounded bg-white border border-[#E3E1DA] font-semibold text-[#141619]">{{ $order->colorLabel() }} {{ $order->paper_size }}</span>
                <span class="px-2 py-0.5 rounded bg-white border border-[#E3E1DA] font-mono">{{ $order->total_pages }} hal &times; {{ $order->copies }}x</span>
                <span class="px-2 py-0.5 rounded bg-white border border-[#E3E1DA]">{{ $order->bindingLabel() }}</span>
                @if ($order->pickup_method === 'DELIVERY')
                    <span class="px-2 py-0.5 rounded bg-sky-50 border border-sky-200 text-sky-800 font-semibold">Antar: {{ $order->campusShortLabel() }}</span>
                @endif
                <span class="px-2 py-0.5 rounded bg-white border border-[#E3E1DA] font-mono font-bold text-[#141619]">Rp {{ number_format($order->effectivePrice(), 0, ',', '.') }}</span>
            </div>

            <p class="text-xs sm:text-sm text-[#575B64]">
                <span class="font-semibold text-[#141619]">{{ $order->customer_name }}</span>
                &bull;
                @if ($order->customer_phone === 'WALKIN')
                    <span class="font-mono">Order Konter / Walk-in</span>
                @else
                    <a href="https://wa.me/{{ $order->customer_phone }}" target="_blank" class="font-mono text-[#0F62FE] hover:underline">+{{ $order->customer_phone }}</a>
                @endif
                &bull;
                <span class="font-mono tabular-nums">{{ $order->created_at->format('d M Y, H:i') }}</span>
            </p>
        </div>

        <div class="grid grid-cols-2 sm:flex sm:flex-wrap gap-2">
            @if ($order->payment_status->value !== 'PAID')
                <form action="{{ route('admin.orders.paid', $order) }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full min-h-[40px] px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer transition">
                        Tandai Lunas
                    </button>
                </form>
            @endif
            <a href="{{ route('admin.orders.receipt', $order) }}" target="_blank"
               class="min-h-[40px] inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-lg bg-white hover:bg-[#F8F7F3] border border-[#DBD8CE] text-xs font-semibold text-[#141619] transition">
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M6 9V3h12v6"/>
                    <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                    <rect x="6" y="14" width="12" height="7" rx="1"/>
                </svg>
                <span>Cetak Nota</span>
            </a>
            @if ($order->customer_phone !== 'WALKIN')
                <a href="{{ route('admin.chats.index', ['phone' => $order->customer_phone]) }}"
                   class="min-h-[40px] inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-lg bg-white hover:bg-[#F8F7F3] border border-[#DBD8CE] text-xs font-semibold text-[#141619] transition">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                    </svg>
                    <span>Chat WA</span>
                </a>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <!-- Left Column: Workflow, Files, Payment Proof -->
        <div class="lg:col-span-2 space-y-5">
            <!-- Status Workflow -->
            <section class="bg-white border border-[#E3E1DA] rounded-xl p-4 sm:p-5 space-y-3.5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <h2 class="text-xs font-bold uppercase text-[#575B64] tracking-wider">Tahap Pengerjaan</h2>
                    <label class="inline-flex items-center gap-2 text-xs font-medium text-[#4B5058] cursor-pointer select-none">
                        <input id="toggle-notify-wa" type="checkbox" checked class="w-4 h-4 rounded border-[#DBD8CE] text-[#141619] focus:ring-[#141619]">
                        <span>Kirim notif WA otomatis saat ubah tahap</span>
                    </label>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                    @foreach ([
                        ['QUEUED', '1. Antre Print', 'bg-sky-600 text-white border-sky-600'],
                        ['PRINTING', '2. Sedang Print', 'bg-indigo-600 text-white border-indigo-600'],
                        ['READY', '3. Siap Diambil', 'bg-emerald-600 text-white border-emerald-600'],
                        ['COMPLETED', '4. Selesai', 'bg-[#141619] text-white border-[#141619]'],
                    ] as [$st, $lbl, $activeCls])
                        @php $isCurrent = $order->status->value === $st; @endphp
                        <form action="{{ route('admin.orders.status', $order) }}" method="POST" class="status-step-form">
                            @csrf
                            <input type="hidden" name="status" value="{{ $st }}">
                            <input type="hidden" name="notify_wa" value="1" class="notify-wa-hidden">
                            <button type="submit"
                                    class="w-full min-h-[42px] px-3 py-2 rounded-lg text-xs font-bold border cursor-pointer transition {{ $isCurrent ? $activeCls . ' shadow-sm' : 'bg-[#F8F7F3] border-[#DBD8CE] text-[#141619] hover:bg-[#EFEDE6]' }}">
                                {{ $lbl }}
                            </button>
                        </form>
                    @endforeach
                </div>

                @if ($order->status->value !== 'CANCELLED' && $order->status->value !== 'COMPLETED')
                    <div class="pt-2 border-t border-[#F0EFE9] flex justify-end">
                        <form action="{{ route('admin.orders.status', $order) }}" method="POST" class="status-step-form"
                              data-confirm="Batalkan order #{{ $order->order_code }} ini?"
                              data-confirm-title="Batalkan Order"
                              data-confirm-ok="Ya, Batalkan"
                              data-confirm-danger="1">
                            @csrf
                            <input type="hidden" name="status" value="CANCELLED">
                            <input type="hidden" name="notify_wa" value="1" class="notify-wa-hidden">
                            <button type="submit" class="text-xs font-semibold text-rose-700 hover:text-rose-800 hover:underline cursor-pointer">
                                Batalkan Order
                            </button>
                        </form>
                    </div>
                @endif
            </section>

            <!-- Files List -->
            <section class="bg-white border border-[#E3E1DA] rounded-xl p-4 sm:p-5 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-xs font-bold uppercase text-[#575B64] tracking-wider">File Dokumen ({{ $order->files->count() }})</h2>
                        <p class="text-[11px] text-[#717680]">File otomatis dihapus dari server 1 hari setelah order Selesai/Dibatalkan.</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-mono font-semibold text-[#141619] tabular-nums">{{ $order->total_pages }} halaman total</span>
                        <button type="button" onclick="document.getElementById('add-files-form').classList.toggle('hidden')"
                                class="px-2.5 py-1 rounded-md bg-[#F8F7F3] hover:bg-[#EFEDE6] border border-[#DBD8CE] text-[11px] font-semibold text-[#141619] cursor-pointer">
                            + Tambah File
                        </button>
                    </div>
                </div>

                <form id="add-files-form" action="{{ route('admin.orders.files.add', $order) }}" method="POST" enctype="multipart/form-data"
                      class="hidden p-3 rounded-lg bg-[#F8F7F3] border border-[#E3E1DA] flex flex-col sm:flex-row sm:items-center gap-2.5 text-xs">
                    @csrf
                    <input type="file" name="files[]" multiple required accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.webp,.txt"
                           class="flex-1 text-xs text-[#4B5058] file:mr-2.5 file:py-1 file:px-2.5 file:rounded file:border-0 file:text-xs file:font-semibold file:bg-[#141619] file:text-white cursor-pointer">
                    <button type="submit" class="min-h-[36px] px-3.5 py-1.5 rounded-lg bg-[#141619] text-white font-semibold cursor-pointer shrink-0">
                        Upload &amp; Hitung Ulang
                    </button>
                </form>

                <div class="divide-y divide-[#EFECE5]">
                    @forelse ($order->files as $file)
                        <div class="py-3.5 first:pt-1 last:pb-1 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex items-start gap-3 min-w-0">
                                <span class="px-2 py-1.5 rounded-lg bg-[#F5F4EF] border border-[#E3E1DA] font-mono text-[10px] font-bold uppercase text-[#4B5058] shrink-0">
                                    {{ $file->extension ?: 'FILE' }}
                                </span>
                                <div class="min-w-0">
                                    <div class="text-sm font-semibold text-[#141619] break-words">{{ $file->original_name }}</div>
                                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-[#575B64] mt-0.5 font-mono tabular-nums">
                                        <span>{{ $file->page_count }} hal</span>
                                        <span>&bull;</span>
                                        <span>{{ number_format($file->file_size / 1024, 1) }} KB</span>
                                        @if ($file->is_page_count_estimated)
                                            <span class="font-sans px-2 py-0.5 rounded bg-amber-50 border border-amber-200 text-amber-800 text-[10px] font-semibold">
                                                Estimasi — Cek Manual
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            @php $fileExists = \Illuminate\Support\Facades\Storage::disk('local')->exists($file->stored_path); @endphp
                            <div class="flex flex-wrap items-center gap-2 shrink-0 text-xs">
                                @if ($fileExists)
                                    <a href="{{ route('admin.files.preview', $file) }}" target="_blank"
                                       class="flex-1 sm:flex-none min-h-[38px] inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#F8F7F3] hover:bg-[#EFEDE6] border border-[#DBD8CE] text-[#141619] font-semibold transition">
                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/>
                                            <circle cx="12" cy="12" r="3"/>
                                        </svg>
                                        <span>Preview</span>
                                    </a>
                                    <a href="{{ route('admin.files.download', $file) }}"
                                       class="flex-1 sm:flex-none min-h-[38px] inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#141619] hover:bg-[#272A30] text-white font-semibold transition">
                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                            <polyline points="7 10 12 15 17 10"/>
                                            <line x1="12" y1="15" x2="12" y2="3"/>
                                        </svg>
                                        <span>Download</span>
                                    </a>
                                @else
                                    <span class="px-2.5 py-1 rounded-md bg-stone-100 border border-stone-200 text-[11px] font-medium text-[#717680]">
                                        File dibersihkan otomatis
                                    </span>
                                @endif
                                <form action="{{ route('admin.orders.files.destroy', [$order, $file]) }}" method="POST"
                                      data-confirm="Hapus file &quot;{{ $file->original_name }}&quot; dari order ini?"
                                      data-confirm-title="Hapus Dokumen"
                                      data-confirm-ok="Ya, Hapus"
                                      data-confirm-danger="1">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" aria-label="Hapus file {{ $file->original_name }}"
                                            class="min-h-[38px] px-2.5 py-1.5 rounded-lg bg-white hover:bg-rose-50 border border-[#DBD8CE] hover:border-rose-200 text-[#717680] hover:text-rose-700 cursor-pointer transition">
                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <polyline points="3 6 5 6 21 6"/>
                                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                        </svg>
                                    </button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="py-6 text-xs text-[#717680] text-center">Tidak ada file lampiran pada order ini.</p>
                    @endforelse
                </div>
            </section>

            @if ($order->payment_proof_path)
                <section class="bg-white border border-[#E3E1DA] rounded-xl p-4 sm:p-5 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-xs font-bold uppercase text-[#575B64] tracking-wider">Bukti Pembayaran Pelanggan</h2>
                        <span class="text-[11px] text-[#717680]">Ketuk gambar untuk memperbesar</span>
                    </div>
                    <button type="button" onclick="openProofModal('{{ asset('storage/' . $order->payment_proof_path) }}')"
                            class="block rounded-xl overflow-hidden border border-[#E3E1DA] hover:border-[#141619] transition cursor-zoom-in">
                        <img src="{{ asset('storage/' . $order->payment_proof_path) }}" alt="Bukti Transfer" class="max-h-72 w-auto object-contain bg-[#F8F7F3]">
                    </button>
                </section>
            @endif

            @if ($order->chatLogs->isNotEmpty())
                <section class="bg-white border border-[#E3E1DA] rounded-xl p-4 sm:p-5 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-xs font-bold uppercase text-[#575B64] tracking-wider">Riwayat Chat Terkait Order</h2>
                        @if ($order->customer_phone !== 'WALKIN')
                            <a href="{{ route('admin.chats.index', ['phone' => $order->customer_phone]) }}" class="text-[11px] font-semibold text-[#0F62FE] hover:underline">
                                Buka Monitor Chat
                            </a>
                        @endif
                    </div>
                    <div class="space-y-2 max-h-60 overflow-y-auto pr-1">
                        @foreach ($order->chatLogs->reverse() as $log)
                            <div class="p-2.5 rounded-lg border text-xs {{ $log->direction === 'IN' ? 'bg-[#F8F7F3] border-[#E3E1DA]' : 'bg-white border-[#EAE8E1]' }}">
                                <div class="flex items-center justify-between text-[10px] font-semibold text-[#717680] mb-0.5">
                                    <span>{{ $log->direction === 'IN' ? ($log->sender_name ?: 'Pelanggan') : ($log->direction === 'ADMIN' ? 'Admin' : 'Bot') }}</span>
                                    <span class="font-mono tabular-nums">{{ $log->created_at?->format('d M H:i') }}</span>
                                </div>
                                <div class="text-[#141619] whitespace-pre-line break-words">{{ $log->message }}</div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>

        <!-- Right Column: Specs & Price Form -->
        <div class="space-y-4">
            <form action="{{ route('admin.orders.details', $order) }}" method="POST" class="bg-white border border-[#E3E1DA] rounded-xl p-4 sm:p-5 space-y-4 text-xs">
                @csrf
                <div class="flex items-center justify-between border-b border-[#F0EFE9] pb-3">
                    <h2 class="text-xs font-bold uppercase text-[#575B64] tracking-wider">Spesifikasi &amp; Harga</h2>
                    <span class="font-mono font-bold text-sm tabular-nums text-[#141619]">
                        Rp {{ number_format($order->effectivePrice(), 0, ',', '.') }}
                    </span>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="paper_size" class="block text-[#141619] font-semibold mb-1.5">Ukuran Kertas</label>
                        @php $pOpts = ($paperOptions ?? collect()); @endphp
                        <select id="paper_size" name="paper_size" class="w-full min-h-[40px] px-2.5 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619] focus:bg-white focus:outline-none focus:border-[#141619]">
                            @foreach ($pOpts as $opt)
                                <option value="{{ $opt->code }}" @selected($order->paper_size === $opt->code)>{{ $opt->label }}</option>
                            @endforeach
                            @if ($order->paper_size && ! $pOpts->contains('code', $order->paper_size))
                                <option value="{{ $order->paper_size }}" selected>{{ $order->paper_size }}</option>
                            @endif
                        </select>
                    </div>
                    <div>
                        <label for="color_mode" class="block text-[#141619] font-semibold mb-1.5">Warna</label>
                        @php $cOpts = ($colorOptions ?? collect()); @endphp
                        <select id="color_mode" name="color_mode" class="w-full min-h-[40px] px-2.5 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619] focus:bg-white focus:outline-none focus:border-[#141619]">
                            @foreach ($cOpts as $opt)
                                <option value="{{ $opt->code }}" @selected($order->color_mode === $opt->code)>{{ $opt->label }}</option>
                            @endforeach
                            @if ($order->color_mode && ! $cOpts->contains('code', $order->color_mode))
                                <option value="{{ $order->color_mode }}" selected>{{ $order->colorLabel() }}</option>
                            @endif
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="total_pages" class="block text-[#141619] font-semibold mb-1.5">Total Halaman</label>
                        <input id="total_pages" type="number" name="total_pages" min="1" value="{{ $order->total_pages }}" inputmode="numeric"
                               class="w-full min-h-[40px] px-2.5 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619] font-mono tabular-nums focus:bg-white focus:outline-none focus:border-[#141619]">
                    </div>
                    <div>
                        <label for="copies" class="block text-[#141619] font-semibold mb-1.5">Rangkap (Copy)</label>
                        <input id="copies" type="number" name="copies" min="1" value="{{ $order->copies }}" inputmode="numeric"
                               class="w-full min-h-[40px] px-2.5 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619] font-mono tabular-nums focus:bg-white focus:outline-none focus:border-[#141619]">
                    </div>
                </div>

                <div>
                    <label for="binding_type" class="block text-[#141619] font-semibold mb-1.5">Finishing / Jilid</label>
                    @php $bOpts = ($bindingOptions ?? collect()); @endphp
                    <select id="binding_type" name="binding_type" class="w-full min-h-[40px] px-2.5 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619] focus:bg-white focus:outline-none focus:border-[#141619]">
                        @foreach ($bOpts as $opt)
                            <option value="{{ $opt->code }}" @selected($order->binding_type === $opt->code)>{{ $opt->label }}</option>
                        @endforeach
                        @if ($order->binding_type && ! $bOpts->contains('code', $order->binding_type))
                            <option value="{{ $order->binding_type }}" selected>{{ $order->bindingLabel() }}</option>
                        @endif
                    </select>
                </div>

                <div>
                    <label for="pickup_method" class="block text-[#141619] font-semibold mb-1.5">Pengambilan</label>
                    <select id="pickup_method" name="pickup_method" onchange="document.getElementById('detail-delivery-wrap').classList.toggle('hidden', this.value !== 'DELIVERY')"
                            class="w-full min-h-[40px] px-2.5 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619] focus:bg-white focus:outline-none focus:border-[#141619]">
                        <option value="PICKUP" @selected(($order->pickup_method ?? 'PICKUP') === 'PICKUP')>Ambil di Toko</option>
                        <option value="DELIVERY" @selected($order->pickup_method === 'DELIVERY')>Antar ke Kampus / Alamat</option>
                    </select>
                </div>

                <div id="detail-delivery-wrap" class="space-y-3 {{ $order->pickup_method === 'DELIVERY' ? '' : 'hidden' }}">
                    <div>
                        <label for="delivery_campus" class="block text-[#141619] font-semibold mb-1.5">Tujuan Kampus / Area</label>
                        <select id="delivery_campus" name="delivery_campus" class="w-full min-h-[40px] px-2.5 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619]">
                            @foreach (\App\Models\PrintOrder::campusOptions() as $cKey => $cLabel)
                                <option value="{{ $cKey }}" @selected($order->delivery_campus === $cKey)>{{ $cLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="delivery_address" class="block text-[#141619] font-semibold mb-1.5">Titik Temu / Gedung / Alamat</label>
                        <input id="delivery_address" type="text" name="delivery_address" value="{{ $order->delivery_address }}" placeholder="Misal: Gedung A / Pos Satpam..."
                               class="w-full min-h-[40px] px-2.5 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619] focus:bg-white focus:outline-none focus:border-[#141619]">
                    </div>
                    <div>
                        <label for="delivery_fee" class="block text-[#141619] font-semibold mb-1.5">Ongkir (Rp, kosongkan = ikut tarif kampus)</label>
                        <input id="delivery_fee" type="number" name="delivery_fee" min="0" value="{{ $order->delivery_fee }}" inputmode="numeric"
                               class="w-full min-h-[40px] px-2.5 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] font-mono tabular-nums text-[#141619]">
                    </div>
                </div>

                @php $orderProfit = $order->profit(); @endphp
                <div class="p-3 rounded-xl border {{ $orderProfit >= 0 ? 'bg-emerald-50/50 border-emerald-200' : 'bg-rose-50/50 border-rose-200' }} grid grid-cols-2 gap-2 text-[11px]">
                    <div>
                        <span class="text-[#575B64] block">Total HPP (Modal)</span>
                        <span class="font-mono font-bold text-[#141619]">Rp {{ number_format($order->effectiveCost(), 0, ',', '.') }}</span>
                    </div>
                    <div class="text-right">
                        <span class="text-[#575B64] block">{{ $orderProfit >= 0 ? 'Perkiraan Laba' : 'Perkiraan Rugi' }}</span>
                        <span class="font-mono font-bold {{ $orderProfit >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                            {{ $orderProfit >= 0 ? '+Rp ' . number_format($orderProfit, 0, ',', '.') : '-Rp ' . number_format(abs($orderProfit), 0, ',', '.') }}
                            @if ($order->effectivePrice() > 0)
                                ({{ $order->profitMarginPercent() }}%)
                            @endif
                        </span>
                    </div>
                </div>

                <div>
                    <label for="final_price" class="block text-[#141619] font-semibold mb-1">Harga Final (Opsional)</label>
                    <p class="text-[11px] text-[#717680] mb-1.5">Kosongkan untuk memakai estimasi otomatis: <span class="font-mono font-semibold text-[#141619]">Rp {{ number_format($order->estimated_price, 0, ',', '.') }}</span></p>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 font-mono text-[#717680]">Rp</span>
                        <input id="final_price" type="number" name="final_price" min="0" value="{{ $order->final_price }}" inputmode="numeric"
                               class="w-full min-h-[40px] pl-9 pr-3 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619] font-mono tabular-nums focus:bg-white focus:outline-none focus:border-[#141619]">
                    </div>
                </div>

                <div>
                    <label for="final_cost" class="block text-[#141619] font-semibold mb-1">HPP / Modal Final (Opsional)</label>
                    <p class="text-[11px] text-[#717680] mb-1.5">Kosongkan untuk memakai HPP tarif otomatis: <span class="font-mono font-semibold text-[#141619]">Rp {{ number_format($order->cost_total, 0, ',', '.') }}</span></p>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 font-mono text-[#717680]">Rp</span>
                        <input id="final_cost" type="number" name="final_cost" min="0" value="{{ $order->final_cost }}" inputmode="numeric"
                               class="w-full min-h-[40px] pl-9 pr-3 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619] font-mono tabular-nums focus:bg-white focus:outline-none focus:border-[#141619]">
                    </div>
                </div>

                <div>
                    <label for="admin_note" class="block text-[#141619] font-semibold mb-1.5">Catatan Operator</label>
                    <textarea id="admin_note" name="admin_note" rows="2" placeholder="Misal: warna hanya halaman 3-5, kertas 80gsm..."
                              class="w-full px-3 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619] placeholder:text-[#8B909B] focus:bg-white focus:outline-none focus:border-[#141619]">{{ $order->admin_note }}</textarea>
                </div>

                @if ($order->notes)
                    <div class="p-3 rounded-lg bg-[#F8F7F3] border border-[#E3E1DA] text-[11px] text-[#4B5058] whitespace-pre-line">
                        <strong class="block text-[#141619] mb-1">Instruksi Pelanggan:</strong>{{ $order->notes }}
                    </div>
                @endif

                <button type="submit" class="w-full min-h-[42px] py-2.5 px-4 rounded-lg bg-[#141619] hover:bg-[#272A30] text-white font-semibold cursor-pointer transition">
                    Simpan Perubahan
                </button>
            </form>

            <form action="{{ route('admin.orders.destroy', $order) }}" method="POST"
                  data-confirm="Hapus order #{{ $order->order_code }} beserta semua file dokumennya secara permanen?"
                  data-confirm-title="Hapus Order Permanen"
                  data-confirm-ok="Hapus Permanen"
                  data-confirm-danger="1">
                @csrf
                @method('DELETE')
                <button type="submit" class="w-full min-h-[40px] py-2 px-4 rounded-lg bg-white hover:bg-rose-50 text-rose-700 border border-[#E3E1DA] hover:border-rose-200 text-xs font-semibold cursor-pointer transition">
                    Hapus Order Permanen
                </button>
            </form>
        </div>
    </div>

    <!-- Image Lightbox Modal -->
    <div id="proof-modal" class="fixed inset-0 z-50 hidden bg-black/80 backdrop-blur-sm p-4 flex items-center justify-center" onclick="closeProofModal()">
        <div class="relative max-w-2xl w-full" onclick="event.stopPropagation()">
            <button type="button" onclick="closeProofModal()" aria-label="Tutup pratinjau"
                    class="absolute -top-10 right-0 px-3 py-1 rounded-lg bg-white/90 text-[#141619] text-xs font-bold cursor-pointer">
                Tutup
            </button>
            <img id="proof-modal-img" src="" alt="Bukti Pembayaran" class="w-full max-h-[82vh] object-contain rounded-xl bg-white">
        </div>
    </div>
@endsection

@push('scripts')
<script>
function openProofModal(src) {
    const modal = document.getElementById('proof-modal');
    const img = document.getElementById('proof-modal-img');
    img.src = src;
    modal.classList.remove('hidden');
}
function closeProofModal() {
    document.getElementById('proof-modal').classList.add('hidden');
}
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeProofModal();
});

const notifyToggle = document.getElementById('toggle-notify-wa');
notifyToggle?.addEventListener('change', () => {
    const val = notifyToggle.checked ? '1' : '0';
    document.querySelectorAll('.notify-wa-hidden').forEach((el) => {
        el.value = val;
    });
});

async function copyText(text, btn) {
    try {
        await navigator.clipboard.writeText(text);
        const orig = btn.textContent;
        btn.textContent = 'Tersalin';
        if (typeof window.satsetToast === 'function') {
            window.satsetToast('Berhasil disalin ke clipboard.', 'success', 'Tersalin', 2600);
        }
        setTimeout(() => { btn.textContent = orig; }, 1500);
    } catch {}
}
</script>
@endpush
