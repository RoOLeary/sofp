<?php
namespace App\Http\Resources;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CheckInResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'=>$this->id,'ticket_id'=>$this->ticket_id,'event_id'=>$this->event_id,
            'method'=>$this->method,'checked_in_at'=>$this->checked_in_at?->toIso8601String(),
        ];
    }
}
