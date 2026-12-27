<?php

namespace Tests\Unit;

use App\Models\TicketType;
use App\Services\Ticketing\DiscountService;
use App\Services\Ticketing\PricingService;
use InvalidArgumentException;
use Tests\TestCase;

class PricingServiceTest extends TestCase
{
    private function ticketType(
        int $price,
        string $taxRate = '0.00',
    ): TicketType {
        return new TicketType([
            'price' => $price,
            'currency' => 'EUR',
            'tax_rate' => $taxRate,
        ]);
    }

    private function pricing(): PricingService
    {
        return new PricingService(new DiscountService());
    }

    public function test_free_tickets_have_zero_totals(): void
    {
        $quote = $this->pricing()->quote(
            $this->ticketType(0, '21.00'),
            3,
        );

        $this->assertSame(0, $quote['subtotal']);
        $this->assertSame(0, $quote['tax_total']);
        $this->assertSame(0, $quote['total']);
    }

    public function test_quantity_is_applied_to_price(): void
    {
        $quote = $this->pricing()->quote(
            $this->ticketType(2500),
            3,
        );

        $this->assertSame(7500, $quote['subtotal']);
        $this->assertSame(7500, $quote['total']);
        $this->assertSame(7500, $quote['net_total']);
    }

    public function test_tax_is_added_to_base_price(): void
    {
        $quote = $this->pricing()->quote(
            $this->ticketType(12100, '21.00'),
        );

        $this->assertSame(14641, $quote['total']);
        $this->assertSame(12100, $quote['net_total']);
        $this->assertSame(2541, $quote['tax_total']);
    }

    public function test_tax_rounds_to_nearest_cent(): void
    {
        $quote = $this->pricing()->quote(
            $this->ticketType(999, '21.00'),
        );

        $this->assertSame(210, $quote['tax_total']);
        $this->assertSame(999, $quote['net_total']);
        $this->assertSame(1209, $quote['total']);
    }

    public function test_discount_is_applied_before_tax(): void
    {
        $type = $this->ticketType(2500, '21.00');

        $discounts = $this->createMock(DiscountService::class);

        $discounts->expects($this->once())
            ->method('quoteUnit')
            ->with($type, 'SAVE10')
            ->willReturn([
                'currency' => 'EUR',
                'original_unit_price' => 2500,
                'discount_amount' => 250,
                'discounted_unit_price' => 2250,
                'discount_id' => 1,
                'tax_rate' => '21.00',
            ]);

        $quote = (new PricingService($discounts))
            ->quote($type, 2, 'SAVE10');

        $this->assertSame(5000, $quote['subtotal']);
        $this->assertSame(500, $quote['discount_total']);
        $this->assertSame(5445, $quote['total']);
        $this->assertSame(945, $quote['tax_total']);
        $this->assertSame(4500, $quote['net_total']);
    }

    public function test_zero_quantity_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->pricing()->quote(
            $this->ticketType(2500),
            0,
        );
    }
}
