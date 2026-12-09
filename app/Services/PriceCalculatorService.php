<?php

namespace App\Services;

use App\Models\PrintOrder;
use App\Models\PrintTariff;

class PriceCalculatorService
{
    /**
     * Recalculate total pages, delivery fee, estimated price, and HPP cost_total for a PrintOrder from active tariffs.
     *
     * @return array{total_pages: int, per_page_price: int, per_page_cost: int, finishing_price: int, finishing_cost: int, delivery_fee: int, estimated_price: int, cost_total: int}
     */
    public function recalculate(
        PrintOrder $order,
        ?int $overrideTotalPages = null,
        ?int $overrideDeliveryFee = null,
    ): array {
        $totalPages = $overrideTotalPages !== null
            ? max(1, $overrideTotalPages)
            : (int) $order->files()->sum('page_count');
        $copies = max(1, (int) $order->copies);
        $paperSize = strtoupper($order->paper_size ?: 'A4');
        $colorMode = strtoupper($order->color_mode ?: 'BW');

        $printTariff = PrintTariff::where('category', 'PRINT')
            ->where('is_active', true)
            ->whereIn('code', array_values(array_unique([$paperSize, $colorMode])))
            ->first();

        if (! $printTariff) {
            $printTariff = PrintTariff::where('category', 'PRINT')
                ->where('is_active', true)
                ->where('paper_size', $paperSize)
                ->where('color_mode', $colorMode)
                ->first();
        }

        if (! $printTariff) {
            $printTariff = PrintTariff::where('category', 'PRINT')
                ->where('is_active', true)
                ->where('code', "{$colorMode}_{$paperSize}")
                ->first();
        }

        if (! $printTariff) {
            $printTariff = PrintTariff::where('category', 'PRINT')
                ->where('is_active', true)
                ->where('paper_size', $paperSize)
                ->where('color_mode', 'ANY')
                ->first();
        }

        if (! $printTariff) {
            $printTariff = PrintTariff::where('category', 'PRINT')
                ->where('is_active', true)
                ->where('color_mode', $colorMode)
                ->first();
        }

        $perPagePrice = $printTariff ? (int) $printTariff->price : ($colorMode === 'COLOR' ? 1500 : 500);
        $perPageCost = $printTariff ? (int) $printTariff->cost_price : 0;
        $printSubtotal = max(1, $totalPages) * $copies * $perPagePrice;
        $printCostSubtotal = max(1, $totalPages) * $copies * $perPageCost;

        $finishingSubtotal = 0;
        $finishingCostSubtotal = 0;
        $bindingType = strtoupper($order->binding_type ?: 'NONE');

        if ($bindingType !== 'NONE') {
            $finishingTariff = PrintTariff::where('category', 'FINISHING')
                ->where('is_active', true)
                ->whereIn('code', [$bindingType, 'BIND_'.$bindingType])
                ->first();

            if ($finishingTariff) {
                $isPerPage = $bindingType === 'LAMINATING' || str_contains(strtolower((string) $finishingTariff->unit_label), 'lembar');
                $finishingSubtotal = $isPerPage
                    ? $finishingTariff->price * max(1, $totalPages) * $copies
                    : $finishingTariff->price * $copies;
                $finishingCostSubtotal = $isPerPage
                    ? $finishingTariff->cost_price * max(1, $totalPages) * $copies
                    : $finishingTariff->cost_price * $copies;
            }
        }

        $deliveryFee = 0;
        $deliveryCost = 0;
        if (strtoupper((string) $order->pickup_method) === 'DELIVERY') {
            if ($overrideDeliveryFee !== null) {
                $deliveryFee = max(0, $overrideDeliveryFee);
            } elseif (! empty($order->delivery_campus) && $order->delivery_campus !== 'OTHER') {
                $deliveryTariff = PrintTariff::where('category', 'DELIVERY')
                    ->where('is_active', true)
                    ->whereIn('code', [$order->delivery_campus, 'DELIVERY_'.$order->delivery_campus])
                    ->first();
                $deliveryFee = $deliveryTariff ? (int) $deliveryTariff->price : 0;
                $deliveryCost = $deliveryTariff ? (int) $deliveryTariff->cost_price : 0;
            } else {
                $deliveryFee = max(0, (int) ($order->delivery_fee ?? 0));
            }
        }

        $estimatedPrice = $totalPages > 0 ? ($printSubtotal + $finishingSubtotal + $deliveryFee) : 0;
        $costTotal = $totalPages > 0 ? ($printCostSubtotal + $finishingCostSubtotal + $deliveryCost) : 0;

        $order->update([
            'total_pages' => $totalPages,
            'delivery_fee' => $deliveryFee,
            'estimated_price' => $estimatedPrice,
            'cost_total' => $costTotal,
        ]);

        return [
            'total_pages' => $totalPages,
            'per_page_price' => $perPagePrice,
            'per_page_cost' => $perPageCost,
            'finishing_price' => $finishingSubtotal,
            'finishing_cost' => $finishingCostSubtotal,
            'delivery_fee' => $deliveryFee,
            'estimated_price' => $estimatedPrice,
            'cost_total' => $costTotal,
        ];
    }
}
