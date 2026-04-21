<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class CleanupMediaFiles implements ShouldQueue
{
    use Queueable;

    public $imagePath;
    public $audioPath;

    /**
     * Create a new job instance.
     */
    public function __construct($imagePath = null, $audioPath = null)
    {
        $this->imagePath = $imagePath;
        $this->audioPath = $audioPath;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            if ($this->imagePath && Storage::disk('local')->exists($this->imagePath)) {
                Storage::disk('local')->delete($this->imagePath);
                Log::info("Fichier image nettoyé: {$this->imagePath}");
            }

            if ($this->audioPath && Storage::disk('local')->exists($this->audioPath)) {
                Storage::disk('local')->delete($this->audioPath);
                Log::info("Fichier audio nettoyé: {$this->audioPath}");
            }
        } catch (\Exception $e) {
            Log::error("Erreur lors du nettoyage des fichiers média: " . $e->getMessage());
        }
    }
}
