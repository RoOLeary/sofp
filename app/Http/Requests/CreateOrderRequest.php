<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return is_array(
            $this->attributes->get('supabase_user')
        );
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'request_key' => $this->header('Idempotency-Key'),
        ]);
    }

    public function rules(): array
    {
        return [
            'event_id' => ['required', 'integer', 'min:1'],
            'ticket_type_id' => ['required', 'integer', 'min:1'],
            'quantity' => ['required', 'integer', 'min:1'],
            'buyer_name' => ['required', 'string', 'max:255'],
            'buyer_email' => ['required', 'email:rfc', 'max:255'],
            'request_key' => ['required', 'uuid'],

            'customer_id' => ['prohibited'],
            'supabase_user_id' => ['prohibited'],
            'simulate_payment' => ['prohibited'],
            'simulatePayment' => ['prohibited'],
            'payment_status' => ['prohibited'],
            'total' => ['prohibited'],
            'price' => ['prohibited'],
        ];
    }
}
