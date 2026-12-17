<?php

namespace App\Support;

/**
 * Нормализация и форматирование казахстанских номеров телефона.
 *
 * Принимаются: +7 (701) 123-45-67, 87011234567, 7 701 123 45 67, +77011234567.
 * Хранятся как +77011234567, отображаются как +7 (701) 123-45-67.
 */
final class Phone
{
    /** Нормализует номер; возвращает null, если номер некорректен. */
    public static function normalize(?string $input): ?string
    {
        if ($input === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $input);

        // 8XXXXXXXXXX и 7XXXXXXXXXX — 11 цифр с кодом страны
        if (strlen($digits) === 11 && ($digits[0] === '8' || $digits[0] === '7')) {
            $digits = substr($digits, 1);
        }

        // Остались 10 цифр абонентского номера, начинающегося с 7 (казахстанские коды 70x, 77x)
        if (strlen($digits) !== 10 || $digits[0] !== '7') {
            return null;
        }

        return '+7'.$digits;
    }

    /** Форматирует нормализованный номер для отображения. */
    public static function format(?string $normalized): string
    {
        if ($normalized === null || ! preg_match('/^\+7(\d{3})(\d{3})(\d{2})(\d{2})$/', $normalized, $m)) {
            return (string) $normalized;
        }

        return sprintf('+7 (%s) %s-%s-%s', $m[1], $m[2], $m[3], $m[4]);
    }

    /**
     * Цифры для поиска по подстроке: из любого формата ввода
     * получаем последовательность цифр без ведущих 8/7 кода страны.
     */
    public static function searchDigits(string $input): string
    {
        $digits = preg_replace('/\D+/', '', $input);

        if (strlen($digits) === 11 && ($digits[0] === '8' || $digits[0] === '7')) {
            $digits = substr($digits, 1);
        }

        return $digits;
    }
}
