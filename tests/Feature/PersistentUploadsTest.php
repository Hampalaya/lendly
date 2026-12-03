<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PersistentUploadsTest extends TestCase
{
    public function test_public_upload_url_serves_the_saved_file_but_cannot_serve_private_uploads(): void
    {
        Storage::fake('public')->put('listings/example.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>');
        Storage::fake('local')->put('identity-documents/1/front.jpg', 'private ID');
        Storage::disk('local')->put('listings/private.jpg', 'private file with a public-looking path');

        $this->get('/storage/listings/example.svg')->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml')
            ->assertStreamedContent('<svg xmlns="http://www.w3.org/2000/svg"/>');
        $this->get('/storage/listings/missing.svg')->assertNotFound();
        $this->get('/storage/listings/private.jpg')->assertNotFound();
        $this->get('/storage/identity-documents/1/front.jpg')->assertForbidden();
    }
}
