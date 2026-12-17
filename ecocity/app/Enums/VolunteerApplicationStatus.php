<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum VolunteerApplicationStatus: string
{
    use HasLabel;

    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    protected static function labelKey(): string
    {
        return 'enums.volunteer_application_status';
    }

    /** @return list<self> */
    public function allowedTransitions(): array
    {
        return $this === self::Pending ? [self::Approved, self::Rejected] : [];
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedTransitions(), true);
    }

    /** CSS-модификатор метки статуса. */
    public function tagClass(): string
    {
        return match ($this) {
            self::Pending => 'tag--closed',
            self::Approved => 'tag--open',
            self::Rejected => 'tag--cancelled',
        };
    }
}
