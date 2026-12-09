<?php
// examples/webhooks/routes.php — single multi-tenant webhook route (web.php)
use App\Http\Controllers\Api\Payments\PaymentWebhookController;
use Illuminate\Support\Facades\Route;

// M3: one route per gateway slug, throttled. The invocable controller resolves the
// tenant from the host, loads the tenant's encrypted payment-method credentials,
// and delegates to the VerifierFactory.
Route::post('/api/payments/{gateway}/webhook', PaymentWebhookController::class)
    ->middleware('throttle:60,1');
