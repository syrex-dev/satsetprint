<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Antrean Print') — {{ config('app.name', 'Sat Set Print') }}</title>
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
    </style>
    @include('components.custom-select-assets')
</head>
<body class="bg-[#F5F4EF] text-[#141619] min-h-screen antialiased selection:bg-[#141619] selection:text-white">
    <div class="min-h-screen flex flex-col lg:flex-row">
        <!-- Desktop Sidebar -->
        <aside class="hidden lg:flex lg:w-64 lg:flex-col lg:justify-between bg-white border-r border-[#E3E1DA] shrink-0 h-screen sticky top-0">
            <div>
                <div class="h-16 px-5 border-b border-[#E3E1DA] flex items-center justify-between">
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 group">
                        <span class="w-9 h-9 rounded-lg bg-[#141619] text-white flex items-center justify-center shrink-0 transition group-hover:bg-[#272A30]">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M6 9V3h12v6"/>
                                <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                                <rect x="6" y="14" width="12" height="7" rx="1"/>
                            </svg>
                        </span>
                        <span class="leading-tight">
                            <span class="block font-bold text-sm tracking-tight text-[#141619]">Sat Set Print</span>
                            <span class="block text-[11px] font-medium text-[#717680]">Meja Operator</span>
                        </span>
                    </a>
                </div>

                <nav class="p-3 space-y-1 text-[13px]" aria-label="Menu utama">
                    <a href="{{ route('admin.dashboard') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-semibold transition {{ request()->routeIs('admin.dashboard') || request()->routeIs('admin.orders.*') ? 'bg-[#141619] text-white shadow-sm' : 'text-[#4B5058] hover:bg-[#F5F4EF] hover:text-[#141619]' }}">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="4" width="18" height="16" rx="2"/>
                            <path d="M7 9h10"/>
                            <path d="M7 13h6"/>
                            <path d="M7 17h4"/>
                        </svg>
                        <span>Antrean Print</span>
                    </a>

                    <a href="{{ route('admin.chats.index') }}"
                       class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-lg font-semibold transition {{ request()->routeIs('admin.chats.*') ? 'bg-[#141619] text-white shadow-sm' : 'text-[#4B5058] hover:bg-[#F5F4EF] hover:text-[#141619]' }}">
                        <span class="flex items-center gap-3">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                            </svg>
                            <span>Chat WA &amp; Handoff</span>
                        </span>
                        <span id="nav-handoff-badge" class="px-1.5 py-0.5 rounded-full text-[10px] font-mono font-bold bg-amber-500 text-white {{ ($handoffCount ?? 0) > 0 ? '' : 'hidden' }}">{{ $handoffCount ?? 0 }}</span>
                    </a>

                    <a href="{{ route('admin.reports.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-semibold transition {{ request()->routeIs('admin.reports.*') ? 'bg-[#141619] text-white shadow-sm' : 'text-[#4B5058] hover:bg-[#F5F4EF] hover:text-[#141619]' }}">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="18" y1="20" x2="18" y2="10"/>
                            <line x1="12" y1="20" x2="12" y2="4"/>
                            <line x1="6" y1="20" x2="6" y2="14"/>
                        </svg>
                        <span>Laporan &amp; Omzet</span>
                    </a>

                    <a href="{{ route('admin.tariffs.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-semibold transition {{ request()->routeIs('admin.tariffs.*') ? 'bg-[#141619] text-white shadow-sm' : 'text-[#4B5058] hover:bg-[#F5F4EF] hover:text-[#141619]' }}">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 2H2v10l9.29 9.29a2.4 2.4 0 0 0 3.42 0l6.58-6.58a2.4 2.4 0 0 0 0-3.42L12 2Z"/>
                            <path d="M7 7h.01"/>
                        </svg>
                        <span>Tarif &amp; Finishing</span>
                    </a>

                    <a href="{{ route('admin.settings.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-semibold transition {{ request()->routeIs('admin.settings.*') ? 'bg-[#141619] text-white shadow-sm' : 'text-[#4B5058] hover:bg-[#F5F4EF] hover:text-[#141619]' }}">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                        <span>Bot WA &amp; Pengaturan</span>
                    </a>
                </nav>
            </div>

            <div class="p-3 border-t border-[#E3E1DA] space-y-1">
                <a href="{{ route('public.home') }}" target="_blank"
                   class="w-full flex items-center justify-between px-3 py-2 text-xs font-semibold text-[#575B64] hover:text-[#141619] hover:bg-[#F5F4EF] rounded-lg transition">
                    <span>Halaman Pelanggan</span>
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>
                        <polyline points="15 3 21 3 21 9"/>
                        <line x1="10" y1="14" x2="21" y2="3"/>
                    </svg>
                </a>
                <a href="{{ route('admin.account.edit') }}"
                   class="px-3 py-2 flex items-center gap-2.5 rounded-lg transition {{ request()->routeIs('admin.account.*') ? 'bg-[#F5F4EF]' : 'hover:bg-[#F5F4EF]' }}">
                    <span class="w-8 h-8 rounded-full bg-[#EFEDE6] border border-[#E3E1DA] text-[#141619] text-xs font-bold flex items-center justify-center shrink-0">
                        {{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}
                    </span>
                    <div class="min-w-0">
                        <div class="text-xs font-semibold text-[#141619] truncate">{{ auth()->user()->name ?? 'Admin' }}</div>
                        <div class="text-[11px] text-[#717680] truncate">{{ auth()->user()->email ?? '' }}</div>
                    </div>
                </a>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full flex items-center gap-2 px-3 py-2 text-xs font-semibold text-[#575B64] hover:text-rose-700 hover:bg-rose-50 rounded-lg transition cursor-pointer">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                            <polyline points="16 17 21 12 16 7"/>
                            <line x1="21" y1="12" x2="9" y2="12"/>
                        </svg>
                        <span>Keluar Sesi</span>
                    </button>
                </form>
            </div>
        </aside>

        <!-- Mobile Top Bar -->
        <header class="lg:hidden sticky top-0 z-30 h-14 bg-white/95 backdrop-blur border-b border-[#E3E1DA] px-4 flex items-center justify-between">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 min-w-0">
                <span class="w-8 h-8 rounded-lg bg-[#141619] text-white flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M6 9V3h12v6"/>
                        <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                        <rect x="6" y="14" width="12" height="7" rx="1"/>
                    </svg>
                </span>
                <div class="min-w-0 leading-tight">
                    <span class="block text-sm font-bold text-[#141619] truncate">Sat Set Print</span>
                    <span class="block text-[10px] font-medium text-[#717680] truncate">@yield('title', 'Operator')</span>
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

        <!-- Main Workspace -->
        <main class="flex-1 min-w-0 px-4 py-4 sm:px-6 lg:px-8 lg:py-7 pb-24 lg:pb-10 max-w-6xl w-full mx-auto space-y-5">
            @if (session('success'))
                <div role="status" class="flash-alert flex items-start justify-between gap-3 px-4 py-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs font-medium">
                    <div class="flex items-start gap-2.5">
                        <svg class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                            <polyline points="22 4 12 14.01 9 11.01"/>
                        </svg>
                        <span>{{ session('success') }}</span>
                    </div>
                    <button type="button" onclick="this.closest('.flash-alert').remove()" class="text-emerald-700 hover:text-emerald-950 p-0.5 cursor-pointer" aria-label="Tutup notifikasi">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                </div>
            @endif

            @if (session('error'))
                <div role="alert" class="flash-alert flex items-start justify-between gap-3 px-4 py-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 text-xs font-medium">
                    <div class="flex items-start gap-2.5">
                        <svg class="w-4 h-4 text-rose-600 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"/>
                            <line x1="12" y1="8" x2="12" y2="12"/>
                            <line x1="12" y1="16" x2="12.01" y2="16"/>
                        </svg>
                        <span>{{ session('error') }}</span>
                    </div>
                    <button type="button" onclick="this.closest('.flash-alert').remove()" class="text-rose-700 hover:text-rose-950 p-0.5 cursor-pointer" aria-label="Tutup peringatan">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                </div>
            @endif

            @if ($errors->any())
                <div role="alert" class="flash-alert flex items-start justify-between gap-3 px-4 py-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 text-xs font-medium">
                    <div class="flex items-start gap-2.5">
                        <svg class="w-4 h-4 text-rose-600 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"/>
                            <line x1="12" y1="8" x2="12" y2="12"/>
                            <line x1="12" y1="16" x2="12.01" y2="16"/>
                        </svg>
                        <span>{{ $errors->first() }}</span>
                    </div>
                    <button type="button" onclick="this.closest('.flash-alert').remove()" class="text-rose-700 hover:text-rose-950 p-0.5 cursor-pointer" aria-label="Tutup pesan galat">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                </div>
            @endif

            @yield('content')
        </main>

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

    <script>
        (() => {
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
