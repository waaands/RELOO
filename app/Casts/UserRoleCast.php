<?php

namespace App\Casts;

use App\Enums\UserRole;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/** @implements CastsAttributes<?UserRole, UserRole|string> */
class UserRoleCast implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?UserRole
    {
        return UserRole::tryFrom((string) $value);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): string
    {
        $role = $value instanceof UserRole ? $value : UserRole::tryFrom((string) $value);

        if (! $role) {
            throw new InvalidArgumentException('Role akun harus Admin atau User.');
        }

        return $role->value;
    }
}
