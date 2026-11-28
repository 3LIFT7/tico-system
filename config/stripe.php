<?php
/**
 * ============================================================
 * Stripe Configuration - config/stripe.php
 * ============================================================
 * Loads environment variables from .env and initialises the
 * Stripe PHP SDK with your Secret Key.
 *
 * Usage: require_once 'config/stripe.php';
 * ============================================================
 */

// ---------------------------------------------------------------------------
// 1. Load the Composer autoloader (includes stripe/stripe-php)
// ---------------------------------------------------------------------------
$composerAutoload = __DIR__ . '/../vendor/autoload.php';
if (!file_exists($composerAutoload)) {
    http_response_code(500);
    die(json_encode([
        'status'  => 'error',
        'message' => 'Stripe SDK not found. Run: composer require stripe/stripe-php'
    ]));
}
require_once $composerAutoload;

// ---------------------------------------------------------------------------
// 2. Parse the .env file (simple key=value parser — no extra package needed)
// ---------------------------------------------------------------------------
function loadEnv(string $path): void
{
    if (!file_exists($path)) return;

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        // Skip comment lines
        if (str_starts_with(trim($line), '#')) continue;

        // Split on the first '=' only
        [$key, $value] = array_pad(explode('=', $line, 2), 2, '');
        $key   = trim($key);
        $value = trim($value);

        // Remove surrounding quotes if present
        $value = trim($value, '"\'');

        if ($key !== '' && !array_key_exists($key, $_ENV)) {
            $_ENV[$key]    = $value;
            putenv("$key=$value");
        }
    }
}

// Load .env from the project root (one level up from /config)
loadEnv(__DIR__ . '/../.env');

// ---------------------------------------------------------------------------
// 3. Read keys from environment
// ---------------------------------------------------------------------------
define('STRIPE_SECRET_KEY',      $_ENV['STRIPE_SECRET_KEY']      ?? '');
define('STRIPE_PUBLISHABLE_KEY', $_ENV['STRIPE_PUBLISHABLE_KEY'] ?? '');
define('STRIPE_WEBHOOK_SECRET',  $_ENV['STRIPE_WEBHOOK_SECRET']  ?? '');

// ---------------------------------------------------------------------------
// 4. Validate that real keys have been configured
// ---------------------------------------------------------------------------
if (
    empty(STRIPE_SECRET_KEY) ||
    str_contains(STRIPE_SECRET_KEY, 'YOUR_SECRET_KEY')
) {
    // In production this would be a fatal error; in dev show a helpful message
    error_log('[TICO Stripe] WARNING: Stripe secret key is not configured in .env');
}

// ---------------------------------------------------------------------------
// 5. Initialise the Stripe SDK with the secret key
// ---------------------------------------------------------------------------
\Stripe\Stripe::setApiKey(STRIPE_SECRET_KEY);

// Optional: set app info for Stripe dashboard identification
\Stripe\Stripe::setAppInfo(
    'TICO System',
    '1.0.0',
    'https://tico.com'
);
