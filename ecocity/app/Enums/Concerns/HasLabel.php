<?php

namespace App\Enums\Concerns;

/**
 * Русскоязычные подписи для backed enum.
 * Тексты хранятся в lang/ru/enums.php, ключ раздела задаёт labelKey().
 */
trait HasLabel
{
    abstract protected static function labelKey(): string;

    public function label(): string
    {
        return __(static::labelKey().'.'.$this->value);
    }

    /**
     * Пары «значение => подпись» для выпадающих списков и фильтров.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
