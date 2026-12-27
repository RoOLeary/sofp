<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\Ticketing\OrderService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:expire-pending-orders')]
#[Description('Expire overdue unpaid pending orders')]
class ExpirePendingOrders extends Command
{
    public function handle(OrderService $orders): int
    {
        $expired = 0;
        $skipped = 0;

        Order::query()
            ->where('status', 'pending')
            ->where('payment_status', 'pending')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->select('id')
            ->chunkById(100, function ($batch) use (
                $orders,
                &$expired,
                &$skipped,
            ) {
                foreach ($batch as $order) {
                    if ($orders->expirePendingOrder($order->id)) {
                        $expired++;
                    } else {
                        $skipped++;
                    }
                }
            });

        $this->info("Expired orders: {$expired}");
        $this->info("Skipped orders: {$skipped}");

        return self::SUCCESS;
    }
}
