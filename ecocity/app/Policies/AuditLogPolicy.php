<?php

namespace App\Policies;

use App\Models\User;

/** Журнал аудита — только администратор; изменять и удалять записи нельзя никому. */
class AuditLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }
}
