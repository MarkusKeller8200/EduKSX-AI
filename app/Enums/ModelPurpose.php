<?php

namespace App\Enums;

/** Wahl nach Zweck statt nach Modell (#24). Der Wert ist die Fähigkeit, die ein Modell dafür haben muss. */
enum ModelPurpose: string
{
    case Text = 'text';
    case Reasoning = 'reasoning';
    case Code = 'code';
    case Fast = 'fast';

    public function label(): string
    {
        return match ($this) {
            self::Text => 'Text',
            self::Reasoning => 'Denken',
            self::Code => 'Programmieren',
            self::Fast => 'Schnell',
        };
    }

    /** @return array<string, string> */
    public static function labels(): array
    {
        return array_column(array_map(fn (self $p): array => [$p->value, $p->label()], self::cases()), 1, 0);
    }
}
