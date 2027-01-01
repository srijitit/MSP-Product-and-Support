<?php

namespace App\Services;

use App\Models\Order;

class InvoiceTaxCalculator
{
    /**
     * @return array<int, array{rate: float, taxable_amount: float, tax_amount: float, gross_amount: float}>
     */
    public function forOrder(Order $order): array
    {
        $breakdown = [];

        foreach ($order->items as $item) {
            $gstApplicable = $item->gst_applicable ?? $item->menu?->gst_applicable ?? false;
            $rate = (float) ($item->gst_rate ?? $item->menu?->gst_rate ?? 0);

            if (! $gstApplicable || $rate <= 0) {
                continue;
            }

            $key = number_format($rate, 2, '.', '');
            $grossAmount = (float) $item->total;
            $taxAmount = $grossAmount * $rate / (100 + $rate);

            $breakdown[$key] ??= [
                'rate' => $rate,
                'taxable_amount' => 0.0,
                'tax_amount' => 0.0,
                'gross_amount' => 0.0,
            ];
            $breakdown[$key]['taxable_amount'] += $grossAmount - $taxAmount;
            $breakdown[$key]['tax_amount'] += $taxAmount;
            $breakdown[$key]['gross_amount'] += $grossAmount;
        }

        ksort($breakdown, SORT_NUMERIC);

        return array_values(array_map(
            static fn (array $entry): array => [
                'rate' => $entry['rate'],
                'taxable_amount' => round($entry['taxable_amount'], 2),
                'tax_amount' => round($entry['tax_amount'], 2),
                'gross_amount' => round($entry['gross_amount'], 2),
            ],
            $breakdown,
        ));
    }
}
