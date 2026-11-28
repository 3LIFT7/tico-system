<?php

/**
 * TICO AI Assistant — Gemini-powered
 * File: api/shop_assist.php
 *
 * Answers free-form questions about TICO by sending the user's message to
 * Google Gemini, grounded with:
 *   1. The TICO knowledge base (TICO_Chatbot_Training_Data.txt)
 *   2. The live product catalogue (from the database)
 *   3. The logged-in user's own orders & RFQs (when signed in)
 *
 * Short conversation history is kept in the session so follow-up questions
 * have context. If the API key is missing or the call fails, it falls back
 * to a simple keyword responder so the widget never goes dead.
 */

session_start();
require_once '../config/database.php';
require_once '../config/ai_config.php';

header('Content-Type: application/json');

$input   = json_decode(file_get_contents('php://input'), true);
$message = isset($input['message']) ? trim($input['message']) : '';

if ($message === '') {
    echo json_encode(['reply' => "Hi! I'm TICO's AI assistant. Ask me about our equipment, your orders, shipping, warranty, payment — anything TICO."]);
    exit;
}

// ─────────────────────────────────────────────────────────────
// 1. Build the grounding context
// ─────────────────────────────────────────────────────────────

function tico_knowledge_base(): string
{
    $path = __DIR__ . '/../TICO_Chatbot_Training_Data.txt';
    $txt  = @file_get_contents($path);
    return $txt !== false ? trim($txt) : '';
}

