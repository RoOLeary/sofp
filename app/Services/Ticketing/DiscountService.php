<?php

namespace App\Services\Ticketing;

use App\Models\TicketType;
use Illuminate\Validation\ValidationException;

class DiscountService
{
    public function quoteUnit(TicketType $type, ?string $code = null): array
    {
        $price = (int) $type->price;
        $amount = 0;
        $discount = null;

        $code = strtoupper(trim($code ?? ''));

        if ($code !== '') {
            $discount = $type->discountCodes()
                ->where('code', $code)
                ->where('is_active', true)
                ->where(function ($query) {
                    $query->whereNull('expires_at')
                        ->orWhere('expires_at', '>', now());
                })
                ->first();

            if (!$discount) {
                throw ValidationException::withMessages([
                    'discount_code' => 'This discount code is unavailable.',
                ]);
            }

            $value = (int) $discount->value;

            if ($discount->type === 'percentage' && $value > 0 && $value <= 10000) {
                $amount = intdiv(($price * $value) + 5000, 10000);
            } elseif ($discount->type === 'fixed' && $value > 0) {
                $amount = min($price, $value);
            } else {
                throw ValidationException::withMessages([
                    'discount_code' => 'This discount code is unavailable.',
                ]);
            }
        }

        return [
            'currency' => $type->currency,
            'original_unit_price' => $price,
            'discount_amount' => min($amount, $price),
            'discounted_unit_price' => max(0, $price - $amount),
            'discount_id' => $discount?->id,
            'tax_rate' => (string) $type->tax_rate,
        ];
    }
}
