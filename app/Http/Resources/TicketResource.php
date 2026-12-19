<?php
namespace App\Http\Resources;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TicketResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id, 'reference' => $this->reference, 'attendee_name' => $this->attendee_name,
            'status' => $this->status, 'issued_at' => $this->issued_at?->toIso8601String(),
            'redeemed_at' => $this->redeemed_at?->toIso8601String(),
            // The QR credential is intentionally omitted until an owner-authorized endpoint exists.

        ];
    }
}
