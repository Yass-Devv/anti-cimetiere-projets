<?php

namespace App\Enum;

enum StepStatus: string
{
    case Todo = 'A_FAIRE';
    case Done = 'FAIT';

    public function label(): string
    {
        return match ($this) {
            self::Todo => 'À faire',
            self::Done => 'Fait',
        };
    }
}
