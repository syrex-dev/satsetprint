<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Antrean Print') — {{ config('app.name', 'Sat Set Print') }}</title>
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
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        .safe-bottom { padding-bottom: env(safe-area-inset-bottom); }
        @media (min-width: 1024px) {
            html[data-sidebar="collapsed"] #admin-sidebar { width: 4.75rem; }
            html[data-sidebar="collapsed"] #admin-sidebar .sidebar-label { display: none; }
            html[data-sidebar="collapsed"] #admin-sidebar .sidebar-brand-full { display: none; }
            html[data-sidebar="collapsed"] #admin-sidebar .sidebar-brand-mini { display: flex; }
            html[data-sidebar="collapsed"] #admin-sidebar .sidebar-header { padding-left: 0; padding-right: 0; justify-content: center; }
            html[data-sidebar="collapsed"] #admin-sidebar .sidebar-item { justify-content: center; padding-left: 0; padding-right: 0; position: relative; }
            html[data-sidebar="collapsed"] #admin-sidebar .sidebar-footer-account { justify-content: center; padding-left: 0; padding-right: 0; }
            html[data-sidebar="collapsed"] #admin-sidebar #nav-handoff-badge {
                position: absolute;
                top: 4px;
                right: 10px;
                padding: 0 4px;
                min-width: 16px;
                height: 16px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                font-size: 9px;
            }
            html[data-sidebar="collapsed"] #admin-sidebar #nav-handoff-badge.hidden { display: none; }
            html[data-sidebar="collapsed"] #sidebar-toggle-icon { transform: rotate(180deg); }
        }
    </style>
    <script>
        if (localStorage.getItem('satset_sidebar_collapsed') === '1') {
            document.documentElement.setAttribute('data-sidebar', 'collapsed');
        }
    </script>
    @include('components.custom-select-assets')
