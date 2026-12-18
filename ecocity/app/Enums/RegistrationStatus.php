<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum RegistrationStatus: string
{
    use HasLabel;

    case Confirmed = 'confirmed';
    case Waitlisted = 'waitlisted';
    case CancelledByTeam = 'cancelled_by_team';
    case RemovedByAdmin = 'removed_by_admin';
    case EventCancelled = 'event_cancelled';
    case WaitlistExpired = 'waitlist_expired';

    protected static function labelKey(): string
    {
        return 'enums.registration_status';
    }

    /** Действующая регистрация: подтверждённая или в листе ожидания. */
    public function isActive(): bool
    {
        return $this === self::Confirmed || $this === self::Waitlisted;
    }

    /** @return list<self> */
    public static function active(): array
    {
        return [self::Confirmed, self::Waitlisted];
    }

    /** @return list<self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Waitlisted => [self::Confirmed, self::CancelledByTeam, self::RemovedByAdmin, self::EventCancelled, self::WaitlistExpired],
            self::Confirmed => [self::CancelledByTeam, self::RemovedByAdmin, self::EventCancelled],
            default => [],
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedTransitions(), true);
    }

    /** CSS-модификатор метки статуса. */
    public function tagClass(): string
    {
        return match ($this) {
            self::Confirmed => 'tag--open',
            self::Waitlisted => 'tag--closed',
            default => 'tag--cancelled',
        };
    }
}
