<?php

namespace App\Policies;

use App\Models\User;

/**
 * Раздел «Пользователи» доступен только администратору.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function export(User $user): bool
    {
        return $user->isAdmin();
    }
}