</head>
<body class="bg-[#F5F4EF] text-[#141619] min-h-screen antialiased selection:bg-[#141619] selection:text-white">
    <div class="min-h-screen flex flex-col lg:flex-row">
        <!-- Desktop Sidebar -->
        <aside id="admin-sidebar" class="hidden lg:flex lg:w-64 lg:flex-col lg:justify-between bg-white border-r border-[#E3E1DA] shrink-0 h-screen sticky top-0 z-20 transition-[width] duration-200 ease-out">
            <button id="btn-toggle-sidebar"
                    type="button"
                    title="Ciutkan / Lebarkan Sidebar"
                    aria-label="Ciutkan atau lebarkan sidebar"
                    aria-expanded="true"
                    class="hidden lg:flex items-center justify-center w-6 h-6 rounded-full bg-white hover:bg-[#F8F7F3] border border-[#DBD8CE] text-[#575B64] hover:text-[#141619] shadow-sm absolute -right-3 top-5 z-30 cursor-pointer transition">
                <svg id="sidebar-toggle-icon" class="w-3.5 h-3.5 transition-transform duration-200" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="15 18 9 12 15 6"/>
                </svg>
            </button>

            <div>
                <div class="sidebar-header h-14 px-4 border-b border-[#E3E1DA] flex items-center justify-between">
                    <a href="{{ route('admin.dashboard') }}" title="Sat Set Print — Antrean Print" class="flex items-center gap-2.5 group min-w-0">
                        <img src="{{ asset('images/logo.png') }}" alt="Sat Set Print" class="sidebar-brand-full h-9 w-auto object-contain shrink-0 transition group-hover:scale-[1.02]">
                        <span class="sidebar-brand-mini hidden w-9 h-9 rounded-lg items-center justify-center shrink-0">
                            <img src="{{ asset('favicon.png') }}" alt="Sat Set Print" class="w-8 h-8 object-contain">
                        </span>
                        <span class="sidebar-label leading-tight border-l border-[#E3E1DA] pl-2.5">
                            <span class="block text-[11px] font-bold text-[#141619]">Panel Admin</span>
                            <span class="block text-[10px] font-medium text-[#717680]">Meja Operator</span>
                        </span>
                    </a>
                </div>

                <nav class="p-3 space-y-4 text-[13px]" aria-label="Menu utama">
                    <div class="space-y-1">
                        <div class="sidebar-label px-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-[#8B909B]">Operasional</div>
                        <a href="{{ route('admin.dashboard') }}" title="Antrean Print"
                           class="sidebar-item flex items-center gap-3 px-3 py-2.5 rounded-lg font-semibold transition {{ request()->routeIs('admin.dashboard') || request()->routeIs('admin.orders.*') ? 'bg-[#141619] text-white shadow-sm' : 'text-[#4B5058] hover:bg-[#F5F4EF] hover:text-[#141619]' }}">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="4" width="18" height="16" rx="2"/>
                                <path d="M7 9h10"/>
                                <path d="M7 13h6"/>
                                <path d="M7 17h4"/>
                            </svg>
                            <span class="sidebar-label truncate">Antrean Print</span>
                        </a>

                        <a href="{{ route('admin.chats.index') }}" title="Chat WA & Mode Admin"
                           class="sidebar-item flex items-center justify-between gap-2 px-3 py-2.5 rounded-lg font-semibold transition {{ request()->routeIs('admin.chats.*') ? 'bg-[#141619] text-white shadow-sm' : 'text-[#4B5058] hover:bg-[#F5F4EF] hover:text-[#141619]' }}">
                            <span class="flex items-center gap-3">
                                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                                </svg>
                                <span class="sidebar-label truncate">Chat WA &amp; Admin</span>
                            </span>
                            <span id="nav-handoff-badge" class="px-1.5 py-0.5 rounded-full text-[10px] font-mono font-bold bg-amber-500 text-white {{ ($handoffCount ?? 0) > 0 ? '' : 'hidden' }}">{{ $handoffCount ?? 0 }}</span>
                        </a>
                    </div>

                    <div class="space-y-1">
                        <div class="sidebar-label px-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-[#8B909B]">Harga &amp; Keuangan</div>
                        <a href="{{ route('admin.tariffs.index') }}" title="Tarif, HPP & Urutan"
                           class="sidebar-item flex items-center gap-3 px-3 py-2.5 rounded-lg font-semibold transition {{ request()->routeIs('admin.tariffs.*') ? 'bg-[#141619] text-white shadow-sm' : 'text-[#4B5058] hover:bg-[#F5F4EF] hover:text-[#141619]' }}">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M12 2H2v10l9.29 9.29a2.4 2.4 0 0 0 3.42 0l6.58-6.58a2.4 2.4 0 0 0 0-3.42L12 2Z"/>
                                <path d="M7 7h.01"/>
                            </svg>
                            <span class="sidebar-label truncate">Tarif &amp; Finishing</span>
                        </a>

                        <a href="{{ route('admin.options.index') }}" title="CRUD Pilihan Dropdown (Kertas, Warna, Finishing, Antar)"
                           class="sidebar-item flex items-center gap-3 px-3 py-2.5 rounded-lg font-semibold transition {{ request()->routeIs('admin.options.*') ? 'bg-[#141619] text-white shadow-sm' : 'text-[#4B5058] hover:bg-[#F5F4EF] hover:text-[#141619]' }}">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="8" y1="6" x2="21" y2="6"/>
                                <line x1="8" y1="12" x2="21" y2="12"/>
                                <line x1="8" y1="18" x2="21" y2="18"/>
                                <line x1="3" y1="6" x2="3.01" y2="6"/>
                                <line x1="3" y1="12" x2="3.01" y2="12"/>
                                <line x1="3" y1="18" x2="3.01" y2="18"/>
                            </svg>
                            <span class="sidebar-label truncate">Pilihan Dropdown</span>
                        </a>

                        <a href="{{ route('admin.reports.index') }}" title="Laporan Laba Rugi & Omzet"
                           class="sidebar-item flex items-center gap-3 px-3 py-2.5 rounded-lg font-semibold transition {{ request()->routeIs('admin.reports.*') ? 'bg-[#141619] text-white shadow-sm' : 'text-[#4B5058] hover:bg-[#F5F4EF] hover:text-[#141619]' }}">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="18" y1="20" x2="18" y2="10"/>
                                <line x1="12" y1="20" x2="12" y2="4"/>
                                <line x1="6" y1="20" x2="6" y2="14"/>
                            </svg>
                            <span class="sidebar-label truncate">Laporan &amp; Laba Rugi</span>
                        </a>
                    </div>

                    <div class="space-y-1">
                        <div class="sidebar-label px-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-[#8B909B]">Sistem</div>
                        <a href="{{ route('admin.settings.index') }}" title="Pengaturan Toko & Bot"
                           class="sidebar-item flex items-center gap-3 px-3 py-2.5 rounded-lg font-semibold transition {{ request()->routeIs('admin.settings.*') ? 'bg-[#141619] text-white shadow-sm' : 'text-[#4B5058] hover:bg-[#F5F4EF] hover:text-[#141619]' }}">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                            <span class="sidebar-label truncate">Pengaturan Toko &amp; Bot</span>
                        </a>
                    </div>
                </nav>
            </div>

            <div class="p-3 border-t border-[#E3E1DA] space-y-1">
                <a href="{{ route('public.home') }}" target="_blank" title="Halaman Pelanggan"
                   class="sidebar-item w-full flex items-center justify-between px-3 py-2 text-xs font-semibold text-[#575B64] hover:text-[#141619] hover:bg-[#F5F4EF] rounded-lg transition">
                    <span class="sidebar-label truncate">Halaman Pelanggan</span>
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>
                        <polyline points="15 3 21 3 21 9"/>
                        <line x1="10" y1="14" x2="21" y2="3"/>
                    </svg>
                </a>
                <a href="{{ route('admin.account.edit') }}" title="Akun: {{ auth()->user()->name ?? 'Admin' }}"
                   class="sidebar-footer-account px-3 py-2 flex items-center gap-2.5 rounded-lg transition {{ request()->routeIs('admin.account.*') ? 'bg-[#F5F4EF]' : 'hover:bg-[#F5F4EF]' }}">
                    <span class="w-8 h-8 rounded-full bg-[#EFEDE6] border border-[#E3E1DA] text-[#141619] text-xs font-bold flex items-center justify-center shrink-0">
                        {{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}
                    </span>
                    <div class="sidebar-label min-w-0">
                        <div class="text-xs font-semibold text-[#141619] truncate">{{ auth()->user()->name ?? 'Admin' }}</div>
                        <div class="text-[11px] text-[#717680] truncate">{{ auth()->user()->email ?? '' }}</div>
                    </div>
                </a>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" title="Keluar Sesi"
                            class="sidebar-item w-full flex items-center gap-2 px-3 py-2 text-xs font-semibold text-[#575B64] hover:text-rose-700 hover:bg-rose-50 rounded-lg transition cursor-pointer">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                            <polyline points="16 17 21 12 16 7"/>
                            <line x1="21" y1="12" x2="9" y2="12"/>
                        </svg>
                        <span class="sidebar-label truncate">Keluar Sesi</span>
                    </button>
                </form>
            </div>
        </aside>

        <!-- Mobile Top Bar -->
        <header class="lg:hidden sticky top-0 z-30 h-14 bg-white/95 backdrop-blur border-b border-[#E3E1DA] px-4 flex items-center justify-between">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 min-w-0">
                <img src="{{ asset('images/logo.png') }}" alt="Sat Set Print" class="h-9 w-auto object-contain shrink-0">
                <div class="min-w-0 leading-tight border-l border-[#E3E1DA] pl-2.5">
                    <span class="block text-xs font-bold text-[#141619] truncate">@yield('title', 'Operator')</span>
                    <span class="block text-[10px] font-medium text-[#717680] truncate">Meja Antrean</span>
                </div>
            </a>

            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('admin.account.edit') }}"
                   aria-label="Pengaturan Akun"
                   class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-[#E3E1DA] bg-[#F8F7F3] text-[#4B5058] hover:text-[#141619]">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/>
                        <circle cx="12" cy="7" r="4"/>
                    </svg>
                </a>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit"
                            title="Keluar"
                            aria-label="Keluar dari akun"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-[#E3E1DA] bg-[#F8F7F3] text-xs font-semibold text-[#4B5058] hover:text-rose-700 hover:border-rose-200 hover:bg-rose-50 transition cursor-pointer">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                            <polyline points="16 17 21 12 16 7"/>
                            <line x1="21" y1="12" x2="9" y2="12"/>
                        </svg>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </header>

        <!-- Right Workspace Column -->
        <div class="flex-1 min-w-0 flex flex-col">
            @php
                $navSetting = \App\Models\Setting::current();
                $navStoreOpen = $navSetting->isStoreOpen();
            @endphp
            <!-- Desktop Top Status Bar -->
            <header class="hidden lg:flex h-14 bg-white/95 backdrop-blur border-b border-[#E3E1DA] px-6 xl:px-8 items-center justify-between gap-4 sticky top-0 z-10 shrink-0">
                <div class="flex items-center gap-2.5 min-w-0 text-xs">
                    <span class="font-semibold text-[#717680]">{{ $navSetting->store_name ?: 'Sat Set Print' }}</span>
                    <span class="text-[#C9C5B9]">/</span>
                    <span class="font-bold text-[#141619] truncate">@yield('title', 'Antrean Print')</span>
                </div>

                <div class="flex items-center gap-2.5 shrink-0 text-[11px]">
                    <a href="{{ route('admin.settings.index', ['tab' => 'toko']) }}"
                       title="Atur Jam Buka & Tutup Toko"
                       class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border font-semibold transition {{ $navStoreOpen ? 'bg-emerald-50 border-emerald-200 text-emerald-800 hover:bg-emerald-100' : 'bg-amber-50 border-amber-200 text-amber-800 hover:bg-amber-100' }}">
                        <span class="w-2 h-2 rounded-full {{ $navStoreOpen ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                        <span>{{ $navStoreOpen ? 'Toko Buka' : 'Toko Tutup' }} &bull; {{ $navSetting->operationalHoursLabel() }}</span>
                    </a>

                    <a href="{{ route('admin.settings.index', ['tab' => 'whatsapp']) }}"
                       title="Status Koneksi Bot WhatsApp"
                       class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border font-semibold transition {{ $navSetting->whatsapp_bot_active ? 'bg-emerald-50 border-emerald-200 text-emerald-800 hover:bg-emerald-100' : 'bg-stone-100 border-stone-200 text-stone-700 hover:bg-stone-200' }}">
                        <span class="w-2 h-2 rounded-full {{ $navSetting->whatsapp_bot_active ? 'bg-emerald-500' : 'bg-stone-400' }}"></span>
                        <span>{{ $navSetting->whatsapp_bot_active ? 'Bot WA Aktif' : 'Bot WA Offline' }}</span>
                    </a>

                    @if (! request()->routeIs('admin.orders.create'))
                        <a href="{{ route('admin.orders.create') }}"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#141619] hover:bg-[#272A30] text-white text-xs font-semibold transition">
                            <span>+ Order Baru</span>
                        </a>
                    @endif
                </div>
            </header>

            <!-- Main Workspace -->
            <main class="flex-1 min-w-0 px-4 py-4 sm:px-6 lg:px-8 lg:py-6 pb-24 lg:pb-10 max-w-7xl w-full mx-auto space-y-5">
                <!-- Screen-reader & Flash Queue (rendered as floating pop-up toast notifications) -->
                <div id="flash-toast-queue" class="sr-only" aria-live="polite">
                    @if (session('success'))
                        <div data-toast-type="success" data-toast-title="Berhasil" data-toast-msg="{{ session('success') }}">{{ session('success') }}</div>
                    @endif
                    @if (session('error'))
                        <div data-toast-type="error" data-toast-title="Gagal" data-toast-msg="{{ session('error') }}">{{ session('error') }}</div>
                    @endif
                    @if ($errors->any())
                        <div data-toast-type="error" data-toast-title="Periksa Input" data-toast-msg="{{ $errors->first() }}">{{ $errors->first() }}</div>
                    @endif
                </div>

                @yield('content')
            </main>
        </div>

        <!-- Mobile Bottom Navigation -->
        <nav class="lg:hidden fixed bottom-0 inset-x-0 z-30 bg-white/95 backdrop-blur border-t border-[#E3E1DA] safe-bottom" aria-label="Navigasi mobile">
            <div class="grid grid-cols-5 h-16">
                @php
                    $isOrders = request()->routeIs('admin.dashboard') || request()->routeIs('admin.orders.*');
                    $isChats = request()->routeIs('admin.chats.*');
                    $isReports = request()->routeIs('admin.reports.*');
                    $isTariffs = request()->routeIs('admin.tariffs.*');
                    $isSettings = request()->routeIs('admin.settings.*');
                @endphp
                <a href="{{ route('admin.dashboard') }}"
                   class="relative flex flex-col items-center justify-center gap-1 text-[10px] font-semibold transition {{ $isOrders ? 'text-[#141619]' : 'text-[#717680]' }}">
                    @if ($isOrders)
                        <span class="absolute top-0 inset-x-3 h-0.5 bg-[#141619] rounded-full"></span>
                    @endif
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $isOrders ? '2.1' : '1.75' }}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="16" rx="2"/>
                        <path d="M7 9h10"/>
                        <path d="M7 13h6"/>
                    </svg>
                    <span>Antrean</span>
                </a>

                <a href="{{ route('admin.chats.index') }}"
                   class="relative flex flex-col items-center justify-center gap-1 text-[10px] font-semibold transition {{ $isChats ? 'text-[#141619]' : 'text-[#717680]' }}">
                    @if ($isChats)
                        <span class="absolute top-0 inset-x-3 h-0.5 bg-[#141619] rounded-full"></span>
                    @endif
                    <span class="relative">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $isChats ? '2.1' : '1.75' }}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                        </svg>
                        <span id="mobile-handoff-badge" class="absolute -top-1 -right-2 px-1 min-w-[16px] h-4 rounded-full bg-amber-500 text-white text-[9px] font-mono font-bold flex items-center justify-center {{ ($handoffCount ?? 0) > 0 ? '' : 'hidden' }}">{{ $handoffCount ?? 0 }}</span>
                    </span>
                    <span>Chat WA</span>
                </a>

                <a href="{{ route('admin.reports.index') }}"
                   class="relative flex flex-col items-center justify-center gap-1 text-[10px] font-semibold transition {{ $isReports ? 'text-[#141619]' : 'text-[#717680]' }}">
                    @if ($isReports)
                        <span class="absolute top-0 inset-x-3 h-0.5 bg-[#141619] rounded-full"></span>
                    @endif
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $isReports ? '2.1' : '1.75' }}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="18" y1="20" x2="18" y2="10"/>
                        <line x1="12" y1="20" x2="12" y2="4"/>
                        <line x1="6" y1="20" x2="6" y2="14"/>
                    </svg>
                    <span>Laporan</span>
                </a>

                <a href="{{ route('admin.tariffs.index') }}"
                   class="relative flex flex-col items-center justify-center gap-1 text-[10px] font-semibold transition {{ $isTariffs ? 'text-[#141619]' : 'text-[#717680]' }}">
                    @if ($isTariffs)
                        <span class="absolute top-0 inset-x-3 h-0.5 bg-[#141619] rounded-full"></span>
                    @endif
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $isTariffs ? '2.1' : '1.75' }}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 2H2v10l9.29 9.29a2.4 2.4 0 0 0 3.42 0l6.58-6.58a2.4 2.4 0 0 0 0-3.42L12 2Z"/>
                        <path d="M7 7h.01"/>
                    </svg>
                    <span>Tarif</span>
                </a>

                <a href="{{ route('admin.settings.index') }}"
                   class="relative flex flex-col items-center justify-center gap-1 text-[10px] font-semibold transition {{ $isSettings ? 'text-[#141619]' : 'text-[#717680]' }}">
                    @if ($isSettings)
                        <span class="absolute top-0 inset-x-3 h-0.5 bg-[#141619] rounded-full"></span>
                    @endif
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $isSettings ? '2.1' : '1.75' }}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="3"/>
                        <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>
                    </svg>
                    <span>Pengaturan</span>
                </a>
            </div>
        </nav>
    </div>

    <!-- Global In-App Floating Pop-up Toast Container -->
    <div id="satset-toast-container"
         class="fixed top-4 right-4 z-[80] w-[calc(100vw-2rem)] max-w-sm space-y-2.5 pointer-events-none"
         aria-live="polite"
         aria-atomic="false"></div>

    <!-- Global In-App Confirmation Modal -->
    <div id="satset-confirm-modal"
         class="fixed inset-0 z-[90] hidden bg-[#141619]/50 backdrop-blur-[2px] p-4 flex items-center justify-center opacity-0 transition-opacity duration-150"
         role="dialog"
         aria-modal="true"
         aria-labelledby="satset-confirm-title">
        <div id="satset-confirm-card"
             class="w-full max-w-sm bg-white border border-[#E3E1DA] rounded-2xl shadow-[0_24px_48px_-16px_rgba(20,22,25,0.28)] p-5 space-y-4 transform scale-95 transition-transform duration-150">
            <div class="flex items-start gap-3">
                <div id="satset-confirm-icon-wrap"
                     class="w-10 h-10 rounded-xl bg-amber-50 border border-amber-200 text-amber-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                        <line x1="12" y1="9" x2="12" y2="13"/>
                        <line x1="12" y1="17" x2="12.01" y2="17"/>
                    </svg>
                </div>
                <div class="min-w-0 flex-1 space-y-1">
                    <h3 id="satset-confirm-title" class="text-sm font-bold text-[#141619]">Konfirmasi Tindakan</h3>
                    <p id="satset-confirm-message" class="text-xs text-[#4B5058] leading-relaxed"></p>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-1">
                <button id="satset-confirm-cancel" type="button"
                        class="min-h-[38px] px-4 py-1.5 rounded-lg bg-[#F8F7F3] hover:bg-[#EFEDE6] border border-[#DBD8CE] text-xs font-semibold text-[#141619] cursor-pointer transition">
                    Batal
                </button>
                <button id="satset-confirm-ok" type="button"
                        class="min-h-[38px] px-4 py-1.5 rounded-lg bg-[#141619] hover:bg-[#272A30] text-white text-xs font-semibold cursor-pointer transition">
                    Ya, Lanjutkan
                </button>
            </div>
        </div>
    </div>

    <script>
        (() => {
            const toastContainer = document.getElementById('satset-toast-container');

            const toastPalette = {
                success: {
                    border: 'border-emerald-200',
                    badgeBg: 'bg-emerald-50 text-emerald-600 border-emerald-200',
                    bar: 'bg-emerald-500',
                    title: 'Berhasil',
                    icon: '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>'
                },
                error: {
                    border: 'border-rose-200',
                    badgeBg: 'bg-rose-50 text-rose-600 border-rose-200',
                    bar: 'bg-rose-500',
                    title: 'Gagal',
                    icon: '<circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>'
                },
                warning: {
                    border: 'border-amber-200',
                    badgeBg: 'bg-amber-50 text-amber-600 border-amber-200',
                    bar: 'bg-amber-500',
                    title: 'Perhatian',
                    icon: '<path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>'
                },
                info: {
                    border: 'border-sky-200',
                    badgeBg: 'bg-sky-50 text-sky-600 border-sky-200',
                    bar: 'bg-sky-500',
                    title: 'Informasi',
                    icon: '<circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/>'
                }
            };

            window.satsetToast = function (message, type = 'success', customTitle = null, durationMs = 4500) {
                if (!toastContainer || !message) return;
                const theme = toastPalette[type] || toastPalette.info;
                const toast = document.createElement('div');
                toast.className = `pointer-events-auto relative overflow-hidden bg-white border ${theme.border} rounded-2xl shadow-[0_18px_36px_-14px_rgba(20,22,25,0.22)] p-3.5 pr-9 transform translate-y-2 opacity-0 transition-all duration-200`;
                toast.setAttribute('role', type === 'error' ? 'alert' : 'status');

                const wrap = document.createElement('div');
                wrap.className = 'flex items-start gap-2.5';

                const iconBox = document.createElement('span');
                iconBox.className = `w-7 h-7 rounded-lg border ${theme.badgeBg} flex items-center justify-center shrink-0 mt-0.5`;
                iconBox.innerHTML = `<svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${theme.icon}</svg>`;

                const body = document.createElement('div');
                body.className = 'min-w-0 flex-1';

                const titleEl = document.createElement('div');
                titleEl.className = 'text-xs font-bold text-[#141619]';
                titleEl.textContent = customTitle || theme.title;

                const msgEl = document.createElement('div');
                msgEl.className = 'text-xs text-[#4B5058] mt-0.5 leading-snug break-words';
                msgEl.textContent = message;

                body.appendChild(titleEl);
                body.appendChild(msgEl);
                wrap.appendChild(iconBox);
                wrap.appendChild(body);
                toast.appendChild(wrap);

                const closeBtn = document.createElement('button');
                closeBtn.type = 'button';
                closeBtn.setAttribute('aria-label', 'Tutup notifikasi');
                closeBtn.className = 'absolute top-2.5 right-2.5 p-1 rounded-lg text-[#717680] hover:text-[#141619] hover:bg-[#F8F7F3] cursor-pointer transition';
                closeBtn.innerHTML = '<svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>';
                toast.appendChild(closeBtn);

                const bar = document.createElement('div');
                bar.className = `absolute bottom-0 left-0 h-0.5 ${theme.bar} transition-all ease-linear`;
                bar.style.width = '100%';
                toast.appendChild(bar);

                toastContainer.appendChild(toast);

                let timer = null;
                let removed = false;
                const dismiss = () => {
                    if (removed) return;
                    removed = true;
                    clearTimeout(timer);
                    toast.classList.add('opacity-0', 'translate-y-2');
                    setTimeout(() => toast.remove(), 200);
                };

                closeBtn.addEventListener('click', dismiss);
                toast.addEventListener('mouseenter', () => {
                    clearTimeout(timer);
                    bar.style.transitionDuration = '0ms';
                });
                toast.addEventListener('mouseleave', () => {
                    if (durationMs > 0) {
                        bar.style.transitionDuration = '2200ms';
                        bar.style.width = '0%';
                        timer = setTimeout(dismiss, 2200);
                    }
                });

                requestAnimationFrame(() => {
                    toast.classList.remove('translate-y-2', 'opacity-0');
                    if (durationMs > 0) {
                        requestAnimationFrame(() => {
                            bar.style.transitionDuration = `${durationMs}ms`;
                            bar.style.width = '0%';
                        });
                        timer = setTimeout(dismiss, durationMs);
                    }
                });
            };

            // Trigger pop-up notifications from Laravel session flashes / validation errors
            document.querySelectorAll('#flash-toast-queue [data-toast-msg]').forEach((item, index) => {
                const msg = item.getAttribute('data-toast-msg');
                const type = item.getAttribute('data-toast-type') || 'info';
                const title = item.getAttribute('data-toast-title') || null;
                if (msg) {
                    setTimeout(() => window.satsetToast(msg, type, title, type === 'error' ? 6000 : 4500), index * 120);
                }
            });

            // Global In-App Confirmation Modal
            const confirmModal = document.getElementById('satset-confirm-modal');
            const confirmCard = document.getElementById('satset-confirm-card');
            const confirmTitleEl = document.getElementById('satset-confirm-title');
            const confirmMsgEl = document.getElementById('satset-confirm-message');
            const confirmIconWrap = document.getElementById('satset-confirm-icon-wrap');
            const confirmOkBtn = document.getElementById('satset-confirm-ok');
            const confirmCancelBtn = document.getElementById('satset-confirm-cancel');
            let pendingResolver = null;

            function closeConfirm(result) {
                if (!confirmModal) return;
                confirmModal.classList.add('opacity-0');
                confirmCard?.classList.add('scale-95');
                setTimeout(() => {
                    confirmModal.classList.add('hidden');
                    if (pendingResolver) {
                        const r = pendingResolver;
                        pendingResolver = null;
                        r(result);
                    }
                }, 140);
            }

            window.satsetConfirm = function (options = {}) {
                const opts = typeof options === 'string' ? { message: options } : options;
                if (!confirmModal) {
                    return Promise.resolve(true);
                }
                confirmTitleEl.textContent = opts.title || 'Konfirmasi Tindakan';
                confirmMsgEl.textContent = opts.message || 'Apakah Anda yakin ingin melanjutkan?';
                confirmOkBtn.textContent = opts.confirmText || 'Ya, Lanjutkan';
                confirmCancelBtn.textContent = opts.cancelText || 'Batal';

                if (opts.danger) {
                    confirmIconWrap.className = 'w-10 h-10 rounded-xl bg-rose-50 border border-rose-200 text-rose-600 flex items-center justify-center shrink-0';
                    confirmOkBtn.className = 'min-h-[38px] px-4 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold cursor-pointer transition';
                } else {
                    confirmIconWrap.className = 'w-10 h-10 rounded-xl bg-amber-50 border border-amber-200 text-amber-600 flex items-center justify-center shrink-0';
                    confirmOkBtn.className = 'min-h-[38px] px-4 py-1.5 rounded-lg bg-[#141619] hover:bg-[#272A30] text-white text-xs font-semibold cursor-pointer transition';
                }

                confirmModal.classList.remove('hidden');
                requestAnimationFrame(() => {
                    confirmModal.classList.remove('opacity-0');
                    confirmCard?.classList.remove('scale-95');
                    confirmOkBtn.focus();
                });

                return new Promise((resolve) => {
                    pendingResolver = resolve;
                });
            };

            confirmCancelBtn?.addEventListener('click', () => closeConfirm(false));
            confirmOkBtn?.addEventListener('click', () => closeConfirm(true));
            confirmModal?.addEventListener('click', (e) => {
                if (e.target === confirmModal) closeConfirm(false);
            });
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && pendingResolver) closeConfirm(false);
            });

            // Intercept any click on button[data-confirm] or submit on form[data-confirm]
            document.addEventListener('click', async (e) => {
                const btn = e.target.closest('button[data-confirm], a[data-confirm]');
                if (!btn) return;
                if (btn.dataset.confirmedOnce === '1') {
                    delete btn.dataset.confirmedOnce;
                    return;
                }
                e.preventDefault();
                const ok = await window.satsetConfirm({
                    title: btn.dataset.confirmTitle || 'Konfirmasi Tindakan',
                    message: btn.dataset.confirm,
                    confirmText: btn.dataset.confirmOk || 'Ya, Lanjutkan',
                    danger: btn.dataset.confirmDanger === '1',
                });
                if (!ok) return;

                if (btn.tagName === 'A' && btn.href) {
                    window.location.href = btn.href;
                    return;
                }
                const targetForm = btn.form || btn.closest('form');
                if (targetForm) {
                    targetForm.dataset.confirmedOnce = '1';
                    btn.dataset.confirmedOnce = '1';
                    if (typeof targetForm.requestSubmit === 'function') {
                        targetForm.requestSubmit(btn);
                    } else {
                        targetForm.submit();
                    }
                }
            });

            document.addEventListener('submit', async (e) => {
                const form = e.target;
                if (!form || !form.dataset || !form.dataset.confirm) return;
                if (form.dataset.confirmedOnce === '1') {
                    delete form.dataset.confirmedOnce;
                    return;
                }
                e.preventDefault();
                const ok = await window.satsetConfirm({
                    title: form.dataset.confirmTitle || 'Konfirmasi Tindakan',
                    message: form.dataset.confirm,
                    confirmText: form.dataset.confirmOk || 'Ya, Lanjutkan',
                    danger: form.dataset.confirmDanger === '1',
                });
                if (ok) {
                    form.dataset.confirmedOnce = '1';
                    form.submit();
                }
            });

            const toggleSidebarBtn = document.getElementById('btn-toggle-sidebar');
            const syncSidebarAria = () => {
                if (!toggleSidebarBtn) return;
                const isCollapsed = document.documentElement.getAttribute('data-sidebar') === 'collapsed';
                toggleSidebarBtn.setAttribute('aria-expanded', isCollapsed ? 'false' : 'true');
                toggleSidebarBtn.title = isCollapsed ? 'Lebarkan Sidebar' : 'Ciutkan Sidebar';
            };
            syncSidebarAria();
            toggleSidebarBtn?.addEventListener('click', () => {
                const currentlyCollapsed = document.documentElement.getAttribute('data-sidebar') === 'collapsed';
                if (currentlyCollapsed) {
                    document.documentElement.removeAttribute('data-sidebar');
                    localStorage.setItem('satset_sidebar_collapsed', '0');
                } else {
                    document.documentElement.setAttribute('data-sidebar', 'collapsed');
                    localStorage.setItem('satset_sidebar_collapsed', '1');
                }
                syncSidebarAria();
            });

            setInterval(async () => {
                if (document.visibilityState !== 'visible') return;
                try {
                    const res = await fetch('{{ route('admin.summary', [], false) }}', { headers: { Accept: 'application/json' } });
                    if (!res.ok) return;
                    const data = await res.json();
                    if (typeof data.handoff_count === 'undefined') return;
                    ['nav-handoff-badge', 'mobile-handoff-badge'].forEach((id) => {
                        const el = document.getElementById(id);
                        if (!el) return;
                        el.textContent = data.handoff_count;
                        el.classList.toggle('hidden', data.handoff_count <= 0);
                    });
                } catch {}
            }, 15000);
        })();
    </script>

    @stack('scripts')
</body>
</html>
