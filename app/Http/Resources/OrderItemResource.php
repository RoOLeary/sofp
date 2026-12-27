<?php
namespace App\Http\Resources;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id, 'ticket_type_id' => $this->ticket_type_id,
            'name' => $this->ticket_name, 'quantity' => $this->quantity,
            'unit_price' => $this->unit_price, 'total' => $this->total,
            'original_unit_price' => $this->original_unit_price,
            'discount_total' => $this->discount_total,
            'discount_code' => $this->discount_code,
            'tax_rate' => $this->tax_rate,
            'tax_total' => $this->tax_total,
            'net_total' => $this->net_total,
            'tickets' => TicketResource::collection($this->whenLoaded('tickets')),
        ];
    }
}
