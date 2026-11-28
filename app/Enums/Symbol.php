<?php

namespace App\Enums;

/**
 * The six symbols printed on every Jhindi Mindi die, in board order.
 */
enum Symbol: string
{
    case Chidi = 'chidi';
    case Taj = 'taj';
    case LalPaan = 'lal-paan';
    case Hukum = 'hukum';
    case Flag = 'flag';
    case Eent = 'eent';

    /**
     * Human readable name shown on the board and in the admin panel.
     */
    public function label(): string
    {
        return match ($this) {
            self::Chidi => 'Chidi',
            self::Taj => 'Taj',
            self::LalPaan => 'Lal Paan',
            self::Hukum => 'Hukum',
            self::Flag => 'Flag',
            self::Eent => 'Eent',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
