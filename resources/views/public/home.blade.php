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
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800|jetbrains-mono:500,600,700" rel="stylesheet">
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
        .satset-paper-grid {
            background-image: radial-gradient(#DED9CC 0.8px, transparent 0.8px);
            background-size: 20px 20px;
        }
        .satset-scroll {
            scrollbar-width: thin;
            scrollbar-color: #CFCAC0 transparent;
        }
        .satset-scroll::-webkit-scrollbar {
            width: 5px;
        }
        .satset-scroll::-webkit-scrollbar-track {
            background: transparent;
        }
        .satset-scroll::-webkit-scrollbar-thumb {
            background-color: #CFCAC0;
            border-radius: 9999px;
        }
        .satset-scroll::-webkit-scrollbar-thumb:hover {
            background-color: #9A9589;
        }
    </style>
    @include('components.custom-select-assets')
</head>
<body class="bg-[#F6F4EE] text-[#121417] min-h-screen antialiased overflow-x-hidden flex flex-col selection:bg-[#121417] selection:text-white">
    @php
        $storeOpenNow = $setting->isStoreOpen();
        $storeDisplayName = $setting->store_name ?: 'Sat Set Print';
        $paymentMethods = $setting->paymentMethodsList();
        $pmCount = count($paymentMethods);
        $hasTransfers = $pmCount > 0 || ! empty($setting->bank_account_info);
        $hasQris = ! empty($setting->qris_image_path);
        $hasPaymentSection = $hasTransfers || $hasQris;
    @endphp

    <!-- Top Masthead -->
    <header class="bg-[#FFFFFF]/90 backdrop-blur-md border-b border-[#E4E0D5] sticky top-0 z-30">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 h-14 sm:h-16 flex items-center justify-between gap-3">
            <a href="{{ route('public.home') }}" class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                <img src="{{ asset('images/logo.png') }}" alt="{{ $storeDisplayName }}"
                     class="h-9 sm:h-10 w-auto object-contain shrink-0">
                <div class="h-4 w-px bg-[#DFDBD0] shrink-0"></div>
                <div class="min-w-0 leading-tight">
                    <span class="block text-xs sm:text-[13px] font-bold tracking-tight text-[#121417] truncate">{{ $storeDisplayName }}</span>
                    <span class="block text-[10px] sm:text-[11px] font-mono text-[#686C73] truncate">{{ $setting->operationalHoursLabel() }}</span>
                </div>
            </a>

            <nav class="hidden md:flex items-center gap-5 text-xs font-semibold text-[#5E636B]">
                <a href="#lacak-order" class="hover:text-[#121417] transition">Lacak Order</a>
                <a href="#daftar-tarif" class="hover:text-[#121417] transition">Daftar Tarif</a>
                <a href="#kalkulator-harga" class="hover:text-[#121417] transition">Kalkulator</a>
                <a href="#cara-order" class="hover:text-[#121417] transition">Cara Order</a>
                @if ($hasPaymentSection)
                    <a href="#public-payment-box" class="hover:text-[#121417] transition">Pembayaran</a>
                @endif
            </nav>

            <div class="flex items-center gap-2 shrink-0">
                <div class="inline-flex items-center gap-1.5 text-[11px] font-semibold px-2.5 py-1 rounded-md border {{ $storeOpenNow ? 'bg-[#F0F9F4] border-[#BBE5CD] text-[#0D6839]' : 'bg-[#FDF8EE] border-[#ECD9B0] text-[#85540E]' }}">
                    <span class="w-1.5 h-1.5 rounded-full {{ $storeOpenNow ? 'bg-[#129452]' : 'bg-[#C48216]' }}"></span>
                    <span class="hidden sm:inline">{{ $storeOpenNow ? 'Buka Sekarang' : 'Tutup • Terima Antrean' }}</span>
                    <span class="sm:hidden">{{ $storeOpenNow ? 'Buka' : 'Tutup' }}</span>
                </div>
            </div>
        </div>
    </header>

    <main class="flex-1 w-full max-w-5xl mx-auto px-4 sm:px-6 py-5 sm:py-8 space-y-6 sm:space-y-8">
        <!-- Hero & Docket Lookup Sheet -->
        <section id="lacak-order" class="scroll-mt-20 bg-white border border-[#E2DFD5] rounded-2xl overflow-hidden shadow-[0_1px_2px_rgba(18,20,23,0.03)]">
            <!-- Hero Top Area with subtle print-workshop dot paper -->
            <div class="satset-paper-grid px-5 py-6 sm:px-8 sm:py-8">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 sm:gap-10">
                    <div class="flex-1 min-w-0 space-y-4">
                        <!-- Subtle registration bar instead of noisy pill clusters -->
                        <div class="flex items-start justify-between gap-3">
                            <div class="space-y-3 min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] font-medium text-[#5A5F68]">
                                    <span class="inline-flex items-center gap-1.5 font-mono text-[#121417] font-semibold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#129452]"></span>
                                        Antrean aktif: {{ $activeQueueCount }} order
                                    </span>
                                    <span class="text-[#C8C3B6]" aria-hidden="true">/</span>
                                    <span class="text-[#454A52]">Antar Kampus: Poltekmi &amp; Polman Majalengka</span>
                                </div>

                                <h1 class="text-2xl sm:text-[32px] font-bold tracking-[-0.015em] text-[#121417] leading-[1.3] sm:leading-[1.22]">
                                    {{ $setting->store_tagline ?: 'Cetak Dokumen Cepat & Rapi via WhatsApp' }}
                                </h1>
                            </div>

                            <!-- Compact Mobile Mascot inside subtle print-crop corners -->
                            <div class="md:hidden shrink-0 pt-1">
                                <div class="relative w-16 h-16 bg-white border border-[#DFDBD0] rounded-xl p-1.5 flex items-center justify-center">
                                    <img src="{{ asset('images/mascot.png') }}" alt="Maskot {{ $storeDisplayName }}" class="w-full h-full object-contain select-none">
                                </div>
                            </div>
                        </div>

                        <p class="text-[13px] sm:text-[15px] text-[#555963] leading-[1.75] max-w-xl text-justify">
                            Kirim file PDF, Word, atau foto langsung lewat chat WhatsApp untuk proses cetak dan hitung tarif otomatis, atau pantau status antrean secara langsung melalui halaman ini.
                        </p>

                        <div class="flex flex-col sm:flex-row sm:items-center gap-2.5 pt-1">
                            @if ($waNumber !== '')
                                <a href="https://wa.me/{{ $waNumber }}?text={{ urlencode('Halo, saya mau order print dokumen.') }}" target="_blank"
                                   class="min-h-[44px] inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-lg bg-[#0D8A4E] hover:bg-[#0A703F] text-white text-sm font-semibold transition">
                                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                                    </svg>
                                    <span>Order Print via WhatsApp</span>
                                </a>
                            @else
                                <a href="#wa-setup-notice" onclick="showWaNotice(event)"
                                   class="min-h-[44px] inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-lg bg-[#0D8A4E] hover:bg-[#0A703F] text-white text-sm font-semibold transition">
                                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                                    </svg>
                                    <span>Order Print via WhatsApp</span>
                                </a>
                            @endif

                            <a href="#kalkulator-harga"
                               class="min-h-[44px] inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-lg bg-white hover:bg-[#F9F8F4] border border-[#D8D4C8] text-[#121417] text-sm font-semibold transition">
                                <span>Hitung Estimasi Biaya</span>
                                <svg class="w-3.5 h-3.5 text-[#686C73]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M5 12h14"/>
                                    <path d="m12 5 7 7-7 7"/>
                                </svg>
                            </a>
                        </div>
                    </div>

                    <!-- Desktop Print-Sheet Mascot Frame (subtle crop marks, zero cliché floating badge) -->
                    <div class="hidden md:block shrink-0">
                        <div class="relative w-48 h-48 bg-white border border-[#DFDBD0] rounded-2xl p-4 flex items-center justify-center shadow-[0_8px_24px_rgba(18,20,23,0.05)]">
                            <!-- Print Registration Crop Marks -->
                            <span class="absolute top-2.5 left-2.5 w-2.5 h-2.5 border-t border-l border-[#C5BFB0]"></span>
                            <span class="absolute top-2.5 right-2.5 w-2.5 h-2.5 border-t border-r border-[#C5BFB0]"></span>
                            <span class="absolute bottom-2.5 left-2.5 w-2.5 h-2.5 border-b border-l border-[#C5BFB0]"></span>
                            <span class="absolute bottom-2.5 right-2.5 w-2.5 h-2.5 border-b border-r border-[#C5BFB0]"></span>
                            <img src="{{ asset('images/mascot.png') }}" alt="Maskot {{ $storeDisplayName }}"
                                 class="w-40 h-40 object-contain select-none">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Integrated Order Tracker Strip -->
            <div class="border-t border-[#E6E3DA] bg-[#FAF9F5] px-5 py-4 sm:px-8 sm:py-5 space-y-3.5">
                @if (! $storeOpenNow)
                    <div class="p-3 rounded-lg bg-[#FDF8EE] border border-[#ECD9B0] text-[#784A0A] text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div class="min-w-0 leading-relaxed">
                            <strong class="font-semibold">{{ $setting->is_force_closed ? 'Toko sedang tutup sementara.' : 'Saat ini di luar jam operasional (' . $setting->operationalHoursLabel() . ').' }}</strong>
                            <span>{{ $setting->closedNoticeText() }}</span>
                        </div>
                        <span class="font-mono text-[11px] font-semibold text-[#784A0A] shrink-0">{{ $setting->operationalHoursLabel() }}</span>
                    </div>
                @endif

                @if ($waNumber === '')
                    <div id="wa-setup-notice" class="hidden p-3 rounded-lg bg-[#FDF8EE] border border-[#ECD9B0] text-[#784A0A] text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <span>Nomor WhatsApp toko belum dikonfigurasi. Silakan coba sesaat lagi atau hubungi toko secara langsung.</span>
                        @auth
                            <a href="{{ route('admin.settings.index') }}" class="font-bold underline shrink-0">Atur Nomor WA</a>
                        @endauth
                    </div>
                @endif

                <form method="GET" action="{{ route('public.home') }}" class="flex flex-col sm:flex-row sm:items-center gap-2.5">
                    <div class="relative flex-1 min-w-0">
                        <svg class="w-4 h-4 text-[#7D818A] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"/>
                            <path d="m21 21-4.3-4.3"/>
                        </svg>
                        <input type="text" name="code" value="{{ $searchCode }}" placeholder="Kode order (cth: SSP-261209-001)"
                               aria-label="Masukkan kode order untuk melacak antrean"
                               class="w-full min-h-[42px] pl-10 pr-4 py-2 rounded-lg bg-white border border-[#D8D4C8] font-mono text-xs sm:text-sm text-[#121417] placeholder:font-sans placeholder:text-[#848891] focus:outline-none focus:border-[#121417] transition">
                    </div>
                    <button type="submit" class="min-h-[42px] px-5 py-2 rounded-lg bg-[#121417] hover:bg-[#2A2D33] text-white text-xs sm:text-sm font-semibold cursor-pointer transition shrink-0">
                        Lacak Order
                    </button>
                </form>

                @if ($notFound)
                    <div class="p-3.5 rounded-lg bg-[#FDF8EE] border border-[#ECD9B0] text-[#784A0A] text-xs sm:text-sm">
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
                    <div class="rounded-xl border border-[#DFDBD0] bg-white p-4 sm:p-5 space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div>
                                <div class="text-[11px] font-medium uppercase tracking-wider text-[#686C73]">Status Pesanan</div>
                                <div class="flex flex-wrap items-center gap-2 mt-0.5">
                                    <span class="font-mono font-bold text-base sm:text-lg text-[#121417]">#{{ $trackedOrder->order_code }}</span>
                                    <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold border {{ $statusStyles[$trackedOrder->status->value] ?? 'bg-stone-100 text-stone-700 border-stone-200' }}">
                                        {{ $trackedOrder->status->label() }}
                                    </span>
                                </div>
                            </div>
                            @if ($queuePosition > 0)
                                <div class="px-3 py-1.5 rounded-lg bg-[#F6F4EE] border border-[#E2DFD5] text-xs font-semibold text-[#121417] w-fit">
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
                                        <div class="h-1.5 rounded-full {{ $reached ? 'bg-[#121417]' : 'bg-[#E6E3DA]' }}"></div>
                                        <div class="text-[10px] sm:text-[11px] font-semibold truncate {{ $reached ? 'text-[#121417]' : 'text-[#8D9096]' }}">
                                            <span class="hidden sm:inline">{{ $fullLbl }}</span>
                                            <span class="sm:hidden">{{ $shortLbl }}</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-3 border-t border-[#ECE9E0] text-xs">
                            <div class="min-w-0">
                                <div class="text-[#70747D]">Pemesan</div>
                                <div class="font-semibold text-[#121417] mt-0.5 truncate">{{ \Illuminate\Support\Str::limit($trackedOrder->customer_name, 2, '***') }}</div>
                            </div>
                            <div class="min-w-0">
                                <div class="text-[#70747D]">Spesifikasi</div>
                                <div class="font-semibold text-[#121417] mt-0.5 break-words">{{ $trackedOrder->colorLabel() }} {{ $trackedOrder->paper_size }} &bull; {{ $trackedOrder->copies }}x</div>
                            </div>
                            <div class="min-w-0">
                                <div class="text-[#70747D]">Volume &amp; Jilid</div>
                                <div class="font-semibold text-[#121417] mt-0.5 break-words">{{ $trackedOrder->files_count }} file ({{ $trackedOrder->total_pages }} hal) &bull; {{ $trackedOrder->bindingLabel() }}</div>
                            </div>
                            <div class="min-w-0">
                                <div class="text-[#70747D]">Total &amp; Pembayaran</div>
                                <div class="font-mono font-bold text-[#121417] mt-0.5 break-words">
                                    Rp {{ number_format($trackedOrder->effectivePrice(), 0, ',', '.') }}
                                    <span class="font-sans font-semibold text-[11px] text-[#555963]">({{ $trackedOrder->payment_status->label() }})</span>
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

                        @if ($trackedOrder->payment_status->value !== 'PAID' && $hasPaymentSection)
                            <div class="p-3 rounded-lg bg-amber-50 border border-amber-200 text-xs text-amber-900 flex flex-wrap items-center justify-between gap-2">
                                <span>Order belum lunas. Gunakan QRIS atau rekening m-Banking / E-Wallet toko untuk pembayaran.</span>
                                <a href="#public-payment-box" class="font-bold underline shrink-0">Lihat Cara Bayar</a>
                            </div>
                        @endif

                        @if ($waNumber !== '')
                            <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                                <span class="text-[11px] text-[#5E636B]">Butuh revisi atau konfirmasi pembayaran?</span>
                                <a href="https://wa.me/{{ $waNumber }}?text={{ urlencode('Halo, saya mau konfirmasi order #' . $trackedOrder->order_code) }}" target="_blank"
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#F6F4EE] hover:bg-[#ECE8DD] border border-[#D8D4C8] text-xs font-semibold text-[#121417] transition">
                                    Tanya Order Ini via WA
                                </a>
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        </section>

        <!-- Catalog & Estimator Workspace -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6 items-stretch">
            <!-- Pricelist -->
            <section id="daftar-tarif" class="scroll-mt-20 lg:col-span-7 bg-white border border-[#E2DFD5] rounded-2xl overflow-hidden flex flex-col">
                <div class="px-4 sm:px-6 py-4 border-b border-[#E6E3DA] space-y-3 shrink-0">
                    <div class="flex items-baseline justify-between gap-3">
                        <div class="flex items-baseline gap-2.5 min-w-0">
                            <span class="font-mono text-[11px] font-semibold text-[#7A7E87]">01</span>
                            <h2 class="text-sm sm:text-base font-bold text-[#121417] tracking-tight">Daftar Tarif Cetak &amp; Finishing</h2>
                        </div>
                        <span id="public-tariff-count" class="font-mono text-[11px] text-[#686C73] shrink-0">{{ $tariffs->count() }} layanan</span>
                    </div>

                    <!-- Segmented Category Filter (wraps cleanly on narrow mobile) -->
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
                                    class="public-tariff-filter-btn px-2.5 sm:px-3 py-1.5 rounded-md font-semibold cursor-pointer transition {{ $cKey === 'ALL' ? 'bg-[#121417] text-white' : 'bg-[#F6F4EE] text-[#555963] hover:text-[#121417] hover:bg-[#ECE8DD]' }}">
                                {{ $cLabel }} ({{ $catCounts[$cKey] }})
                            </button>
                        @endforeach
                    </div>
                </div>

                <!-- Scroll list that hugs mobile lists & stretches evenly on desktop -->
                <div class="lg:relative lg:flex-1 lg:min-h-[380px]">
                    <div id="public-tariff-scroll" class="max-h-[390px] lg:max-h-none lg:absolute lg:inset-0 overflow-y-auto divide-y divide-[#F0EDE4] satset-scroll">
                        @forelse ($tariffs as $tariff)
                            <button type="button"
                                    onclick="selectPublicTariffInCalculator(@js($tariff->category), @js($tariff->code), @js($tariff->paper_size), @js($tariff->color_mode))"
                                    data-tariff-category="{{ $tariff->category }}"
                                    class="public-tariff-row group w-full text-left px-4 sm:px-6 py-3.5 flex items-center justify-between gap-4 text-xs sm:text-sm hover:bg-[#FAF8F2] transition cursor-pointer">
                                <div class="min-w-0 flex-1">
                                    <div class="font-semibold text-[#121417] leading-snug break-words group-hover:text-[#0F62FE] transition">{{ $tariff->name }}</div>
                                    <div class="text-[11px] text-[#70747D] mt-0.5 flex items-center gap-1.5">
                                        <span>{{ $tariff->category === 'FINISHING' ? 'Finishing / Jilid' : ($tariff->category === 'DELIVERY' ? 'Antar Kampus' : 'Cetak & Foto') }}</span>
                                        <span class="opacity-0 group-hover:opacity-100 text-[#0F62FE] font-medium transition hidden sm:inline">&bull; Klik untuk simulasi</span>
                                    </div>
                                </div>
                                <div class="text-right font-mono shrink-0">
                                    @if ($tariff->category === 'DELIVERY' && $tariff->price === 0)
                                        <span class="font-bold text-[#0D8A4E]">GRATIS</span>
                                    @else
                                        <span class="font-bold text-[#121417]">Rp {{ number_format($tariff->price, 0, ',', '.') }}</span>
                                        <span class="text-[11px] text-[#70747D]">/ {{ $tariff->unit_label }}</span>
                                    @endif
                                </div>
                            </button>
                        @empty
                            <div class="p-6 text-center text-xs text-[#70747D]">Belum ada tarif aktif.</div>
                        @endforelse
                        <div id="public-tariff-empty" class="hidden p-8 text-center text-xs text-[#70747D]">
                            Belum ada layanan pada kategori ini.
                        </div>
                    </div>
                </div>
            </section>

            <!-- Interactive Price Estimator Ticket -->
            <aside class="lg:col-span-5 min-w-0 flex flex-col">
                <div id="kalkulator-harga" class="scroll-mt-20 bg-white border border-[#E2DFD5] rounded-2xl overflow-hidden flex-1 flex flex-col justify-between text-xs">
                    <div class="p-4 sm:p-6 space-y-4">
                        <div class="border-b border-[#ECE9E0] pb-3 flex items-baseline justify-between gap-2">
                            <div class="flex items-baseline gap-2.5">
                                <span class="font-mono text-[11px] font-semibold text-[#7A7E87]">02</span>
                                <h2 class="text-sm sm:text-base font-bold text-[#121417] tracking-tight">Kalkulator Estimasi Harga</h2>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="min-w-0">
                                <label for="calc-paper" class="block font-semibold text-[#121417] mb-1.5">Kertas / Layanan</label>
                                <select id="calc-paper" class="w-full min-h-[40px] px-2.5 py-1.5 rounded-lg bg-[#F7F5EF] border border-[#D8D4C8] text-[#121417]">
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
                                <label for="calc-color" class="block font-semibold text-[#121417] mb-1.5">Warna</label>
                                <select id="calc-color" class="w-full min-h-[40px] px-2.5 py-1.5 rounded-lg bg-[#F7F5EF] border border-[#D8D4C8] text-[#121417]">
                                    @forelse (($colorOptions ?? collect()) as $opt)
                                        <option value="{{ $opt->code }}">{{ $opt->label }}</option>
                                    @empty
                                        <option value="BW">Hitam Putih</option>
                                        <option value="COLOR">Warna</option>
                                    @endforelse
                                </select>
                            </div>
                        </div>

                        <p id="calc-standalone-note" class="hidden text-[11px] text-[#0D4EA6] bg-[#F2F6FC] border border-[#C7DCF9] rounded-lg px-3 py-2">
                            Paket layanan cetak dipilih — mode warna otomatis mengikuti standar paket.
                        </p>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="calc-pages" class="block font-semibold text-[#121417] mb-1.5">Jumlah Lembar / Hal</label>
                                <input id="calc-pages" type="number" min="1" value="10" inputmode="numeric"
                                       class="w-full min-h-[40px] px-2.5 py-1.5 rounded-lg bg-[#F7F5EF] border border-[#D8D4C8] font-mono tabular-nums text-[#121417] focus:bg-white focus:outline-none focus:border-[#121417]">
                            </div>
                            <div>
                                <label for="calc-copies" class="block font-semibold text-[#121417] mb-1.5">Rangkap</label>
                                <input id="calc-copies" type="number" min="1" value="1" inputmode="numeric"
                                       class="w-full min-h-[40px] px-2.5 py-1.5 rounded-lg bg-[#F7F5EF] border border-[#D8D4C8] font-mono tabular-nums text-[#121417] focus:bg-white focus:outline-none focus:border-[#121417]">
                            </div>
                        </div>

                        <div>
                            <label for="calc-binding" class="block font-semibold text-[#121417] mb-1.5">Finishing / Jilid / Scan</label>
                            <select id="calc-binding" class="w-full min-h-[40px] px-2.5 py-1.5 rounded-lg bg-[#F7F5EF] border border-[#D8D4C8] text-[#121417]">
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
                            <label for="calc-delivery" class="block font-semibold text-[#121417] mb-1.5">Pengambilan / Antar Kampus</label>
                            <select id="calc-delivery" class="w-full min-h-[40px] px-2.5 py-1.5 rounded-lg bg-[#F7F5EF] border border-[#D8D4C8] text-[#121417]">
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
                            <label for="calc-spot" class="block font-semibold text-[#121417] mb-1.5">Titik Temu / Gedung / Kelas (Opsional)</label>
                            <input id="calc-spot" type="text" placeholder="Misal: Gedung A / Pos Satpam / Lab..."
                                   class="w-full min-h-[40px] px-2.5 py-1.5 rounded-lg bg-[#F7F5EF] border border-[#D8D4C8] text-[#121417] focus:bg-white focus:outline-none focus:border-[#121417]">
                        </div>
                    </div>

                    <!-- Estimator Tear-off Summary Footer -->
                    <div class="border-t border-dashed border-[#D8D4C8] bg-[#FAF9F5] p-4 sm:p-6 space-y-3">
                        <div class="flex items-baseline justify-between gap-2">
                            <span class="font-semibold text-[#555963]">Perkiraan Total</span>
                            <span id="calc-total" class="text-xl font-bold font-mono tabular-nums text-[#121417]">Rp 0</span>
                        </div>

                        @if ($waNumber !== '')
                            <a id="calc-wa-link" href="https://wa.me/{{ $waNumber }}" target="_blank"
                               class="w-full min-h-[42px] inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg bg-[#0D8A4E] hover:bg-[#0A703F] text-white font-semibold transition">
                                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                                </svg>
                                <span>Kirim Spesifikasi ke WhatsApp</span>
                            </a>
                        @else
                            <a href="#wa-setup-notice" onclick="showWaNotice(event)"
                               class="w-full min-h-[42px] inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg bg-[#0D8A4E] hover:bg-[#0A703F] text-white font-semibold transition">
                                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                                </svg>
                                <span>Kirim Spesifikasi ke WhatsApp</span>
                            </a>
                        @endif
                    </div>
                </div>
            </aside>
        </div>

        <!-- How to Order & Store Location (Full-width Editorial Landscape) -->
        <section id="cara-order" class="scroll-mt-20 bg-white border border-[#E2DFD5] rounded-2xl overflow-hidden">
            <div class="px-4 sm:px-6 py-4 border-b border-[#E6E3DA] flex flex-col sm:flex-row sm:items-baseline justify-between gap-1">
                <div class="flex items-baseline gap-2.5">
                    <span class="font-mono text-[11px] font-semibold text-[#7A7E87]">03</span>
                    <h2 class="text-sm sm:text-base font-bold text-[#121417] tracking-tight">Cara Order &amp; Lokasi Pengambilan</h2>
                </div>
                <span class="text-[11px] text-[#686C73]">Pesan langsung lewat WhatsApp, ambil di toko atau antar kampus</span>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-[#ECE9E0]">
                <!-- 3 Clean Horizontal Steps -->
                <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-[#F0EDE4]">
                    <div class="p-4 sm:p-5 space-y-2">
                        <div class="font-mono text-xs font-bold text-[#7A7E87]">01</div>
                        <h3 class="font-bold text-xs sm:text-sm text-[#121417]">Kirim File ke WA</h3>
                        <p class="text-[11px] sm:text-xs text-[#555963] leading-relaxed">Kirim PDF, Word, atau foto ke WhatsApp kami tanpa perlu format khusus.</p>
                    </div>
                    <div class="p-4 sm:p-5 space-y-2">
                        <div class="font-mono text-xs font-bold text-[#7A7E87]">02</div>
                        <h3 class="font-bold text-xs sm:text-sm text-[#121417]">Pilih Opsi &amp; Fix</h3>
                        <p class="text-[11px] sm:text-xs text-[#555963] leading-relaxed">Sebutkan kertas, warna, rangkap, jilid, atau antar kampus lalu konfirmasi <strong class="text-[#121417]">OKE / FIX</strong>.</p>
                    </div>
                    <div class="p-4 sm:p-5 space-y-2">
                        <div class="font-mono text-xs font-bold text-[#7A7E87]">03</div>
                        <h3 class="font-bold text-xs sm:text-sm text-[#121417]">Bayar &amp; Pantau</h3>
                        <p class="text-[11px] sm:text-xs text-[#555963] leading-relaxed">Terima kode order &amp; QRIS otomatis, lalu pantau antrean di halaman ini.</p>
                    </div>
                </div>

                <!-- Store Location & Hours -->
                <div class="lg:col-span-5 bg-[#FAF9F5] p-4 sm:p-5 flex flex-col justify-between gap-3 text-xs min-w-0">
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-[#686C73]">Alamat Toko &amp; Jam Buka</span>
                            <span class="font-mono text-[10px] font-semibold text-[#121417]">{{ $setting->operationalHoursLabel() }}</span>
                        </div>
                        @if ($setting->store_address)
                            <p class="font-medium text-[#121417] leading-relaxed break-words">{{ $setting->store_address }}</p>
                        @else
                            <p class="text-[#555963] leading-relaxed">Ambil langsung di toko saat jam buka atau pilih pengantaran ke kampus Poltekmi &amp; Polman.</p>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5 pt-1">
                        @if ($setting->mapsLink())
                            <a href="{{ $setting->mapsLink() }}" target="_blank" rel="noopener"
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white hover:bg-[#F1EEE5] border border-[#D8D4C8] text-xs font-semibold text-[#121417] transition">
                                <svg class="w-3.5 h-3.5 text-[#0F62FE]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/>
                                    <circle cx="12" cy="10" r="3"/>
                                </svg>
                                <span>Buka di Google Maps</span>
                            </a>
                        @endif
                        <span class="text-[11px] text-[#686C73]">Ambil di Toko &bull; Antar Kampus</span>
                    </div>
                </div>
            </div>
        </section>

        @php
            $pmGridCols = $hasQris
                ? ($pmCount <= 1 ? 'grid-cols-1' : 'grid-cols-1 sm:grid-cols-2')
                : ($pmCount <= 1 ? 'grid-cols-1 max-w-md' : ($pmCount === 2 ? 'grid-cols-1 sm:grid-cols-2' : 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3'));
        @endphp
        @if ($hasPaymentSection)
            <!-- Payment Methods Section -->
            <section id="public-payment-box" class="scroll-mt-20 bg-white border border-[#E2DFD5] rounded-2xl overflow-hidden">
                <div class="px-4 sm:px-6 py-4 border-b border-[#E6E3DA] flex flex-col sm:flex-row sm:items-baseline justify-between gap-1">
                    <div class="flex items-baseline gap-2.5">
                        <span class="font-mono text-[11px] font-semibold text-[#7A7E87]">04</span>
                        <h2 class="text-sm sm:text-base font-bold text-[#121417] tracking-tight">Metode Pembayaran</h2>
                    </div>
                    <span class="text-[11px] text-[#686C73]">Transfer Bank / E-Wallet, QRIS resmi toko, atau Cash saat ambil/antar</span>
                </div>

                <div class="grid grid-cols-1 {{ $hasTransfers && $hasQris ? 'lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-[#ECE9E0]' : '' }}">
                    @if ($hasTransfers)
                        <div class="{{ $hasQris ? 'lg:col-span-7' : '' }} p-4 sm:p-6 space-y-4 min-w-0">
                            @if ($pmCount > 0)
                                <div class="space-y-2.5">
                                    <div class="text-[10px] font-bold uppercase tracking-wider text-[#686C73]">Transfer Bank / E-Wallet</div>
                                    <div class="grid {{ $pmGridCols }} gap-3">
                                        @foreach ($paymentMethods as $pm)
                                            <div class="p-3.5 rounded-xl bg-[#FAF9F5] border border-[#E2DFD5] flex items-center justify-between gap-3 min-w-0">
                                                <div class="min-w-0 flex-1">
                                                    <div class="flex items-center gap-1.5">
                                                        <span class="text-[10px] font-bold uppercase tracking-wide text-[#555963]">
                                                            {{ $pm['type'] === 'EWALLET' ? 'E-Wallet' : 'Bank' }}
                                                        </span>
                                                        <span class="text-[#C8C3B6]">&bull;</span>
                                                        <span class="font-bold text-xs text-[#121417] truncate">{{ $pm['provider'] }}</span>
                                                    </div>
                                                    <div class="font-mono font-bold text-sm text-[#121417] mt-1 truncate">{{ $pm['account_number'] }}</div>
                                                    @if ($pm['account_name'] !== '')
                                                        <div class="text-[11px] text-[#5E636B] truncate">a.n. {{ $pm['account_name'] }}</div>
                                                    @endif
                                                </div>
                                                @if ($pm['account_number'] !== '')
                                                    <button type="button" data-copy="{{ $pm['account_number'] }}" onclick="copyLiteralText(this.dataset.copy, this)"
                                                            class="px-3 py-1.5 rounded-lg bg-white border border-[#D8D4C8] hover:bg-[#F1EEE5] text-[11px] font-semibold text-[#121417] cursor-pointer shrink-0 transition">
                                                        Salin
                                                    </button>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            @if ($setting->bank_account_info)
                                <div class="p-3.5 rounded-xl bg-[#FAF9F5] border border-[#E2DFD5] text-xs">
                                    <div class="flex items-center justify-between gap-2 mb-1">
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-[#686C73]">Catatan Pembayaran</span>
                                        <button type="button" onclick="copyBankInfo(this)"
                                                class="px-2.5 py-0.5 rounded bg-white border border-[#D8D4C8] hover:bg-[#F1EEE5] text-[10px] font-semibold text-[#121417] cursor-pointer transition">
                                            Salin
                                        </button>
                                    </div>
                                    <span id="public-bank-info" class="font-medium text-[#121417] whitespace-pre-line block leading-relaxed break-words">{{ $setting->bank_account_info }}</span>
                                </div>
                            @endif

                            <div class="pt-1 text-xs text-[#555963] space-y-1.5">
                                <div class="font-semibold text-[#121417]">Konfirmasi Pembayaran</div>
                                <ol class="list-decimal list-inside space-y-1 text-[11px] leading-relaxed">
                                    <li>Transfer sesuai nominal estimasi atau scan kode QRIS toko.</li>
                                    <li>Kirim foto bukti transfer ke chat WhatsApp untuk verifikasi cepat, atau bayar tunai saat ambil/antar.</li>
                                </ol>
                            </div>
                        </div>
                    @endif

                    @if ($hasQris)
                        <div class="{{ $hasTransfers ? 'lg:col-span-5' : 'max-w-md mx-auto w-full' }} bg-[#FAF9F5] p-4 sm:p-6 flex flex-col items-center justify-center text-center gap-3">
                            <div class="w-full flex items-center justify-between gap-2">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-[#686C73]">QRIS Standee</span>
                                <a href="{{ asset('storage/' . $setting->qris_image_path) }}" download="QRIS-SatSetPrint.png"
                                   class="text-[11px] font-semibold text-[#0F62FE] hover:underline">
                                    Download QRIS
                                </a>
                            </div>
                            <button type="button" data-src="{{ asset('storage/' . $setting->qris_image_path) }}" onclick="openQrisModal(this.dataset.src)"
                                    class="block rounded-xl overflow-hidden border border-[#D8D4C8] bg-white p-3 cursor-zoom-in hover:border-[#121417] transition shadow-xs">
                                <img src="{{ asset('storage/' . $setting->qris_image_path) }}" alt="QRIS Pembayaran" class="mx-auto max-h-48 object-contain">
                            </button>
                            <p class="text-[11px] text-[#686C73]">Ketuk gambar QR untuk memperbesar atau download sebelum memindai.</p>
                        </div>
                    @endif
                </div>
            </section>
        @endif
    </main>

    <footer class="border-t border-[#E2DFD5] bg-white/80 mt-8 pb-20 md:pb-0">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 py-4 flex flex-col sm:flex-row items-center justify-between gap-2 text-[11px] text-[#686C73]">
            <span>&copy; {{ date('Y') }} <strong class="text-[#121417]">{{ $storeDisplayName }}</strong> &bull; {{ $setting->operationalHoursLabel() }}</span>
            <span>Lacak antrean, simulasi tarif &amp; order cepat via WhatsApp</span>
        </div>
    </footer>

    <!-- Fixed Mobile Bottom Navigation Bar -->
    <nav aria-label="Navigasi cepat mobile"
         class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur-md border-t border-[#E2DFD5] shadow-[0_-2px_16px_rgba(18,20,23,0.06)]">
        <div class="max-w-5xl mx-auto grid grid-cols-4 px-2 py-1.5 text-[10px] font-semibold">
            <a href="#lacak-order" class="flex flex-col items-center justify-center gap-0.5 py-1 rounded-lg text-[#555963] hover:text-[#121417] active:bg-[#F6F4EE]">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"/>
                    <path d="m21 21-4.3-4.3"/>
                </svg>
                <span>Lacak</span>
            </a>
            <a href="#daftar-tarif" class="flex flex-col items-center justify-center gap-0.5 py-1 rounded-lg text-[#555963] hover:text-[#121417] active:bg-[#F6F4EE]">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M8 6h13"/>
                    <path d="M8 12h13"/>
                    <path d="M8 18h13"/>
                    <path d="M3 6h.01"/>
                    <path d="M3 12h.01"/>
                    <path d="M3 18h.01"/>
                </svg>
                <span>Tarif</span>
            </a>
            <a href="#kalkulator-harga" class="flex flex-col items-center justify-center gap-0.5 py-1 rounded-lg text-[#555963] hover:text-[#121417] active:bg-[#F6F4EE]">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="4" y="2" width="16" height="20" rx="2"/>
                    <line x1="8" y1="6" x2="16" y2="6"/>
                    <line x1="8" y1="12" x2="10" y2="12"/>
                    <line x1="14" y1="12" x2="16" y2="12"/>
                    <line x1="8" y1="16" x2="10" y2="16"/>
                    <line x1="14" y1="16" x2="16" y2="16"/>
                </svg>
                <span>Kalkulator</span>
            </a>
            @if ($hasPaymentSection)
                <a href="#public-payment-box" class="flex flex-col items-center justify-center gap-0.5 py-1 rounded-lg text-[#555963] hover:text-[#121417] active:bg-[#F6F4EE]">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="2" y="5" width="20" height="14" rx="2"/>
                        <line x1="2" y1="10" x2="22" y2="10"/>
                    </svg>
                    <span>Bayar</span>
                </a>
            @else
                <a href="#cara-order" class="flex flex-col items-center justify-center gap-0.5 py-1 rounded-lg text-[#555963] hover:text-[#121417] active:bg-[#F6F4EE]">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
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
                <span class="text-xs font-bold text-[#121417]">Scan QRIS Pembayaran</span>
                <button type="button" onclick="closeQrisModal()" class="px-2.5 py-1 rounded-lg bg-[#F6F4EE] text-xs font-semibold text-[#121417] cursor-pointer">Tutup</button>
            </div>
            <img id="qris-modal-img" src="" alt="QRIS" class="w-full max-h-[70vh] object-contain rounded-xl border border-[#E2DFD5]">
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
                        b.className = 'public-tariff-filter-btn px-2.5 sm:px-3 py-1.5 rounded-md font-semibold cursor-pointer transition '
                            + (isMatch ? 'bg-[#121417] text-white' : 'bg-[#F6F4EE] text-[#555963] hover:text-[#121417] hover:bg-[#ECE8DD]');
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
                el.className = 'fixed bottom-20 md:bottom-5 right-5 z-50 px-4 py-2.5 rounded-xl bg-[#121417] text-white text-xs font-semibold shadow-lg transition-all duration-200 opacity-0 translate-y-2';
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
