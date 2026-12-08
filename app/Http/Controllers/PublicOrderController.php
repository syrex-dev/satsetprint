<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\PrintOption;
use App\Models\PrintOrder;
use App\Models\PrintTariff;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicOrderController extends Controller
{
    public function index(Request $request): View
    {
        $setting = Setting::current();
        $tariffs = PrintTariff::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $rawCode = strtoupper(trim((string) $request->query('code', '')));
        $cleanCode = ltrim($rawCode, '#');
        $trackedOrder = null;
        $queuePosition = 0;
        $notFound = false;

        if ($cleanCode !== '') {
            $trackedOrder = PrintOrder::withCount('files')
                ->where('order_code', $cleanCode)
                ->where('status', '!=', OrderStatus::DRAFT->value)
                ->first();

            if ($trackedOrder) {
                if (in_array($trackedOrder->status, [OrderStatus::PENDING_CONFIRMATION, OrderStatus::QUEUED, OrderStatus::PRINTING], true)) {
                    $queuePosition = PrintOrder::whereIn('status', [OrderStatus::QUEUED->value, OrderStatus::PRINTING->value])
                        ->where('id', '<=', $trackedOrder->id)
                        ->count();
                }
            } else {
                $notFound = true;
            }
        }

        $activeQueueCount = PrintOrder::whereIn('status', [
            OrderStatus::PENDING_CONFIRMATION->value,
            OrderStatus::QUEUED->value,
            OrderStatus::PRINTING->value,
        ])->count();

        $rawWa = (string) ($setting->whatsapp_bot_phone ?: $setting->admin_whatsapp);
        $waNumber = preg_replace('/[^0-9]/', '', $rawWa) ?? '';
        if (str_starts_with($waNumber, '08')) {
            $waNumber = '628'.substr($waNumber, 2);
        } elseif (str_starts_with($waNumber, '8')) {
            $waNumber = '628'.substr($waNumber, 1);
        }
        $deliveryTariffs = $tariffs->where('category', 'DELIVERY')->keyBy('code');

        return view('public.home', [
            'setting' => $setting,
            'tariffs' => $tariffs,
            'paperOptions' => PrintOption::activeFor(PrintOption::GROUP_PAPER),
            'colorOptions' => PrintOption::activeFor(PrintOption::GROUP_COLOR),
            'bindingOptions' => PrintOption::activeFor(PrintOption::GROUP_BINDING),
            'deliveryOptions' => PrintOption::activeFor(PrintOption::GROUP_DELIVERY),
            'deliveryTariffs' => $deliveryTariffs,
            'searchCode' => $cleanCode,
            'trackedOrder' => $trackedOrder,
            'queuePosition' => $queuePosition,
            'notFound' => $notFound,
            'activeQueueCount' => $activeQueueCount,
            'waNumber' => $waNumber,
        ]);
    }
}
