<?php

use App\Http\Controllers\Api\WhatsAppWebhookController;
use Illuminate\Support\Facades\Route;

Route::match(['get', 'post'], '/whatsapp/webhook', [WhatsAppWebhookController::class, 'handle'])
    ->middleware('throttle:180,1')
    ->name('whatsapp.webhook');
