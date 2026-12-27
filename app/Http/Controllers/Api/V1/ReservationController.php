<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateReservationRequest;
use App\Http\Resources\OrderResource;
use App\Services\Ticketing\CustomerResolver;
use App\Services\Ticketing\OrderService;
use Illuminate\Http\JsonResponse;

class ReservationController extends Controller
{
    public function __invoke(
        CreateReservationRequest $request,
        CustomerResolver $customers,
        OrderService $orders,
    ): JsonResponse {
        abort_unless(
            config('ticketing.reservations_enabled'),
            404,
        );

        $identity = $request->attributes->get('supabase_user');
        $email = strtolower(trim((string) ($identity['email'] ?? '')));

        abort_unless(
            $email !== '' &&
            in_array(
                $email,
                config('ticketing.reservation_test_emails', []),
                true,
            ),
            403,
        );

        $data = $request->validated();

        $customer = $customers->resolve($identity);

        $order = $orders->createPendingAppOrder(
            customer: $customer,
            eventId: (int) $data['event_id'],
            ticketTypeId: (int) $data['ticket_type_id'],
            quantity: (int) $data['quantity'],
            buyerName: $data['buyer_name'],
            buyerEmail: $data['buyer_email'],
            requestKey: $data['request_key'],
            discountCode: $data['discount_code'] ?? null,
        );

        $created = $order->wasRecentlyCreated;

        $order->load('items');

        return (new OrderResource($order))
            ->additional([
                'meta' => [
                    'ticket_count' => $order->tickets()->count(),
                    'server_time' => now()->toIso8601String(),
                ],
            ])
            ->response()
            ->setStatusCode($created ? 201 : 200)
            ->header('Cache-Control', 'no-store');
    }
}
