<?php

namespace Database\Seeders;

use Database\Seeders\Support\SeedClock;
use Illuminate\Database\Seeder;

/**
 * Демонстрационные данные строго по Приложению А задания.
 * Все даты считаются от момента запуска (D), поэтому данные корректны в любой день.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        SeedClock::reset();

        $this->call([
            DirectionSeeder::class,
            UserSeeder::class,
            TeamSeeder::class,
            EventSeeder::class,
            VolunteerApplicationSeeder::class,
            NotificationSeeder::class,
        ]);
    }
}
