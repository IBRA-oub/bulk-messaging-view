<?php

use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;
use App\Http\Controllers\WhatsAppController;
use App\Http\Controllers\WhatsAppConfigController;

Route::inertia('/', 'welcome', [
    'canRegister' => Features::enabled(Features::registration()),
])->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
    Route::inertia('/whatsapp', 'whatsapp')->name('whatsapp.upload');
    Route::post('/whatsapp/upload', [WhatsAppController::class, 'upload'])->name('whatsapp.upload.post');
    
    // WhatsApp Configuration
    Route::get('/whatsapp/config', [WhatsAppConfigController::class, 'show'])->name('whatsapp.config');
    Route::post('/whatsapp/config', [WhatsAppConfigController::class, 'update'])->name('whatsapp.config.update');
});

require __DIR__.'/settings.php';
