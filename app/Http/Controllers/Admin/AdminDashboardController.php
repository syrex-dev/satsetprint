<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\PrintFile;
use App\Models\PrintOption;
use App\Models\PrintOrder;
use App\Models\PrintTariff;
use App\Models\Setting;
use App\Models\WaChatSession;
use App\Services\PdfPageCounterService;
use App\Services\PriceCalculatorService;
use App\Services\WhatsAppBotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdminDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'active');
        $search = trim((string) $request->query('q', ''));

        $query = PrintOrder::withCount('files')->latest('id');

        if ($status === 'active') {
            $query->whereIn('status', [
                OrderStatus::PENDING_CONFIRMATION->value,
                OrderStatus::QUEUED->value,
                OrderStatus::PRINTING->value,
                OrderStatus::READY->value,
            ]);
        } elseif ($status === 'WAITING_VERIFICATION') {
            $query->where('payment_status', PaymentStatus::WAITING_VERIFICATION->value)
                ->where('status', '!=', OrderStatus::CANCELLED->value);
        } elseif ($status === 'DELIVERY') {
            $query->where('pickup_method', 'DELIVERY')
                ->whereNotIn('status', [OrderStatus::DRAFT->value, OrderStatus::COMPLETED->value, OrderStatus::CANCELLED->value]);
        } elseif ($status !== 'all' && OrderStatus::tryFrom($status)) {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $escaped = addcslashes($search, '%_\\');
            $query->where(function ($q) use ($escaped) {
                $q->where('order_code', 'like', "%{$escaped}%")
                    ->orWhere('customer_name', 'like', "%{$escaped}%")
                    ->orWhere('customer_phone', 'like', "%{$escaped}%")
                    ->orWhere('delivery_campus', 'like', "%{$escaped}%")
                    ->orWhere('delivery_address', 'like', "%{$escaped}%");
            });
        }

        $orders = $query->paginate(20)->withQueryString();
        $metrics = $this->computeMetrics();

        return view('admin.dashboard', [
            'orders' => $orders,
            'metrics' => $metrics,
            'statusFilter' => $status,
            'search' => $search,
        ]);
    }

    public function summary(): JsonResponse
    {
        return response()->json($this->computeMetrics());
    }

    public function createOrder(): View
    {
        return view('admin.orders.create', [
            'tariffs' => PrintTariff::where('is_active', true)->get(),
            'paperOptions' => PrintOption::activeFor(PrintOption::GROUP_PAPER),
            'colorOptions' => PrintOption::activeFor(PrintOption::GROUP_COLOR),
            'bindingOptions' => PrintOption::activeFor(PrintOption::GROUP_BINDING),
        ]);
    }

    public function storeOrder(
        Request $request,
        PdfPageCounterService $pageCounter,
        PriceCalculatorService $calculator,
        WhatsAppBotService $waBot,
    ): RedirectResponse {
        $maxKb = max(1024, (int) config('satset.upload.max_file_size_mb', 25) * 1024);
        $validPapers = PrintOption::codesFor(PrintOption::GROUP_PAPER);
        $validColors = PrintOption::codesFor(PrintOption::GROUP_COLOR);
        $validBindings = array_values(array_unique(array_merge(['NONE'], PrintOption::codesFor(PrintOption::GROUP_BINDING))));
        $validCampuses = array_values(array_unique(array_merge(['OTHER'], PrintOption::codesFor(PrintOption::GROUP_DELIVERY))));

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
            'paper_size' => ['required', 'string', Rule::in($validPapers)],
            'color_mode' => ['required', 'string', Rule::in($validColors)],
            'copies' => ['required', 'integer', 'min:1', 'max:500'],
            'binding_type' => ['required', 'string', Rule::in($validBindings)],
            'pickup_method' => ['required', 'string', 'in:PICKUP,DELIVERY'],
            'delivery_campus' => ['nullable', 'string', Rule::in($validCampuses)],
            'delivery_fee' => ['nullable', 'integer', 'min:0'],
            'delivery_address' => ['nullable', 'string', 'max:500'],
            'status' => ['required', 'string', 'in:PENDING_CONFIRMATION,QUEUED,PRINTING,READY'],
            'payment_status' => ['required', 'string', 'in:UNPAID,PAID'],
            'manual_pages' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'final_price' => ['nullable', 'integer', 'min:0'],
            'final_cost' => ['nullable', 'integer', 'min:0'],
            'admin_note' => ['nullable', 'string', 'max:1000'],
            'notify_wa' => ['nullable', 'boolean'],
            'files' => ['nullable', 'array', 'max:10'],
            'files.*' => ['file', "max:{$maxKb}", 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,webp,gif,txt,rtf'],
        ]);

        $rawPhone = trim((string) ($validated['customer_phone'] ?? ''));
        $normalizedPhone = $rawPhone !== '' ? $waBot->normalizePhone($rawPhone) : 'WALKIN';
        if ($normalizedPhone === '') {
            $normalizedPhone = 'WALKIN';
        }

        $statusEnum = OrderStatus::from($validated['status']);
        $order = PrintOrder::create([
            'order_code' => PrintOrder::generateOrderCode(),
            'customer_name' => trim($validated['customer_name']),
            'customer_phone' => $normalizedPhone,
            'paper_size' => $validated['paper_size'],
            'color_mode' => $validated['color_mode'],
            'copies' => $validated['copies'],
            'binding_type' => $validated['binding_type'],
            'pickup_method' => $validated['pickup_method'],
            'delivery_campus' => $validated['pickup_method'] === 'DELIVERY' ? ($validated['delivery_campus'] ?? 'POLTEKMI') : null,
            'delivery_fee' => $validated['pickup_method'] === 'DELIVERY' ? (int) ($validated['delivery_fee'] ?? 0) : 0,
            'delivery_address' => $validated['pickup_method'] === 'DELIVERY' ? ($validated['delivery_address'] ?? null) : null,
            'total_pages' => 0,
            'estimated_price' => 0,
            'cost_total' => 0,
            'final_cost' => $validated['final_cost'] ?? null,
            'final_price' => $validated['final_price'] ?? null,
            'payment_status' => PaymentStatus::from($validated['payment_status']),
            'status' => $statusEnum,
            'admin_note' => $validated['admin_note'] ?? null,
            'confirmed_at' => now(),
            'printed_at' => $statusEnum === OrderStatus::PRINTING ? now() : null,
            'ready_at' => $statusEnum === OrderStatus::READY ? now() : null,
        ]);

        $uploadedFiles = $request->file('files', []);
        foreach ($uploadedFiles as $file) {
            if (! $file) {
                continue;
            }
            $ext = $this->resolveSafeUploadExtension($file);
            $originalName = $this->sanitizeDownloadName($file->getClientOriginalName(), $ext);
            $storedPath = $file->storeAs("print-files/{$order->order_code}", Str::uuid().'.'.$ext, 'local');
            $absolutePath = Storage::disk('local')->path($storedPath);
            $counted = $pageCounter->count($absolutePath, $ext, $file->getMimeType());

            PrintFile::create([
                'print_order_id' => $order->id,
                'original_name' => $originalName,
                'stored_path' => $storedPath,
                'mime_type' => $file->getMimeType(),
                'extension' => $ext,
                'file_size' => $file->getSize() ?: 0,
                'page_count' => $counted['pages'],
                'is_page_count_estimated' => $counted['estimated'],
            ]);
        }

        $overridePages = ! empty($validated['manual_pages']) ? (int) $validated['manual_pages'] : null;
        if ($overridePages === null && empty($uploadedFiles)) {
            $overridePages = 1;
        }
        $overrideDeliveryFee = $request->filled('delivery_fee') ? (int) $validated['delivery_fee'] : null;
        $calculator->recalculate($order, $overridePages, $overrideDeliveryFee);
        $order->refresh();

        $msg = "Order manual #{$order->order_code} berhasil dibuat.";
        if ($request->boolean('notify_wa') && $normalizedPhone !== 'WALKIN') {
            if ($waBot->notifyOrderStatus($order)) {
                $msg .= ' Notifikasi WA terkirim ke pelanggan.';
            }
        }

        return redirect()->route('admin.orders.show', $order)->with('success', $msg);
    }

    public function showOrder(PrintOrder $order): View
    {
        $order->load(['files', 'chatLogs' => fn ($q) => $q->latest('id')->limit(30)]);

        return view('admin.orders.show', [
            'order' => $order,
            'paperOptions' => PrintOption::activeFor(PrintOption::GROUP_PAPER),
            'colorOptions' => PrintOption::activeFor(PrintOption::GROUP_COLOR),
            'bindingOptions' => PrintOption::activeFor(PrintOption::GROUP_BINDING),
        ]);
    }

    public function receipt(PrintOrder $order): View
    {
        $order->load('files');

        return view('admin.orders.receipt', [
            'order' => $order,
            'setting' => Setting::current(),
        ]);
    }

    public function addFiles(
        Request $request,
        PrintOrder $order,
        PdfPageCounterService $pageCounter,
        PriceCalculatorService $calculator,
    ): RedirectResponse {
        $maxKb = max(1024, (int) config('satset.upload.max_file_size_mb', 25) * 1024);

        $request->validate([
            'files' => ['required', 'array', 'min:1', 'max:10'],
            'files.*' => ['required', 'file', "max:{$maxKb}", 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,webp,gif,txt,rtf'],
        ]);

        $added = 0;
        foreach ($request->file('files', []) as $file) {
            $ext = $this->resolveSafeUploadExtension($file);
            $originalName = $this->sanitizeDownloadName($file->getClientOriginalName(), $ext);
            $storedPath = $file->storeAs("print-files/{$order->order_code}", Str::uuid().'.'.$ext, 'local');
            $absolutePath = Storage::disk('local')->path($storedPath);
            $counted = $pageCounter->count($absolutePath, $ext, $file->getMimeType());

            PrintFile::create([
                'print_order_id' => $order->id,
                'original_name' => $originalName,
                'stored_path' => $storedPath,
                'mime_type' => $file->getMimeType(),
                'extension' => $ext,
                'file_size' => $file->getSize() ?: 0,
                'page_count' => $counted['pages'],
                'is_page_count_estimated' => $counted['estimated'],
            ]);
            $added++;
        }

        $calculator->recalculate($order);

        return back()->with('success', "{$added} file baru ditambahkan ke order #{$order->order_code} dan harga dihitung ulang.");
    }

    public function destroyFile(PrintOrder $order, PrintFile $file, PriceCalculatorService $calculator): RedirectResponse
    {
        abort_unless($file->print_order_id === $order->id, 404);

        Storage::disk('local')->delete($file->stored_path);
        $name = $file->original_name;
        $file->delete();

        $calculator->recalculate($order);

        return back()->with('success', "File \"{$name}\" dihapus dari order #{$order->order_code} dan harga dihitung ulang.");
    }

    public function updateStatus(Request $request, PrintOrder $order, WhatsAppBotService $waBot): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:PENDING_CONFIRMATION,QUEUED,PRINTING,READY,COMPLETED,CANCELLED'],
            'notify_wa' => ['nullable', 'boolean'],
        ]);

        $newStatus = OrderStatus::from($validated['status']);
        $updates = ['status' => $newStatus];

        if ($newStatus === OrderStatus::PRINTING && ! $order->printed_at) {
            $updates['printed_at'] = now();
        } elseif ($newStatus === OrderStatus::READY && ! $order->ready_at) {
            $updates['ready_at'] = now();
        } elseif ($newStatus === OrderStatus::COMPLETED && ! $order->completed_at) {
            $updates['completed_at'] = now();
            $updates['payment_status'] = PaymentStatus::PAID;
        }

        $order->update($updates);
        $order->refresh();

        $notified = false;
        if ($request->boolean('notify_wa', true) && $order->customer_phone !== 'WALKIN') {
            $notified = $waBot->notifyOrderStatus($order);
        }

        $msg = "Status order #{$order->order_code} diperbarui menjadi {$newStatus->label()}.";
        if ($notified) {
            $msg .= ' Notifikasi WA terkirim ke pelanggan.';
        }

        return back()->with('success', $msg);
    }

    public function updateDetails(Request $request, PrintOrder $order, PriceCalculatorService $calculator): RedirectResponse
    {
        $validPapers = PrintOption::codesFor(PrintOption::GROUP_PAPER);
        $validColors = PrintOption::codesFor(PrintOption::GROUP_COLOR);
        $validBindings = array_values(array_unique(array_merge(['NONE'], PrintOption::codesFor(PrintOption::GROUP_BINDING))));
        $validCampuses = array_values(array_unique(array_merge(['OTHER'], PrintOption::codesFor(PrintOption::GROUP_DELIVERY))));

        $validated = $request->validate([
            'paper_size' => ['required', 'string', Rule::in($validPapers)],
            'color_mode' => ['required', 'string', Rule::in($validColors)],
            'copies' => ['required', 'integer', 'min:1', 'max:500'],
            'binding_type' => ['required', 'string', Rule::in($validBindings)],
            'pickup_method' => ['nullable', 'string', 'in:PICKUP,DELIVERY'],
            'delivery_campus' => ['nullable', 'string', Rule::in($validCampuses)],
            'delivery_fee' => ['nullable', 'integer', 'min:0'],
            'delivery_address' => ['nullable', 'string', 'max:500'],
            'total_pages' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'final_price' => ['nullable', 'integer', 'min:0'],
            'final_cost' => ['nullable', 'integer', 'min:0'],
            'admin_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $pickupMethod = $validated['pickup_method'] ?? $order->pickup_method ?? 'PICKUP';

        $order->update([
            'paper_size' => $validated['paper_size'],
            'color_mode' => $validated['color_mode'],
            'copies' => $validated['copies'],
            'binding_type' => $validated['binding_type'],
            'pickup_method' => $pickupMethod,
            'delivery_campus' => $pickupMethod === 'DELIVERY' ? ($validated['delivery_campus'] ?? $order->delivery_campus ?? 'POLTEKMI') : null,
            'delivery_address' => $pickupMethod === 'DELIVERY' ? ($validated['delivery_address'] ?? null) : null,
            'final_price' => $validated['final_price'] ?? null,
            'final_cost' => $validated['final_cost'] ?? null,
            'admin_note' => $validated['admin_note'] ?? null,
        ]);

        $overridePages = ! empty($validated['total_pages']) ? (int) $validated['total_pages'] : null;
        $overrideDeliveryFee = $request->filled('delivery_fee') ? (int) $validated['delivery_fee'] : null;
        $calculator->recalculate($order, $overridePages, $overrideDeliveryFee);

        return back()->with('success', "Rincian order #{$order->order_code} berhasil disimpan.");
    }

    public function markPaid(Request $request, PrintOrder $order, WhatsAppBotService $waBot): RedirectResponse
    {
        $order->update([
            'payment_status' => PaymentStatus::PAID,
        ]);

        $msg = "Pembayaran order #{$order->order_code} ditandai LUNAS.";
        if ($request->boolean('notify_wa') && $order->customer_phone !== 'WALKIN') {
            $totalFormatted = 'Rp '.number_format($order->effectivePrice(), 0, ',', '.');
            $sent = $waBot->sendTextMessage(
                $order->customer_phone,
                "*[PEMBAYARAN DITERIMA • #{$order->order_code}]*\n\n"
                ."Pembayaran sebesar *{$totalFormatted}* sudah kami verifikasi *LUNAS*. Terima kasih! Pesanan Anda segera kami proses sesuai antrean."
            );
            if ($sent['ok'] ?? false) {
                $msg .= ' Notifikasi WA terkirim ke pelanggan.';
            }
        }

        return back()->with('success', $msg);
    }

    public function paymentProof(Request $request, PrintOrder $order): BinaryFileResponse
    {
        abort_unless($order->payment_proof_path && Storage::disk('public')->exists($order->payment_proof_path), 404);

        $path = Storage::disk('public')->path($order->payment_proof_path);
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION) ?: 'jpg');
        $detectedMime = strtolower((string) (@mime_content_type($path) ?: 'image/jpeg'));
        $safeInlineMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'application/pdf'];
        $downloadName = "bukti-bayar-{$order->order_code}.{$ext}";

        if ($request->boolean('download') || ! in_array($detectedMime, $safeInlineMimes, true)) {
            return response()->download($path, $downloadName);
        }

        return response()->file($path, [
            'Content-Type' => $detectedMime,
            'Content-Disposition' => 'inline; filename="'.$downloadName.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function uploadPaymentProof(Request $request, PrintOrder $order): RedirectResponse
    {
        $validated = $request->validate([
            'proof' => ['required', 'file', 'max:10240', 'mimes:jpg,jpeg,png,webp,gif,pdf'],
            'mark_paid' => ['nullable', 'boolean'],
        ]);

        if ($order->payment_proof_path) {
            Storage::disk('public')->delete($order->payment_proof_path);
        }

        /** @var UploadedFile $file */
        $file = $request->file('proof');
        $ext = $this->resolveSafeUploadExtension($file);
        $proofPath = $file->storeAs('payment-proofs', Str::uuid().'.'.$ext, 'public');

        $newPaymentStatus = $request->boolean('mark_paid')
            ? PaymentStatus::PAID
            : ($order->payment_status === PaymentStatus::PAID ? PaymentStatus::PAID : PaymentStatus::WAITING_VERIFICATION);

        $order->update([
            'payment_proof_path' => $proofPath,
            'payment_status' => $newPaymentStatus,
        ]);

        return back()->with('success', "Bukti pembayaran untuk order #{$order->order_code} berhasil diunggah.");
    }

    public function rejectPaymentProof(Request $request, PrintOrder $order, WhatsAppBotService $waBot): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:200'],
            'notify_wa' => ['nullable', 'boolean'],
        ]);

        if ($order->payment_proof_path) {
            Storage::disk('public')->delete($order->payment_proof_path);
        }

        $order->update([
            'payment_proof_path' => null,
            'payment_status' => PaymentStatus::UNPAID,
        ]);

        $msg = "Bukti bayar order #{$order->order_code} ditolak dan status dikembalikan ke Belum Bayar.";
        $reason = trim((string) ($validated['reason'] ?? ''));

        if ($request->boolean('notify_wa', true) && $order->customer_phone !== 'WALKIN') {
            $reasonLine = $reason !== '' ? "\nCatatan: {$reason}" : '';
            $sent = $waBot->sendTextMessage(
                $order->customer_phone,
                "*[CEK ULANG BUKTI BAYAR • #{$order->order_code}]*\n\n"
                ."Maaf Kak, bukti transfer yang dikirim belum dapat kami verifikasi.{$reasonLine}\n"
                .'Silakan kirim ulang foto/screenshot bukti bayar yang jelas di chat ini ya.'
            );
            if ($sent['ok'] ?? false) {
                $msg .= ' Permintaan kirim ulang dikirim ke WA.';
            }
        }

        return back()->with('success', $msg);
    }

    public function downloadFile(PrintFile $file): BinaryFileResponse
    {
        abort_unless(Storage::disk('local')->exists($file->stored_path), 404);

        return response()->download(
            Storage::disk('local')->path($file->stored_path),
            $this->sanitizeDownloadName($file->original_name, $file->extension)
        );
    }

    public function previewFile(PrintFile $file): BinaryFileResponse
    {
        abort_unless(Storage::disk('local')->exists($file->stored_path), 404);

        $path = Storage::disk('local')->path($file->stored_path);
        $detectedMime = strtolower((string) (@mime_content_type($path) ?: $file->mime_type));
        $safeInlineMimes = [
            'application/pdf',
            'image/jpeg',
            'image/png',
            'image/webp',
            'image/gif',
            'text/plain',
        ];
        $safeInlineExtensions = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'gif', 'txt'];
        $ext = strtolower((string) $file->extension);

        if (! in_array($ext, $safeInlineExtensions, true) || ! in_array($detectedMime, $safeInlineMimes, true)) {
            return response()->download(
                $path,
                $this->sanitizeDownloadName($file->original_name, $file->extension)
            );
        }

        return response()->file($path, [
            'Content-Type' => $detectedMime,
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "sandbox; default-src 'none'; style-src 'unsafe-inline'",
        ]);
    }

    protected function resolveSafeUploadExtension(UploadedFile $file): string
    {
        $allowed = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'jpg', 'jpeg', 'png', 'webp', 'gif', 'txt', 'rtf'];
        $guessed = strtolower((string) ($file->guessExtension() ?: $file->getClientOriginalExtension()));
        if ($guessed === 'jpeg') {
            $guessed = 'jpg';
        }

        return in_array($guessed, $allowed, true) ? $guessed : 'bin';
    }

    protected function sanitizeDownloadName(?string $name, ?string $fallbackExt = null): string
    {
        $clean = basename(str_replace(['\\', "\0", "\r", "\n", '"'], '', (string) $name));
        $clean = preg_replace('/[^\pL\pN\s._()-]/u', '_', $clean) ?? '';
        $clean = trim($clean, ". \t");

        if ($clean === '') {
            $ext = preg_replace('/[^a-z0-9]/', '', strtolower((string) $fallbackExt)) ?: 'bin';

            return 'dokumen-'.now()->format('His').'.'.$ext;
        }

        return Str::limit($clean, 180, '');
    }

    public function destroyOrder(PrintOrder $order): RedirectResponse
    {
        foreach ($order->files as $file) {
            Storage::disk('local')->delete($file->stored_path);
        }

        if ($order->payment_proof_path) {
            Storage::disk('public')->delete($order->payment_proof_path);
        }

        $code = $order->order_code;
        $order->delete();

        return redirect()->route('admin.dashboard')->with('success', "Order #{$code} dan filenya berhasil dihapus.");
    }

    /**
     * @return array<string, int>
     */
    protected function computeMetrics(): array
    {
        $todayRevenue = (int) PrintOrder::whereDate('created_at', today())
            ->where('payment_status', PaymentStatus::PAID->value)
            ->selectRaw('COALESCE(SUM(COALESCE(final_price, estimated_price)), 0) as total')
            ->value('total');

        $todayCost = (int) PrintOrder::whereDate('created_at', today())
            ->where('payment_status', PaymentStatus::PAID->value)
            ->selectRaw('COALESCE(SUM(COALESCE(final_cost, cost_total)), 0) as total')
            ->value('total');

        return [
            'pending' => PrintOrder::where('status', OrderStatus::PENDING_CONFIRMATION->value)->count(),
            'queued' => PrintOrder::where('status', OrderStatus::QUEUED->value)->count(),
            'printing' => PrintOrder::where('status', OrderStatus::PRINTING->value)->count(),
            'ready' => PrintOrder::where('status', OrderStatus::READY->value)->count(),
            'waiting_verification' => PrintOrder::where('payment_status', PaymentStatus::WAITING_VERIFICATION->value)
                ->where('status', '!=', OrderStatus::CANCELLED->value)
                ->count(),
            'delivery_count' => PrintOrder::where('pickup_method', 'DELIVERY')
                ->whereNotIn('status', [OrderStatus::DRAFT->value, OrderStatus::COMPLETED->value, OrderStatus::CANCELLED->value])
                ->count(),
            'today_orders' => PrintOrder::whereDate('created_at', today())
                ->where('status', '!=', OrderStatus::DRAFT->value)
                ->count(),
            'today_revenue' => $todayRevenue,
            'today_cost' => $todayCost,
            'today_profit' => $todayRevenue - $todayCost,
            'handoff_count' => WaChatSession::activeHandoff()->count(),
        ];
    }
}
