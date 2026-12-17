<?php

namespace App\View\Components;

use App\Services\StatsService;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Блок «EcoCity в цифрах» — один компонент и один сервис статистики
 * для главной страницы и страницы «О компании».
 */
class Stats extends Component
{
    /** @var array{volunteers: int, teams: int, completed_events: int, attended: int} */
    public array $stats;

    public function __construct(StatsService $service, public string $heading = 'EcoCity в цифрах')
    {
        $this->stats = $service->get();
    }

    public function render(): View
    {
        return view('components.stats');
    }
}
