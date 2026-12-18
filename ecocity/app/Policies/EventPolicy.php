<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\User;

/**
 * Мероприятия: просмотр — всем (черновик только администратору, остальным 404 в контроллере),
 * создание, редактирование, удаление и смена статуса — только администратору.
 */
class EventPolicy
{
    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, Event $event): bool
    {
        return $event->status->isPublic() || $user?->isAdmin() === true;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Event $event): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Event $event): bool
    {
        return $user->isAdmin();
    }

    public function changeStatus(User $user, Event $event): bool
    {
        return $user->isAdmin();
    }

    /** Регистрировать команду — пользователь (не администратор); что он капитан, проверяет сервис. */
    public function register(User $user, Event $event): bool
    {
        return ! $user->isAdmin() && $event->status->isPublic();
    }

    public function markAttendance(User $user, Event $event): bool
    {
        return $user->isAdmin();
    }

    /** Отчёты и экспорт — только администратор. */
    public function viewReports(User $user): bool
    {
        return $user->isAdmin();
    }
}
