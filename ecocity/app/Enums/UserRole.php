<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum UserRole: string
{
    use HasLabel;

    case User = 'user';
    case Admin = 'admin';

    protected static function labelKey(): string
    {
        return 'enums.user_role';
    }
}
