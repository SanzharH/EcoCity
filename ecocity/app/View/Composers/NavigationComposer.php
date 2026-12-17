<?php

namespace App\View\Composers;

use App\Enums\VolunteerApplicationStatus;
use App\Models\User;
use App\Models\VolunteerApplication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

/**
 * Собирает пункты навигации шапки в зависимости от роли текущего пользователя.
 * Текущий раздел определяется по имени маршрута, в том числе на вложенных страницах
 * (например, /events/5 выделяет «Мероприятия»).
 */
class NavigationComposer
{
    public function __construct(private readonly Request $request) {}

    public function compose(View $view): void
    {
        $view->with('navItems', $this->items($this->request->user()));
    }

    /**
     * @return list<array{label: string, url: string, active: bool, badge: ?int}>
     */
    private function items(?User $user): array
    {
        $myTeamId = $user && ! $user->isAdmin() ? $user->activeMembership?->team_id : null;
        $onMyTeam = $myTeamId !== null
            && $this->request->routeIs('teams.show', 'teams.edit')
            && (int) $this->routeId('team') === $myTeamId;

        $items = [
            $this->item('Главная', 'home', ['home']),
            $this->item('О компании', 'about', ['about']),
            $this->item('Мероприятия', 'events.index', ['events.*']),
        ];

        if ($user === null) {
            $items[] = $this->item('Как стать волонтёром', 'volunteer.show', ['volunteer.*']);
            $items[] = $this->item('Вход', 'login', ['login']);
            $items[] = $this->item('Регистрация', 'register', ['register']);

            return array_values(array_filter($items));
        }

        $items[] = $this->item('Команды', 'teams.index', $onMyTeam ? [] : ['teams.*', 'invites.*']);

        if ($user->isAdmin()) {
            $pending = VolunteerApplication::where('status', VolunteerApplicationStatus::Pending)->count();
            $items[] = $this->item('Пользователи', 'users.index', ['users.*']);
            $items[] = $this->item('Заявки волонтёров', 'applications.index', ['applications.*'], $pending);
            $items[] = $this->item('Отчёты', 'reports.index', ['reports.*']);
            $items[] = $this->item('Журнал', 'audit.index', ['audit.*']);
        } elseif ($myTeamId !== null && Route::has('teams.show')) {
            $items[] = [
                'label' => 'Моя команда',
                'url' => route('teams.show', $myTeamId),
                'active' => $onMyTeam,
                'badge' => null,
            ];
        }

        $items[] = $this->item('Уведомления', 'notifications.index', ['notifications.*'], $user->unreadNotifications()->count());
        $items[] = $this->item('Профиль', 'profile.show', ['profile.*']);

        return array_values(array_filter($items));
    }

    /**
     * Пункт меню; если маршрут ещё не объявлен — пункт не выводится.
     *
     * @param  list<string>  $patterns
     */
    private function item(string $label, string $route, array $patterns, ?int $badge = null): ?array
    {
        if (! Route::has($route)) {
            return null;
        }

        return [
            'label' => $label,
            'url' => route($route),
            'active' => $patterns !== [] && $this->request->routeIs(...$patterns),
            'badge' => $badge,
        ];
    }

    private function routeId(string $parameter): mixed
    {
        $value = $this->request->route($parameter);

        return is_object($value) ? $value->getKey() : $value;
    }
}
