<?php
namespace App\Http\Resources;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id, 'reference' => $this->reference, 'event_id' => $this->event_id,
            'status' => $this->status, 'payment_status' => $this->payment_status,
            'source' => $this->source, 'total' => $this->total, 'currency' => $this->currency,
            'confirmed_at' => $this->confirmed_at?->toIso8601String(),
            'expires_at' => $this->expires_at?->toIso8601String(),
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
        ];
    }
}
