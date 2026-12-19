<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TicketTypeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'event_id' => $this->event_id,

            'name' => $this->name,
            'description' => $this->description,

            'price' => $this->price,
            'currency' => $this->currency,
            'is_free' => $this->price === 0,

            'max_per_order' => $this->max_per_order,

            'sales_start_at' => $this->sales_start_at?->toIso8601String(),
            'sales_end_at' => $this->sales_end_at?->toIso8601String(),

            'is_active' => $this->is_active,
        ];
    }
}