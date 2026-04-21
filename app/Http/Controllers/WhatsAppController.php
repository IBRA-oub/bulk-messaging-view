<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Jobs\SendWhatsAppMessage;
use Cloudfret\BulkMessaging\Helpers\BulkMessagingHelper;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class WhatsAppController extends Controller
{
    public function uploadForm()
    {
        return view('whatsapp.upload');
    }

    public function upload(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'csv_file' => 'required|file|mimes:csv,txt|max:2048',
            'message_type' => 'required|in:text,image,audio',
            'message_content' => 'required|string',
            'image_file' => 'required_if:message_type,image|nullable|file|mimes:jpg,jpeg,png,gif,svg,webp,bmp|max:16384',
            'audio_file' => 'required_if:message_type,audio|nullable|file|mimes:mp3,aac,ogg|max:16384',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        // Handle file uploads and store paths (keep file for all jobs to use)
        $imagePath = null;
        $audioPath = null;

        if ($request->message_type === 'image' && $request->hasFile('image_file')) {
            $imagePath = $this->storeMediaFile($request->file('image_file'), 'image');
        } elseif ($request->message_type === 'audio' && $request->hasFile('audio_file')) {
            $audioPath = $this->storeMediaFile($request->file('audio_file'), 'audio');
        }

        $file = $request->file('csv_file');
        $path = $file->store('uploads');

        // Parse CSV
        $phones = $this->parseCsv(Storage::path($path));

        // Dispatch jobs avec délais progressifs
        $totalDelay = 0;
        $config = config('bulk-messaging.delay', []);
        $delayEnabled = $config['enabled'] ?? true;
        $delayMin = $config['min'] ?? 0;
        $delayMax = $config['max'] ?? 2;
        
        foreach ($phones as $phone) {
            if(BulkMessagingHelper::validatePhoneNumber($phone)) {
                $formattedPhone = $this->formatPhone($phone);
                
                // Créer le job avec délai cumulatif
                $job = SendWhatsAppMessage::dispatch(
                    $formattedPhone,
                    $request->message_type,
                    $request->message_content,
                    $imagePath,
                    $audioPath
                );
                
                // Appliquer un délai cumulatif si enabled
                if ($delayEnabled) {
                    $job->delay($totalDelay);
                    // Incrémenter le délai pour le prochain numéro
                    $totalDelay += BulkMessagingHelper::getRandomDelay($delayMin, $delayMax);
                }
            }
        }

        // Schedule cleanup of uploaded files after all jobs are done (1 hour delay)
        if ($imagePath || $audioPath) {
            \App\Jobs\CleanupMediaFiles::dispatch($imagePath, $audioPath)->delay(now()->addHour());
        }

        return back()->with('success', 'Messages en cours d\'envoi à ' . count($phones) . ' numéros.');
    }

    private function parseCsv($filePath)
    {
        $phones = [];
        if (($handle = fopen($filePath, "r")) !== FALSE) {
            $header = fgetcsv($handle, 1000, ",");
            $phoneIndex = array_search('phone', array_map('strtolower', $header));
            if ($phoneIndex === false) {
                $phoneIndex = 0; // Assume first column
            }
            while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                if (!empty($data[$phoneIndex])) {
                    $phones[] = trim($data[$phoneIndex]);
                }
            }
            fclose($handle);
        }
        return $phones;
    }

    private function formatPhone($phone)
    {
        // Remove spaces, dashes, etc.
        $phone = preg_replace('/\D/', '', $phone);

        return BulkMessagingHelper::formatPhoneNumber($phone);

    }

    /**
     * Encode uploaded media file to base64 and return data URL
     */
    private function encodeMediaToBase64($file, $type)
    {
        $content = file_get_contents($file->getRealPath());
        $mimeType = $file->getMimeType();

        if ($type === 'image') {
            $extension = $this->getWhatsAppSupportedExtension($mimeType);
            if (!$extension) {
                throw new \Exception("Unsupported image format: {$mimeType}");
            }
            return 'data:image/' . $extension . ';base64,' . base64_encode($content);
        } elseif ($type === 'audio') {
            $extension = pathinfo($file->getClientOriginalName(), PATHINFO_EXTENSION);
            return 'data:audio/' . $extension . ';base64,' . base64_encode($content);
        }

        return null;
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

    /**
     * Store uploaded media file and return storage path
     */
    private function storeMediaFile($file, $type)
    {
        $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
        $path = $file->storeAs('whatsapp/' . $type, $filename, 'local');

        return $path;
    }
}
