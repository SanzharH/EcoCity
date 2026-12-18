<?php

namespace App\Policies;

use App\Models\Team;
use App\Models\User;

/**
 * Команды: список и страницы — любому авторизованному; управление — капитану;
 * история членства и исключение — также администратору.
 * Бизнес-правила (уже в команде, команда заполнена и т. п.) проверяет TeamMembershipService.
 */
class TeamPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Team $team): bool
    {
        return ! $team->isDisbanded() || $user->isAdmin();
    }

    /** Создать команду может пользователь (не администратор). */
    public function create(User $user): bool
    {
        return ! $user->isAdmin();
    }

    /** Название и описание редактирует только капитан своей команды. */
    public function update(User $user, Team $team): bool
    {
        return $user->isCaptainOf($team);
    }

    /** Заявки, приглашения, передача капитанства — капитан. */
    public function manage(User $user, Team $team): bool
    {
        return $user->isCaptainOf($team);
    }

    public function removeMember(User $user, Team $team): bool
    {
        return $user->isCaptainOf($team) || ($user->isAdmin() && ! $team->isDisbanded());
    }

    public function viewHistory(User $user, Team $team): bool
    {
        return $user->isAdmin();
    }

    /** Подать заявку может пользователь (не администратор); остальные правила — в сервисе. */
    public function apply(User $user, Team $team): bool
    {
        return ! $user->isAdmin();
    }
}
