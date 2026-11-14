<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * Verifies an uploaded document by its actual contents: the sniffed MIME
 * type must be allowed, images must decode as the same image type, and
 * PDFs must carry a PDF signature.
 */
class IdentityDocumentFile implements ValidationRule
{
    /**
     * @param  list<string>|null  $extensions  Allowed extensions (jpg, jpeg, png, pdf); null allows all supported types.
     */
    public function __construct(private ?array $extensions = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid()) {
            $fail('Faili halikupakiwa vizuri. Tafadhali jaribu tena.');

            return;
        }

        $mime = (string) $value->getMimeType();
        $allowed = array_keys(array_filter(
            config('uwaka.documents.allowed_mimes'),
            fn (string $extension) => $this->extensions === null || in_array($extension, $this->extensions, true),
        ));

        if (! in_array($mime, $allowed, true) || ! $this->contentsMatch($value, $mime)) {
            $fail('Faili lazima liwe '.$this->allowedDescription().'.');
        }
    }

    private function allowedDescription(): string
    {
        $extensions = $this->extensions ?? ['jpg', 'png', 'pdf'];
        $images = array_values(array_intersect(['jpg', 'png'], $extensions));
        $parts = [];

        if ($images !== []) {
            $parts[] = 'picha halisi ('.mb_strtoupper(implode(' au ', $images)).')';
        }

        if (in_array('pdf', $extensions, true)) {
            $parts[] = 'faili la PDF';
        }

        return implode(' au ', $parts);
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
