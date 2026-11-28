<?php
/**
 * Upload endpoint for Summernote's onImageUpload callback.
 * Saves into <project>/images/products/descriptions/ and echoes
 * an ABSOLUTE URL (e.g. http://host/TICO system/images/...) so the
 * <img src> works on both the admin editor AND the public product page.
 *
 * Response:
 *   200 + plain URL on success
 *   4xx + plain error message on failure (Summernote shows alert)
 */
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    http_response_code(403);
    echo 'Forbidden';
    exit;
}

if (empty($_FILES['file']) || !is_array($_FILES['file'])) {
    http_response_code(400);
    echo 'No file received';
    exit;
}

$file = $_FILES['file'];

if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo 'Upload error (code ' . (int)$file['error'] . ')';
    exit;
}

if (!is_uploaded_file($file['tmp_name'])) {
    http_response_code(400);
    echo 'Invalid upload';
    exit;
}

// Size limit: 5 MB
$max_bytes = 5 * 1024 * 1024;
if ($file['size'] > $max_bytes) {
    http_response_code(400);
    echo 'File exceeds 5MB limit';
    exit;
}

// Real MIME check (don't trust client)
$allowed_mime = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
    'image/gif'  => 'gif',
];
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime  = $finfo->file($file['tmp_name']);
if (!isset($allowed_mime[$mime])) {
    http_response_code(400);
    echo 'Only JPEG, PNG, WEBP, or GIF allowed';
    exit;
}
$ext = $allowed_mime[$mime];

// Safe random filename (40 hex chars + collision-proof)
$filename = bin2hex(random_bytes(16)) . '.' . $ext;

$destDir = __DIR__ . '/../images/products/descriptions';
if (!is_dir($destDir) && !@mkdir($destDir, 0775, true)) {
    http_response_code(500);
    echo 'Could not create upload directory';
    exit;
}

$destPath = $destDir . DIRECTORY_SEPARATOR . $filename;
if (!move_uploaded_file($file['tmp_name'], $destPath)) {
    http_response_code(500);
    echo 'Could not save file';
    exit;
}

// Build a host-relative URL (starts with /). Works from both /admin/* and /
// dirname(SCRIPT_NAME) = /TICO%20system/admin   →   dirname() again = /TICO%20system
$project = str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'])));
if ($project === '/' || $project === '\\') $project = '';

echo $project . '/images/products/descriptions/' . $filename;
