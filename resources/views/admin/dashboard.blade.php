@extends('layouts.admin')

@section('title', 'Antrean Print')

@section('content')
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-[#141619]">Antrean Order Print</h1>
            <p class="text-xs sm:text-sm text-[#575B64] mt-0.5">Pesanan dan dokumen dari WhatsApp otomatis tersusun berdasarkan urutan masuk.</p>
        </div>

        <div class="flex items-center gap-2 self-start sm:self-auto flex-wrap">
            <div id="live-sync-badge" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white border border-[#E3E1DA] text-xs font-medium text-[#575B64]">
                <span class="relative flex h-2 w-2">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                </span>
                <span id="live-sync-text">Sinkronisasi aktif</span>
            </div>
            <a href="{{ route('admin.orders.create') }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#141619] hover:bg-[#272A30] text-white text-xs font-semibold transition">
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="12" y1="5" x2="12" y2="19"/>
                    <line x1="5" y1="12" x2="19" y2="12"/>
                </svg>
                <span>Buat Order</span>
            </a>
        </div>
    </div>

    <!-- KPI Strip -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5 sm:gap-3">
        <a href="{{ route('admin.dashboard', ['status' => 'PENDING_CONFIRMATION', 'q' => $search]) }}"
           class="bg-white border {{ $statusFilter === 'PENDING_CONFIRMATION' ? 'border-amber-500 ring-1 ring-amber-500/30' : 'border-[#E3E1DA] hover:border-[#C9C5B9]' }} rounded-xl p-3.5 transition block">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-semibold text-[#575B64]">Perlu Konfirmasi</span>
                <span class="w-2 h-2 rounded-full bg-amber-500 shrink-0"></span>
            </div>
            <div id="metric-pending" class="text-2xl font-bold font-mono tabular-nums text-[#141619] mt-1.5">{{ $metrics['pending'] }}</div>
        </a>

        <a href="{{ route('admin.dashboard', ['status' => 'QUEUED', 'q' => $search]) }}"
           class="bg-white border {{ $statusFilter === 'QUEUED' ? 'border-sky-500 ring-1 ring-sky-500/30' : 'border-[#E3E1DA] hover:border-[#C9C5B9]' }} rounded-xl p-3.5 transition block">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-semibold text-[#575B64]">Antre Print</span>
                <span class="w-2 h-2 rounded-full bg-sky-500 shrink-0"></span>
            </div>
            <div id="metric-queued" class="text-2xl font-bold font-mono tabular-nums text-[#141619] mt-1.5">{{ $metrics['queued'] }}</div>
        </a>

        <a href="{{ route('admin.dashboard', ['status' => 'PRINTING', 'q' => $search]) }}"
           class="bg-white border {{ $statusFilter === 'PRINTING' ? 'border-indigo-500 ring-1 ring-indigo-500/30' : 'border-[#E3E1DA] hover:border-[#C9C5B9]' }} rounded-xl p-3.5 transition block">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-semibold text-[#575B64]">Sedang Print</span>
                <span class="w-2 h-2 rounded-full bg-indigo-500 shrink-0"></span>
            </div>
            <div id="metric-printing" class="text-2xl font-bold font-mono tabular-nums text-[#141619] mt-1.5">{{ $metrics['printing'] }}</div>
        </a>

        <a href="{{ route('admin.dashboard', ['status' => 'READY', 'q' => $search]) }}"
           class="bg-white border {{ $statusFilter === 'READY' ? 'border-emerald-500 ring-1 ring-emerald-500/30' : 'border-[#E3E1DA] hover:border-[#C9C5B9]' }} rounded-xl p-3.5 transition block">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-semibold text-[#575B64]">Siap Diambil</span>
                <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
            </div>
            <div id="metric-ready" class="text-2xl font-bold font-mono tabular-nums text-[#141619] mt-1.5">{{ $metrics['ready'] }}</div>
        </a>

        <div class="bg-white border border-[#E3E1DA] rounded-xl p-3.5">
            <div class="text-[11px] font-semibold text-[#575B64]">Order Hari Ini</div>
            <div id="metric-today-orders" class="text-2xl font-bold font-mono tabular-nums text-[#141619] mt-1.5">{{ $metrics['today_orders'] }}</div>
        </div>

        <div class="bg-white border border-[#E3E1DA] rounded-xl p-3.5">
            <div class="text-[11px] font-semibold text-[#575B64]">Omzet Lunas</div>
            <div id="metric-today-revenue" class="text-lg sm:text-xl font-bold font-mono tabular-nums text-[#141619] mt-1.5 truncate">
                Rp {{ number_format($metrics['today_revenue'], 0, ',', '.') }}
            </div>
            @php $todayProfit = $metrics['today_profit'] ?? 0; @endphp
            <div id="metric-today-profit" class="text-[10px] font-mono font-semibold mt-0.5 truncate {{ $todayProfit >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                Laba: {{ $todayProfit >= 0 ? '+Rp ' . number_format($todayProfit, 0, ',', '.') : '-Rp ' . number_format(abs($todayProfit), 0, ',', '.') }}
            </div>
        </div>
    </div>

    @if (($metrics['pending'] ?? 0) > 0 || ($metrics['waiting_verification'] ?? 0) > 0)
        <div class="rounded-xl border border-amber-200 bg-amber-50/70 px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 text-xs text-amber-950">
            <div class="flex items-center gap-2.5">
                <span class="w-2 h-2 rounded-full bg-amber-500 shrink-0"></span>
                <span>
                    @if (($metrics['pending'] ?? 0) > 0)
                        <strong>{{ $metrics['pending'] }} pesanan</strong> menunggu konfirmasi antrean.
                    @endif
                    @if (($metrics['waiting_verification'] ?? 0) > 0)
                        <strong>{{ $metrics['waiting_verification'] }} bukti bayar</strong> perlu dicek admin.
                    @endif
                </span>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                @if (($metrics['pending'] ?? 0) > 0)
                    <a href="{{ route('admin.dashboard', ['status' => 'PENDING_CONFIRMATION']) }}" class="px-2.5 py-1 rounded-lg bg-white hover:bg-amber-100 border border-amber-300 font-semibold text-amber-950 transition">
                        Lihat Perlu Konfirmasi
                    </a>
                @endif
                @if (($metrics['waiting_verification'] ?? 0) > 0)
                    <a href="{{ route('admin.dashboard', ['status' => 'WAITING_VERIFICATION']) }}" class="px-2.5 py-1 rounded-lg bg-white hover:bg-amber-100 border border-amber-300 font-semibold text-amber-950 transition">
                        Cek Bukti Bayar
                    </a>
                @endif
            </div>
        </div>
    @endif

    <!-- Filter Rail & Search -->
    <div class="bg-white border border-[#E3E1DA] rounded-xl p-3 sm:p-3.5 flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pb-0.5 md:pb-0 text-xs">
            @php
                $tabs = [
                    'active' => 'Aktif',
                    'PENDING_CONFIRMATION' => 'Konfirmasi',
                    'QUEUED' => 'Antre',
                    'PRINTING' => 'Diprint',
                    'READY' => 'Siap Ambil',
                    'DELIVERY' => 'Antar Kampus',
                    'WAITING_VERIFICATION' => 'Cek Bayar',
                    'COMPLETED' => 'Selesai',
                    'all' => 'Semua',
                ];
            @endphp
            @foreach ($tabs as $key => $label)
                <a href="{{ route('admin.dashboard', ['status' => $key, 'q' => $search]) }}"
                   class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg font-semibold whitespace-nowrap transition shrink-0 {{ $statusFilter === $key ? 'bg-[#141619] text-white' : 'bg-[#F8F7F3] text-[#4B5058] border border-[#E3E1DA] hover:bg-[#EFEDE6]' }}">
                    <span>{{ $label }}</span>
                    @if ($key === 'WAITING_VERIFICATION' && ($metrics['waiting_verification'] ?? 0) > 0)
                        <span class="px-1.5 py-0.2 rounded-full text-[10px] font-mono font-bold {{ $statusFilter === $key ? 'bg-amber-400 text-[#141619]' : 'bg-amber-100 text-amber-800' }}">{{ $metrics['waiting_verification'] }}</span>
                    @elseif ($key === 'DELIVERY' && ($metrics['delivery_count'] ?? 0) > 0)
                        <span class="px-1.5 py-0.2 rounded-full text-[10px] font-mono font-bold {{ $statusFilter === $key ? 'bg-sky-400 text-[#141619]' : 'bg-sky-100 text-sky-800' }}">{{ $metrics['delivery_count'] }}</span>
                    @endif
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('admin.dashboard') }}" class="flex items-center gap-2 w-full md:w-auto">
            <input type="hidden" name="status" value="{{ $statusFilter }}">
            <div class="relative flex-1 md:w-64">
                <svg class="w-4 h-4 text-[#8B909B] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"/>
                    <path d="m21 21-4.3-4.3"/>
                </svg>
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari kode SSP, nama, WA..."
                       class="w-full min-h-[38px] pl-9 pr-8 py-1.5 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-xs text-[#141619] placeholder:text-[#8B909B] focus:bg-white focus:outline-none focus:border-[#141619] transition">
                @if ($search !== '')
                    <a href="{{ route('admin.dashboard', ['status' => $statusFilter]) }}"
                       aria-label="Hapus pencarian"
                       class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[#717680] hover:text-[#141619]">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </a>
                @endif
            </div>
            <button type="submit" class="min-h-[38px] px-3.5 py-1.5 rounded-lg bg-[#EFEDE6] hover:bg-[#E3E1DA] text-[#141619] text-xs font-semibold transition cursor-pointer shrink-0">
                Cari
            </button>
        </form>
    </div>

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
            'UNPAID' => 'text-stone-600 bg-stone-100 border-stone-200',
            'WAITING_VERIFICATION' => 'text-amber-800 bg-amber-50 border-amber-200',
            'PAID' => 'text-emerald-800 bg-emerald-50 border-emerald-200',
        ];
    @endphp

    <!-- Mobile Order Cards -->
    <div class="md:hidden space-y-3">
        @forelse ($orders as $order)
            <article class="bg-white border border-[#E3E1DA] rounded-xl p-4 space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <a href="{{ route('admin.orders.show', $order) }}" class="font-mono font-bold text-sm text-[#141619] hover:underline">
                            #{{ $order->order_code }}
                        </a>
                        <div class="text-[11px] text-[#717680] font-mono tabular-nums mt-0.5">{{ $order->created_at->format('d M Y, H:i') }}</div>
                    </div>
                    <span class="inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-semibold border {{ $statusStyles[$order->status->value] ?? 'bg-stone-100 text-stone-700 border-stone-200' }}">
                        {{ $order->status->label() }}
                    </span>
                </div>

                <div class="flex items-center justify-between gap-2 pt-1 border-t border-[#F0EFE9]">
                    <div class="min-w-0">
                        <div class="text-sm font-semibold text-[#141619] truncate">{{ $order->customer_name }}</div>
                        @if ($order->customer_phone === 'WALKIN')
                            <span class="text-[11px] font-mono text-[#717680]">Order Konter / Walk-in</span>
                        @else
                            <a href="https://wa.me/{{ $order->customer_phone }}" target="_blank" class="text-xs font-mono text-[#0F62FE] hover:underline">
                                +{{ $order->customer_phone }}
                            </a>
                        @endif
                    </div>
                    <div class="text-right shrink-0">
                        <div class="font-mono font-bold text-sm tabular-nums text-[#141619]">Rp {{ number_format($order->effectivePrice(), 0, ',', '.') }}</div>
                        <span class="inline-block mt-0.5 px-2 py-0.5 rounded text-[10px] font-semibold border {{ $paymentStyles[$order->payment_status->value] ?? '' }}">
                            {{ $order->payment_status->label() }}
                        </span>
                    </div>
                </div>

                <div class="flex flex-wrap gap-1.5 text-[11px] text-[#4B5058] bg-[#F8F7F3] border border-[#EAE8E1] rounded-lg px-3 py-2">
                    <span class="font-semibold text-[#141619]">{{ $order->colorLabel() }} {{ $order->paper_size }}</span>
                    <span>&bull;</span>
                    <span>{{ $order->copies }}x rangkap</span>
                    <span>&bull;</span>
                    <span>{{ $order->files_count }} file ({{ $order->total_pages }} hal)</span>
                    <span>&bull;</span>
                    <span>{{ $order->bindingLabel() }}</span>
                    @if ($order->pickup_method === 'DELIVERY')
                        <span class="w-full text-[#0F62FE] font-semibold mt-0.5">
                            Antar: {{ $order->campusShortLabel() }}{{ $order->delivery_address ? ' — ' . $order->delivery_address : '' }}
                        </span>
                    @endif
                </div>

                <div class="grid grid-cols-2 gap-2 pt-0.5">
                    <a href="{{ route('admin.orders.show', $order) }}"
                       class="min-h-[40px] inline-flex items-center justify-center px-3 py-2 rounded-lg bg-[#F8F7F3] hover:bg-[#EFEDE6] border border-[#DBD8CE] text-xs font-semibold text-[#141619] transition">
                        Buka File &amp; Detail
                    </a>

                    @if ($order->payment_status->value === 'WAITING_VERIFICATION')
                        <form action="{{ route('admin.orders.paid', $order) }}" method="POST">
                            @csrf
                            <button class="w-full min-h-[40px] px-3 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer transition">Verifikasi Lunas</button>
                        </form>
                    @elseif ($order->status->value === 'PENDING_CONFIRMATION')
                        <form action="{{ route('admin.orders.status', $order) }}" method="POST">
                            @csrf
                            <input type="hidden" name="status" value="QUEUED">
                            <button class="w-full min-h-[40px] px-3 py-2 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold cursor-pointer transition">Antrekan</button>
                        </form>
                    @elseif ($order->status->value === 'QUEUED')
                        <form action="{{ route('admin.orders.status', $order) }}" method="POST">
                            @csrf
                            <input type="hidden" name="status" value="PRINTING">
                            <button class="w-full min-h-[40px] px-3 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold cursor-pointer transition">Mulai Print</button>
                        </form>
                    @elseif ($order->status->value === 'PRINTING')
                        <form action="{{ route('admin.orders.status', $order) }}" method="POST">
                            @csrf
                            <input type="hidden" name="status" value="READY">
                            <button class="w-full min-h-[40px] px-3 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer transition">Siap Diambil</button>
                        </form>
                    @elseif ($order->status->value === 'READY')
                        <form action="{{ route('admin.orders.status', $order) }}" method="POST">
                            @csrf
                            <input type="hidden" name="status" value="COMPLETED">
                            <button class="w-full min-h-[40px] px-3 py-2 rounded-lg bg-[#141619] hover:bg-[#272A30] text-white text-xs font-bold cursor-pointer transition">Selesai</button>
                        </form>
                    @else
                        <a href="{{ route('admin.chats.index', ['phone' => $order->customer_phone]) }}"
                           class="min-h-[40px] inline-flex items-center justify-center px-3 py-2 rounded-lg bg-[#F8F7F3] hover:bg-[#EFEDE6] border border-[#DBD8CE] text-xs font-semibold text-[#4B5058] transition">
                            Chat WA
                        </a>
                    @endif
                </div>
            </article>
        @empty
            <div class="bg-white border border-[#E3E1DA] rounded-xl p-8 text-center space-y-1">
                <p class="text-sm font-semibold text-[#141619]">Belum ada order di kategori ini</p>
                <p class="text-xs text-[#717680]">Dokumen yang dikirim pelanggan ke WhatsApp akan muncul otomatis di sini.</p>
            </div>
        @endforelse
    </div>

    <!-- Desktop Orders Table -->
    <div class="hidden md:block bg-white border border-[#E3E1DA] rounded-xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="border-b border-[#E3E1DA] bg-[#F8F7F3] text-[#575B64] uppercase tracking-wider text-[10px] font-semibold">
                        <th class="py-3 px-4">Order</th>
                        <th class="py-3 px-4">Pelanggan</th>
                        <th class="py-3 px-4">Spesifikasi Cetak</th>
                        <th class="py-3 px-4">Total &amp; Bayar</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Aksi Cepat</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EFECE5]">
                    @forelse ($orders as $order)
                        <tr class="hover:bg-[#FAF9F5] transition">
                            <td class="py-3.5 px-4 align-top">
                                <a href="{{ route('admin.orders.show', $order) }}" class="font-mono font-bold text-[#141619] hover:text-[#0F62FE] hover:underline">
                                    #{{ $order->order_code }}
                                </a>
                                <div class="text-[11px] text-[#717680] font-mono tabular-nums mt-0.5">{{ $order->created_at->format('d M, H:i') }}</div>
                            </td>
                            <td class="py-3.5 px-4 align-top">
                                <div class="font-semibold text-[#141619]">{{ $order->customer_name }}</div>
                                @if ($order->customer_phone === 'WALKIN')
                                    <span class="text-[11px] font-mono text-[#717680]">Walk-in</span>
                                @else
                                    <a href="https://wa.me/{{ $order->customer_phone }}" target="_blank" class="text-[11px] font-mono text-[#0F62FE] hover:underline">
                                        +{{ $order->customer_phone }}
                                    </a>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 align-top">
                                <div class="font-semibold text-[#141619]">
                                    {{ $order->colorLabel() }} {{ $order->paper_size }} &bull; {{ $order->copies }}x
                                    @if ($order->pickup_method === 'DELIVERY')
                                        <span class="ml-1 px-1.5 py-0.5 rounded bg-sky-50 border border-sky-200 text-sky-800 text-[10px] font-semibold">Antar: {{ $order->campusShortLabel() }}</span>
                                    @endif
                                </div>
                                <div class="text-[11px] text-[#575B64] mt-0.5">{{ $order->files_count }} file ({{ $order->total_pages }} hal) &bull; {{ $order->bindingLabel() }}</div>
                                @if ($order->pickup_method === 'DELIVERY' && $order->delivery_address)
                                    <div class="text-[11px] text-[#0F62FE] mt-0.5 truncate max-w-[230px]">Titik: {{ $order->delivery_address }}</div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 align-top">
                                <div class="font-mono font-bold tabular-nums text-[#141619]">Rp {{ number_format($order->effectivePrice(), 0, ',', '.') }}</div>
                                <span class="inline-block mt-1 px-2 py-0.5 rounded text-[10px] font-semibold border {{ $paymentStyles[$order->payment_status->value] ?? '' }}">
                                    {{ $order->payment_status->label() }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 align-top">
                                <span class="inline-flex px-2.5 py-1 rounded-md text-[11px] font-semibold border {{ $statusStyles[$order->status->value] ?? 'bg-stone-100 text-stone-700 border-stone-200' }}">
                                    {{ $order->status->label() }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 align-top text-right">
                                <div class="inline-flex items-center gap-1.5 justify-end flex-wrap">
                                    @if ($order->payment_status->value === 'WAITING_VERIFICATION')
                                        <form action="{{ route('admin.orders.paid', $order) }}" method="POST" class="inline">
                                            @csrf
                                            <button class="px-2.5 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-emerald-800 font-semibold cursor-pointer transition">Lunas</button>
                                        </form>
                                    @endif
                                    <a href="{{ route('admin.orders.show', $order) }}"
                                       class="px-2.5 py-1.5 rounded-lg bg-[#F8F7F3] hover:bg-[#EFEDE6] border border-[#DBD8CE] text-[#141619] font-semibold transition">
                                        Buka File
                                    </a>
                                    @if ($order->status->value === 'PENDING_CONFIRMATION')
                                        <form action="{{ route('admin.orders.status', $order) }}" method="POST" class="inline">
                                            @csrf
                                            <input type="hidden" name="status" value="QUEUED">
                                            <button class="px-2.5 py-1.5 rounded-lg bg-sky-600 hover:bg-sky-700 text-white font-semibold cursor-pointer transition">Antrekan</button>
                                        </form>
                                    @elseif ($order->status->value === 'QUEUED')
                                        <form action="{{ route('admin.orders.status', $order) }}" method="POST" class="inline">
                                            @csrf
                                            <input type="hidden" name="status" value="PRINTING">
                                            <button class="px-2.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold cursor-pointer transition">Mulai Print</button>
                                        </form>
                                    @elseif ($order->status->value === 'PRINTING')
                                        <form action="{{ route('admin.orders.status', $order) }}" method="POST" class="inline">
                                            @csrf
                                            <input type="hidden" name="status" value="READY">
                                            <button class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold cursor-pointer transition">Siap Diambil</button>
                                        </form>
                                    @elseif ($order->status->value === 'READY')
                                        <form action="{{ route('admin.orders.status', $order) }}" method="POST" class="inline">
                                            @csrf
                                            <input type="hidden" name="status" value="COMPLETED">
                                            <button class="px-2.5 py-1.5 rounded-lg bg-[#141619] hover:bg-[#272A30] text-white font-semibold cursor-pointer transition">Selesai</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center">
                                <p class="text-sm font-semibold text-[#141619]">Belum ada order di kategori ini</p>
                                <p class="text-xs text-[#717680] mt-1">Order dari WhatsApp akan muncul otomatis di sini.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($orders->hasPages())
        <div class="bg-white border border-[#E3E1DA] rounded-xl px-4 py-3">
            {{ $orders->links() }}
        </div>
    @endif
@endsection

@push('scripts')
<script>
(() => {
    let lastSnapshot = @json($metrics);
    setInterval(async () => {
        if (document.visibilityState !== 'visible') return;
        try {
            const res = await fetch('{{ route('admin.summary', [], false) }}', { headers: { Accept: 'application/json' } });
            if (!res.ok) return;
            const data = await res.json();
            document.getElementById('metric-pending').textContent = data.pending;
            document.getElementById('metric-queued').textContent = data.queued;
            document.getElementById('metric-printing').textContent = data.printing;
            document.getElementById('metric-ready').textContent = data.ready;
            document.getElementById('metric-today-orders').textContent = data.today_orders;
            document.getElementById('metric-today-revenue').textContent = 'Rp ' + Number(data.today_revenue).toLocaleString('id-ID');
            const profitEl = document.getElementById('metric-today-profit');
            if (profitEl && typeof data.today_profit !== 'undefined') {
                const p = Number(data.today_profit);
                profitEl.textContent = 'Laba: ' + (p >= 0 ? '+Rp ' : '-Rp ') + Math.abs(p).toLocaleString('id-ID');
                profitEl.className = 'text-[10px] font-mono font-semibold mt-0.5 truncate ' + (p >= 0 ? 'text-emerald-700' : 'text-rose-700');
            }
            const handoffBadge = document.getElementById('nav-handoff-badge');
            if (handoffBadge && typeof data.handoff_count !== 'undefined') {
                handoffBadge.textContent = data.handoff_count;
                handoffBadge.classList.toggle('hidden', data.handoff_count <= 0);
            }
            if (data.pending > lastSnapshot.pending) {
                const badge = document.getElementById('live-sync-badge');
                const badgeText = document.getElementById('live-sync-text');
                badge.classList.remove('border-[#E3E1DA]', 'text-[#575B64]');
                badge.classList.add('border-amber-300', 'bg-amber-50', 'text-amber-900');
                badgeText.innerHTML = 'Order baru masuk — <a href="{{ route('admin.dashboard') }}" class="underline font-bold">Muat ulang</a>';
                if (typeof window.satsetToast === 'function') {
                    window.satsetToast('Order cetak baru masuk ke antrean. Muat ulang halaman untuk melihat detail.', 'info', 'Order Baru Masuk', 6000);
                }
            }
            lastSnapshot = data;
        } catch {}
    }, 10000);
})();
</script>
@endpush