function tico_product_catalogue(PDO $pdo): string
{
    try {
        $stmt = $pdo->query("
            SELECT p.product_name, p.model, p.price, p.price_type, p.approximate_price,
                   p.warranty_period, p.capacity, p.throughput_rate, p.power_requirement,
                   p.material, p.origin_country, c.category_name
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.category_id
            WHERE p.is_hidden = 0
            ORDER BY c.category_name, p.product_name
            LIMIT 80
        ");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return '';
    }

    if (!$rows) return '';

    $lines = [];
    foreach ($rows as $r) {
        // Price label
        if ($r['price_type'] === 'RFQ_Only' || (float)$r['price'] <= 0) {
            $price = 'RFQ only (price on request)';
        } elseif ($r['price_type'] === 'Starting_From') {
            $price = 'from SDG ' . number_format($r['price'], 2);
        } elseif ($r['price_type'] === 'Per_Bird') {
            $price = 'SDG ' . number_format($r['price'], 2) . '/bird';
        } else {
            $price = 'SDG ' . number_format($r['price'], 2);
        }

        $parts = [];
        $parts[] = $r['product_name'] . ($r['model'] ? " (Model {$r['model']})" : '');
        if ($r['category_name'])    $parts[] = $r['category_name'];
        $parts[] = $price;
        if ($r['warranty_period'])  $parts[] = 'warranty: ' . $r['warranty_period'];
        if ($r['throughput_rate'])  $parts[] = 'throughput: ' . $r['throughput_rate'];
        elseif ($r['capacity'])     $parts[] = 'capacity: ' . $r['capacity'];
        if ($r['power_requirement']) $parts[] = 'power: ' . $r['power_requirement'];

        $lines[] = '- ' . implode(' | ', $parts);
    }

    return implode("\n", $lines);
}

function tico_user_context(PDO $pdo): string
{
    if (empty($_SESSION['user_id'])) {
        return "The visitor is NOT signed in. If they ask about their own orders, RFQs or warranty status, politely ask them to log in first so you can look up their account.";
    }

    $uid  = (int)$_SESSION['user_id'];
    $name = $_SESSION['full_name'] ?? $_SESSION['username'] ?? 'Customer';
    $out  = ["The visitor IS signed in. Name: {$name} (user #{$uid})."];

    // Recent orders with their items
    try {
        $stmt = $pdo->prepare("
            SELECT o.order_id, o.order_date, o.order_status, o.shipping_status,
                   o.total_amount, o.tracking_number,
                   GROUP_CONCAT(CONCAT(p.product_name, ' x', oi.quantity) SEPARATOR '; ') AS items
            FROM orders o
            LEFT JOIN order_items oi ON o.order_id = oi.order_id
            LEFT JOIN products p ON oi.product_id = p.product_id
            WHERE o.user_id = ?
            GROUP BY o.order_id
            ORDER BY o.order_date DESC
            LIMIT 10
        ");
        $stmt->execute([$uid]);
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($orders) {
            $out[] = "\nTheir orders:";
            foreach ($orders as $o) {
                $line = "- Order #{$o['order_id']} ({$o['order_date']}): status {$o['order_status']}, "
                      . "shipping {$o['shipping_status']}, total SDG " . number_format($o['total_amount'], 2);
                if ($o['tracking_number']) $line .= ", tracking {$o['tracking_number']}";
                if ($o['items'])           $line .= ". Items: {$o['items']}";
                $out[] = $line;
            }
        } else {
            $out[] = "\nThey have no orders yet.";
        }
    } catch (Exception $e) { /* skip */ }

    // RFQs and quotes
    try {
        $stmt = $pdo->prepare("
            SELECT r.rfq_id, r.quantity, r.status, r.admin_price, p.product_name,
                   resp.quoted_price, resp.valid_until
            FROM rfqs r
            LEFT JOIN products p ON r.product_id = p.product_id
            LEFT JOIN rfq_responses resp ON resp.rfq_id = r.rfq_id
            WHERE r.user_id = ?
            ORDER BY r.submitted_at DESC
            LIMIT 10
        ");
        $stmt->execute([$uid]);
        $rfqs = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($rfqs) {
            $out[] = "\nTheir RFQs (quote requests):";
            foreach ($rfqs as $q) {
                $line = "- RFQ #{$q['rfq_id']} for {$q['product_name']} (qty {$q['quantity']}): status {$q['status']}";
                $quote = $q['quoted_price'] ?? $q['admin_price'];
                if ($quote) {
                    $line .= ", quoted SDG " . number_format($quote, 2);
                    if ($q['valid_until']) $line .= " (valid until {$q['valid_until']})";
                }
                $out[] = $line;
            }
        }
    } catch (Exception $e) { /* skip */ }

    return implode("\n", $out);
}

// ─────────────────────────────────────────────────────────────
// 2. Call the LLM (provider-agnostic: Groq or Gemini)
// ─────────────────────────────────────────────────────────────

function tico_ai_reply(string $message): ?string
{
    global $pdo;

    $today  = date('F j, Y');
    $system =
        "You are the TICO AI Assistant, the friendly virtual assistant for AL-Tarteel Investment Co. Ltd. (TICO), "
      . "a supplier of poultry processing, feeding, and egg production equipment based in Khartoum, Sudan.\n\n"
      . "Today's date is {$today}.\n\n"
      . "Answer the customer's questions accurately and concisely (usually 2-4 sentences) using ONLY the information "
      . "provided below. Be warm and professional.\n\n"
      . "RULES:\n"
      . "- Prices and currency: use SDG figures exactly as given. Never invent prices, specs, or policies.\n"
      . "- For products marked 'RFQ only', explain they need to submit a Request for Quotation (log in → product page → Send Inquiry).\n"
      . "- If the customer asks about their own orders/RFQs/warranty and account data is provided below, answer from it. "
      . "If they're not signed in, ask them to log in first.\n"
      . "- Warranty eligibility: a product is eligible if it has a warranty period, was ordered & paid through TICO, "
      . "and the claim is within that period from dispatch. Use the order data to reason about this.\n"
      . "- If you genuinely don't have the information, say so honestly and offer to connect them with the TICO team "
      . "(email altarteelinvesment@gmail.com or phone +249 12 384 7221), or to take their contact details.\n"
      . "- Keep replies in plain text. Do not use markdown, asterisks, or headings.\n\n"
      . "=== TICO KNOWLEDGE BASE ===\n" . tico_knowledge_base() . "\n\n"
      . "=== LIVE PRODUCT CATALOGUE ===\n" . tico_product_catalogue($pdo) . "\n\n"
      . "=== CUSTOMER ACCOUNT CONTEXT ===\n" . tico_user_context($pdo);

    // Conversation history (neutral format; keep last 10 turns).
    // Drop any entries from an older format (e.g. Gemini 'parts') so a stale
    // session can't corrupt the request.
    if (!isset($_SESSION['ai_history']) || !is_array($_SESSION['ai_history'])) {
        $_SESSION['ai_history'] = [];
    }
    $_SESSION['ai_history'] = array_values(array_filter(
        $_SESSION['ai_history'],
        fn($t) => is_array($t) && isset($t['role'], $t['text'])
    ));
    $_SESSION['ai_history'][] = ['role' => 'user', 'text' => $message];
    $_SESSION['ai_history']   = array_slice($_SESSION['ai_history'], -10);

    $provider = defined('AI_PROVIDER') ? AI_PROVIDER : 'groq';
    $reply = ($provider === 'gemini')
        ? tico_call_gemini($system, $_SESSION['ai_history'])
        : tico_call_groq($system, $_SESSION['ai_history']);

    if ($reply === null) {
        return null;
    }
    $reply = trim($reply);

    // Remember the assistant's turn for follow-up context
    $_SESSION['ai_history'][] = ['role' => 'assistant', 'text' => $reply];
    $_SESSION['ai_history']   = array_slice($_SESSION['ai_history'], -10);

    return $reply;
}

/** Groq — OpenAI-compatible chat completions (free, no card). */
function tico_call_groq(string $system, array $history): ?string
{
    if (!defined('GROQ_API_KEY') || GROQ_API_KEY === '') {
        return null;
    }

    $messages = [['role' => 'system', 'content' => $system]];
    foreach ($history as $turn) {
        if (!isset($turn['role'], $turn['text'])) continue;
        $messages[] = ['role' => $turn['role'], 'content' => $turn['text']];
    }

    $payload = [
        'model'       => defined('GROQ_MODEL') ? GROQ_MODEL : 'llama-3.3-70b-versatile',
        'messages'    => $messages,
        'temperature' => 0.4,
        'max_tokens'  => 700,
    ];

    $ch = curl_init('https://api.groq.com/openai/v1/chat/completions');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . GROQ_API_KEY,
        ],
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_TIMEOUT        => 30,
    ]);
    $res  = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($res === false || $code !== 200) {
        return null;
    }
    $data = json_decode($res, true);
    return $data['choices'][0]['message']['content'] ?? null;
}

