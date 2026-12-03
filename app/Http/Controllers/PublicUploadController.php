<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicUploadController extends Controller
{
    public function __invoke(string $directory, string $filename): StreamedResponse
    {
        $path = $directory.'/'.$filename;
        $disk = Storage::disk('public');
        abort_unless($disk->exists($path), 404);

        $mime = $disk->mimeType($path);

        return $disk->response($path, null, [
            'Content-Type' => $mime === 'image/svg' ? 'image/svg+xml' : $mime,
            'Cache-Control' => 'public, max-age=300',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox",
        ]);
    }
}
