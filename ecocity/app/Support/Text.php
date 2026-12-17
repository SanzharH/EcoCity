<?php

namespace App\Support;

final class Text
{
    /**
     * Краткий текст: без HTML-тегов, пробелы схлопнуты, длина вместе с «…»
     * не больше $limit символов, обрезка по границе слова.
     */
    public static function excerpt(?string $text, int $limit): string
    {
        $plain = html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plain = trim(preg_replace('/\s+/u', ' ', $plain));

        if (mb_strlen($plain) <= $limit) {
            return $plain;
        }

        // Один символ оставляем под «…»
        $cut = mb_substr($plain, 0, $limit - 1);

        // Слово разрезано посередине — отбрасываем его хвост
        if (mb_substr($plain, $limit - 1, 1) !== ' ') {
            $lastSpace = mb_strrpos($cut, ' ');
            if ($lastSpace !== false) {
                $cut = mb_substr($cut, 0, $lastSpace);
            }
        }

        // Не rtrim(): он работает побайтно и может испортить многобайтные символы
        return preg_replace('/[\s,.;:!?—-]+$/u', '', $cut).'…';
    }
}
