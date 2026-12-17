<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * Даты хранятся в БД в UTC, а пользователю показываются и вводятся в Asia/Almaty.
 */
final class Dates
{
    public static function zone(): string
    {
        return config('ecocity.display_timezone');
    }

    /** ДД.ММ.ГГГГ ЧЧ:ММ в часовом поясе Asia/Almaty. */
    public static function format(?DateTimeInterface $value, ?string $format = null): string
    {
        if ($value === null) {
            return '—';
        }

        return CarbonImmutable::instance($value)
            ->setTimezone(self::zone())
            ->format($format ?? config('ecocity.datetime_format'));
    }

    public static function formatDate(?DateTimeInterface $value): string
    {
        return self::format($value, 'd.m.Y');
    }

    /** Значение для <input type="datetime-local"> в часовом поясе Asia/Almaty. */
    public static function toInput(?DateTimeInterface $value): string
    {
        return $value === null ? '' : CarbonImmutable::instance($value)->setTimezone(self::zone())->format('Y-m-d\TH:i');
    }

    /** Разбирает ввод формы (Asia/Almaty) и возвращает момент в UTC. */
    public static function fromInput(?string $value): ?CarbonImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }

        return CarbonImmutable::parse($value, self::zone())->utc();
    }
}
