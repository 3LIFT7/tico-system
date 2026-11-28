<?php
/**
 * ============================================================
 * Stripe Webhook Handler - api/webhook.php
 * ============================================================
 * Listens for events from Stripe and updates order/payment
 * records in the database accordingly.
 *
 * Set this URL in Stripe Dashboard → Developers → Webhooks:
 *   https://yourdomain.com/TICO system/api/webhook.php
 *
 * Events handled:
 *   - payment_intent.succeeded     → mark payment Success
 *   - payment_intent.payment_failed → mark payment Failed
 *   - charge.dispute.created        → log dispute alert
 * ============================================================
 */

// ── Raw body MUST be read before any output or session start ─────────────────
$rawBody = file_get_contents('php://input');

// ── Headers ──────────────────────────────────────────────────────────────────
header('Content-Type: application/json');

// ── Load Stripe config & DB ───────────────────────────────────────────────────
require_once __DIR__ . '/../config/stripe.php';
require_once __DIR__ . '/../config/database.php';

// ── Retrieve the Stripe-Signature header ─────────────────────────────────────
$sigHeader = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';

// ── Verify and construct the event ───────────────────────────────────────────
try {
    if (!empty(STRIPE_WEBHOOK_SECRET) && !str_contains(STRIPE_WEBHOOK_SECRET, 'YOUR_WEBHOOK_SECRET')) {
        // Verified mode: validate the signature (RECOMMENDED for production)
        $event = \Stripe\Webhook::constructEvent(
            $rawBody,
            $sigHeader,
            STRIPE_WEBHOOK_SECRET
        );
    } else {
        // Dev mode: skip signature verification (only for local testing!)
        $event = \Stripe\Event::constructFrom(json_decode($rawBody, true));
        error_log('[TICO Webhook] WARNING: Webhook signature verification is DISABLED. Configure STRIPE_WEBHOOK_SECRET in .env for production.');
    }
} catch (\UnexpectedValueException $e) {
    // Invalid payload
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid payload.']);
    exit;
} catch (\Stripe\Exception\SignatureVerificationException $e) {
    // Invalid signature
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid signature.']);
    exit;
}

// ── Helper: update payment record in DB ──────────────────────────────────────
function updatePaymentStatus(PDO $pdo, string $paymentIntentId, string $status): void
{
    try {
        $stmt = $pdo->prepare(
            "UPDATE payments 
             SET payment_status = ?, stripe_payment_intent_id = ?
             WHERE stripe_payment_intent_id = ?"
        );
        $stmt->execute([$status, $paymentIntentId, $paymentIntentId]);

        // Also update the linked order status if payment succeeded
        if ($status === 'Success') {
            $stmt = $pdo->prepare("
                UPDATE orders o
                JOIN payments p ON o.order_id = p.order_id
                SET o.order_status = 'Paid'
                WHERE p.stripe_payment_intent_id = ?
            ");
            $stmt->execute([$paymentIntentId]);
        }
    } catch (PDOException $e) {
        error_log('[TICO Webhook] DB update failed: ' . $e->getMessage());
    }
}

// ── Handle the event ─────────────────────────────────────────────────────────
$type   = $event->type;
$object = $event->data->object;

switch ($type) {

    // ── Payment succeeded ──────────────────────────────────────────────────
    case 'payment_intent.succeeded':
        $paymentIntentId = $object->id;
        $amount          = $object->amount;          // in smallest unit (sen)
        $currency        = strtoupper($object->currency);
        $customerEmail   = $object->metadata->user_email ?? 'unknown';

        error_log(sprintf(
            '[TICO Webhook] ✅ Payment SUCCEEDED | PI: %s | Amount: %s %.2f | Customer: %s',
            $paymentIntentId,
            $currency,
            $amount / 100,
            $customerEmail
        ));

        // Update payment record in the database
        updatePaymentStatus($pdo, $paymentIntentId, 'Success');
        break;

    // ── Payment failed ─────────────────────────────────────────────────────
    case 'payment_intent.payment_failed':
        $paymentIntentId = $object->id;
        $errorMessage    = $object->last_payment_error->message ?? 'Unknown error';

        error_log(sprintf(
            '[TICO Webhook] ❌ Payment FAILED | PI: %s | Reason: %s',
            $paymentIntentId,
            $errorMessage
        ));

        updatePaymentStatus($pdo, $paymentIntentId, 'Failed');
        break;

    // ── Dispute / chargeback created ───────────────────────────────────────
    case 'charge.dispute.created':
        $chargeId = $object->charge ?? 'unknown';
        $amount   = $object->amount ?? 0;

        error_log(sprintf(
            '[TICO Webhook] ⚠️ DISPUTE CREATED | Charge: %s | Amount: %.2f',
            $chargeId,
            $amount / 100
        ));
        // TODO: notify admin via email
        break;

    // ── Ignore all other event types ───────────────────────────────────────
    default:
        error_log('[TICO Webhook] Unhandled event type: ' . $type);
        break;
}

// ── Acknowledge receipt to Stripe (MUST return 2xx) ──────────────────────────
http_response_code(200);
echo json_encode(['status' => 'received', 'event' => $type]);
