<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Http\Controllers\WhatsAppController;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Queue;
use App\Jobs\SendWhatsAppMessage;
use ReflectionMethod;

class WhatsAppControllerTest extends TestCase
{
    protected $controller;

    protected function setUp(): void
    {
        parent::setUp();
        $this->controller = new WhatsAppController();
    }

    public function test_parse_csv()
    {
        $method = new ReflectionMethod(WhatsAppController::class, 'parseCsv');
        $method->setAccessible(true);

        // Create a temporary CSV file
        $csvContent = "phone\n0612345678\n+212612345679\n0712345678\n";
        $filePath = tempnam(sys_get_temp_dir(), 'test_csv');
        file_put_contents($filePath, $csvContent);

        $phones = $method->invoke($this->controller, $filePath);

        unlink($filePath); // Clean up

        $this->assertEquals(['0612345678', '+212612345679', '0712345678'], $phones);
    }

    public function test_parse_csv_with_header_variations()
    {
        $method = new ReflectionMethod(WhatsAppController::class, 'parseCsv');
        $method->setAccessible(true);

        // CSV with different header
        $csvContent = "numero\n0612345678\n";
        $filePath = tempnam(sys_get_temp_dir(), 'test_csv');
        file_put_contents($filePath, $csvContent);

        $phones = $method->invoke($this->controller, $filePath);

        unlink($filePath);

        $this->assertEquals(['0612345678'], $phones);
    }

    public function test_format_phone()
    {
        $method = new ReflectionMethod(WhatsAppController::class, 'formatPhone');
        $method->setAccessible(true);

        $this->assertEquals('+212612345678', $method->invoke($this->controller, '0612345678'));
        $this->assertEquals('+212612345679', $method->invoke($this->controller, '+212612345679'));
        $this->assertEquals('+212612345680', $method->invoke($this->controller, '612345680'));
    }

    public function test_store_media_file_image()
    {
        $method = new ReflectionMethod(WhatsAppController::class, 'storeMediaFile');
        $method->setAccessible(true);

        $controller = new WhatsAppController();

        // Create a mock uploaded file
        $uploadedFile = $this->createMock(\Illuminate\Http\UploadedFile::class);
        $uploadedFile->method('getClientOriginalExtension')->willReturn('jpg');
        $uploadedFile->method('storeAs')->willReturn('whatsapp/image/1640995200_abc123.jpg');

        $result = $method->invoke($controller, $uploadedFile, 'image');

        $this->assertStringStartsWith('whatsapp/image/', $result);
        $this->assertStringEndsWith('.jpg', $result);
    }

    public function test_store_media_file_audio()
    {
        $method = new ReflectionMethod(WhatsAppController::class, 'storeMediaFile');
        $method->setAccessible(true);

        $controller = new WhatsAppController();

        // Create a mock uploaded file
        $uploadedFile = $this->createMock(\Illuminate\Http\UploadedFile::class);
        $uploadedFile->method('getClientOriginalExtension')->willReturn('mp3');
        $uploadedFile->method('storeAs')->willReturn('whatsapp/audio/1640995200_def456.mp3');

        $result = $method->invoke($controller, $uploadedFile, 'audio');

        $this->assertStringStartsWith('whatsapp/audio/', $result);
        $this->assertStringEndsWith('.mp3', $result);
    }
}

