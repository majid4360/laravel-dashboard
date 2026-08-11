<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EditorUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_editor_upload_endpoint(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->post('/upload-editor-image', [
            'file' => UploadedFile::fake()->image('photo.png', 400, 300),
        ]);

        echo "STATUS: " . $response->getStatusCode() . "\n";
        echo "BODY: " . $response->getContent() . "\n";
    }
}
