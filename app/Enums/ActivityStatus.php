<?php

namespace App\Enums;

enum ActivityStatus: string
{
    case Running = 'running';
    case Success = 'success';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Running => 'Running',
            self::Success => 'Successful',
            self::Failed => 'Failed',
        };
    }
}
