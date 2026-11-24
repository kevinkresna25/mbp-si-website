<?php

namespace App\Enums;

enum Wilayah: string
{
    case DalamPerum = 'dalam_perum';
    case LuarPerum = 'luar_perum';
    case PerluDicek = 'perlu_dicek';

    public function label(): string
    {
        return match ($this) {
            self::DalamPerum => 'Dalam perum',
            self::LuarPerum => 'Luar perum',
            self::PerluDicek => 'Perlu dicek',
        };
    }
}
