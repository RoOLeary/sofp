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
            'tickets' => TicketResource::collection($this->whenLoaded('tickets')),
        ];
    }
}
