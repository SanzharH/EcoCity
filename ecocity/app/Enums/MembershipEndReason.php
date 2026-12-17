<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum MembershipEndReason: string
{
    use HasLabel;

    case Left = 'left';
    case RemovedByCaptain = 'removed_by_captain';
    case RemovedByAdmin = 'removed_by_admin';
    case Blocked = 'blocked';
    case TeamDisbanded = 'team_disbanded';

    protected static function labelKey(): string
    {
        return 'enums.membership_end_reason';
    }
}
