<?php

namespace App\Http\Requests;

class CreateReservationRequest extends CreateOrderRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'discount_code' => ['nullable', 'string', 'max:64'],
        ];
    }
}
