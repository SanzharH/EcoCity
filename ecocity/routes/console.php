<?php

use Illuminate\Support\Facades\Schedule;

// Автоматическое закрытие регистрации (раздел 7.5); withoutOverlapping — без параллельных запусков
Schedule::command('events:close-registrations')->everyMinute()->withoutOverlapping();
