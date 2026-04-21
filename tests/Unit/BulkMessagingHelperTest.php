<?php

namespace Tests\Unit;

use Tests\TestCase;
use Cloudfret\BulkMessaging\Helpers\BulkMessagingHelper;

class BulkMessagingHelperTest extends TestCase
{
    public function test_validate_phone_number()
    {
        $this->assertTrue(BulkMessagingHelper::isValidPhone('0612345678'));
        $this->assertTrue(BulkMessagingHelper::isValidPhone('+212612345678'));
        $this->assertTrue(BulkMessagingHelper::isValidPhone('212612345678'));
        $this->assertFalse(BulkMessagingHelper::isValidPhone('123'));
    }

    public function test_format_phone_number()
    {
        $this->assertEquals('+212612345678', BulkMessagingHelper::formatPhoneNumber('0612345678'));
        $this->assertEquals('+212612345678', BulkMessagingHelper::formatPhoneNumber('612345678'));
        $this->assertEquals('+212612345678', BulkMessagingHelper::formatPhoneNumber('+212612345678'));
    }

    public function test_validate_message()
    {
        $this->assertTrue(BulkMessagingHelper::validateMessage('Hello'));
        $this->assertFalse(BulkMessagingHelper::validateMessage(''));
        $this->assertFalse(BulkMessagingHelper::validateMessage(str_repeat('A', 4097)));
    }

    public function test_truncate_message()
    {
        $short = 'Hello';
        $this->assertEquals($short, BulkMessagingHelper::truncateMessage($short));

        $long = str_repeat('A', 5000);
        $truncated = BulkMessagingHelper::truncateMessage($long);
        $this->assertEquals(4096, strlen($truncated));
        $this->assertStringEndsWith('...', $truncated);
    }

    public function test_is_valid_url()
    {
        $this->assertTrue(BulkMessagingHelper::isValidUrl('https://example.com/image.jpg'));
        $this->assertTrue(BulkMessagingHelper::isValidUrl('http://example.com'));
        $this->assertFalse(BulkMessagingHelper::isValidUrl('not-a-url'));
    }

    public function test_is_valid_file_extension()
    {
        $this->assertTrue(BulkMessagingHelper::isValidFileExtension('image.jpg'));
        $this->assertTrue(BulkMessagingHelper::isValidFileExtension('photo.png'));
        $this->assertFalse(BulkMessagingHelper::isValidFileExtension('file.exe'));
    }

    public function test_is_valid_file_size()
    {
        $this->assertTrue(BulkMessagingHelper::isValidFileSize(1000000)); // 1MB
        $this->assertFalse(BulkMessagingHelper::isValidFileSize(17000000)); // > 16MB
    }

    public function test_get_priority()
    {
        $this->assertEquals(0, BulkMessagingHelper::getPriority('high'));
        $this->assertEquals(5, BulkMessagingHelper::getPriority('normal'));
        $this->assertEquals(10, BulkMessagingHelper::getPriority('low'));
        $this->assertEquals(10, BulkMessagingHelper::getPriority('unknown'));
    }

    public function test_generate_reference_id()
    {
        $id1 = BulkMessagingHelper::generateReferenceId();
        $id2 = BulkMessagingHelper::generateReferenceId();
        
        $this->assertStringStartsWith('MSG_', $id1);
        $this->assertStringStartsWith('MSG_', $id2);
        $this->assertNotEquals($id1, $id2);
    }

    public function test_get_random_delay_with_defaults()
    {
        // Sans paramètres, utilise la config
        $delay = BulkMessagingHelper::getRandomDelay();
        
        // Config par défaut: min=0, max=2
        $this->assertGreaterThanOrEqual(0, $delay);
        $this->assertLessThanOrEqual(2, $delay);
    }

    public function test_get_random_delay_with_custom_values()
    {
        for ($i = 0; $i < 10; $i++) {
            $delay = BulkMessagingHelper::getRandomDelay(5, 10);
            $this->assertGreaterThanOrEqual(5, $delay);
            $this->assertLessThanOrEqual(10, $delay);
        }
    }

    public function test_get_random_delay_swaps_min_max()
    {
        // Si min > max, ils doivent être échangés
        $delay = BulkMessagingHelper::getRandomDelay(10, 5);
        $this->assertGreaterThanOrEqual(5, $delay);
        $this->assertLessThanOrEqual(10, $delay);
    }

    public function test_is_valid_delay()
    {
        $this->assertTrue(BulkMessagingHelper::isValidDelay(0, 5));
        $this->assertTrue(BulkMessagingHelper::isValidDelay(1, 10));
        $this->assertFalse(BulkMessagingHelper::isValidDelay(10, 5));
        $this->assertFalse(BulkMessagingHelper::isValidDelay(-1, 5));
    }

    public function test_parse_response()
    {
        $response = [
            'success' => true,
            'message' => 'OK',
            'data' => ['id' => 123],
            'id' => 123,
        ];

        $parsed = BulkMessagingHelper::parseResponse($response);
        
        $this->assertTrue($parsed['success']);
        $this->assertEquals('OK', $parsed['message']);
        $this->assertEquals(['id' => 123], $parsed['data']);
        $this->assertEquals(123, $parsed['id']);
    }

    public function test_parse_response_from_json_string()
    {
        $json = json_encode([
            'success' => true,
            'message' => 'Message sent',
        ]);

        $parsed = BulkMessagingHelper::parseResponse($json);
        
        $this->assertTrue($parsed['success']);
        $this->assertEquals('Message sent', $parsed['message']);
    }
}
