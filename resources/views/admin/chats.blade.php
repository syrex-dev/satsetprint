@extends('layouts.admin')

@section('title', 'Chat WA & Handoff')

@section('content')
    @php
        $showThreadOnMobile = request()->filled('phone') && $selectedSession !== null;
    @endphp

    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-[#141619]">Chat WhatsApp &amp; Mode Admin</h1>
            <p class="text-xs sm:text-sm text-[#575B64] mt-0.5">Pantau obrolan bot, ambil alih balasan manual, atau aktifkan bot kembali dalam satu klik.</p>
        </div>

        <div class="inline-flex rounded-lg bg-white border border-[#E3E1DA] p-1 text-xs self-start sm:self-auto">
            <a href="{{ route('admin.chats.index', ['filter' => 'all']) }}"
               class="px-3 py-1.5 rounded-md font-semibold transition {{ ($filter ?? 'all') === 'all' ? 'bg-[#141619] text-white' : 'text-[#575B64] hover:text-[#141619]' }}">
                Semua
            </a>
            <a href="{{ route('admin.chats.index', ['filter' => 'handoff']) }}"
               class="px-3 py-1.5 rounded-md font-semibold transition {{ ($filter ?? 'all') === 'handoff' ? 'bg-amber-500 text-white' : 'text-[#575B64] hover:text-[#141619]' }}">
                Butuh Admin
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 lg:gap-5 items-start">
        <!-- Session List -->
        <section id="chat-session-list" class="lg:col-span-4 bg-white border border-[#E3E1DA] rounded-xl overflow-hidden {{ $showThreadOnMobile ? 'hidden lg:block' : 'block' }}">
            <div class="px-4 py-3 border-b border-[#E3E1DA] bg-[#F8F7F3] space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-[#575B64]">Percakapan Terbaru</span>
                    <span class="text-[11px] font-mono text-[#717680]">{{ $sessions->count() }}</span>
                </div>
                <input id="chat-session-search" type="search" placeholder="Cari nama atau nomor WA..."
                       class="w-full min-h-[34px] px-3 py-1 rounded-lg bg-white border border-[#DBD8CE] text-xs text-[#141619] placeholder:text-[#8B909B] focus:outline-none focus:border-[#141619]">
            </div>
            <div class="divide-y divide-[#EFECE5] max-h-[65vh] lg:max-h-[560px] overflow-y-auto">
                @forelse ($sessions as $sess)
                    @php $isSelected = $selectedSession && $selectedSession->id === $sess->id; @endphp
                    <a href="{{ route('admin.chats.index', ['phone' => $sess->phone]) }}"
                       data-chat-search="{{ strtolower(($sess->customer_name ?: 'pelanggan') . ' ' . $sess->phone . ' ' . ($sess->activeOrder?->order_code ?? '')) }}"
                       class="chat-session-item block px-4 py-3.5 transition {{ $isSelected ? 'bg-[#F5F4EF] border-l-[3px] border-[#141619]' : 'hover:bg-[#FAF9F5]' }}">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-sm text-[#141619] truncate">{{ $sess->customer_name ?: 'Pelanggan' }}</span>
                            @if ($sess->isHumanHandoffActive())
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200 shrink-0">Mode Admin</span>
                            @endif
                        </div>
                        <div class="flex items-center justify-between gap-2 mt-1">
                            <span class="text-xs text-[#575B64] font-mono">+{{ $sess->phone }}</span>
                            @if ($sess->last_message_at)
                                <span class="text-[10px] font-mono tabular-nums text-[#8B909B]">{{ $sess->last_message_at->format('H:i') }}</span>
                            @endif
                        </div>
                        @if ($sess->activeOrder)
                            <div class="text-[11px] font-mono font-semibold text-[#0F62FE] mt-1">
                                Order #{{ $sess->activeOrder->order_code }}
                            </div>
                        @endif
                    </a>
                @empty
                    <div class="p-8 text-center text-xs text-[#717680]">Belum ada sesi chat WhatsApp.</div>
                @endforelse
            </div>
        </section>

        <!-- Conversation Panel -->
        <section id="chat-thread-panel" class="lg:col-span-8 bg-white border border-[#E3E1DA] rounded-xl flex flex-col min-h-[70vh] lg:min-h-[600px] overflow-hidden {{ $showThreadOnMobile ? 'flex' : 'hidden lg:flex' }}">
            @if ($selectedSession)
                <div class="px-4 py-3 border-b border-[#E3E1DA] bg-[#F8F7F3] flex flex-wrap items-center justify-between gap-2.5">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <button type="button" onclick="showMobileChatList()"
                                class="lg:hidden inline-flex items-center justify-center w-8 h-8 rounded-lg bg-white border border-[#DBD8CE] text-[#141619] shrink-0 cursor-pointer"
                                aria-label="Kembali ke daftar chat">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                        </button>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-[#141619] text-sm truncate">{{ $selectedSession->customer_name ?: 'Pelanggan' }}</span>
                                @if ($selectedSession->isHumanHandoffActive())
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200 shrink-0">Mode Admin</span>
                                @else
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 shrink-0">Bot Aktif</span>
                                @endif
                            </div>
                            @php
                                $stateLabels = [
                                    'IDLE' => 'Siap Melayani',
                                    'AWAITING_OPTIONS' => 'Menunggu Pilihan Cetak',
                                    'AWAITING_REVISION_OPTIONS' => 'Menunggu Revisi Pilihan',
                                    'AWAITING_DELIVERY_LOCATION' => 'Menunggu Titik Antar',
                                    'AWAITING_FINAL_CONFIRM' => 'Menunggu Konfirmasi Final',
                                    'AWAITING_PAYMENT_PROOF' => 'Menunggu Bukti Bayar',
                                    'HUMAN_HANDOFF' => 'Sedang Ditangani Admin',
                                ];
                                $readableState = $stateLabels[$selectedSession->state] ?? 'Aktif';
                            @endphp
                            <div class="text-[11px] font-mono text-[#575B64] truncate">+{{ $selectedSession->phone }} &bull; <span class="font-sans font-medium">{{ $readableState }}</span></div>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 flex-wrap">
                        @if ($selectedSession->activeOrder)
                            <a href="{{ route('admin.orders.show', $selectedSession->activeOrder) }}"
                               class="min-h-[34px] inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-white hover:bg-[#EFEDE6] border border-[#DBD8CE] text-xs font-mono font-bold text-[#0F62FE] transition">
                                <span>Order #{{ $selectedSession->activeOrder->order_code }}</span>
                            </a>
                        @endif
                        <a href="{{ route('admin.orders.create', ['name' => $selectedSession->customer_name, 'phone' => $selectedSession->phone]) }}"
                           class="min-h-[34px] inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-[#141619] hover:bg-[#272A30] text-white text-xs font-semibold transition">
                            <span>+ Buat Order</span>
                        </a>
                        @if ($selectedSession->isHumanHandoffActive())
                            <form action="{{ route('admin.chats.resume-bot', $selectedSession) }}" method="POST">
                                @csrf
                                <button type="submit" class="min-h-[34px] px-3 py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200 text-xs font-semibold cursor-pointer transition">
                                    Aktifkan Bot Kembali
                                </button>
                            </form>
                        @endif
                        <a href="https://wa.me/{{ $selectedSession->phone }}" target="_blank"
                           class="min-h-[34px] inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white hover:bg-[#EFEDE6] border border-[#DBD8CE] text-xs font-semibold text-[#141619] transition">
                            <span>Buka di WA</span>
                            <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>
                                <polyline points="15 3 21 3 21 9"/>
                                <line x1="10" y1="14" x2="21" y2="3"/>
                            </svg>
                        </a>
                    </div>
                </div>

                <div id="chat-scroll-container" class="flex-1 p-4 space-y-3 overflow-y-auto max-h-[48vh] lg:max-h-[420px] bg-[#F5F4EF]/70">
                    @forelse ($logs as $log)
                        <div class="flex {{ $log->direction === 'IN' ? 'justify-start' : 'justify-end' }}">
                            @php
                                $bubbleClass = match ($log->direction) {
                                    'IN' => 'bg-white border border-[#E3E1DA] text-[#141619]',
                                    'ADMIN' => 'bg-[#141619] text-white',
                                    default => 'bg-[#E9EEF5] border border-[#D4DCE8] text-[#1E293B]',
                                };
                                $senderLabel = match ($log->direction) {
                                    'IN' => $log->sender_name ?: 'Pelanggan',
                                    'ADMIN' => 'Admin',
                                    default => 'Bot',
                                };
                            @endphp
                            <div class="max-w-[85%] sm:max-w-[75%] rounded-2xl px-3.5 py-2.5 text-xs leading-relaxed whitespace-pre-line break-words {{ $bubbleClass }}">
                                <div class="text-[10px] opacity-70 mb-1 font-semibold flex items-center gap-1.5">
                                    <span>{{ $senderLabel }}</span>
                                    <span>&bull;</span>
                                    <span class="font-mono tabular-nums">{{ $log->created_at->format('H:i') }}</span>
                                </div>
                                {{ $log->message }}
                            </div>
                        </div>
                    @empty
                        <div class="py-10 text-center text-xs text-[#717680]">Belum ada riwayat pesan pada sesi ini.</div>
                    @endforelse
                </div>

                <form action="{{ route('admin.chats.reply', $selectedSession) }}" method="POST" class="p-3.5 border-t border-[#E3E1DA] bg-white space-y-2.5">
                    @csrf
                    <div class="flex gap-2">
                        <input type="text" name="message" required placeholder="Ketik balasan WhatsApp ke pelanggan..."
                               class="flex-1 min-h-[42px] px-3.5 py-2 rounded-xl bg-[#F8F7F3] border border-[#DBD8CE] text-xs sm:text-sm text-[#141619] placeholder:text-[#8B909B] focus:bg-white focus:outline-none focus:border-[#141619] transition">
                        <button type="submit" class="min-h-[42px] px-4 py-2 rounded-xl bg-[#141619] hover:bg-[#272A30] text-white font-semibold text-xs cursor-pointer transition shrink-0">
                            Kirim WA
                        </button>
                    </div>
                    <label class="inline-flex items-center gap-2 text-[11px] text-[#575B64] cursor-pointer select-none">
                        <input type="checkbox" name="resume_bot" value="1" class="w-4 h-4 rounded border-[#DBD8CE] text-[#141619] focus:ring-[#141619]">
                        <span>Aktifkan bot otomatis kembali setelah mengirim pesan ini</span>
                    </label>
                </form>
            @else
                <div class="flex-1 flex items-center justify-center text-xs text-[#717680] p-8 text-center">
                    Pilih salah satu percakapan pelanggan untuk melihat riwayat dan membalas pesan.
                </div>
            @endif
        </section>
    </div>
@endsection

@push('scripts')
<script>
(() => {
    const scrollBox = document.getElementById('chat-scroll-container');
    if (scrollBox) {
        scrollBox.scrollTop = scrollBox.scrollHeight;
    }

    @if ($selectedSession)
    let lastCount = {{ $logs->count() }};
    let lastId = {{ $logs->last()?->id ?? 0 }};

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    setInterval(async () => {
        if (document.visibilityState !== 'visible' || !scrollBox) return;
        try {
            const res = await fetch('{{ route('admin.chats.messages', $selectedSession, false) }}', { headers: { Accept: 'application/json' } });
            if (!res.ok) return;
            const data = await res.json();
            const msgs = data.messages || [];
            const latestId = msgs.length ? msgs[msgs.length - 1].id : 0;
            if (msgs.length === lastCount && latestId === lastId) return;

            lastCount = msgs.length;
            lastId = latestId;
            const nearBottom = (scrollBox.scrollHeight - scrollBox.scrollTop - scrollBox.clientHeight) < 80;

            scrollBox.innerHTML = msgs.map((m) => {
                const isIn = m.direction === 'IN';
                const bubbleCls = isIn
                    ? 'bg-white border border-[#E3E1DA] text-[#141619]'
                    : (m.direction === 'ADMIN'
                        ? 'bg-[#141619] text-white'
                        : 'bg-[#E9EEF5] border border-[#D4DCE8] text-[#1E293B]');
                return `<div class="flex ${isIn ? 'justify-start' : 'justify-end'}">
                    <div class="max-w-[85%] sm:max-w-[75%] rounded-2xl px-3.5 py-2.5 text-xs leading-relaxed whitespace-pre-line break-words ${bubbleCls}">
                        <div class="text-[10px] opacity-70 mb-1 font-semibold flex items-center gap-1.5">
                            <span>${escapeHtml(m.sender_name)}</span>
                            <span>&bull;</span>
                            <span class="font-mono tabular-nums">${escapeHtml(m.time)}</span>
                        </div>
                        ${escapeHtml(m.message)}
                    </div>
                </div>`;
            }).join('');

            if (nearBottom) {
                scrollBox.scrollTop = scrollBox.scrollHeight;
            }
        } catch {}
    }, 8000);
    @endif
})();

function showMobileChatList() {
    document.getElementById('chat-session-list')?.classList.remove('hidden');
    const thread = document.getElementById('chat-thread-panel');
    if (thread) {
        thread.classList.add('hidden');
        thread.classList.remove('flex');
    }
}

document.getElementById('chat-session-search')?.addEventListener('input', (e) => {
    const q = (e.target.value || '').toLowerCase().trim();
    document.querySelectorAll('.chat-session-item').forEach((item) => {
        const hay = item.dataset.chatSearch || '';
        item.classList.toggle('hidden', q !== '' && !hay.includes(q));
    });
});
</script>
@endpush
