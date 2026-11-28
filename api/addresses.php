<?php
/**
 * ============================================================
 * Addresses CRUD API  –  api/addresses.php
 * ============================================================
 * GET  ?action=list                 → all saved addresses for session user
 * POST action=add                   → add new address
 * POST action=delete &address_id=X  → delete address (own only)
 * POST action=set_default &address_id=X → set as default
 * ============================================================
 */
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

// Must be logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Not authenticated.']);
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$action  = $_GET['action'] ?? $_POST['action'] ?? 'list';

// ── Helpers ────────────────────────────────────────────────────────────────
function respond(array $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

// ── LIST ───────────────────────────────────────────────────────────────────
if ($action === 'list') {
    $stmt = $pdo->prepare(
        "SELECT address_id, label, company, building, street, city, state, postal_code, country, is_default
         FROM user_addresses
         WHERE user_id = ?
         ORDER BY is_default DESC, created_at DESC"
    );
    $stmt->execute([$user_id]);
    respond(['status' => 'success', 'addresses' => $stmt->fetchAll()]);
}

// ── ADD ────────────────────────────────────────────────────────────────────
if ($action === 'add') {
    $data = json_decode(file_get_contents('php://input'), true) ?: $_POST;

    $label       = trim($data['label']       ?? 'Head Office');
    $company     = trim($data['company']     ?? '');
    $building    = trim($data['building']    ?? '');
    $street      = trim($data['street']      ?? '');
    $city        = trim($data['city']        ?? '');
    $state       = trim($data['state']       ?? '');
    $postal_code = trim($data['postal_code'] ?? '');
    $country     = trim($data['country']     ?? '');
    $make_default = !empty($data['is_default']);

    if (!$street || !$city) {
        respond(['status' => 'error', 'message' => 'Street address and city are required.'], 422);
    }

    $pdo->beginTransaction();

    // If this is to be default, clear existing defaults first
    if ($make_default) {
        $pdo->prepare("UPDATE user_addresses SET is_default = 0 WHERE user_id = ?")
            ->execute([$user_id]);
    }

    // If this is the user's first address, auto-make it default
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM user_addresses WHERE user_id = ?");
    $countStmt->execute([$user_id]);
    $total = (int)$countStmt->fetchColumn();
    if ($total === 0) $make_default = true;

    $stmt = $pdo->prepare(
        "INSERT INTO user_addresses (user_id, label, company, building, street, city, state, postal_code, country, is_default)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([$user_id, $label, $company, $building, $street, $city, $state, $postal_code, $country, $make_default ? 1 : 0]);
    $new_id = $pdo->lastInsertId();

    $pdo->commit();

    // Return the newly created address
    $new = $pdo->prepare("SELECT * FROM user_addresses WHERE address_id = ?");
    $new->execute([$new_id]);

    respond(['status' => 'success', 'address' => $new->fetch(), 'message' => 'Address saved.']);
}

// ── DELETE ─────────────────────────────────────────────────────────────────
if ($action === 'delete') {
    $data       = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $address_id = (int)($data['address_id'] ?? 0);

    if (!$address_id) respond(['status' => 'error', 'message' => 'Missing address_id.'], 422);

    // Only delete own addresses
    $stmt = $pdo->prepare("DELETE FROM user_addresses WHERE address_id = ? AND user_id = ?");
    $stmt->execute([$address_id, $user_id]);

    if ($stmt->rowCount() === 0) {
        respond(['status' => 'error', 'message' => 'Address not found.'], 404);
    }

    // If we deleted the default, make the most recent one default
    $pdo->prepare(
        "UPDATE user_addresses SET is_default = 1
         WHERE user_id = ? ORDER BY created_at DESC LIMIT 1"
    )->execute([$user_id]);

    respond(['status' => 'success', 'message' => 'Address deleted.']);
}

// ── SET DEFAULT ────────────────────────────────────────────────────────────
if ($action === 'set_default') {
    $data       = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $address_id = (int)($data['address_id'] ?? 0);

    if (!$address_id) respond(['status' => 'error', 'message' => 'Missing address_id.'], 422);

    $pdo->beginTransaction();
    $pdo->prepare("UPDATE user_addresses SET is_default = 0 WHERE user_id = ?")->execute([$user_id]);
    $pdo->prepare("UPDATE user_addresses SET is_default = 1 WHERE address_id = ? AND user_id = ?")->execute([$address_id, $user_id]);
    $pdo->commit();

    respond(['status' => 'success', 'message' => 'Default address updated.']);
}

// ── UPDATE ─────────────────────────────────────────────────────────────────
if ($action === 'update') {
    $data       = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $address_id = (int)($data['address_id'] ?? 0);
    if (!$address_id) respond(['status' => 'error', 'message' => 'Missing address_id.'], 422);

    $label       = trim($data['label']       ?? 'Head Office');
    $company     = trim($data['company']     ?? '');
    $building    = trim($data['building']    ?? '');
    $street      = trim($data['street']      ?? '');
    $city        = trim($data['city']        ?? '');
    $state       = trim($data['state']       ?? '');
    $postal_code = trim($data['postal_code'] ?? '');
    $make_default = !empty($data['is_default']);

    if (!$street || !$city) respond(['status' => 'error', 'message' => 'Street and city required.'], 422);

    $pdo->beginTransaction();
    if ($make_default) {
        $pdo->prepare("UPDATE user_addresses SET is_default = 0 WHERE user_id = ?")->execute([$user_id]);
    }
    $stmt = $pdo->prepare(
        "UPDATE user_addresses SET label=?, company=?, building=?, street=?, city=?, state=?, postal_code=?, is_default=?
         WHERE address_id=? AND user_id=?"
    );
    $stmt->execute([$label, $company, $building, $street, $city, $state, $postal_code, $make_default ? 1 : 0, $address_id, $user_id]);
    $pdo->commit();

    if ($stmt->rowCount() === 0) respond(['status' => 'error', 'message' => 'Address not found.'], 404);
    respond(['status' => 'success', 'message' => 'Address updated.']);
}

respond(['status' => 'error', 'message' => 'Unknown action.'], 400);
