<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum ParticipationFormat: string
{
    use HasLabel;

    case Individual = 'individual';
    case Team = 'team';

    protected static function labelKey(): string
    {
        return 'enums.participation_format';
    }
}
