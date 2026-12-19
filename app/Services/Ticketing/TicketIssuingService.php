<?php
namespace App\Services\Ticketing;

use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;

class TicketIssuingService
{
    // Internal service: caller owns the transaction and order lock.
    public function issue(Order $order): void
    {
        if (DB::transactionLevel() < 1 || $order->status !== 'confirmed'
            || !in_array($order->payment_status, ['not_required', 'simulated'], true)) {
            throw new LogicException('Only a confirmed demo order may issue tickets in this phase.');
        }

        foreach ($order->items()->get() as $item) {
            $remaining = $item->quantity - $item->tickets()->count();
            for ($i = 0; $i < $remaining; $i++) {
                $item->tickets()->create([
                    'reference' => 'TKT-' . Str::ulid(),
                    'qr_token' => bin2hex(random_bytes(32)),
                    'attendee_name' => $order->buyer_name,
                    'status' => 'valid',
                    'issued_at' => now(),
                ]);
            }
        }
    }
}
