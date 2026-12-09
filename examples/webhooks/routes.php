<?php
// examples/webhooks/routes.php — single multi-tenant webhook route (web.php)
use App\Http\Controllers\PaymentWebhookController;
use Illuminate\Support\Facades\Route;

// M3: one route per gateway slug, throttled. The controller resolves the tenant from the
// host, loads the tenant's encrypted payment-method credentials, and delegates to the
// VerifierFactory. Domain-verification file (some gateways require it):
Route::get('/api/payments/verify-domain/{token}', [PaymentWebhookController::class, 'domainVerificationFile']);
Route::post('/api/payments/{gateway}/webhook', [PaymentWebhookController::class, 'handle'])
    ->middleware('throttle:60,1');
