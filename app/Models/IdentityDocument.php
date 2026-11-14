<?php

namespace App\Models;

use App\Enums\DocumentType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['type', 'storage_disk', 'storage_path', 'original_filename', 'mime_type', 'file_size', 'uploaded_at'])]
#[Hidden(['storage_disk', 'storage_path'])]
class IdentityDocument extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => DocumentType::class,
            'file_size' => 'integer',
            'uploaded_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Participant, $this>
     */
    public function participant(): BelongsTo
    {
        return $this->belongsTo(Participant::class);
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime_type, 'image/');
    }

    public function humanFileSize(): string
    {
        $size = $this->file_size;

        return $size >= 1048576
            ? number_format($size / 1048576, 1).' MB'
            : number_format(max(1, (int) round($size / 1024))).' KB';
    }
}
