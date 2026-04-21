<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Inertia\Inertia;

class WhatsAppConfigController extends Controller
{
    /**
     * Display WhatsApp configuration form
     */
    public function show()
    {
        $config = [
            'delay_enabled' => Config::get('ultramsg.delay.enabled', env('ULTRAMSG_DELAY_ENABLED', true)),
            'delay_min' => Config::get('ultramsg.delay.min', env('ULTRAMSG_DELAY_MIN', 0)),
            'delay_max' => Config::get('ultramsg.delay.max', env('ULTRAMSG_DELAY_MAX', 2)),
        ];

        return Inertia::render('whatsapp-config', ['config' => $config]);
    }

    /**
     * Update WhatsApp configuration
     */
    public function update(Request $request)
    {
        $validated = $request->validate([
            'delay_enabled' => 'required|boolean',
            'delay_min' => 'required|integer|min:0|max:60',
            'delay_max' => 'required|integer|min:0|max:60',
        ]);

        // Validate min <= max
        if ($validated['delay_min'] > $validated['delay_max']) {
            return back()->withErrors([
                'delay_min' => 'Le délai minimum ne peut pas être supérieur au délai maximum.',
            ])->withInput();
        }

        // Update .env file
        $this->updateEnv([
            'ULTRAMSG_DELAY_ENABLED' => $validated['delay_enabled'] ? 'true' : 'false',
            'ULTRAMSG_DELAY_MIN' => (string) $validated['delay_min'],
            'ULTRAMSG_DELAY_MAX' => (string) $validated['delay_max'],
        ]);

        Config::set('ultramsg.delay.enabled', $validated['delay_enabled']);
        Config::set('ultramsg.delay.min', $validated['delay_min']);
        Config::set('ultramsg.delay.max', $validated['delay_max']);

        return back()->with('success', 'Configuration WhatsApp mise à jour avec succès.');
    }

    /**
     * Update environment variables in .env file
     *
     * @param array $updates Key-value pairs to update
     */
    private function updateEnv(array $updates)
    {
        $envPath = base_path('.env');

        if (!file_exists($envPath)) {
            return;
        }

        $envContent = file_get_contents($envPath);

        foreach ($updates as $key => $value) {
            // Check if key exists
            if (strpos($envContent, $key . '=') !== false) {
                // Replace existing value
                $envContent = preg_replace(
                    '/^' . preg_quote($key) . '=.*$/m',
                    $key . '=' . $value,
                    $envContent
                );
            } else {
                // Append new line (ensure newline at end)
                if (substr($envContent, -1) !== "\n") {
                    $envContent .= "\n";
                }
                $envContent .= $key . '=' . $value . "\n";
            }
        }

        file_put_contents($envPath, $envContent);

        // Clear config cache so changes take effect
        \Artisan::call('config:clear');
    }
}
