<?php

namespace App\Support;

final class PermissionDecision
{
    public static function allows(?bool $override, bool $groupGrant): bool
    {
        return $override ?? $groupGrant;
    }

    public static function label(?bool $override): string
    {
        return match ($override) {
            true => 'allow',
            false => 'deny',
            null => 'inherit',
        };
    }
}
