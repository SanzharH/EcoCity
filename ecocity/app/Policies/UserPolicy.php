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

    /** Блокировать может администратор; администратора (в том числе себя) — нельзя. */
    public function block(User $user, User $target): bool
    {
        return $user->isAdmin() && ! $target->isAdmin();
    }
}
