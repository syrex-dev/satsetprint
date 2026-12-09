<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SPrint | Lacak Order &amp; Daftar Harga</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('favicon.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700|jetbrains-mono:500,600,700" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'system-ui', '-apple-system', 'sans-serif'],
                        mono: ['"JetBrains Mono"', 'ui-monospace', 'SFMono-Regular', 'monospace'],
                    },
                },
            },
        };
    </script>
    <style>
        .satset-scroll {
            scrollbar-width: thin;
            scrollbar-color: #C9C5B9 #F8F7F3;
        }
        .satset-scroll::-webkit-scrollbar {
            width: 6px;
        }
        .satset-scroll::-webkit-scrollbar-track {
            background: #F8F7F3;
        }
        .satset-scroll::-webkit-scrollbar-thumb {
            background-color: #C9C5B9;
            border-radius: 9999px;
        }
        .satset-scroll::-webkit-scrollbar-thumb:hover {
            background-color: #8B909B;
        }
    </style>
    @include('components.custom-select-assets')
</head>
<body class="bg-[#F5F4EF] text-[#141619] min-h-screen antialiased overflow-x-hidden flex flex-col">
    @php
        $storeOpenNow = $setting->isStoreOpen();
        $storeDisplayName = $setting->store_name ?: 'Sat Set Print';
    @endphp

    <!-- Top Header -->
    <header class="bg-white/95 backdrop-blur-sm border-b border-[#E3E1DA] sticky top-0 z-30">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 h-14 sm:h-16 flex items-center justify-between gap-2 sm:gap-4">
            <a href="{{ route('public.home') }}" class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                <img src="{{ asset('images/logo.png') }}" alt="{{ $storeDisplayName }}"
                     class="h-9 sm:h-11 w-auto object-contain shrink-0">
                <div class="h-5 w-px bg-[#E3E1DA] shrink-0"></div>
                <div class="min-w-0 leading-tight">
                    <span class="block text-xs font-bold text-[#141619] truncate">{{ $storeDisplayName }}</span>
                    <span class="block text-[10px] sm:text-[11px] text-[#575B64] truncate">{{ $setting->operationalHoursLabel() }}</span>
                </div>
            </a>

            <nav class="hidden md:flex items-center gap-1 text-xs font-semibold text-[#575B64]">
                <a href="#lacak-order" class="px-2.5 py-1.5 rounded-lg hover:bg-[#F5F4EF] hover:text-[#141619] transition">Lacak Order</a>
                <a href="#daftar-tarif" class="px-2.5 py-1.5 rounded-lg hover:bg-[#F5F4EF] hover:text-[#141619] transition">Daftar Tarif</a>
                <a href="#kalkulator-harga" class="px-2.5 py-1.5 rounded-lg hover:bg-[#F5F4EF] hover:text-[#141619] transition">Kalkulator</a>
                <a href="#cara-order" class="px-2.5 py-1.5 rounded-lg hover:bg-[#F5F4EF] hover:text-[#141619] transition">Cara Order</a>
                @if (! empty($setting->paymentMethodsList()) || ! empty($setting->bank_account_info) || ! empty($setting->qris_image_path))
                    <a href="#public-payment-box" class="px-2.5 py-1.5 rounded-lg hover:bg-[#F5F4EF] hover:text-[#141619] transition">Pembayaran</a>
                @endif
            </nav>

            <div class="flex items-center gap-2 text-xs shrink-0">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border font-semibold {{ $storeOpenNow ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-amber-50 border-amber-200 text-amber-800' }}">
                    <span class="w-2 h-2 rounded-full {{ $storeOpenNow ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                    <span class="hidden sm:inline">{{ $storeOpenNow ? 'Toko Sedang Buka' : 'Tutup (Terima Antrean)' }}</span>
                    <span class="sm:hidden text-[11px]">{{ $storeOpenNow ? 'Buka' : 'Tutup' }}</span>
                </span>
            </div>
        </div>
    </header>

    <main class="flex-1 w-full max-w-5xl mx-auto px-4 sm:px-6 py-4 sm:py-8 space-y-6 sm:space-y-8">
        <!-- Hero & Order Tracker -->
        <section id="lacak-order" class="scroll-mt-20 relative overflow-hidden bg-gradient-to-br from-white via-white to-[#FAF8F2] border border-[#E3E1DA] shadow-[0_6px_28px_rgba(20,22,25,0.04)] rounded-2xl p-4 sm:p-7 space-y-5">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 sm:gap-8">
                <div class="space-y-4 sm:space-y-5 flex-1 min-w-0">
                    <div class="flex items-start justify-between gap-3.5">
                        <div class="space-y-3 min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#F8F7F3] border border-[#E3E1DA] text-[11px] font-semibold text-[#141619]">
                                    <span class="relative flex h-2 w-2">
                                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                        <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                                    </span>
                                    <span>Antrean: <strong class="font-mono">{{ $activeQueueCount }}</strong> order</span>
                                </span>
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-sky-50 border border-sky-200 text-[11px] font-semibold text-sky-900 leading-snug">
                                    Antar Kampus: Poltekmi &amp; Polman Majalengka
                                </span>
                            </div>

                            <h1 class="text-[22px] sm:text-3xl lg:text-[34px] font-bold tracking-normal text-[#141619] leading-[1.38] sm:leading-[1.28]">
                                {{ $setting->store_tagline ?: 'Cetak Dokumen Cepat & Rapi via WhatsApp' }}
                            </h1>
                        </div>

                        <!-- Compact Mobile Mascot inside gradient halo -->
                        <div class="md:hidden shrink-0">
                            <div class="w-20 h-20 rounded-full bg-gradient-to-b from-[#F8F7F3] to-[#ECE7D9] border border-[#E3E1DA] flex items-center justify-center p-1.5 shadow-sm">
                                <img src="{{ asset('images/mascot.png') }}" alt="Maskot {{ $storeDisplayName }}" class="w-full h-full object-contain select-none">
                            </div>
                        </div>
                    </div>

                    <p class="text-[13px] sm:text-sm text-[#575B64] text-justify tracking-normal leading-[1.8]">
                        Kirim file PDF, Word, atau foto ke WhatsApp untuk order otomatis dengan Asisten AI, hitung perkiraan biaya di kalkulator, atau pantau status antrean langsung di web.
                    </p>

                    <div class="flex flex-wrap items-center gap-2 text-[11px] font-medium text-[#4B5058]">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-[#F8F7F3] border border-[#EAE8E1]">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            Asisten AI WA 24 Jam
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-[#F8F7F3] border border-[#EAE8E1]">
                            <span class="w-1.5 h-1.5 rounded-full bg-sky-500"></span>
                            Hitung Biaya Instan
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-[#F8F7F3] border border-[#EAE8E1]">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                            Lacak Antrean Real-Time
                        </span>
                    </div>

                    <div class="flex flex-col sm:flex-row gap-2.5 pt-0.5">
                        @if ($waNumber !== '')
                            <a href="https://wa.me/{{ $waNumber }}?text={{ urlencode('Halo, saya mau order print dokumen.') }}" target="_blank"
                               class="min-h-[44px] inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm transition">
                                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                                </svg>
                                <span>Order Print via WhatsApp</span>
                            </a>
                        @else
                            <a href="#wa-setup-notice" onclick="showWaNotice(event)"
                               class="min-h-[44px] inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm transition">
                                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                                </svg>
                                <span>Order Print via WhatsApp</span>
                            </a>
                        @endif

                        <a href="#kalkulator-harga"
                           class="min-h-[44px] inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-white hover:bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619] text-sm font-semibold transition">
                            <span>Simulasi Hitung Harga</span>
                        </a>
                    </div>
                </div>

                <!-- Desktop Mascot Showcase -->
                <div class="hidden md:flex flex-col items-center shrink-0">
                    <div class="relative flex items-center justify-center">
                        <div class="w-48 h-48 rounded-full bg-gradient-to-b from-[#F8F7F3] to-[#ECE7D9] border border-[#E3E1DA] shadow-inner absolute pointer-events-none"></div>
                        <img src="{{ asset('images/mascot.png') }}" alt="Maskot {{ $storeDisplayName }}"
                             class="relative w-48 lg:w-52 h-auto object-contain select-none drop-shadow-[0_12px_20px_rgba(20,22,25,0.14)]">
                    </div>
                    <span class="-mt-2 relative z-10 px-3 py-1 rounded-full bg-white border border-[#E3E1DA] shadow-sm text-[11px] font-semibold text-[#141619]">
                        Asisten AI &bull; Sat Set
                    </span>
                </div>
            </div>

            @if (! $storeOpenNow)
                <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-950 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div class="min-w-0">
                        <strong class="font-bold">{{ $setting->is_force_closed ? 'Toko sedang tutup sementara.' : 'Saat ini di luar jam operasional (' . $setting->operationalHoursLabel() . ').' }}</strong>
                        <span class="text-amber-900">{{ $setting->closedNoticeText() }}</span>
                    </div>
                    <span class="font-mono text-[11px] font-semibold px-2.5 py-1 rounded-lg bg-white border border-amber-200 text-amber-900 shrink-0 w-fit">
                        {{ $setting->operationalHoursLabel() }}
                    </span>
                </div>
            @endif

            @if ($waNumber === '')
                <div id="wa-setup-notice" class="hidden p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <span>Nomor WhatsApp toko belum dikonfigurasi. Silakan coba sesaat lagi atau hubungi toko secara langsung.</span>
                    @auth
                        <a href="{{ route('admin.settings.index') }}" class="font-bold underline shrink-0">
                            Atur Nomor WA
                        </a>
                    @endauth
                </div>
            @endif

            <!-- Integrated Tracker Form -->
            <div class="p-3 sm:p-4 rounded-2xl bg-[#F8F7F3] border border-[#E3E1DA] space-y-2">
                <div class="flex items-center justify-between gap-2 text-[11px] font-semibold text-[#575B64]">
                    <span>Lacak Status &amp; Antrean Order</span>
                    <span class="hidden sm:inline font-mono text-[#717680]">Masukkan kode dari balasan WA</span>
                </div>
                <form method="GET" action="{{ route('public.home') }}" class="flex flex-col sm:flex-row gap-2">
                    <div class="relative flex-1 min-w-0">
                        <svg class="w-4 h-4 text-[#8B909B] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"/>
                            <path d="m21 21-4.3-4.3"/>
                        </svg>
                        <input type="text" name="code" value="{{ $searchCode }}" placeholder="Kode order (cth: SSP-261209-001)"
                               class="w-full min-h-[42px] pl-10 pr-4 py-2 rounded-xl bg-white border border-[#DBD8CE] font-mono text-xs sm:text-sm text-[#141619] placeholder:font-sans placeholder:text-[#8B909B] focus:outline-none focus:border-[#141619] transition">
                    </div>
                    <button type="submit" class="min-h-[42px] px-5 py-2 rounded-xl bg-[#141619] hover:bg-[#272A30] text-white text-sm font-semibold cursor-pointer transition shrink-0">
                        Lacak Order
                    </button>
                </form>
            </div>

            @if ($notFound)
                <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs sm:text-sm">
                    Kode order <strong class="font-mono">#{{ $searchCode }}</strong> tidak ditemukan. Periksa kembali penulisan kode dari balasan WhatsApp Anda.
                </div>
            @endif

            @if ($trackedOrder)
                @php
                    $statusStyles = [
                        'PENDING_CONFIRMATION' => 'bg-amber-50 text-amber-800 border-amber-200',
                        'QUEUED' => 'bg-sky-50 text-sky-800 border-sky-200',
                        'PRINTING' => 'bg-indigo-50 text-indigo-800 border-indigo-200',
                        'READY' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                        'COMPLETED' => 'bg-teal-50 text-teal-800 border-teal-200',
                        'CANCELLED' => 'bg-rose-50 text-rose-800 border-rose-200',
                    ];
                    $steps = [
                        'PENDING_CONFIRMATION' => ['Konfirmasi', 'Konf.'],
                        'QUEUED' => ['Antre Print', 'Antre'],
                        'PRINTING' => ['Sedang Diprint', 'Print'],
                        'READY' => ['Siap Diambil', 'Siap'],
                        'COMPLETED' => ['Selesai', 'Selesai'],
                    ];
                    $stepKeys = array_keys($steps);
                    $currentIdx = array_search($trackedOrder->status->value, $stepKeys, true);
                @endphp
                <div class="rounded-xl border border-[#DBD8CE] bg-[#F8F7F3] p-4 sm:p-5 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <div class="text-xs text-[#575B64]">Status Pesanan</div>
                            <div class="flex flex-wrap items-center gap-2 mt-0.5">
                                <span class="font-mono font-bold text-base sm:text-lg text-[#141619]">#{{ $trackedOrder->order_code }}</span>
                                <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold border {{ $statusStyles[$trackedOrder->status->value] ?? 'bg-stone-100 text-stone-700 border-stone-200' }}">
                                    {{ $trackedOrder->status->label() }}
                                </span>
                            </div>
                        </div>
                        @if ($queuePosition > 0)
                            <div class="px-3 py-1.5 rounded-lg bg-white border border-[#E3E1DA] text-xs font-semibold text-[#141619] w-fit">
                                Posisi Antrean: <span class="font-mono font-bold">#{{ $queuePosition }}</span>
                            </div>
                        @endif
                    </div>

                    @if ($currentIdx !== false)
                        <div class="grid grid-cols-5 gap-1.5">
                            @foreach ($steps as $idxKey => [$fullLbl, $shortLbl])
                                @php
                                    $loopIdx = array_search($idxKey, $stepKeys, true);
                                    $reached = $loopIdx <= $currentIdx;
                                @endphp
                                <div class="space-y-1 min-w-0">
                                    <div class="h-1.5 rounded-full {{ $reached ? 'bg-[#141619]' : 'bg-[#E3E1DA]' }}"></div>
                                    <div class="text-[10px] sm:text-[11px] font-semibold truncate {{ $reached ? 'text-[#141619]' : 'text-[#8B909B]' }}">
                                        <span class="hidden sm:inline">{{ $fullLbl }}</span>
                                        <span class="sm:hidden">{{ $shortLbl }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-2 border-t border-[#E3E1DA] text-xs">
                        <div class="min-w-0">
                            <div class="text-[#717680]">Pemesan</div>
                            <div class="font-semibold text-[#141619] mt-0.5 truncate">{{ \Illuminate\Support\Str::limit($trackedOrder->customer_name, 2, '***') }}</div>
                        </div>
                        <div class="min-w-0">
                            <div class="text-[#717680]">Spesifikasi</div>
                            <div class="font-semibold text-[#141619] mt-0.5 break-words">{{ $trackedOrder->colorLabel() }} {{ $trackedOrder->paper_size }} &bull; {{ $trackedOrder->copies }}x</div>
                        </div>
                        <div class="min-w-0">
                            <div class="text-[#717680]">Volume &amp; Jilid</div>
                            <div class="font-semibold text-[#141619] mt-0.5 break-words">{{ $trackedOrder->files_count }} file ({{ $trackedOrder->total_pages }} hal) &bull; {{ $trackedOrder->bindingLabel() }}</div>
                        </div>
                        <div class="min-w-0">
                            <div class="text-[#717680]">Total &amp; Pembayaran</div>
                            <div class="font-mono font-bold text-[#141619] mt-0.5 break-words">
                                Rp {{ number_format($trackedOrder->effectivePrice(), 0, ',', '.') }}
                                <span class="font-sans font-semibold text-[11px] text-[#575B64]">({{ $trackedOrder->payment_status->label() }})</span>
                            </div>
                        </div>
                    </div>

                    @if ($trackedOrder->pickup_method === 'DELIVERY')
                        <div class="p-3 rounded-lg bg-sky-50 border border-sky-200 text-xs text-sky-900">
                            <strong>Pengantaran Kampus:</strong> {{ $trackedOrder->campusLabel() }}
                            @if ($trackedOrder->delivery_address)
                                &bull; Titik temu: <strong>{{ $trackedOrder->delivery_address }}</strong>
                            @endif
                        </div>
                    @elseif ($trackedOrder->status->value === 'READY' && ($setting->store_address || $setting->mapsLink()))
                        <div class="p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-xs text-emerald-900 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div>
                                <strong>Siap diambil:</strong> {{ $setting->store_address ?: $setting->store_name }}
                                @if ($setting->business_hours)
                                    <span class="text-emerald-700">({{ $setting->business_hours }})</span>
                                @endif
                            </div>
                            @if ($setting->mapsLink())
                                <a href="{{ $setting->mapsLink() }}" target="_blank" rel="noopener"
                                   class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-white border border-emerald-300 text-emerald-900 font-semibold hover:bg-emerald-100 shrink-0 w-fit">
                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/>
                                        <circle cx="12" cy="10" r="3"/>
                                    </svg>
                                    <span>Buka Google Maps</span>
                                </a>
                            @endif
                        </div>
                    @endif

                    @if ($trackedOrder->payment_status->value !== 'PAID' && (! empty($setting->paymentMethodsList()) || $setting->bank_account_info || $setting->qris_image_path))
                        <div class="p-3 rounded-lg bg-amber-50 border border-amber-200 text-xs text-amber-900 flex flex-wrap items-center justify-between gap-2">
                            <span>Order belum lunas. Gunakan QRIS atau rekening m-Banking / E-Wallet toko untuk pembayaran.</span>
                            <a href="#public-payment-box" class="font-bold underline shrink-0">Lihat Cara Bayar</a>
                        </div>
                    @endif

                    @if ($waNumber !== '')
                        <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                            <span class="text-[11px] text-[#575B64]">Butuh revisi atau konfirmasi pembayaran?</span>
                            <a href="https://wa.me/{{ $waNumber }}?text={{ urlencode('Halo, saya mau konfirmasi order #' . $trackedOrder->order_code) }}" target="_blank"
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white hover:bg-[#EFEDE6] border border-[#DBD8CE] text-xs font-semibold text-[#141619] transition">
                                Tanya Order Ini via WA
                            </a>
                        </div>
                    @endif
                </div>
            @endif
        </section>

        <!-- Pricelist & Calculator (aligned equal height on desktop) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6 items-stretch">
            <!-- Pricelist -->
            <section id="daftar-tarif" class="scroll-mt-24 lg:col-span-7 bg-white border border-[#E3E1DA] rounded-2xl overflow-hidden flex flex-col">
                <div class="px-4 sm:px-5 py-3.5 border-b border-[#E3E1DA] bg-[#F8F7F3] space-y-2.5 shrink-0">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-sm font-bold text-[#141619]">Daftar Tarif Cetak &amp; Finishing</h2>
                        <span id="public-tariff-count" class="px-2 py-0.5 rounded-md bg-white border border-[#E3E1DA] text-[11px] font-medium text-[#575B64] shrink-0">{{ $tariffs->count() }} layanan</span>
                    </div>
                    <!-- Wrapped filter buttons so NO pill is ever cut off on narrow mobile screens -->
                    <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                        @php
                            $catCounts = [
                                'ALL' => $tariffs->count(),
                                'PRINT' => $tariffs->where('category', 'PRINT')->count(),
                                'FINISHING' => $tariffs->where('category', 'FINISHING')->count(),
                                'DELIVERY' => $tariffs->where('category', 'DELIVERY')->count(),
                            ];
                        @endphp
                        @foreach ([
                            ['ALL', 'Semua'],
                            ['PRINT', 'Cetak & Foto'],
                            ['FINISHING', 'Jilid / Finishing'],
                            ['DELIVERY', 'Antar Kampus'],
                        ] as [$cKey, $cLabel])
                            <button type="button"
                                    data-public-tariff-filter="{{ $cKey }}"
                                    class="public-tariff-filter-btn px-2.5 sm:px-3 py-1.5 rounded-lg font-semibold cursor-pointer transition {{ $cKey === 'ALL' ? 'bg-[#141619] text-white' : 'bg-white text-[#575B64] border border-[#DBD8CE] hover:text-[#141619]' }}">
                                {{ $cLabel }} ({{ $catCounts[$cKey] }})
                            </button>
                        @endforeach
                    </div>
                </div>

                <!-- Hug content on mobile; match Calculator height via inset scroll on desktop -->
                <div class="lg:relative lg:flex-1 lg:min-h-[380px]">
                    <div id="public-tariff-scroll" class="max-h-[400px] lg:max-h-none lg:absolute lg:inset-0 overflow-y-auto divide-y divide-[#EFECE5] satset-scroll">
                    @forelse ($tariffs as $tariff)
                        <button type="button"
                                onclick="selectPublicTariffInCalculator(@js($tariff->category), @js($tariff->code), @js($tariff->paper_size), @js($tariff->color_mode))"
                                data-tariff-category="{{ $tariff->category }}"
                                class="public-tariff-row w-full text-left px-4 sm:px-5 py-3 flex items-center justify-between gap-3 text-xs sm:text-sm hover:bg-[#FAF9F5] transition cursor-pointer">
                            <div class="min-w-0 flex-1 space-y-1">
                                <div class="font-semibold text-[#141619] leading-snug break-words">{{ $tariff->name }}</div>
                                <div class="flex flex-wrap items-center gap-1.5 text-[11px] text-[#717680]">
                                    <span>{{ $tariff->category === 'FINISHING' ? 'Finishing / Jilid' : ($tariff->category === 'DELIVERY' ? 'Antar Kampus' : 'Cetak & Foto') }}</span>
                                    <span class="px-1.5 py-0.5 rounded bg-sky-50 border border-sky-200 text-[#0F62FE] font-semibold text-[10px] leading-none">Hitung</span>
                                </div>
                            </div>
                            <div class="text-right font-mono shrink-0">
                                @if ($tariff->category === 'DELIVERY' && $tariff->price === 0)
                                    <span class="font-bold text-emerald-700">GRATIS</span>
                                @else
                                    <span class="font-bold text-[#141619] block sm:inline">Rp {{ number_format($tariff->price, 0, ',', '.') }}</span>
                                    <span class="text-[11px] text-[#717680]">/ {{ $tariff->unit_label }}</span>
                                @endif
                            </div>
                        </button>
                    @empty
                        <div class="p-6 text-center text-xs text-[#717680]">Belum ada tarif aktif.</div>
                    @endforelse
                    <div id="public-tariff-empty" class="hidden p-8 text-center text-xs text-[#717680]">
                        Belum ada layanan pada kategori ini.
                    </div>
                    </div>
                </div>
            </section>

            <!-- Interactive Price Estimator -->
            <aside class="lg:col-span-5 min-w-0 flex flex-col">
                <div id="kalkulator-harga" class="scroll-mt-24 bg-white border border-[#E3E1DA] rounded-2xl p-4 sm:p-5 space-y-4 text-xs flex-1">
                    <div class="border-b border-[#EFECE5] pb-2.5">
                        <h2 class="text-sm font-bold text-[#141619]">Kalkulator Estimasi Harga</h2>
                        <p class="text-[11px] text-[#575B64] mt-0.5">Klik item tarif di samping atau atur pilihan di bawah untuk melihat estimasi biaya.</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="min-w-0">
                            <label for="calc-paper" class="block font-semibold text-[#141619] mb-1">Kertas / Layanan</label>
                            <select id="calc-paper" class="w-full min-h-[40px] px-2.5 py-1.5 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619]">
                                @forelse (($paperOptions ?? collect()) as $opt)
                                    <option value="{{ $opt->code }}">{{ $opt->label }}</option>
                                @empty
                                    <option value="A4">A4</option>
                                    <option value="F4">F4 / Folio</option>
                                    <option value="A3">A3</option>
                                @endforelse
                            </select>
                        </div>
                        <div class="min-w-0">
                            <label for="calc-color" class="block font-semibold text-[#141619] mb-1">Warna</label>
                            <select id="calc-color" class="w-full min-h-[40px] px-2.5 py-1.5 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619]">
                                @forelse (($colorOptions ?? collect()) as $opt)
                                    <option value="{{ $opt->code }}">{{ $opt->label }}</option>
                                @empty
                                    <option value="BW">Hitam Putih</option>
                                    <option value="COLOR">Warna</option>
                                @endforelse
                            </select>
                        </div>
                    </div>

                    <p id="calc-standalone-note" class="hidden text-[11px] text-sky-900 bg-sky-50 border border-sky-200 rounded-lg px-3 py-2">
                        Paket layanan cetak dipilih — mode warna otomatis mengikuti standar paket.
                    </p>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="calc-pages" class="block font-semibold text-[#141619] mb-1">Jumlah Lembar / Hal</label>
                            <input id="calc-pages" type="number" min="1" value="10" inputmode="numeric"
                                   class="w-full min-h-[40px] px-2.5 py-1.5 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] font-mono tabular-nums text-[#141619]">
                        </div>
                        <div>
                            <label for="calc-copies" class="block font-semibold text-[#141619] mb-1">Rangkap</label>
                            <input id="calc-copies" type="number" min="1" value="1" inputmode="numeric"
                                   class="w-full min-h-[40px] px-2.5 py-1.5 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] font-mono tabular-nums text-[#141619]">
                        </div>
                    </div>

                    <div>
                        <label for="calc-binding" class="block font-semibold text-[#141619] mb-1">Finishing / Jilid / Scan</label>
                        <select id="calc-binding" class="w-full min-h-[40px] px-2.5 py-1.5 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619]">
                            @forelse (($bindingOptions ?? collect()) as $opt)
                                <option value="{{ $opt->code }}">{{ $opt->label }}</option>
                            @empty
                                <option value="NONE">Tanpa Jilid</option>
                                <option value="LAKBAN">Jilid Lakban / Mika</option>
                                <option value="SPIRAL">Jilid Spiral</option>
                                <option value="LAMINATING">Laminating (per halaman)</option>
                            @endforelse
                        </select>
                    </div>

                    <div>
                        <label for="calc-delivery" class="block font-semibold text-[#141619] mb-1">Pengambilan / Antar Kampus</label>
                        <select id="calc-delivery" class="w-full min-h-[40px] px-2.5 py-1.5 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619]">
                            <option value="PICKUP">Ambil Sendiri di Toko</option>
                            @forelse (($deliveryOptions ?? collect()) as $opt)
                                <option value="{{ $opt->code }}">{{ $opt->label }}</option>
                            @empty
                                <option value="POLTEKMI">Antar ke Politeknik Mardira Indonesia (Majalengka)</option>
                                <option value="POLMAN">Antar ke Politeknik Manufaktur Bandung (Majalengka)</option>
                            @endforelse
                            <option value="OTHER">Antar / Delivery (Lokasi Lainnya)</option>
                        </select>
                    </div>

                    <div id="calc-spot-wrap" class="hidden">
                        <label for="calc-spot" class="block font-semibold text-[#141619] mb-1">Titik Temu / Gedung / Kelas (Opsional)</label>
                        <input id="calc-spot" type="text" placeholder="Misal: Gedung A / Pos Satpam / Lab..."
                               class="w-full min-h-[40px] px-2.5 py-1.5 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619]">
                    </div>

                    <div class="p-3.5 rounded-xl bg-[#F8F7F3] border border-[#E3E1DA] flex items-center justify-between gap-2">
                        <span class="font-semibold text-[#575B64]">Perkiraan Total</span>
                        <span id="calc-total" class="text-lg font-bold font-mono tabular-nums text-[#141619]">Rp 0</span>
                    </div>

                    @if ($waNumber !== '')
                        <a id="calc-wa-link" href="https://wa.me/{{ $waNumber }}" target="_blank"
                           class="w-full min-h-[42px] inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold transition">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                            </svg>
                            <span>Kirim Spesifikasi ke WhatsApp</span>
                        </a>
                    @else
                        <a href="#wa-setup-notice" onclick="showWaNotice(event)"
                           class="w-full min-h-[42px] inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold transition">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                            </svg>
                            <span>Kirim Spesifikasi ke WhatsApp</span>
                        </a>
                    @endif
                </div>
            </aside>
        </div>

        <!-- How to Order & Store Location (Full-width Landscape matching Payment Section) -->
        <section id="cara-order" class="scroll-mt-24 bg-white border border-[#E3E1DA] rounded-2xl overflow-hidden">
            <div class="px-4 sm:px-5 py-4 border-b border-[#E3E1DA] bg-[#F8F7F3] flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                <h2 class="text-sm font-bold text-[#141619]">Cara Order &amp; Lokasi Pengambilan</h2>
                <span class="text-[11px] text-[#575B64]">Pesan praktis lewat Asisten AI WhatsApp, ambil di toko atau antar kampus</span>
            </div>

            <div class="p-4 sm:p-5 grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
                <div class="lg:col-span-7 space-y-3 min-w-0">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#717680]">Langkah Pemesanan</div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="p-3.5 rounded-xl bg-[#F8F7F3] border border-[#E3E1DA] space-y-1.5">
                            <span class="inline-flex items-center justify-center w-6 h-6 rounded-md bg-[#141619] text-white font-mono text-[11px] font-bold">1</span>
                            <div class="font-bold text-xs text-[#141619]">Kirim File ke WA</div>
                            <p class="text-[11px] text-[#575B64] leading-relaxed">Kirim PDF, Word, atau foto langsung ke chat WhatsApp — Asisten AI melayani obrolan santai.</p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-[#F8F7F3] border border-[#E3E1DA] space-y-1.5">
                            <span class="inline-flex items-center justify-center w-6 h-6 rounded-md bg-[#141619] text-white font-mono text-[11px] font-bold">2</span>
                            <div class="font-bold text-xs text-[#141619]">Pilih Opsi &amp; Fix</div>
                            <p class="text-[11px] text-[#575B64] leading-relaxed">Tentukan kertas, warna, rangkap, jilid, atau antar kampus lalu konfirmasi <strong>OKE / FIX</strong>.</p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-[#F8F7F3] border border-[#E3E1DA] space-y-1.5">
                            <span class="inline-flex items-center justify-center w-6 h-6 rounded-md bg-[#141619] text-white font-mono text-[11px] font-bold">3</span>
                            <div class="font-bold text-xs text-[#141619]">Bayar &amp; Lacak</div>
                            <p class="text-[11px] text-[#575B64] leading-relaxed">Terima kode order &amp; QRIS/rekening otomatis, lalu pantau antrean di halaman web ini.</p>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-5 p-4 rounded-xl bg-[#F8F7F3] border border-[#E3E1DA] flex flex-col justify-between gap-3 text-xs min-w-0">
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-[#717680]">Alamat Toko &amp; Pengambilan</span>
                            <span class="px-2 py-0.5 rounded bg-white border border-[#DBD8CE] font-mono text-[10px] font-semibold text-[#141619]">{{ $setting->operationalHoursLabel() }}</span>
                        </div>
                        @if ($setting->store_address)
                            <p class="font-medium text-[#141619] leading-relaxed break-words">{{ $setting->store_address }}</p>
                        @else
                            <p class="text-[#575B64] leading-relaxed">Ambil langsung di toko saat jam buka atau pilih pengantaran ke kampus Poltekmi &amp; Polman.</p>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        @if ($setting->mapsLink())
                            <a href="{{ $setting->mapsLink() }}" target="_blank" rel="noopener"
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white hover:bg-[#EFEDE6] border border-[#DBD8CE] text-xs font-semibold text-[#141619] transition">
                                <svg class="w-3.5 h-3.5 text-[#0F62FE]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/>
                                    <circle cx="12" cy="10" r="3"/>
                                </svg>
                                <span>Buka di Google Maps</span>
                            </a>
                        @endif
                        <span class="text-[11px] text-[#717680]">Tersedia Ambil di Toko &amp; Antar Kampus</span>
                    </div>
                </div>
            </div>
        </section>

        @php
            $paymentMethods = $setting->paymentMethodsList();
            $pmCount = count($paymentMethods);
            $hasTransfers = $pmCount > 0 || ! empty($setting->bank_account_info);
            $hasQris = ! empty($setting->qris_image_path);
            $pmGridCols = $hasQris
                ? ($pmCount <= 1 ? 'grid-cols-1' : 'grid-cols-1 sm:grid-cols-2')
                : ($pmCount <= 1 ? 'grid-cols-1 max-w-md' : ($pmCount === 2 ? 'grid-cols-1 sm:grid-cols-2' : 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3'));
        @endphp
        @if ($hasTransfers || $hasQris)
            <!-- Payment Methods Section -->
            <section id="public-payment-box" class="scroll-mt-24 bg-white border border-[#E3E1DA] rounded-2xl overflow-hidden">
                <div class="px-4 sm:px-5 py-4 border-b border-[#E3E1DA] bg-[#F8F7F3] flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                    <h2 class="text-sm font-bold text-[#141619]">Metode Pembayaran</h2>
                    <span class="text-[11px] text-[#575B64]">Transfer Bank / m-Banking, E-Wallet, QRIS, atau Cash saat ambil/antar</span>
                </div>

                <div class="p-4 sm:p-5 grid grid-cols-1 {{ $hasTransfers && $hasQris ? 'lg:grid-cols-12' : '' }} gap-5 items-start">
                    @if ($hasTransfers)
                        <div class="{{ $hasQris ? 'lg:col-span-7' : '' }} space-y-3.5 min-w-0">
                            @if ($pmCount > 0)
                                <div>
                                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#717680] mb-2">Transfer Bank / E-Wallet</div>
                                    <div class="grid {{ $pmGridCols }} gap-3">
                                        @foreach ($paymentMethods as $pm)
                                            <div class="p-3.5 rounded-xl bg-[#F8F7F3] border border-[#E3E1DA] flex items-center justify-between gap-3 min-w-0">
                                                <div class="min-w-0 flex-1">
                                                    <div class="flex items-center gap-1.5">
                                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold shrink-0 {{ $pm['type'] === 'EWALLET' ? 'bg-sky-100 text-sky-900' : 'bg-[#EFEDE6] text-[#141619]' }}">
                                                            {{ $pm['type'] === 'EWALLET' ? 'E-Wallet' : 'm-Banking' }}
                                                        </span>
                                                        <span class="font-bold text-xs text-[#141619] truncate">{{ $pm['provider'] }}</span>
                                                    </div>
                                                    <div class="font-mono font-bold text-sm text-[#141619] mt-1.5 truncate">{{ $pm['account_number'] }}</div>
                                                    @if ($pm['account_name'] !== '')
                                                        <div class="text-[11px] text-[#575B64] truncate">a.n. {{ $pm['account_name'] }}</div>
                                                    @endif
                                                </div>
                                                @if ($pm['account_number'] !== '')
                                                    <button type="button" data-copy="{{ $pm['account_number'] }}" onclick="copyLiteralText(this.dataset.copy, this)"
                                                            class="px-3 py-1.5 rounded-lg bg-white border border-[#DBD8CE] hover:bg-[#EFEDE6] text-[11px] font-semibold text-[#141619] cursor-pointer shrink-0 transition">
                                                        Salin
                                                    </button>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            @if ($setting->bank_account_info)
                                <div class="p-3.5 rounded-xl bg-[#F8F7F3] border border-[#E3E1DA] text-xs">
                                    <div class="flex items-center justify-between gap-2 mb-1">
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-[#717680]">Catatan Pembayaran</span>
                                        <button type="button" onclick="copyBankInfo(this)"
                                                class="px-2.5 py-0.5 rounded bg-white border border-[#DBD8CE] hover:bg-[#EFEDE6] text-[10px] font-semibold text-[#141619] cursor-pointer transition">
                                            Salin
                                        </button>
                                    </div>
                                    <span id="public-bank-info" class="font-medium text-[#141619] whitespace-pre-line block leading-relaxed break-words">{{ $setting->bank_account_info }}</span>
                                </div>
                            @endif

                            <div class="p-3.5 rounded-xl bg-white border border-[#E3E1DA] text-xs text-[#575B64] space-y-1.5">
                                <div class="font-bold text-[#141619]">Konfirmasi Pembayaran</div>
                                <ol class="list-decimal list-inside space-y-1 text-[11px] leading-relaxed">
                                    <li>Transfer sesuai nominal total estimasi order atau scan kode QRIS resmi toko.</li>
                                    <li>Kirim foto/screenshot bukti bayar ke chat WhatsApp bot untuk mempercepat verifikasi, atau bayar tunai saat ambil/antar.</li>
                                </ol>
                            </div>
                        </div>
                    @endif

                    @if ($hasQris)
                        <div class="{{ $hasTransfers ? 'lg:col-span-5' : 'max-w-md mx-auto w-full' }} p-4 rounded-xl bg-[#F8F7F3] border border-[#E3E1DA] flex flex-col items-center text-center gap-3">
                            <div class="w-full flex items-center justify-between gap-2">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-[#717680]">QRIS Toko</span>
                                <a href="{{ asset('storage/' . $setting->qris_image_path) }}" download="QRIS-SatSetPrint.png"
                                   class="text-[11px] font-semibold text-[#0F62FE] hover:underline">
                                    Download QRIS
                                </a>
                            </div>
                            <button type="button" data-src="{{ asset('storage/' . $setting->qris_image_path) }}" onclick="openQrisModal(this.dataset.src)"
                                    class="block rounded-xl overflow-hidden border border-[#DBD8CE] bg-white p-2.5 cursor-zoom-in hover:border-[#141619] transition">
                                <img src="{{ asset('storage/' . $setting->qris_image_path) }}" alt="QRIS Pembayaran" class="mx-auto max-h-48 object-contain">
                            </button>
                            <p class="text-[11px] text-[#717680]">Ketuk QR untuk memperbesar atau download untuk scan dari aplikasi e-wallet/m-banking.</p>
                        </div>
                    @endif
                </div>
            </section>
        @endif
    </main>

    <footer class="border-t border-[#E3E1DA] bg-white/70 mt-8 pb-20 md:pb-0">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 py-4 flex flex-col sm:flex-row items-center justify-between gap-2 text-[11px] text-[#717680]">
            <span>&copy; {{ date('Y') }} <strong class="text-[#141619]">{{ $storeDisplayName }}</strong> &bull; {{ $setting->operationalHoursLabel() }}</span>
            <span>Lacak antrean, simulasi tarif &amp; order cepat via WhatsApp</span>
        </div>
    </footer>

    <!-- Fixed Mobile Bottom Navigation Bar -->
    <nav aria-label="Navigasi cepat mobile"
         class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur-md border-t border-[#E3E1DA] shadow-[0_-4px_20px_rgba(20,22,25,0.06)]">
        <div class="max-w-5xl mx-auto grid grid-cols-4 px-2 py-1.5 text-[10px] font-semibold">
            <a href="#lacak-order" class="flex flex-col items-center justify-center gap-0.5 py-1 rounded-lg text-[#4B5058] hover:text-[#141619] active:bg-[#F5F4EF]">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"/>
                    <path d="m21 21-4.3-4.3"/>
                </svg>
                <span>Lacak</span>
            </a>
            <a href="#daftar-tarif" class="flex flex-col items-center justify-center gap-0.5 py-1 rounded-lg text-[#4B5058] hover:text-[#141619] active:bg-[#F5F4EF]">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M8 6h13"/>
                    <path d="M8 12h13"/>
                    <path d="M8 18h13"/>
                    <path d="M3 6h.01"/>
                    <path d="M3 12h.01"/>
                    <path d="M3 18h.01"/>
                </svg>
                <span>Tarif</span>
            </a>
            <a href="#kalkulator-harga" class="flex flex-col items-center justify-center gap-0.5 py-1 rounded-lg text-[#4B5058] hover:text-[#141619] active:bg-[#F5F4EF]">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="4" y="2" width="16" height="20" rx="2"/>
                    <line x1="8" y1="6" x2="16" y2="6"/>
                    <line x1="8" y1="12" x2="10" y2="12"/>
                    <line x1="14" y1="12" x2="16" y2="12"/>
                    <line x1="8" y1="16" x2="10" y2="16"/>
                    <line x1="14" y1="16" x2="16" y2="16"/>
                </svg>
                <span>Kalkulator</span>
            </a>
            @if ($hasTransfers || $hasQris)
                <a href="#public-payment-box" class="flex flex-col items-center justify-center gap-0.5 py-1 rounded-lg text-[#4B5058] hover:text-[#141619] active:bg-[#F5F4EF]">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="2" y="5" width="20" height="14" rx="2"/>
                        <line x1="2" y1="10" x2="22" y2="10"/>
                    </svg>
                    <span>Bayar</span>
                </a>
            @else
                <a href="#cara-order" class="flex flex-col items-center justify-center gap-0.5 py-1 rounded-lg text-[#4B5058] hover:text-[#141619] active:bg-[#F5F4EF]">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"/>
                        <path d="M12 16v-4"/>
                        <path d="M12 8h.01"/>
                    </svg>
                    <span>Cara Order</span>
                </a>
            @endif
        </div>
    </nav>

    <!-- QRIS Lightbox -->
    <div id="qris-modal" class="fixed inset-0 z-50 hidden bg-black/80 backdrop-blur-sm p-4 flex items-center justify-center" onclick="closeQrisModal()">
        <div class="relative max-w-md w-full bg-white rounded-2xl p-4 space-y-3" onclick="event.stopPropagation()">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-[#141619]">Scan QRIS Pembayaran</span>
                <button type="button" onclick="closeQrisModal()" class="px-2.5 py-1 rounded-lg bg-[#F8F7F3] text-xs font-semibold text-[#141619] cursor-pointer">Tutup</button>
            </div>
            <img id="qris-modal-img" src="" alt="QRIS" class="w-full max-h-[70vh] object-contain rounded-xl border border-[#E3E1DA]">
        </div>
    </div>

    @php
        $tariffMap = $tariffs->mapWithKeys(fn ($t) => [$t->code => (int) $t->price]);
        $printMatrix = $tariffs->where('category', 'PRINT')
            ->filter(fn ($t) => $t->paper_size !== 'ANY' || $t->color_mode !== 'ANY')
            ->mapWithKeys(fn ($t) => ["{$t->color_mode}_{$t->paper_size}" => (int) $t->price]);
        $standalonePrintCodes = $tariffs->where('category', 'PRINT')
            ->filter(fn ($t) => $t->paper_size === 'ANY' && $t->color_mode === 'ANY')
            ->pluck('name', 'code');
        $tariffUnitMap = $tariffs->mapWithKeys(fn ($t) => [$t->code => strtolower((string) $t->unit_label)]);
    @endphp
    <script>
        (() => {
            const tariffMap = @json($tariffMap);
            const printMatrix = @json($printMatrix);
            const standalonePrintCodes = @json($standalonePrintCodes);
            const tariffUnitMap = @json($tariffUnitMap);
            const paperEl = document.getElementById('calc-paper');
            const colorEl = document.getElementById('calc-color');
            const standaloneNoteEl = document.getElementById('calc-standalone-note');
            const pagesEl = document.getElementById('calc-pages');
            const copiesEl = document.getElementById('calc-copies');
            const bindingEl = document.getElementById('calc-binding');
            const deliveryEl = document.getElementById('calc-delivery');
            const spotWrapEl = document.getElementById('calc-spot-wrap');
            const spotEl = document.getElementById('calc-spot');
            const totalEl = document.getElementById('calc-total');
            const waLinkEl = document.getElementById('calc-wa-link');
            const waBase = @json($waNumber !== '' ? "https://wa.me/{$waNumber}" : '');

            function recalc() {
                if (!paperEl || !totalEl) return;
                const paper = paperEl.value;
                const color = colorEl.value;
                const pages = Math.max(1, parseInt(pagesEl.value || '1', 10));
                const copies = Math.max(1, parseInt(copiesEl.value || '1', 10));
                const binding = bindingEl.value;
                const delivery = deliveryEl ? deliveryEl.value : 'PICKUP';
                const spot = spotEl ? spotEl.value.trim() : '';

                if (spotWrapEl) {
                    spotWrapEl.classList.toggle('hidden', delivery === 'PICKUP');
                }

                const isStandalonePackage = Boolean(standalonePrintCodes[paper]);
                if (colorEl) {
                    colorEl.disabled = isStandalonePackage;
                    colorEl.classList.toggle('opacity-50', isStandalonePackage);
                }
                if (standaloneNoteEl) {
                    standaloneNoteEl.classList.toggle('hidden', !isStandalonePackage);
                }

                const printCode = `${color}_${paper}`;
                const perPage = isStandalonePackage
                    ? (tariffMap[paper] ?? 5000)
                    : (tariffMap[paper] ?? tariffMap[color] ?? printMatrix[printCode] ?? tariffMap[printCode] ?? (color === 'COLOR' ? 1500 : 500));
                let total = pages * copies * perPage;

                if (binding && binding !== 'NONE') {
                    const bindKey = tariffMap[binding] !== undefined ? binding : (tariffMap[`BIND_${binding}`] !== undefined ? `BIND_${binding}` : null);
                    if (bindKey) {
                        const bindPrice = tariffMap[bindKey];
                        const isPerPage = binding === 'LAMINATING' || (tariffUnitMap[bindKey] || '').includes('lembar');
                        total += isPerPage ? (bindPrice * pages * copies) : (bindPrice * copies);
                    } else if (binding === 'LAKBAN') {
                        total += 3000 * copies;
                    } else if (binding === 'SPIRAL') {
                        total += 10000 * copies;
                    } else if (binding === 'LAMINATING') {
                        total += 4000 * pages * copies;
                    }
                }

                if (delivery && delivery !== 'PICKUP' && delivery !== 'OTHER') {
                    const delivPrice = tariffMap[delivery] ?? tariffMap[`DELIVERY_${delivery}`] ?? 0;
                    total += delivPrice;
                }

                totalEl.textContent = 'Rp ' + total.toLocaleString('id-ID');

                if (waLinkEl && waBase) {
                    const bindKeyword = binding === 'NONE' ? '' : ` ${binding}`;
                    const deliveryKeyword = delivery === 'PICKUP'
                        ? ''
                        : ` ANTAR ${delivery}` + (spot ? ` - ${spot}` : '');
                    const spec = isStandalonePackage
                        ? `${standalonePrintCodes[paper]} ${copies}x${bindKeyword}${deliveryKeyword}`
                        : `${color === 'COLOR' ? 'WARNA' : 'BW'} ${paper} ${copies}${bindKeyword}${deliveryKeyword}`;
                    const msg = `Halo, saya mau order print ${pages} halaman (${spec}). Estimasi di web: Rp ${total.toLocaleString('id-ID')}.`;
                    waLinkEl.href = `${waBase}?text=${encodeURIComponent(msg)}`;
                }
            }

            window.selectPublicTariffInCalculator = function (category, code, paperSize, colorMode) {
                if (category === 'PRINT') {
                    if (standalonePrintCodes[code] && paperEl) {
                        paperEl.value = code;
                    } else {
                        if (paperEl && paperSize && paperSize !== 'ANY') paperEl.value = paperSize;
                        if (colorEl && colorMode && colorMode !== 'ANY') colorEl.value = colorMode;
                    }
                    paperEl?.dispatchEvent(new Event('change'));
                    colorEl?.dispatchEvent(new Event('change'));
                } else if (category === 'FINISHING' && bindingEl) {
                    const cleanCode = code.startsWith('BIND_') ? code.slice(5) : code;
                    bindingEl.value = cleanCode;
                    bindingEl.dispatchEvent(new Event('change'));
                } else if (category === 'DELIVERY' && deliveryEl) {
                    const cleanCode = code.startsWith('DELIVERY_') ? code.slice(9) : code;
                    deliveryEl.value = cleanCode;
                    deliveryEl.dispatchEvent(new Event('change'));
                }
                recalc();
                document.getElementById('kalkulator-harga')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            };

            [paperEl, colorEl, pagesEl, copiesEl, bindingEl, deliveryEl, spotEl].forEach((el) => {
                el?.addEventListener('input', recalc);
                el?.addEventListener('change', recalc);
            });
            recalc();

            // Category filter pills on Public Tariff List
            const filterBtns = document.querySelectorAll('.public-tariff-filter-btn');
            const tariffRows = document.querySelectorAll('.public-tariff-row');
            const tariffEmptyEl = document.getElementById('public-tariff-empty');
            const tariffCountEl = document.getElementById('public-tariff-count');
            const tariffScrollEl = document.getElementById('public-tariff-scroll');

            filterBtns.forEach((btn) => {
                btn.addEventListener('click', () => {
                    const cat = btn.dataset.publicTariffFilter || 'ALL';
                    filterBtns.forEach((b) => {
                        const isMatch = b === btn;
                        b.className = 'public-tariff-filter-btn px-2.5 sm:px-3 py-1.5 rounded-lg font-semibold cursor-pointer transition '
                            + (isMatch ? 'bg-[#141619] text-white' : 'bg-white text-[#575B64] border border-[#DBD8CE] hover:text-[#141619]');
                    });

                    let visible = 0;
                    tariffRows.forEach((row) => {
                        const show = cat === 'ALL' || row.dataset.tariffCategory === cat;
                        row.classList.toggle('hidden', !show);
                        if (show) visible++;
                    });

                    if (tariffEmptyEl) tariffEmptyEl.classList.toggle('hidden', visible > 0 || tariffRows.length === 0);
                    if (tariffCountEl) tariffCountEl.textContent = `${visible} layanan`;
                    if (tariffScrollEl) tariffScrollEl.scrollTop = 0;
                });
            });
        })();

        function showPublicToast(msg) {
            let el = document.getElementById('public-toast-pill');
            if (!el) {
                el = document.createElement('div');
                el.id = 'public-toast-pill';
                el.className = 'fixed bottom-5 right-5 z-50 px-4 py-2.5 rounded-xl bg-[#141619] text-white text-xs font-semibold shadow-lg transition-all duration-200 opacity-0 translate-y-2';
                document.body.appendChild(el);
            }
            el.textContent = msg;
            requestAnimationFrame(() => {
                el.classList.remove('opacity-0', 'translate-y-2');
            });
            clearTimeout(el._t);
            el._t = setTimeout(() => {
                el.classList.add('opacity-0', 'translate-y-2');
            }, 2400);
        }

        async function copyBankInfo(btn) {
            const text = document.getElementById('public-bank-info')?.textContent?.trim();
            if (!text) return;
            try {
                await navigator.clipboard.writeText(text);
                const orig = btn.textContent;
                btn.textContent = 'Tersalin';
                showPublicToast('Info transfer disalin ke clipboard');
                setTimeout(() => { btn.textContent = orig; }, 1500);
            } catch {}
        }

        async function copyLiteralText(text, btn) {
            try {
                await navigator.clipboard.writeText(text);
                const orig = btn.textContent;
                btn.textContent = 'Tersalin';
                showPublicToast('Nomor rekening / tujuan disalin');
                setTimeout(() => { btn.textContent = orig; }, 1500);
            } catch {}
        }

        function openQrisModal(src) {
            const m = document.getElementById('qris-modal');
            const img = document.getElementById('qris-modal-img');
            if (!m || !img) return;
            img.src = src;
            m.classList.remove('hidden');
        }

        function closeQrisModal() {
            document.getElementById('qris-modal')?.classList.add('hidden');
        }

        function showWaNotice(e) {
            const el = document.getElementById('wa-setup-notice');
            if (!el) return;
            e.preventDefault();
            el.classList.remove('hidden');
            el.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    </script>
</body>
</html>
