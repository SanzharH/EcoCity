<?php

namespace App\Policies;

use App\Models\TeamInvite;
use App\Models\User;

class TeamInvitePolicy
{
    /** Отозвать приглашение может только капитан команды, которой оно принадлежит. */
    public function revoke(User $user, TeamInvite $invite): bool
    {
        return $user->isCaptainOf($invite->team);
    }

    /** Вступить по приглашению может любой пользователь, кроме администратора. */
    public function accept(User $user): bool
    {
        return ! $user->isAdmin();
    }
}
