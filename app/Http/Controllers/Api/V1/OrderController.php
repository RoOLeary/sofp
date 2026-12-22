<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateOrderRequest;
use App\Http\Resources\OrderResource;
use App\Services\Ticketing\CustomerResolver;
use App\Services\Ticketing\OrderService;
use Illuminate\Http\JsonResponse;

class OrderController extends Controller
{
    public function store(
        CreateOrderRequest $request,
        CustomerResolver $customers,
        OrderService $orders,
    ): JsonResponse {
        $data = $request->validated();

        $customer = $customers->resolve(
            $request->attributes->get('supabase_user')
        );

        $order = $orders->createFreeAppOrder(
            customer: $customer,
            eventId: (int) $data['event_id'],
            ticketTypeId: (int) $data['ticket_type_id'],
            quantity: (int) $data['quantity'],
            buyerName: $data['buyer_name'],
            buyerEmail: $data['buyer_email'],
            requestKey: $data['request_key'],
        );

        $created = $order->wasRecentlyCreated;

        $order->load('items');

        return (new OrderResource($order))
            ->additional([
                'meta' => [
                    'ticket_count' => $order->tickets()->count(),
                ],
            ])
            ->response()
            ->setStatusCode($created ? 201 : 200)
            ->header('Cache-Control', 'no-store');
    }
}
