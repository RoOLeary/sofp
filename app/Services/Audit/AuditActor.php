<?php

namespace App\Services\Audit;

use App\Models\User;
use Illuminate\Support\Str;
use InvalidArgumentException;

final readonly class AuditActor
{
    private function __construct(
        public string $type,
        public ?string $id,
        public ?string $name,
        public string $source,
    ) {}

    public static function staff(User $user): self
    {
        return new self(
            'laravel_staff',
            (string) $user->getKey(),
            $user->name,
            'back_office',
        );
    }

    public static function supabase(string $verifiedUserId): self
    {
        if (!Str::isUuid($verifiedUserId)) {
            throw new InvalidArgumentException(
                'Invalid Supabase identity.'
            );
        }

        return new self(
            'supabase_user',
            $verifiedUserId,
            null,
            'mobile_api',
        );
    }

    public static function system(): self
    {
        return new self(
            'system',
            null,
            'System',
            'system',
        );
    }
}
