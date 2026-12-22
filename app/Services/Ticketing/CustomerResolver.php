<?php

namespace App\Services\Ticketing;

use App\Models\Customer;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CustomerResolver
{
    public function resolve(array $verifiedUser): Customer
    {
        $userId = $verifiedUser['id'] ?? null;
        $email = $verifiedUser['email'] ?? null;

        if (!is_string($userId) || !Str::isUuid($userId)) {
            throw ValidationException::withMessages([
                'identity' => 'A valid authenticated identity is required.',
            ]);
        }

        if (
            !is_string($email) ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            mb_strlen($email) > 255 ||
            empty($verifiedUser['email_confirmed_at'])
        ) {
            throw ValidationException::withMessages([
                'email' => 'A verified email address is required.',
            ]);
        }

        return Customer::firstOrCreate(
            [
                'supabase_user_id' => $userId,
            ],
            [
                'name' => $this->resolveName($verifiedUser),
                'email' => $email,
            ]
        );
    }

    private function resolveName(array $user): string
    {
        $metadata = $user['user_metadata'] ?? [];

        $metadata = is_array($metadata) ? $metadata : [];

        $parts = array_filter([
            $metadata['first_name'] ?? null,
            $metadata['last_name'] ?? null,
        ], fn ($value) => is_string($value));

        $name = trim(implode(' ', $parts));

        if ($name === '') {
            foreach (['full_name', 'name'] as $field) {
                if (is_string($metadata[$field] ?? null)) {
                    $name = trim($metadata[$field]);

                    if ($name !== '') {
                        break;
                    }
                }
            }
        }

        if ($name === '') {
            $name = 'Attendee';
        }

        return Str::limit($name, 255, '');
    }
}
