<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum EventStatus: string
{
    use HasLabel;

    case Draft = 'draft';
    case RegistrationOpen = 'registration_open';
    case RegistrationClosed = 'registration_closed';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    protected static function labelKey(): string
    {
        return 'enums.event_status';
    }

    /**
     * Статусы, в которые разрешён переход из текущего (без учёта
     * дополнительных условий по датам — их проверяет EventStatusService).
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::RegistrationOpen, self::Cancelled],
            self::RegistrationOpen => [self::Draft, self::RegistrationClosed, self::Cancelled],
            self::RegistrationClosed => [self::RegistrationOpen, self::Completed, self::Cancelled],
            self::Completed, self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedTransitions(), true);
    }

    /** Видно ли мероприятие всем, кроме администратора. */
    public function isPublic(): bool
    {
        return $this !== self::Draft;
    }

    /** Финальные статусы: регистрации на них не влияют на изменение состава команды. */
    public function isFinal(): bool
    {
        return $this === self::Completed || $this === self::Cancelled;
    }

    /** CSS-модификатор метки статуса. */
    public function tagClass(): string
    {
        return match ($this) {
            self::Draft => 'tag--draft',
            self::RegistrationOpen => 'tag--open',
            self::RegistrationClosed => 'tag--closed',
            self::Completed => 'tag--completed',
            self::Cancelled => 'tag--cancelled',
        };
    }
}
