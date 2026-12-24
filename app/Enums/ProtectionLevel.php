<?php

namespace App\Enums;

/** Schutzstufe von Unterhaltungen, Assistenten, Sammlungen, Betriebsorten und Werkzeugen (KONZEPT-AI §2, AI4). */
enum ProtectionLevel: string
{
    case Public = 'public';
    case Internal = 'internal';
    case Confidential = 'confidential';
    case Sensitive = 'sensitive';

    public function rank(): int
    {
        return match ($this) {
            self::Public => 0,
            self::Internal => 1,
            self::Confidential => 2,
            self::Sensitive => 3,
        };
    }

    public function label(): string
    {
        return self::labels()[$this->value];
    }

    /** Darf etwas, das bis zu dieser Stufe zugelassen ist, Daten der Stufe $level bearbeiten? */
    public function allows(self $level): bool
    {
        return $this->rank() >= $level->rank();
    }

    /** Ab «vertraulich» braucht es das Recht «Vertrauliche Daten verarbeiten». */
    public function needsConfidentialRight(): bool
    {
        return $this->rank() >= self::Confidential->rank();
    }

    /** @return array<string, string> */
    public static function labels(): array
    {
        return ['public' => 'öffentlich', 'internal' => 'intern', 'confidential' => 'vertraulich', 'sensitive' => 'besonders schützenswert'];
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
