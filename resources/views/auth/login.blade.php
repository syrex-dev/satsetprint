<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk Operator — Sat Set Print</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700|jetbrains-mono:500,600" rel="stylesheet">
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
        .cutting-mat-bg {
            background-color: #F5F4EF;
            background-image:
                linear-gradient(to right, rgba(20, 22, 25, 0.035) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(20, 22, 25, 0.035) 1px, transparent 1px);
            background-size: 28px 28px;
        }
    </style>
</head>
<body class="cutting-mat-bg text-[#141619] min-h-screen flex items-center justify-center p-4 antialiased">
    <div class="w-full max-w-sm">
        <div class="bg-white border border-[#E3E1DA] rounded-2xl p-6 sm:p-7 shadow-[0_12px_32px_-16px_rgba(20,22,25,0.14)] space-y-6">
            <div class="flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-[#141619] text-white flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M6 9V3h12v6"/>
                        <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                        <rect x="6" y="14" width="12" height="7" rx="1"/>
                    </svg>
                </div>
                <div>
                    <h1 class="text-lg font-bold tracking-tight text-[#141619]">Sat Set Print</h1>
                    <p class="text-xs text-[#575B64]">Meja Kerja Antrean Print &amp; Bot WhatsApp</p>
                </div>
            </div>

            @if ($errors->any())
                <div role="alert" class="flex items-start gap-2.5 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 text-xs font-medium">
                    <svg class="w-4 h-4 text-rose-600 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"/>
                        <line x1="12" y1="8" x2="12" y2="12"/>
                        <line x1="12" y1="16" x2="12.01" y2="16"/>
                    </svg>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form action="{{ route('login.post') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="block text-xs font-semibold text-[#141619] mb-1.5">Email Operator</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="admin@satsetprint.local"
                           required autofocus autocomplete="email" inputmode="email"
                           class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl bg-[#F8F7F3] border border-[#DBD8CE] text-sm text-[#141619] placeholder:text-[#8B909B] focus:bg-white focus:outline-none focus:border-[#141619] focus:ring-2 focus:ring-[#141619]/10 transition">
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold text-[#141619] mb-1.5">Kata Sandi</label>
                    <div class="relative">
                        <input id="password" type="password" name="password" required autocomplete="current-password"
                               class="w-full min-h-[44px] pl-3.5 pr-11 py-2.5 rounded-xl bg-[#F8F7F3] border border-[#DBD8CE] text-sm text-[#141619] placeholder:text-[#8B909B] focus:bg-white focus:outline-none focus:border-[#141619] focus:ring-2 focus:ring-[#141619]/10 transition">
                        <button type="button" id="toggle-password"
                                aria-label="Tampilkan kata sandi"
                                class="absolute inset-y-0 right-0 px-3 flex items-center text-[#717680] hover:text-[#141619] cursor-pointer">
                            <svg id="icon-eye-open" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                            <svg id="icon-eye-closed" class="w-4 h-4 hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/>
                                <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/>
                                <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/>
                                <line x1="2" y1="2" x2="22" y2="22"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <label class="flex items-center gap-2.5 text-xs text-[#575B64] select-none cursor-pointer">
                    <input type="checkbox" name="remember" class="w-4 h-4 rounded border-[#DBD8CE] text-[#141619] focus:ring-[#141619]">
                    <span>Ingat sesi masuk di perangkat ini</span>
                </label>

                <button type="submit" class="w-full min-h-[44px] py-2.5 px-4 rounded-xl bg-[#141619] hover:bg-[#272A30] active:scale-[0.99] text-white font-semibold text-sm transition cursor-pointer">
                    Masuk Dashboard
                </button>
            </form>
        </div>

        <p class="text-center text-[11px] text-[#717680] mt-4 font-mono">
            Sat Set Print &bull; Panel Kasir &amp; Produksi
        </p>
    </div>

    <script>
        (() => {
            const btn = document.getElementById('toggle-password');
            const input = document.getElementById('password');
            const eyeOpen = document.getElementById('icon-eye-open');
            const eyeClosed = document.getElementById('icon-eye-closed');
            btn?.addEventListener('click', () => {
                const isHidden = input.type === 'password';
                input.type = isHidden ? 'text' : 'password';
                eyeOpen.classList.toggle('hidden', isHidden);
                eyeClosed.classList.toggle('hidden', !isHidden);
            });
        })();
    </script>
</body>
</html>
