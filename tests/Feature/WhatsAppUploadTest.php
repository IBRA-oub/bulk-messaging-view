<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

class WhatsAppUploadTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('uploads');
        Queue::fake();
    }

    public function test_upload_requires_authentication()
    {
        $response = $this->post('/whatsapp/upload', []);

        $response->assertRedirect('/login');
    }

    public function test_upload_validates_csv_file()
    {
        $user = \App\Models\User::factory()->create();

        $response = $this->actingAs($user)->post('/whatsapp/upload', [
            'message_type' => 'text',
            'message_content' => 'Hello',
        ]);

        $response->assertSessionHasErrors('csv_file');
    }

    public function test_upload_validates_message_type()
    {
        $user = \App\Models\User::factory()->create();
        $csvFile = UploadedFile::fake()->create('test.csv', 100);

        $response = $this->actingAs($user)->post('/whatsapp/upload', [
            'csv_file' => $csvFile,
            'message_type' => 'invalid',
            'message_content' => 'Hello',
        ]);

        $response->assertSessionHasErrors('message_type');
    }

    public function test_upload_validates_image_file_when_type_image()
    {
        $user = \App\Models\User::factory()->create();
        $csvFile = UploadedFile::fake()->create('test.csv', 100);

        $response = $this->actingAs($user)->post('/whatsapp/upload', [
            'csv_file' => $csvFile,
            'message_type' => 'image',
            'message_content' => 'Caption',
            // Missing image_file
        ]);

        $response->assertSessionHasErrors('image_file');
    }

    public function test_upload_validates_audio_file_when_type_audio()
    {
        $user = \App\Models\User::factory()->create();
        $csvFile = UploadedFile::fake()->create('test.csv', 100);

        $response = $this->actingAs($user)->post('/whatsapp/upload', [
            'csv_file' => $csvFile,
            'message_type' => 'audio',
            'message_content' => 'Audio message',
            // Missing audio_file
        ]);

        $response->assertSessionHasErrors('audio_file');
    }

    public function test_upload_validates_image_file_extension()
    {
        $user = \App\Models\User::factory()->create();
        $csvFile = UploadedFile::fake()->create('test.csv', 100);
        $invalidImageFile = UploadedFile::fake()->create('test.txt', 100)->mimeType('text/plain');

        $response = $this->actingAs($user)->post('/whatsapp/upload', [
            'csv_file' => $csvFile,
            'message_type' => 'image',
            'message_content' => 'Caption',
            'image_file' => $invalidImageFile,
        ]);

        $response->assertSessionHasErrors('image_file');
    }

    public function test_upload_validates_audio_file_extension()
    {
        $user = \App\Models\User::factory()->create();
        $csvFile = UploadedFile::fake()->create('test.csv', 100);
        $invalidAudioFile = UploadedFile::fake()->create('test.wav', 100)->mimeType('audio/wav');

        $response = $this->actingAs($user)->post('/whatsapp/upload', [
            'csv_file' => $csvFile,
            'message_type' => 'audio',
            'message_content' => 'Audio message',
            'audio_file' => $invalidAudioFile,
        ]);

        $response->assertSessionHasErrors('audio_file');
    }

    public function test_successful_upload_dispatches_jobs()
    {
        $user = \App\Models\User::factory()->create();

        // Create CSV content
        $csvContent = "phone\n0612345678\n0712345679\n";
        $csvFile = UploadedFile::fake()->createWithContent('phones.csv', $csvContent);

        $response = $this->actingAs($user)->post('/whatsapp/upload', [
            'csv_file' => $csvFile,
            'message_type' => 'text',
            'message_content' => 'Hello World',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Assert jobs were dispatched
        Queue::assertPushed(\App\Jobs\SendWhatsAppMessage::class, 2); // Two phones
    }

    public function test_upload_page_renders_for_authenticated_user()
    {
        $user = \App\Models\User::factory()->create();

        $response = $this->actingAs($user)->get('/whatsapp');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page->component('whatsapp'));
    }
}
