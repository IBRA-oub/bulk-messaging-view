<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\Storage;
use App\Jobs\SendWhatsAppMessage;
use Cloudfret\UltraMsg\Facades\UltraMsg;
use Mockery;
use Tests\TestCase;

class SendWhatsAppMessageTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_send_text_message()
    {
        $mock = Mockery::mock('alias:' . UltraMsg::class);
        $mock->shouldReceive('sendMessage')
             ->once()
             ->with('+212612345678', 'Hello World')
             ->andReturn(['status' => 'success']);

        $job = new SendWhatsAppMessage('+212612345678', 'text', 'Hello World');
        $job->handle();

        // No exception means success
        $this->assertTrue(true);
    }

    public function test_send_image_message()
    {
        Storage::fake('local');

        // Create a fake image file in storage
        $imagePath = 'whatsapp/image/test_image.jpg';
        Storage::disk('local')->put($imagePath, 'fake image content');

        // Mock the UltraMsg facade
        $mock = Mockery::mock('alias:' . UltraMsg::class);
        $mock->shouldReceive('sendImage')
             ->once()
             ->with('+212612345678', Mockery::pattern('/^data:image\/jpg;base64,/'), 'Caption text', 10, '', true)
             ->andReturn(['status' => 'success']);

        $job = new SendWhatsAppMessage('+212612345678', 'image', 'Caption text', $imagePath);
        $job->handle();

        // Verify file was deleted after successful send
        Storage::disk('local')->assertMissing($imagePath);

        $this->assertTrue(true);
    }

    public function test_send_audio_message()
    {
        Storage::fake('local');

        // Create a fake audio file in storage
        $audioPath = 'whatsapp/audio/test_audio.mp3';
        Storage::disk('local')->put($audioPath, 'fake audio content');

        // Mock the UltraMsg facade
        $mock = Mockery::mock('alias:' . UltraMsg::class);
        $mock->shouldReceive('sendDocument')
             ->once()
             ->with('+212612345678', 'audio.mp3', Mockery::pattern('/^data:audio\/mp3;base64,/'), 'Audio message', 10, '', true)
             ->andReturn(['status' => 'success']);

        $job = new SendWhatsAppMessage('+212612345678', 'audio', 'Audio message', null, $audioPath);
        $job->handle();

        // Verify file was deleted after successful send
        Storage::disk('local')->assertMissing($audioPath);

        $this->assertTrue(true);
    }

    public function test_handle_exception_logs_error()
    {
        $mock = Mockery::mock('alias:' . UltraMsg::class);
        $mock->shouldReceive('sendMessage')
             ->once()
             ->andThrow(new \Exception('API Error'));

        $this->expectException(\Exception::class);

        $job = new SendWhatsAppMessage('+212612345678', 'text', 'Hello');
        $job->handle();
    }

    public function test_job_has_random_delay()
    {
        $job = new SendWhatsAppMessage('+212612345678', 'text', 'Hello');
        
        // Le délai doit être entre min et max de la config
        $config = config('ultramsg.delay', []);
        $min = $config['min'] ?? 0;
        $max = $config['max'] ?? 2;
        
        $this->assertGreaterThanOrEqual($min, $job->delayInSeconds);
        $this->assertLessThanOrEqual($max, $job->delayInSeconds);
    }

    public function test_job_delay_can_be_disabled()
    {
        // Désactiver les délais
        config(['ultramsg.delay.enabled' => false]);
        
        $job = new SendWhatsAppMessage('+212612345678', 'text', 'Hello');
        
        $this->assertEquals(0, $job->delayInSeconds);
    }
}
