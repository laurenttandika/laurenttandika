<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * Verifies an uploaded identification document by its actual contents:
 * the sniffed MIME type must be allowed, images must decode as the same
 * image type, and PDFs must carry a PDF signature.
 */
class IdentityDocumentFile implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid()) {
            $fail('Faili la kitambulisho halikupakiwa vizuri. Tafadhali jaribu tena.');

            return;
        }

        $mime = (string) $value->getMimeType();
        $allowed = array_keys(config('uwaka.documents.allowed_mimes'));

        if (! in_array($mime, $allowed, true) || ! $this->contentsMatch($value, $mime)) {
            $fail('Kitambulisho lazima kiwe picha halisi (JPG au PNG) au faili la PDF.');
        }
    }

    private function contentsMatch(UploadedFile $file, string $mime): bool
    {
        $path = $file->getRealPath();

        if ($path === false) {
            return false;
        }

        if ($mime === 'application/pdf') {
            $handle = fopen($path, 'rb');
            $header = $handle ? fread($handle, 1024) : false;

            if ($handle) {
                fclose($handle);
            }

            return is_string($header) && str_contains($header, '%PDF-');
        }

        $info = @getimagesize($path);

        if ($info === false || ($info[0] ?? 0) < 1 || ($info[1] ?? 0) < 1) {
            return false;
        }

        return match ($mime) {
            'image/jpeg' => $info[2] === IMAGETYPE_JPEG,
            'image/png' => $info[2] === IMAGETYPE_PNG,
            default => false,
        };
    }
}
