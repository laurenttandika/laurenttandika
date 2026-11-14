<?php

namespace App\Enums;

/**
 * Kinds of documents a participant can upload for an event.
 */
enum DocumentType: string
{
    case Id = 'id';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Id => 'Kitambulisho',
            self::Other => 'Nyaraka',
        };
    }

    /**
     * The form field name used for uploads of this type.
     */
    public function inputName(): string
    {
        return match ($this) {
            self::Id => 'document',
            self::Other => 'other_document',
        };
    }

    /**
     * Prefix for the filename used when an administrator opens the document.
     */
    public function filenamePrefix(): string
    {
        return match ($this) {
            self::Id => 'kitambulisho',
            self::Other => 'nyaraka',
        };
    }
}
