<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Cloudfret\BulkMessaging\Facades\BulkMessaging;
use Cloudfret\BulkMessaging\Helpers\BulkMessagingHelper;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class SendWhatsAppMessage implements ShouldQueue
{
    use Queueable;

    public $phone;
    public $type;
    public $content;
    public $imageUrl;
    public $audioUrl;
    public $delayInSeconds = 0;

    /**
     * Create a new job instance.
     */
    public function __construct($phone, $type, $content, $imageUrl = null, $audioUrl = null)
    {
        $this->phone = $phone;
        $this->type = $type;
        $this->content = $content;
        $this->imageUrl = $imageUrl;
        $this->audioUrl = $audioUrl;
        
        // Appliquer le délai aléatoire basé sur la configuration
        $config = config('bulk-messaging.delay', []);
        if ($config['enabled'] ?? true) {
            $this->delayInSeconds = BulkMessagingHelper::getRandomDelay(
                $config['min'] ?? 0,
                $config['max'] ?? 2
            );
        }
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            switch ($this->type) {
                case 'text':
                    BulkMessaging::sendMessage($this->phone, $this->content);
                    break;
                case 'image':
                    if ($this->imageUrl) {
                        // Read file from storage and convert to base64
                        $fileContent = Storage::disk('local')->get($this->imageUrl);
                        $fullPath = Storage::disk('local')->path($this->imageUrl);

                        // Detect real MIME type and map to WhatsApp supported format
                        $mimeType = mime_content_type($fullPath);
                        $extension = $this->getWhatsAppSupportedExtension($mimeType);

                        if (!$extension) {
                            throw new \Exception("Unsupported image format: {$mimeType}");
                        }

                        $base64Image = 'data:image/' . $extension . ';base64,' . base64_encode($fileContent);
                        BulkMessaging::sendImage($this->phone, $base64Image, $this->content, 10, true);
                    }
                    break;

                case 'audio':
                    if ($this->audioUrl) {
                        // Read file from storage and convert to base64
                        $fileContent = Storage::disk('local')->get($this->audioUrl);
                        $base64Audio = 'data:audio/' . pathinfo($this->audioUrl, PATHINFO_EXTENSION) . ';base64,' . base64_encode($fileContent);
                        BulkMessaging::sendDocument($this->phone, 'audio.mp3', $base64Audio, $this->content, 10, true);
                    }
                    break;
            }

            // Log to file instead of database to avoid SQLite locking
            \Illuminate\Support\Facades\Log::channel('single')->info("Message envoyé à {$this->phone} après {$this->delayInSeconds}s de délai", [
                'type' => $this->type,
                'result' => $result ?? null
            ]);

            // No file cleanup needed - handled by CleanupMediaFiles job
        } catch (\Exception $e) {
            Log::error("Erreur envoi message à {$this->phone}: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get WhatsApp supported image extension from MIME type
     */
    private function getWhatsAppSupportedExtension(string $mimeType): ?string
    {
        $supportedFormats = [
            'image/jpeg' => 'jpeg',
            'image/jpg' => 'jpeg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/svg+xml' => 'svg',
            'image/webp' => 'webp',
            'image/bmp' => 'bmp',
        ];

        return $supportedFormats[$mimeType] ?? null;
    }
}
