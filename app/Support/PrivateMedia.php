<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrivateMedia
{
    public static function validationRules(string $kind): array
    {
        $policy = config("hai.uploads.{$kind}");
        $maxKb = filter_var($policy['max_kb'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $mimeTypes = $policy['mime_types'] ?? '';
        abort_unless($maxKb && preg_match('#\Aimage/[a-z0-9.+-]+(?:,image/[a-z0-9.+-]+)*\z#i', $mimeTypes),
            503, 'The private upload policy is unavailable.');

        return ['file', "max:{$maxKb}", "mimetypes:{$mimeTypes}", 'image'];
    }

    public static function download(string $key): StreamedResponse
    {
        $disk = Storage::disk('local');
        abort_unless($disk->exists($key), 404);

        return $disk->download($key, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
