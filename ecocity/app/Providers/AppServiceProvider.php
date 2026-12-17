<?php

namespace App\Providers;

use App\View\Composers\NavigationComposer;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Навигация шапки зависит от роли — собирается для общего макета
        View::composer('components.layout', NavigationComposer::class);

        // Собственная разметка пагинации в стиле сайта
        Paginator::defaultView('partials.pagination');

        // @datetime($value) — ДД.ММ.ГГГГ ЧЧ:ММ в часовом поясе Asia/Almaty
        Blade::directive('datetime', fn (string $expression) => "<?php echo e(\\App\\Support\\Dates::format({$expression})); ?>");
        Blade::directive('date', fn (string $expression) => "<?php echo e(\\App\\Support\\Dates::formatDate({$expression})); ?>");
    }
}
