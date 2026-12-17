<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum JoinRequestStatus: string
{
    use HasLabel;

    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Withdrawn = 'withdrawn';
    case Annulled = 'annulled';

    protected static function labelKey(): string
    {
        return 'enums.join_request_status';
    }

    /** @return list<self> */
    public function allowedTransitions(): array
    {
        return $this === self::Pending
            ? [self::Approved, self::Rejected, self::Withdrawn, self::Annulled]
            : [];
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedTransitions(), true);
    }
}
