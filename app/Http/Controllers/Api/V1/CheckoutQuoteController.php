<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\TicketType;
use App\Services\Ticketing\InventoryService;
use App\Services\Ticketing\PricingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CheckoutQuoteController extends Controller
{
    public function __invoke(
        Request $request,
        InventoryService $inventory,
        PricingService $pricing,
    ): JsonResponse {
        $data = $request->validate([
            'event_id' => ['required', 'integer', 'min:1'],
            'ticket_type_id' => ['required', 'integer', 'min:1'],
            'quantity' => ['required', 'integer', 'min:1'],
            'discount_code' => ['nullable', 'string', 'max:64'],

            'price' => ['prohibited'],
            'total' => ['prohibited'],
            'tax_rate' => ['prohibited'],
        ]);

        $type = TicketType::query()
            ->with('event')
            ->where('event_id', $data['event_id'])
            ->whereHas('event', fn ($query) =>
                $query->where('status', 'published')
            )
            ->findOrFail($data['ticket_type_id']);

        $quantity = (int) $data['quantity'];

        $availability = $inventory->availability($type);

        if (
            ! $availability['is_available']
            || $quantity > $availability['available_quantity']
        ) {
            throw ValidationException::withMessages([
                'quantity' => 'The requested tickets are unavailable.',
            ]);
        }

        $code = trim($data['discount_code'] ?? '');

        $quote = $pricing->quote(
            $type,
            $quantity,
            $code !== '' ? $code : null,
        );

        $discountApplied = $quote['discount_id'] !== null;

        unset($quote['discount_id']);

        return response()->json([
            'data' => [
                'event_id' => (int) $type->event_id,
                'ticket_type_id' => $type->id,
                ...$quote,
                'discount_applied' => $discountApplied,
                'available_quantity' => $availability['available_quantity'],

                // Only genuine free registration is currently enabled.
                'can_register' => $type->price === 0 && $code === '',
            ],
        ])->header('Cache-Control', 'no-store');
    }
}
