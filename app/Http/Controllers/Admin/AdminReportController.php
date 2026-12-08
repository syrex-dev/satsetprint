<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\PrintOrder;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminReportController extends Controller
{
    public function index(Request $request): View
    {
        [$period, $fromDate, $toDate] = $this->resolveDateRange($request);

        $baseQuery = PrintOrder::whereNotIn('status', [OrderStatus::DRAFT->value, OrderStatus::CANCELLED->value])
            ->whereBetween('created_at', [$fromDate->copy()->startOfDay(), $toDate->copy()->endOfDay()]);

        $orders = (clone $baseQuery)->withCount('files')->latest('id')->get();

        $paidRevenue = $orders
            ->where('payment_status', PaymentStatus::PAID)
            ->sum(fn (PrintOrder $order) => $order->effectivePrice());

        $unpaidRevenue = $orders
            ->where('payment_status', '!=', PaymentStatus::PAID)
            ->sum(fn (PrintOrder $order) => $order->effectivePrice());

        $totalPages = $orders->sum('total_pages');
        $bwCount = $orders->where('color_mode', 'BW')->count();
        $colorCount = $orders->where('color_mode', 'COLOR')->count();

        $paperBreakdown = $orders->groupBy('paper_size')->map(fn ($group) => [
            'count' => $group->count(),
            'pages' => $group->sum('total_pages'),
            'revenue' => $group->where('payment_status', PaymentStatus::PAID)->sum(fn (PrintOrder $o) => $o->effectivePrice()),
        ]);

        return view('admin.reports', [
            'period' => $period,
            'fromDate' => $fromDate->toDateString(),
            'toDate' => $toDate->toDateString(),
            'orders' => $orders->take(50),
            'totalOrders' => $orders->count(),
            'paidRevenue' => $paidRevenue,
            'unpaidRevenue' => $unpaidRevenue,
            'totalPages' => $totalPages,
            'bwCount' => $bwCount,
            'colorCount' => $colorCount,
            'paperBreakdown' => $paperBreakdown,
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        [$period, $fromDate, $toDate] = $this->resolveDateRange($request);

        $orders = PrintOrder::whereNotIn('status', [OrderStatus::DRAFT->value, OrderStatus::CANCELLED->value])
            ->whereBetween('created_at', [$fromDate->copy()->startOfDay(), $toDate->copy()->endOfDay()])
            ->orderBy('id')
            ->get();

        $filename = 'laporan-satsetprint-'.$fromDate->format('Ymd').'-'.$toDate->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($orders): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM for clean Indonesian Excel opening
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'Kode Order',
                'Tanggal',
                'Pelanggan',
                'No WhatsApp',
                'Kertas',
                'Warna',
                'Halaman',
                'Rangkap',
                'Finishing',
                'Pengambilan',
                'Tujuan Kampus',
                'Ongkir (Rp)',
                'Total (Rp)',
                'Status Bayar',
                'Status Order',
            ]);

            foreach ($orders as $order) {
                fputcsv($handle, [
                    $order->order_code,
                    $order->created_at?->format('Y-m-d H:i') ?? '',
                    $order->customer_name,
                    $order->customer_phone,
                    $order->paper_size,
                    $order->colorLabel(),
                    $order->total_pages,
                    $order->copies,
                    $order->bindingLabel(),
                    $order->pickup_method,
                    $order->campusShortLabel(),
                    $order->delivery_fee,
                    $order->effectivePrice(),
                    $order->payment_status->label(),
                    $order->status->label(),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array{0: string, 1: Carbon, 2: Carbon}
     */
    protected function resolveDateRange(Request $request): array
    {
        $period = (string) $request->query('period', 'month');
        $today = now();

        if ($period === 'custom' && $request->filled('from') && $request->filled('to')) {
            try {
                $from = Carbon::parse((string) $request->query('from'))->startOfDay();
                $to = Carbon::parse((string) $request->query('to'))->endOfDay();
                if ($from->lte($to)) {
                    return ['custom', $from, $to];
                }
            } catch (\Throwable) {
                // Fall back to default range
            }
        }

        return match ($period) {
            'today' => ['today', $today->copy()->startOfDay(), $today->copy()->endOfDay()],
            '7d' => ['7d', $today->copy()->subDays(6)->startOfDay(), $today->copy()->endOfDay()],
            '30d' => ['30d', $today->copy()->subDays(29)->startOfDay(), $today->copy()->endOfDay()],
            default => ['month', $today->copy()->startOfMonth(), $today->copy()->endOfDay()],
        };
    }
}
