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
        $total = $subtotal - $discountTotal;

        $rate = $this->taxBasisPoints($unit['tax_rate']);
        $divisor = 10000 + $rate;

        // Extract inclusive tax, rounded to the nearest cent.
        // Quotient and remainder avoid multiplying a large total.
        $taxTotal =
            intdiv($total, $divisor) * $rate
            + intdiv(
                ($total % $divisor) * $rate
                + intdiv($divisor, 2),
                $divisor
            );

        return [
            ...$unit,
            'quantity' => $quantity,
            'subtotal' => $subtotal,
            'discount_total' => $discountTotal,
            'net_total' => $total - $taxTotal,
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
