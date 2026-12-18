<?php

namespace App\Console\Commands;

use App\Services\EventStatusService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Автоматическое закрытие регистрации по окончании периода (раздел 7.5).
 * Запускается планировщиком каждую минуту; повторный запуск ничего не меняет.
 */
#[Signature('events:close-registrations')]
#[Description('Закрыть регистрацию на мероприятия, у которых истёк период регистрации')]
class CloseRegistrations extends Command
{
    public function handle(EventStatusService $statuses): int
    {
        $count = $statuses->closeExpiredRegistrations();

        $this->info("Обработано мероприятий: {$count}");

        return self::SUCCESS;
    }
}
