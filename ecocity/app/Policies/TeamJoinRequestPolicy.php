<?php

namespace App\Policies;

use App\Models\TeamJoinRequest;
use App\Models\User;

class TeamJoinRequestPolicy
{
    /** Отозвать может только автор заявки (защита от IDOR). */
    public function withdraw(User $user, TeamJoinRequest $request): bool
    {
        return $request->user_id === $user->id;
    }

    /** Одобрить или отклонить может только капитан команды, в которую подана заявка. */
    public function review(User $user, TeamJoinRequest $request): bool
    {
        return $user->isCaptainOf($request->team);
    }
}
