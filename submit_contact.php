<?php
require_once 'config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit;
}

// Honeypot: bots fill hidden fields. Pretend success so they don't retry.
if (!empty($_POST['company_website'])) {
    echo json_encode(['status' => 'success', 'message' => 'Thanks — your message has been sent.']);
    exit;
}

$name    = trim($_POST['name'] ?? '');
$email   = trim($_POST['email'] ?? '');
$phone   = trim($_POST['phone'] ?? '');
$subject = trim($_POST['subject'] ?? '');
$message = trim($_POST['message'] ?? '');

// Validation — report the first specific problem so the user knows what to fix.
if ($name === '' || $email === '' || $message === '') {
    echo json_encode(['status' => 'error', 'message' => 'Please fill in your name, email, and message.']);
    exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['status' => 'error', 'message' => 'That email address does not look right. Please check it.']);
    exit;
}
if (mb_strlen($name) > 150) {
    echo json_encode(['status' => 'error', 'message' => 'Please use a shorter name.']);
    exit;
}
if (mb_strlen($message) < 10) {
    echo json_encode(['status' => 'error', 'message' => 'Please add a little more detail to your message.']);
    exit;
}
if (mb_strlen($message) > 5000) {
    echo json_encode(['status' => 'error', 'message' => 'Your message is too long. Please keep it under 5000 characters.']);
    exit;
}

$ip = $_SERVER['REMOTE_ADDR'] ?? null;

try {
    $stmt = $pdo->prepare(
        "INSERT INTO contact_messages (name, email, phone, subject, message, ip_address)
         VALUES (?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([
        $name,
        $email,
        $phone !== '' ? $phone : null,
        $subject !== '' ? $subject : null,
        $message,
        $ip,
    ]);
    echo json_encode([
        'status'  => 'success',
        'message' => 'Thanks for reaching out. Our team will get back to you within one business day.',
    ]);
} catch (PDOException $e) {
    error_log('[TICO Contact] Submit failed: ' . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Something went wrong on our end. Please try again in a moment.']);
}
