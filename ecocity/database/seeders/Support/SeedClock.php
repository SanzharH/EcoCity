<?php

namespace Database\Seeders\Support;

use Carbon\CarbonImmutable;

/**
 * Момент D из Приложения А — фиксируется один раз на весь запуск сидеров,
 * чтобы все сидеры считали даты от одной и той же точки.
 *
 * «D+7 10:00» = календарная дата D (по Asia/Almaty) + 7 суток, время 10:00 по Asia/Almaty.
 * Возвращаемые значения переведены в UTC — так они хранятся в БД.
 */
final class SeedClock
{
    private static ?CarbonImmutable $now = null;

    /** Момент запуска сидера (UTC). */
    public static function now(): CarbonImmutable
    {
        return self::$now ??= CarbonImmutable::now('UTC');
    }

    /** Дата D±days во времени HH:MM по Asia/Almaty, в UTC. */
    public static function at(int $days, string $time): CarbonImmutable
    {
        return self::now()
            ->setTimezone(config('ecocity.display_timezone'))
            ->startOfDay()
            ->addDays($days)
            ->setTimeFromTimeString($time)
            ->utc();
    }

    /** Сдвиг от момента D (для «D−10», «D−2 ч» без конкретного времени). */
    public static function days(int $days): CarbonImmutable
    {
        return self::now()->addDays($days);
    }

    public static function hours(int $hours): CarbonImmutable
    {
        return self::now()->addHours($hours);
    }

    /** Сбрасывает зафиксированный момент (нужно тестам, которые сидируют БД несколько раз). */
    public static function reset(): void
    {
        self::$now = null;
    }
}
