<?php

namespace App\Policies;

use App\Models\EventRegistration;
use App\Models\User;

class EventRegistrationPolicy
{
    /** Отменить регистрацию (выйти из листа ожидания) может только капитан этой команды. */
    public function cancel(User $user, EventRegistration $registration): bool
    {
        return $user->isCaptainOf($registration->team);
    }

    /** Исключить команду из мероприятия может только администратор. */
    public function remove(User $user, EventRegistration $registration): bool
    {
        return $user->isAdmin();
    }
}