/** Google Gemini — generateContent. */
function tico_call_gemini(string $system, array $history): ?string
{
    if (!defined('GEMINI_API_KEY') || GEMINI_API_KEY === '') {
        return null;
    }

    $contents = [];
    foreach ($history as $turn) {
        if (!isset($turn['role'], $turn['text'])) continue;
        $contents[] = [
            'role'  => $turn['role'] === 'assistant' ? 'model' : 'user',
            'parts' => [['text' => $turn['text']]],
        ];
    }

    $payload = [
        'system_instruction' => ['parts' => [['text' => $system]]],
        'contents'           => $contents,
        'generationConfig'   => ['temperature' => 0.4, 'maxOutputTokens' => 700],
    ];

    $url = 'https://generativelanguage.googleapis.com/v1beta/models/'
         . rawurlencode(GEMINI_MODEL) . ':generateContent?key=' . GEMINI_API_KEY;

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_TIMEOUT        => 30,
    ]);
    $res  = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($res === false || $code !== 200) {
        return null;
    }
    $data = json_decode($res, true);
    return $data['candidates'][0]['content']['parts'][0]['text'] ?? null;
}

// ─────────────────────────────────────────────────────────────
// 3. Keyword fallback (used only if the LLM is unavailable)
// ─────────────────────────────────────────────────────────────

function tico_keyword_fallback(string $message, PDO $pdo): string
{
    $lower = strtolower($message);

    if (strpos($lower, 'shipping') !== false || strpos($lower, 'delivery') !== false) {
        return "We offer secure shipping and freight for our industrial equipment globally, typically 2-6 weeks for large systems depending on destination. Want a shipping estimate for a specific order?";
    }
    if (strpos($lower, 'return') !== false || strpos($lower, 'refund') !== false) {
        return "Standardized parts can be returned within 30 days of delivery (restocking fee applies); custom-manufactured systems are final sale. Do you need help with a current return?";
    }
    if (strpos($lower, 'payment') !== false || strpos($lower, 'pay') !== false) {
        return "We accept credit/debit cards via Stripe, bank/wire transfers, and Letters of Credit for large international orders. Should I connect you with our team?";
    }
    if (strpos($lower, 'warranty') !== false) {
        return "Warranty-eligible products come with a 1-year warranty (valid 13 months from dispatch) covering free replacement parts, repair reimbursement, and 1-on-1 tech support, provided the item was ordered and paid through TICO.";
    }
    if (strpos($lower, 'track') !== false) {
        return "You can track an order from the 'My Orders' section of your account, or give me your Order ID and I'll look it up.";
    }

    // Try a product lookup
    $words = explode(' ', preg_replace('/[^a-zA-Z0-9\s]/', '', strtolower($message)));
    foreach ($words as $word) {
        if (strlen($word) >= 4 && !in_array($word, ['what', 'this', 'that', 'have', 'with', 'about', 'know', 'your'])) {
            try {
                $stmt = $pdo->prepare("SELECT product_name, price, price_type FROM products WHERE (product_name LIKE ? OR description LIKE ?) AND is_hidden = 0 LIMIT 1");
                $stmt->execute(["%$word%", "%$word%"]);
                if ($p = $stmt->fetch()) {
                    $price = ($p['price_type'] === 'RFQ_Only' || $p['price'] <= 0)
                        ? "available via Request for Quotation (RFQ)"
                        : "priced at SDG " . number_format($p['price'], 2);
                    return "We have the {$p['product_name']}, {$price}. Would you like its technical specs or a quote?";
                }
            } catch (Exception $e) { /* skip */ }
            break;
        }
    }

    return "I'm not certain about that one. You can reach our team at altarteelinvesment@gmail.com or +249 12 384 7221, or I can take your details so they can follow up. What would you prefer?";
}

// ─────────────────────────────────────────────────────────────
// 4. Respond
// ─────────────────────────────────────────────────────────────

$reply = tico_ai_reply($message);
if ($reply === null) {
    $reply = tico_keyword_fallback($message, $pdo);
}

echo json_encode(['reply' => $reply]);
