<?php

namespace App\Enum;

enum MiniProjectStatus: string
{
    case Active = 'ACTIF';
    case Paused = 'EN_PAUSE';
    case Done = 'TERMINE';
    case Abandoned = 'ABANDONNE';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Actif',
            self::Paused => 'En pause',
            self::Done => 'Terminé',
            self::Abandoned => 'Abandonné',
        };
    }
}
