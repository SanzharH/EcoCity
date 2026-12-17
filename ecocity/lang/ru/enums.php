<?php

return [

    'event_status' => [
        'draft' => 'Черновик',
        'registration_open' => 'Регистрация открыта',
        'registration_closed' => 'Регистрация закрыта',
        'completed' => 'Завершено',
        'cancelled' => 'Отменено',
    ],

    'registration_status' => [
        'confirmed' => 'Подтверждена',
        'waitlisted' => 'В листе ожидания',
        'cancelled_by_team' => 'Отменена командой',
        'removed_by_admin' => 'Исключена администратором',
        'event_cancelled' => 'Отменена в связи с отменой мероприятия',
        'waitlist_expired' => 'Не подтверждена (лист ожидания истёк)',
    ],

    'join_request_status' => [
        'pending' => 'На рассмотрении',
        'approved' => 'Одобрена',
        'rejected' => 'Отклонена',
        'withdrawn' => 'Отозвана',
        'annulled' => 'Аннулирована',
    ],

    'volunteer_application_status' => [
        'pending' => 'На рассмотрении',
        'approved' => 'Одобрена',
        'rejected' => 'Отклонена',
    ],

    'membership_end_reason' => [
        'left' => 'Вышел сам',
        'removed_by_captain' => 'Исключён капитаном',
        'removed_by_admin' => 'Исключён администратором',
        'blocked' => 'Заблокирован',
        'team_disbanded' => 'Команда расформирована',
    ],

    'participation_format' => [
        'individual' => 'Индивидуальное участие',
        'team' => 'Участие в составе команды',
    ],

    'user_role' => [
        'user' => 'Пользователь',
        'admin' => 'Администратор',
    ],

];
