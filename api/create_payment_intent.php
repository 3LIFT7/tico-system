<?php
/**
 * ============================================================
 * Stripe Payment Intent API - api/create_payment_intent.php
 * ============================================================
 * POST endpoint that creates a Stripe PaymentIntent and
 * returns the clientSecret to the frontend JavaScript.
 *
 * Request body (JSON):
 *   { "amount": 1500, "currency": "myr", "order_type": "direct|rfq" }
 *
 * Response (JSON):
 *   { "clientSecret": "pi_xxx_secret_yyy" }
 * ============================================================
 */

session_start();

// ── Security: require login ──────────────────────────────────────────────────
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Login required.']);
    exit;
}

// ── CORS / Content-Type headers ──────────────────────────────────────────────
header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');

// ── Only allow POST requests ─────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed.']);
    exit;
}

// ── Load Stripe SDK & config ─────────────────────────────────────────────────
require_once __DIR__ . '/../config/stripe.php';

// ── Parse JSON body ───────────────────────────────────────────────────────────
$input = json_decode(file_get_contents('php://input'), true);

// Also support form-encoded body
if (empty($input)) {
    $input = $_POST;
}

$amount     = isset($input['amount'])   ? (int)$input['amount']         : 0;
$currency   = isset($input['currency']) ? strtolower($input['currency']) : 'myr';
$order_type = $input['order_type']      ?? 'direct';   // 'direct' or 'rfq'
$order_ref  = $input['order_ref']       ?? '';          // optional reference

// ── Validate amount ───────────────────────────────────────────────────────────
// Stripe amounts are in the smallest currency unit (cents / sen).
// Minimum MYR charge is MYR 2.00 = 200 sen.
if ($amount < 200) {
    http_response_code(400);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Amount must be at least MYR 2.00 (200 sen).'
    ]);
    exit;
}

// ── Create PaymentIntent via Stripe API ───────────────────────────────────────
try {
    $paymentIntent = \Stripe\PaymentIntent::create([
        // Amount in the smallest currency unit (sen for MYR)
        'amount'   => $amount,
        'currency' => $currency,

        // Allow card payments
        'automatic_payment_methods' => [
            'enabled' => true,
        ],

        // Attach metadata so you can trace this back in the Stripe dashboard
        'metadata' => [
            'user_id'    => $_SESSION['user_id'],
            'user_email' => $_SESSION['email']    ?? '',
            'user_name'  => $_SESSION['full_name'] ?? '',
            'order_type' => $order_type,
            'order_ref'  => $order_ref,
            'source'     => 'TICO System',
        ],

        // Description shown in Stripe dashboard
        'description' => 'TICO System Order – ' . ucfirst($order_type),
    ]);

    // ── Return the clientSecret to the frontend ────────────────────────────
    echo json_encode([
        'status'       => 'success',
        'clientSecret' => $paymentIntent->client_secret,
        'paymentId'    => $paymentIntent->id,
    ]);

} catch (\Stripe\Exception\InvalidRequestException $e) {
    // Bad request (e.g., invalid currency or amount)
    http_response_code(400);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Invalid payment request: ' . $e->getMessage()
    ]);
} catch (\Stripe\Exception\AuthenticationException $e) {
    // Invalid API key
    http_response_code(401);
    error_log('[TICO Stripe] Authentication error: ' . $e->getMessage());
    echo json_encode([
        'status'  => 'error',
        'message' => 'Payment service authentication failed. Please contact support.'
    ]);
} catch (\Stripe\Exception\ApiConnectionException $e) {
    // Network issue connecting to Stripe
    http_response_code(503);
    error_log('[TICO Stripe] API connection error: ' . $e->getMessage());
    echo json_encode([
        'status'  => 'error',
        'message' => 'Unable to connect to payment service. Please try again.'
    ]);
} catch (\Exception $e) {
    // Catch-all
    http_response_code(500);
    error_log('[TICO Stripe] PaymentIntent creation failed: ' . $e->getMessage());
    echo json_encode([
        'status'  => 'error',
        'message' => 'Payment processing failed. Please try again later.'
    ]);
}
