<?php

namespace App\Enums;

/**
 * Which documents an event asks its participants for.
 */
enum DocumentRequirement: string
{
    case None = 'none';
    case IdImage = 'id';
    case Other = 'other';
    case Both = 'both';

    public function label(): string
    {
        return match ($this) {
            self::None => 'Hakuna nyaraka',
            self::IdImage => 'Picha ya kitambulisho',
            self::Other => 'Nyaraka nyingine',
            self::Both => 'Kitambulisho na nyaraka nyingine',
        };
    }

    public function requiresIdImage(): bool
    {
        return $this === self::IdImage || $this === self::Both;
    }

    public function requiresOtherDocument(): bool
    {
        return $this === self::Other || $this === self::Both;
    }

    /**
     * @return list<DocumentType>
     */
    public function documentTypes(): array
    {
        return array_values(array_filter([
            $this->requiresIdImage() ? DocumentType::Id : null,
            $this->requiresOtherDocument() ? DocumentType::Other : null,
        ]));
    }
}
