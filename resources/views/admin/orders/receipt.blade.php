<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nota #{{ $order->order_code }} — {{ $setting->store_name ?: 'Sat Set Print' }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,600,700|jetbrains-mono:500,700" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }
        .mono { font-family: 'JetBrains Mono', ui-monospace, monospace; }
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; padding: 0 !important; }
            .receipt-sheet { border: none !important; box-shadow: none !important; max-width: 80mm !important; width: 100% !important; margin: 0 auto !important; padding: 8px !important; }
        }
    </style>
</head>
<body class="bg-[#F5F4EF] text-[#141619] min-h-screen p-4 sm:p-8">
    <div class="no-print max-w-sm mx-auto mb-4 flex items-center justify-between gap-2">
        <a href="{{ route('admin.orders.show', $order) }}" class="px-3 py-2 rounded-lg bg-white border border-[#DBD8CE] text-xs font-semibold text-[#141619] hover:bg-[#F8F7F3]">
            &larr; Kembali ke Order
        </a>
        <button type="button" onclick="window.print()" class="px-4 py-2 rounded-lg bg-[#141619] hover:bg-[#272A30] text-white text-xs font-semibold cursor-pointer">
            Cetak Nota
        </button>
    </div>

    <div class="receipt-sheet max-w-sm mx-auto bg-white border border-[#E3E1DA] rounded-xl p-5 shadow-sm text-xs space-y-3.5">
        <div class="text-center border-b border-dashed border-[#C9C5B9] pb-3 space-y-0.5">
            <h1 class="text-base font-bold tracking-tight uppercase">{{ $setting->store_name ?: 'Sat Set Print' }}</h1>
            @if ($setting->store_address)
                <p class="text-[11px] text-[#575B64]">{{ $setting->store_address }}</p>
            @endif
            @if ($setting->business_hours)
                <p class="text-[11px] text-[#575B64]">Jam Buka: {{ $setting->business_hours }}</p>
            @endif
        </div>

        <div class="space-y-1 border-b border-dashed border-[#C9C5B9] pb-3">
            <div class="flex justify-between">
                <span class="text-[#575B64]">Kode Order</span>
                <span class="mono font-bold">#{{ $order->order_code }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-[#575B64]">Tanggal</span>
                <span class="mono">{{ $order->created_at->format('d/m/Y H:i') }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-[#575B64]">Pelanggan</span>
                <span class="font-semibold">{{ $order->customer_name }}</span>
            </div>
            @if ($order->customer_phone !== 'WALKIN')
                <div class="flex justify-between">
                    <span class="text-[#575B64]">WhatsApp</span>
                    <span class="mono">+{{ $order->customer_phone }}</span>
                </div>
            @endif
        </div>

        <div class="space-y-2 border-b border-dashed border-[#C9C5B9] pb-3">
            <div class="font-bold uppercase text-[10px] tracking-wider text-[#575B64]">Rincian Cetak</div>
            <div class="flex justify-between gap-2">
                <div>
                    <div class="font-semibold">{{ $order->colorLabel() }} {{ $order->paper_size }}</div>
                    <div class="text-[11px] text-[#575B64]">{{ $order->total_pages }} halaman &times; {{ $order->copies }} rangkap</div>
                    @if ($order->binding_type !== 'NONE')
                        <div class="text-[11px] text-[#575B64]">Finishing: {{ $order->bindingLabel() }}</div>
                    @endif
                </div>
                <div class="mono font-bold text-right">
                    Rp {{ number_format($order->effectivePrice(), 0, ',', '.') }}
                </div>
            </div>

            @if ($order->files->isNotEmpty())
                <div class="pt-1 space-y-0.5 text-[11px] text-[#575B64]">
                    @foreach ($order->files as $file)
                        <div class="flex justify-between gap-2">
                            <span class="truncate">{{ $file->original_name }}</span>
                            <span class="mono shrink-0">{{ $file->page_count }} hal</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="space-y-1.5 border-b border-dashed border-[#C9C5B9] pb-3">
            <div class="flex justify-between text-sm font-bold">
                <span>TOTAL</span>
                <span class="mono">Rp {{ number_format($order->effectivePrice(), 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between text-[11px]">
                <span class="text-[#575B64]">Pembayaran</span>
                <span class="font-bold uppercase">{{ $order->payment_status->label() }}</span>
            </div>
            <div class="flex justify-between text-[11px]">
                <span class="text-[#575B64]">Pengambilan</span>
                <span class="font-semibold text-right">{{ $order->campusLabel() }}</span>
            </div>
            @if ($order->pickup_method === 'DELIVERY' && $order->delivery_address)
                <div class="flex justify-between gap-2 text-[11px]">
                    <span class="text-[#575B64] shrink-0">Titik Temu</span>
                    <span class="font-medium text-right">{{ $order->delivery_address }}</span>
                </div>
            @endif
            @if ($order->pickup_method === 'DELIVERY' && $order->delivery_fee > 0)
                <div class="flex justify-between text-[11px]">
                    <span class="text-[#575B64]">Ongkir Antar</span>
                    <span class="mono font-semibold">Rp {{ number_format($order->delivery_fee, 0, ',', '.') }}</span>
                </div>
            @endif
            <div class="flex justify-between text-[11px]">
                <span class="text-[#575B64]">Status</span>
                <span class="font-semibold">{{ $order->status->label() }}</span>
            </div>
        </div>

        <div class="text-center text-[11px] text-[#575B64] pt-1 space-y-1">
            <p>Simpan nota ini untuk pengambilan dokumen.</p>
            <p class="mono text-[10px]">Lacak order: {{ url('/?code=' . $order->order_code) }}</p>
        </div>
    </div>
</body>
</html>
