<?php

namespace App\Services;

use App\Enums\DocumentType;
use App\Models\IdentityDocument;
use App\Models\Participant;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Stores participants' documents (ID images and other required documents)
 * on a private disk with random filenames. File paths are never derived
 * from user input; files are only served through authorised endpoints.
 */
class IdentityDocuments
{
    /**
     * Store (or replace) the participant's document of the given type.
     * The previous file is only deleted after the database change commits.
     */
    public function store(Participant $participant, UploadedFile $file, DocumentType $type = DocumentType::Id): IdentityDocument
    {
        $disk = $this->diskName();
        $mime = (string) $file->getMimeType();
        $extension = config('uwaka.documents.allowed_mimes')[$mime] ?? throw new RuntimeException('Unsupported document type.');

        $path = $file->storeAs('', Str::random(40).'.'.$extension, ['disk' => $disk]);

        if ($path === false) {
            throw new RuntimeException('The document could not be stored.');
        }

        try {
            $previous = DB::transaction(function () use ($participant, $file, $disk, $path, $mime, $type) {
                $existing = $participant->documents()->where('type', $type->value)->first();
                $previous = $existing ? ['disk' => $existing->storage_disk, 'path' => $existing->storage_path] : null;

                $participant->documents()->updateOrCreate(['type' => $type->value], [
                    'storage_disk' => $disk,
                    'storage_path' => $path,
                    'original_filename' => $this->safeOriginalName($file),
                    'mime_type' => $mime,
                    'file_size' => (int) $file->getSize(),
                    'uploaded_at' => now(),
                ]);

                return $previous;
            });
        } catch (Throwable $exception) {
            Storage::disk($disk)->delete($path);

            throw $exception;
        }

        if ($previous !== null && $previous['path'] !== $path) {
            $this->deleteFile($previous['disk'], $previous['path']);
        }

        $participant->unsetRelation('identityDocument');
        $participant->unsetRelation('otherDocument');
        $participant->unsetRelation('documents');

        return $participant->documents()->where('type', $type->value)->firstOrFail();
    }

    public function delete(IdentityDocument $document): void
    {
        $disk = $document->storage_disk;
        $path = $document->storage_path;

        $document->delete();

        $this->deleteFile($disk, $path);
    }

    /**
     * Stream the document inline with headers that prevent caching and sniffing.
     */
    public function response(IdentityDocument $document, bool $download = false): StreamedResponse
    {
        $this->assertAllowedDisk($document->storage_disk);

        $extension = config('uwaka.documents.allowed_mimes')[$document->mime_type] ?? 'bin';
        $filename = $document->type->filenamePrefix().'-'.$document->loadMissing('participant')->participant->registration_reference.'.'.$extension;

        return Storage::disk($document->storage_disk)->response(
            $document->storage_path,
            $filename,
            [
                'Content-Type' => $document->mime_type,
                'Cache-Control' => 'no-store, no-cache, must-revalidate, private, max-age=0',
                'Pragma' => 'no-cache',
                'Expires' => '0',
                'X-Content-Type-Options' => 'nosniff',
                'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; object-src 'self'",
                'Referrer-Policy' => 'no-referrer',
            ],
            $download ? 'attachment' : 'inline',
        );
    }

    public function exists(IdentityDocument $document): bool
    {
        $this->assertAllowedDisk($document->storage_disk);

        return Storage::disk($document->storage_disk)->exists($document->storage_path);
    }

    private function deleteFile(string $disk, string $path): void
    {
        $this->assertAllowedDisk($disk);

        Storage::disk($disk)->delete($path);
    }

    private function diskName(): string
    {
        return (string) config('uwaka.documents.disk');
    }

    private function assertAllowedDisk(string $disk): void
    {
        if ($disk !== $this->diskName()) {
            throw new RuntimeException('Unexpected storage disk for identification document.');
        }
    }

    private function safeOriginalName(UploadedFile $file): string
    {
        $name = basename(str_replace('\\', '/', (string) $file->getClientOriginalName()));
        $name = (string) preg_replace('/[^\pL\pN\.\-_ ]+/u', '', $name);

        return Str::limit($name !== '' ? $name : 'nyaraka', 200, '');
    }
}
