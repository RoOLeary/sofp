<?php

namespace App\Services\Ticketing;

use App\Models\TicketType;
use InvalidArgumentException;

class PricingService
{
    public function __construct(
        private DiscountService $discounts,
    ) {}

    public function quote(
        TicketType $type,
        int $quantity = 1,
        ?string $code = null,
    ): array {
        if ($quantity < 1) {
            throw new InvalidArgumentException(
                'Quantity must be positive.'
            );
        }

        $unit = $this->discounts->quoteUnit($type, $code);

        $price = $unit['original_unit_price'];

        if ($price < 0 || $price > intdiv(PHP_INT_MAX, $quantity)) {
            throw new InvalidArgumentException(
                'Invalid pricing amount.'
            );
        }

        $subtotal = $price * $quantity;

        $discountTotal = $unit['discount_amount'] * $quantity;
        $netTotal = $subtotal - $discountTotal;

        $rate = $this->taxBasisPoints($unit['tax_rate']);

        // Calculate tax on the discounted base price.
        // Round to the nearest cent without floating-point maths.
        $whole = intdiv($netTotal, 10000);
        $remainderTax = intdiv(
            ($netTotal % 10000) * $rate + 5000,
            10000,
        );

        if (
            $rate > 0
            && $whole > intdiv(PHP_INT_MAX - $remainderTax, $rate)
        ) {
            throw new InvalidArgumentException('Tax amount is too large.');
        }

        $taxTotal = $whole * $rate + $remainderTax;

        if ($netTotal > PHP_INT_MAX - $taxTotal) {
            throw new InvalidArgumentException('Order total is too large.');
        }

        $total = $netTotal + $taxTotal;

        return [
            ...$unit,
            'quantity' => $quantity,
            'subtotal' => $subtotal,
            'discount_total' => $discountTotal,
            'net_total' => $netTotal,
            'tax_total' => $taxTotal,
            'total' => $total,
        ];
    }

    private function taxBasisPoints(string $rate): int
    {
        if (! preg_match('/^\d{1,3}(?:\.\d{1,2})?$/', $rate)) {
            throw new InvalidArgumentException(
                'Invalid tax rate.'
            );
        }

        $parts = explode('.', $rate, 2);

        return ((int) $parts[0] * 100)
            + (int) str_pad($parts[1] ?? '', 2, '0');
    }
}
