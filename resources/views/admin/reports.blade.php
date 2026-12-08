@extends('layouts.admin')

@section('title', 'Laporan & Omzet')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-[#141619]">Laporan Penjualan &amp; Laba Rugi</h1>
            <p class="text-xs sm:text-sm text-[#575B64] mt-0.5">Ringkasan omzet lunas, total modal (HPP), laba/rugi bersih, piutang, dan volume cetak.</p>
        </div>

        <a href="{{ route('admin.reports.export', ['period' => $period, 'from' => $fromDate, 'to' => $toDate]) }}"
           class="min-h-[40px] inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg bg-[#141619] hover:bg-[#272A30] text-white text-xs font-semibold transition self-start sm:self-auto">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                <polyline points="7 10 12 15 17 10"/>
                <line x1="12" y1="15" x2="12" y2="3"/>
            </svg>
            <span>Export CSV</span>
        </a>
    </div>

    <!-- Period Filter -->
    <div class="bg-white border border-[#E3E1DA] rounded-xl p-3.5 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar text-xs">
            @foreach ([
                'today' => 'Hari Ini',
                '7d' => '7 Hari',
                '30d' => '30 Hari',
                'month' => 'Bulan Ini',
            ] as $pKey => $pLabel)
                <a href="{{ route('admin.reports.index', ['period' => $pKey]) }}"
                   class="px-3 py-2 rounded-lg font-semibold whitespace-nowrap shrink-0 transition {{ $period === $pKey ? 'bg-[#141619] text-white' : 'bg-[#F8F7F3] text-[#4B5058] border border-[#E3E1DA] hover:bg-[#EFEDE6]' }}">
                    {{ $pLabel }}
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('admin.reports.index') }}" class="flex flex-wrap sm:flex-nowrap items-center gap-2 text-xs">
            <input type="hidden" name="period" value="custom">
            <input type="date" name="from" value="{{ $fromDate }}" class="min-h-[38px] px-2.5 py-1.5 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] font-mono text-[#141619]">
            <span class="text-[#717680]">s/d</span>
            <input type="date" name="to" value="{{ $toDate }}" class="min-h-[38px] px-2.5 py-1.5 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] font-mono text-[#141619]">
            <button type="submit" class="min-h-[38px] px-3.5 py-1.5 rounded-lg bg-[#EFEDE6] hover:bg-[#E3E1DA] font-semibold text-[#141619] cursor-pointer">
                Terapkan
            </button>
        </form>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
        <div class="bg-white border border-[#E3E1DA] rounded-xl p-4">
            <div class="text-[11px] font-semibold text-[#575B64]">Omzet Lunas</div>
            <div class="text-lg sm:text-xl font-bold font-mono tabular-nums text-[#141619] mt-1">Rp {{ number_format($paidRevenue, 0, ',', '.') }}</div>
        </div>
        <div class="bg-white border border-[#E3E1DA] rounded-xl p-4">
            <div class="text-[11px] font-semibold text-[#575B64]">Total HPP (Modal)</div>
            <div class="text-lg sm:text-xl font-bold font-mono tabular-nums text-[#4B5058] mt-1">Rp {{ number_format($paidCost, 0, ',', '.') }}</div>
        </div>
        <div class="bg-white border {{ $paidProfit >= 0 ? 'border-emerald-200 bg-emerald-50/30' : 'border-rose-200 bg-rose-50/30' }} rounded-xl p-4 col-span-2 lg:col-span-1">
            <div class="flex items-center justify-between gap-1">
                <span class="text-[11px] font-semibold text-[#575B64]">{{ $paidProfit >= 0 ? 'Laba Bersih' : 'Rugi Bersih' }}</span>
                @if ($paidRevenue > 0)
                    <span class="text-[10px] font-mono font-bold px-1.5 py-0.5 rounded {{ $paidProfit >= 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                        {{ $paidMarginPercent }}%
                    </span>
                @endif
            </div>
            <div class="text-lg sm:text-xl font-bold font-mono tabular-nums mt-1 {{ $paidProfit >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                {{ $paidProfit >= 0 ? '+Rp ' . number_format($paidProfit, 0, ',', '.') : '-Rp ' . number_format(abs($paidProfit), 0, ',', '.') }}
            </div>
        </div>
        <div class="bg-white border border-[#E3E1DA] rounded-xl p-4">
            <div class="text-[11px] font-semibold text-[#575B64]">Belum Lunas / Piutang</div>
            <div class="text-lg sm:text-xl font-bold font-mono tabular-nums text-amber-700 mt-1">Rp {{ number_format($unpaidRevenue, 0, ',', '.') }}</div>
        </div>
        <div class="bg-white border border-[#E3E1DA] rounded-xl p-4">
            <div class="text-[11px] font-semibold text-[#575B64]">Order &amp; Halaman</div>
            <div class="text-lg sm:text-xl font-bold font-mono tabular-nums text-[#141619] mt-1">{{ $totalOrders }} <span class="text-xs font-sans font-normal text-[#717680]">/ {{ number_format($totalPages, 0, ',', '.') }} hal</span></div>
            <div class="text-[11px] text-[#717680] mt-0.5">BW: {{ $bwCount }} &bull; Warna: {{ $colorCount }}</div>
        </div>
    </div>

    <!-- Breakdown by Paper Size -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        @foreach (['A4', 'F4', 'A3'] as $paper)
            @php $stat = $paperBreakdown->get($paper, ['count' => 0, 'pages' => 0, 'revenue' => 0, 'cost' => 0, 'profit' => 0]); @endphp
            <div class="bg-white border border-[#E3E1DA] rounded-xl p-4 flex items-center justify-between gap-2">
                <div>
                    <div class="font-mono font-bold text-sm text-[#141619]">Kertas {{ $paper }}</div>
                    <div class="text-xs text-[#575B64] mt-0.5">{{ $stat['count'] }} order &bull; {{ $stat['pages'] }} hal</div>
                </div>
                <div class="text-right font-mono tabular-nums">
                    <div class="font-bold text-xs text-[#141619]">Rp {{ number_format($stat['revenue'], 0, ',', '.') }}</div>
                    <div class="text-[10px] font-semibold {{ ($stat['profit'] ?? 0) >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                        Laba: {{ ($stat['profit'] ?? 0) >= 0 ? '+Rp ' . number_format($stat['profit'] ?? 0, 0, ',', '.') : '-Rp ' . number_format(abs($stat['profit'] ?? 0), 0, ',', '.') }}
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Recent Orders in Period -->
    <div class="bg-white border border-[#E3E1DA] rounded-xl overflow-hidden">
        <div class="px-4 py-3 border-b border-[#E3E1DA] bg-[#F8F7F3] flex items-center justify-between">
            <h2 class="text-xs font-bold uppercase tracking-wider text-[#575B64]">Transaksi Periode ({{ $fromDate }} s/d {{ $toDate }})</h2>
            <span class="text-[11px] text-[#717680]">Maks. 50 terbaru</span>
        </div>

        <div class="divide-y divide-[#EFECE5]">
            @forelse ($orders as $order)
                <a href="{{ route('admin.orders.show', $order) }}" class="px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2 hover:bg-[#FAF9F5] transition text-xs">
                    <div>
                        <span class="font-mono font-bold text-[#141619]">#{{ $order->order_code }}</span>
                        <span class="mx-1.5 text-[#C9C5B9]">|</span>
                        <span class="font-semibold text-[#141619]">{{ $order->customer_name }}</span>
                        <span class="text-[#717680] ml-1.5">{{ $order->colorLabel() }} {{ $order->paper_size }} ({{ $order->total_pages }} hal &times; {{ $order->copies }})</span>
                    </div>
                    <div class="flex items-center gap-3 justify-between sm:justify-end">
                        <span class="px-2 py-0.5 rounded text-[10px] font-semibold border {{ $order->payment_status->value === 'PAID' ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-amber-50 text-amber-800 border-amber-200' }}">
                            {{ $order->payment_status->label() }}
                        </span>
                        <div class="text-right font-mono tabular-nums">
                            <div class="font-bold text-[#141619]">Rp {{ number_format($order->effectivePrice(), 0, ',', '.') }}</div>
                            @php $orderProfit = $order->profit(); @endphp
                            <div class="text-[10px] text-[#717680]">
                                HPP: Rp {{ number_format($order->effectiveCost(), 0, ',', '.') }}
                                &bull;
                                <span class="font-bold {{ $orderProfit >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                                    {{ $orderProfit >= 0 ? '+Rp ' . number_format($orderProfit, 0, ',', '.') : '-Rp ' . number_format(abs($orderProfit), 0, ',', '.') }}
                                </span>
                            </div>
                        </div>
                    </div>
                </a>
            @empty
                <div class="p-8 text-center text-xs text-[#717680]">Belum ada transaksi pada rentang tanggal ini.</div>
            @endforelse
        </div>
    </div>
@endsection
