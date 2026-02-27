<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Webhooks\StripeWebhookController;
use App\Http\Controllers\Webhooks\GitHubWebhookController;
use App\Http\Controllers\Webhooks\TelegramWebhookController;
use App\Http\Controllers\Webhooks\TwilioWebhookController;

/*
|--------------------------------------------------------------------------
| Webhook Routes
|--------------------------------------------------------------------------
|
| These routes handle inbound webhooks from external services.
| They are designed to be stateless and secure.
|
*/

// Stripe webhooks for payment processing
Route::prefix('webhooks/stripe')->group(function () {
    Route::post('/', [StripeWebhookController::class, 'handle'])
        ->name('webhooks.stripe');
});

// GitHub webhooks for repository monitoring
Route::prefix('webhooks/github')->group(function () {
    Route::post('/', [GitHubWebhookController::class, 'handle'])
        ->name('webhooks.github');
});

// Telegram bot webhooks
Route::prefix('webhooks/telegram')->group(function () {
    Route::post('/{botToken}', [TelegramWebhookController::class, 'handle'])
        ->name('webhooks.telegram');
});

// Twilio webhooks for SMS replies
Route::prefix('webhooks/twilio')->group(function () {
    Route::post('/', [TwilioWebhookController::class, 'handle'])
        ->name('webhooks.twilio');
});

// Generic webhook endpoint for customer integrations
Route::prefix('webhooks/inbound')->group(function () {
    Route::post('/{webhookId}', function ($webhookId) {
        // This would be implemented by customers for their own integrations
        return response()->json(['message' => 'Webhook received'], 200);
    })->name('webhooks.inbound');
});