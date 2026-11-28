<?php
ob_start(); // buffer output so header() redirects always work
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: auth.php");
    exit();
}

// Load .env variables for SMTP
function loadEnvProfile(string $path): void
{
    if (!file_exists($path)) return;
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (str_starts_with(trim($line), '#')) continue;
        [$key, $value] = array_pad(explode('=', $line, 2), 2, '');
        $key   = trim($key);
        $value = trim(trim($value), '"\'');
        if ($key !== '' && !array_key_exists($key, $_ENV)) {
            $_ENV[$key] = $value;
            putenv("$key=$value");
        }
    }
}
loadEnvProfile(__DIR__ . '/.env');

require_once __DIR__ . '/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$user_id   = $_SESSION['user_id'];
$message   = "";
$messageType = "";
$activeTab = $_GET['tab'] ?? 'general';

// ════════════════════════════════════════════════════════════════════════════
// SINGLE POST DISPATCHER — only ONE branch ever executes
// ════════════════════════════════════════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ── Remove profile photo ──────────────────────────────────────────────
    if (isset($_POST['remove_photo'])) {
        $s = $pdo->prepare("SELECT profile_image FROM users WHERE user_id = ?");
        $s->execute([$user_id]);
        $row = $s->fetch();
        if (!empty($row['profile_image'])) {
            $old = 'uploads/profiles/' . $row['profile_image'];
            if (file_exists($old)) @unlink($old);
        }
        $u = $pdo->prepare("UPDATE users SET profile_image = NULL WHERE user_id = ?");
        $u->execute([$user_id]);
        unset($_SESSION['profile_image']);
        ob_end_clean();
        header("Location: profile.php?tab=general&msg=photo_removed");
        exit();

        // ── STEP 1: Send OTP ──────────────────────────────────────────────────
    } elseif (isset($_POST['request_otp'])) {
        $activeTab = 'security';
        $stmt_e = $pdo->prepare("SELECT email, name FROM users WHERE user_id = ?");
        $stmt_e->execute([$user_id]);
        $u_data = $stmt_e->fetch();
        $email  = $u_data['email'];

        $otp    = sprintf("%06d", random_int(100000, 999999));
        $expiry = date("Y-m-d H:i:s", strtotime('+15 minutes'));
        $upd    = $pdo->prepare("UPDATE users SET reset_otp = ?, reset_otp_expiry = ? WHERE user_id = ?");

        if ($upd->execute([$otp, $expiry, $user_id])) {
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host       = $_ENV['SMTP_HOST'] ?? 'smtp.gmail.com';
                $mail->SMTPAuth   = true;
                $mail->Username   = $_ENV['SMTP_USER'] ?? '';
                $mail->Password   = $_ENV['SMTP_PASS'] ?? '';
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port       = (int)($_ENV['SMTP_PORT'] ?? 587);
                $mail->setFrom($_ENV['SMTP_USER'], 'TICO System');
                $mail->addAddress($email, $u_data['name']);
                $mail->isHTML(true);
                $mail->Subject = 'Verify Identity to Change TICO Password';
                $mail->Body    = '
                    <div style="font-family:Inter,Arial,sans-serif;max-width:480px;margin:0 auto;padding:32px;background:#f9fafb;border-radius:12px;">
                        <div style="text-align:center;margin-bottom:24px;">
                            <h1 style="color:#f57c00;font-size:2rem;margin:0;">TICO</h1>
                        </div>
                        <h2 style="color:#111827;font-size:1.3rem;margin-bottom:8px;">Security Verification</h2>
                        <p style="color:#374151;line-height:1.6;">Hi <strong>' . htmlspecialchars($u_data['name']) . '</strong>,</p>
                        <p style="color:#374151;line-height:1.6;">Use the code below to confirm your identity and proceed with changing your password.</p>
                        <div style="background:#fff;border:2px dashed #f57c00;border-radius:10px;text-align:center;padding:24px;margin:28px 0;">
                            <span style="font-size:2.8rem;font-weight:800;color:#f57c00;letter-spacing:10px;">' . $otp . '</span>
                        </div>
                        <p style="color:#6b7280;font-size:0.88rem;line-height:1.6;">Valid for 15 minutes.</p>
                    </div>';
                $mail->send();
                $_SESSION['otp_sent'] = true;
                $message     = "Verification code sent to your email.";
                $messageType = "success";
            } catch (Exception $e) {
                $message     = "Failed to send email. Check SMTP settings.";
                $messageType = "error";
            }
        } else {
            $message     = "Database error. Please try again.";
            $messageType = "error";
        }

        // ── STEP 2: Verify OTP ────────────────────────────────────────────────
    } elseif (isset($_POST['verify_otp_only'])) {
        $activeTab   = 'security';
        $otp_entered = trim($_POST['otp'] ?? '');
        if (empty($otp_entered)) {
            $message = "Please enter the verification code.";
            $messageType = "error";
        } else {
            $s = $pdo->prepare("SELECT reset_otp, reset_otp_expiry FROM users WHERE user_id = ?");
            $s->execute([$user_id]);
            $res = $s->fetch();
            if ($res && $res['reset_otp'] === $otp_entered && strtotime($res['reset_otp_expiry']) >= time()) {
                $_SESSION['otp_verified_change'] = true;
                unset($_SESSION['otp_sent']);
                ob_end_clean();
                header("Location: profile.php?tab=security");
                exit();
            } else {
                $message = "Invalid or expired code. Please try again.";
                $messageType = "error";
            }
        }

        // ── STEP 3: Update password ───────────────────────────────────────────
    } elseif (isset($_POST['update_password_final'])) {
        $activeTab        = 'security';
        $new_password     = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        if (!isset($_SESSION['otp_verified_change'])) {
            $message = "Session expired. Please restart the password change process.";
            $messageType = "error";
            unset($_SESSION['otp_sent']);
        } elseif (empty($new_password)) {
            $message = "Please enter a new password.";
            $messageType = "error";
        } elseif ($new_password !== $confirm_password) {
            $message = "Passwords do not match.";
            $messageType = "error";
        } elseif (strlen($new_password) < 8) {
            $message = "Password must be at least 8 characters.";
            $messageType = "error";
        } else {
            $hp = password_hash($new_password, PASSWORD_DEFAULT);
            $u  = $pdo->prepare("UPDATE users SET password = ?, reset_otp = NULL, reset_otp_expiry = NULL WHERE user_id = ?");
            if ($u->execute([$hp, $user_id])) {
                unset($_SESSION['otp_sent'], $_SESSION['otp_verified_change']);
                $message = "Password updated successfully!";
                $messageType = "success";
            } else {
                $message = "Failed to update password. Please try again.";
                $messageType = "error";
            }
        }

        // ── Reset password flow ───────────────────────────────────────────────
    } elseif (isset($_POST['reset_pw_flow'])) {
        unset($_SESSION['otp_sent'], $_SESSION['otp_verified_change']);
        ob_end_clean();
        header("Location: profile.php?tab=security");
        exit();

        // ── Profile update (General tab) ──────────────────────────────────────
    } elseif (isset($_POST['update_profile'])) {
        $full_name    = trim($_POST['full_name']    ?? '');
        $phone_number = trim($_POST['phone_number'] ?? '');
        $address      = isset($_POST['address']) ? trim($_POST['address']) : null;

        if (empty($full_name)) {
            $message = "Full Name cannot be empty.";
            $messageType = "error";
        } elseif (!empty($phone_number) && !preg_match('/^\+?[0-9\s\-()]{7,20}$/', $phone_number)) {
            $message = "Invalid phone number format.";
            $messageType = "error";
        } else {
            $update_fields = [];
            $params = [];
            $update_fields[] = "name = ?";
            $params[] = $full_name;
            $update_fields[] = "phone = ?";
            $params[] = $phone_number;
            if ($address !== null) {
                $update_fields[] = "address = ?";
                $params[] = $address;
            }
            // Image upload
            if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = 'uploads/profiles/';
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
                $file_ext   = strtolower(pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION));
                if (in_array($file_ext, ['jpg', 'jpeg', 'png', 'gif', 'avif'])) {
                    if ($_FILES['profile_image']['size'] > 2 * 1024 * 1024) {
                        $message = "Image size must be under 2MB.";
                        $messageType = "error";
                    } else {
                        $new_filename = "user_{$user_id}_" . time() . ".{$file_ext}";
                        if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $upload_dir . $new_filename)) {
                            $update_fields[] = "profile_image = ?";
                            $params[] = $new_filename;
                            $types .= "s";
                        } else {
                            $message = "Failed to upload image.";
                            $messageType = "error";
                        }
                    }
                } else {
                    $message = "Invalid image format. Only JPG, PNG, GIF, and AVIF allowed.";
                    $messageType = "error";
                }
            }
            if (empty($message)) {
                $params[] = $user_id;
                $stmt_upd = $pdo->prepare("UPDATE users SET " . implode(", ", $update_fields) . " WHERE user_id = ?");
                if ($stmt_upd->execute($params)) {
                    $message = "Profile updated successfully!";
                    $messageType = "success";
                    $_SESSION['full_name'] = $full_name;
                    if (isset($new_filename)) $_SESSION['profile_image'] = $new_filename;
                } else {
                    $message = "Failed to update profile. Please try again.";
                    $messageType = "error";
                }
            }
        }
    }
} // end POST dispatcher


// Fetch user's current data
$stmt = $pdo->prepare("SELECT name as full_name, email, phone as phone_number, address, profile_image, created_at FROM users WHERE user_id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    session_destroy();
    header("Location: auth.php");
    exit();
}

// Cleanup stale password reset session
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_SESSION['otp_sent'])) {
    if (empty($user['reset_otp']) || empty($user['reset_otp_expiry']) || strtotime($user['reset_otp_expiry']) < time()) {
        unset($_SESSION['otp_sent'], $_SESSION['otp_verified_change']);
    }
}

// Get user stats
$displayName = isset($_SESSION['full_name']) ? $_SESSION['full_name'] : (isset($_SESSION['username']) ? $_SESSION['username'] : 'User');
$initial = !empty($displayName) ? strtoupper(substr($displayName, 0, 1)) : 'U';
$memberSince = date('F Y', strtotime($user['created_at']));

// Fetch Total Orders (exclude RFQ status if they are in the same table, or just count all paid/pending orders)
$stmt_orders = $pdo->prepare("SELECT COUNT(*) as total FROM orders WHERE user_id = ? AND order_status != 'RFQ'");
$stmt_orders->execute([$user_id]);
$totalOrders = $stmt_orders->fetch()['total'];

// Fetch RFQ Submissions
$userEmail = $_SESSION['email'] ?? '';
$stmt_rfqs = $pdo->prepare("SELECT COUNT(*) as total FROM rfqs WHERE user_id = ? OR (email = ? AND email != '')");
$stmt_rfqs->execute([$user_id, $userEmail]);
$totalRFQs = $stmt_rfqs->fetch()['total'];

// Flash message from redirect
if (isset($_GET['msg']) && $_GET['msg'] === 'photo_removed') {
    $message = "Profile photo removed.";
    $messageType = "success";
}

// Activity: recent orders (limit 5)
$stmt_o5 = $pdo->prepare("
    SELECT o.order_id, o.order_date, o.order_status, o.total_amount, o.shipping_status,
           o.delivered_at,
           p.product_id, p.product_name, p.image
    FROM orders o
    LEFT JOIN order_items oi ON o.order_id = oi.order_id
    LEFT JOIN products p ON oi.product_id = p.product_id
    WHERE o.user_id = ? AND o.order_status != 'RFQ'
    GROUP BY o.order_id
    ORDER BY o.order_date DESC LIMIT 5
");
$stmt_o5->execute([$user_id]);
$recentOrders = $stmt_o5->fetchAll(PDO::FETCH_ASSOC);

// Activity: ALL RFQs + their quote responses
// PDO already included
$allRFQs = [];
$rfqResponses = [];
try {
    $user_email = $_SESSION['email'] ?? $user['email'] ?? '';
    if (!empty($user_email)) {
        $r = $pdo->prepare("SELECT r.*, p.product_name, p.image FROM rfqs r JOIN products p ON r.product_id = p.product_id WHERE r.email = ? ORDER BY r.submitted_at DESC");
        $r->execute([$user_email]);
        $allRFQs = $r->fetchAll();
    }
    if (!empty($allRFQs)) {
        $ids = array_column($allRFQs, 'rfq_id');
        $ph  = implode(',', array_fill(0, count($ids), '?'));
        $rr  = $pdo->prepare("SELECT rr.*, u.name as admin_name FROM rfq_responses rr JOIN users u ON rr.admin_id = u.user_id WHERE rr.rfq_id IN ($ph) ORDER BY rr.created_at DESC");
        $rr->execute($ids);
        foreach ($rr->fetchAll() as $resp) {
            $rfqResponses[$resp['rfq_id']][] = $resp;
        }
    }
} catch (PDOException $e) { /* fail silently */
}



?>
<?php
$path_prefix = '';
include_once 'includes/header.php';
?>

<style>
    /* ── Profile Page Styles ── */
    .profile-page-banner {
        background: linear-gradient(135deg, #111827 0%, #1f2937 50%, #111827 100%);
        padding: 60px 0 40px;
        text-align: center;
        color: #fff;
        position: relative;
        overflow: hidden;
    }

    .profile-page-banner::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.03'%3E%3Ccircle cx='30' cy='30' r='2'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
    }

    .profile-banner-content {
        position: relative;
        z-index: 1;
    }

    .profile-banner-avatar {
        width: 90px;
        height: 90px;
        background: linear-gradient(135deg, #f57c00, #e65100);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 16px;
        font-size: 2.5rem;
        font-weight: 800;
        color: #fff;
        box-shadow: 0 4px 20px rgba(245, 124, 0, 0.4);
        border: 4px solid rgba(255, 255, 255, 0.2);
    }

    .profile-banner-avatar img {
        width: 100%;
        height: 100%;
        border-radius: 50%;
        object-fit: cover;
    }

    .profile-banner-content h1 {
        font-size: 1.75rem;
        font-weight: 700;
        color: #fff;
        margin-bottom: 6px;
    }

    .profile-banner-content .member-since {
        font-size: 0.9rem;
        color: rgba(255, 255, 255, 0.65);
    }

    .profile-banner-content .member-since i {
        margin-right: 6px;
    }

    /* Profile Layout */
    .profile-content {
        max-width: 1100px;
        margin: -30px auto 0;
        padding: 0 24px 60px;
        position: relative;
        z-index: 2;
    }

    .profile-layout {
        display: grid;
        grid-template-columns: 1fr 340px;
        gap: 24px;
    }

    /* Cards */
    .pcard {
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 1px 4px rgba(0, 0, 0, 0.06), 0 4px 16px rgba(0, 0, 0, 0.04);
        border: 1px solid #e5e7eb;
        overflow: hidden;
    }

    .pcard-header {
        padding: 20px 24px;
        border-bottom: 1px solid #f3f4f6;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .pcard-header h3 {
        font-size: 1.1rem;
        font-weight: 700;
        color: #111827;
        margin: 0;
    }

    .pcard-header i {
        color: #f57c00;
        font-size: 1.1rem;
    }

    .pcard-body {
        padding: 24px;
    }

    /* Alert Messages */
    .profile-alert {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 14px 18px;
        border-radius: 10px;
        margin-bottom: 24px;
        font-size: 0.92rem;
        font-weight: 500;
        animation: fadeSlide 0.3s ease;
    }

    @keyframes fadeSlide {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .profile-alert.success {
        background: #ecfdf5;
        color: #047857;
        border: 1px solid #6ee7b7;
    }

    .profile-alert.error {
        background: #fef2f2;
        color: #b91c1c;
        border: 1px solid #fecaca;
    }

    .profile-alert i {
        font-size: 1.15rem;
        flex-shrink: 0;
    }

    /* Form Styles */
    .profile-form .form-section-title {
        font-size: 0.8rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #6b7280;
        margin-bottom: 16px;
        padding-bottom: 8px;
        border-bottom: 2px solid #f3f4f6;
    }

    .profile-form .form-group {
        margin-bottom: 18px;
    }

    .profile-form .form-group label {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 8px;
        font-weight: 600;
        color: #374151;
        font-size: 0.88rem;
    }

    .profile-form .form-group label i {
        color: #f57c00;
        font-size: 0.85rem;
        width: 16px;
        text-align: center;
    }

    .profile-form .form-group input,
    .profile-form .form-group textarea {
        width: 100%;
        padding: 12px 16px;
        border: 2px solid #e5e7eb;
        border-radius: 8px;
        font-family: 'Inter', sans-serif;
        font-size: 0.95rem;
        color: #1f2937;
        transition: all 0.2s ease;
        box-sizing: border-box;
    }

    .profile-form .form-group input:focus,
    .profile-form .form-group textarea:focus {
        outline: none;
        border-color: #f57c00;
        box-shadow: 0 0 0 4px rgba(245, 124, 0, 0.1);
    }

    .profile-form .form-group input[readonly] {
        background-color: #f9fafb;
        color: #6b7280;
        cursor: not-allowed;
    }

    .profile-form .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
    }

    /* Avatar Upload */
    .avatar-upload-section {
        display: flex;
        align-items: center;
        gap: 20px;
        padding: 16px;
        background: #f9fafb;
        border-radius: 10px;
        margin-bottom: 24px;
        border: 1px dashed #d1d5db;
    }

    .avatar-upload-preview {
        width: 72px;
        height: 72px;
        border-radius: 50%;
        overflow: hidden;
        flex-shrink: 0;
        background: #e5e7eb;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .avatar-upload-preview img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .avatar-upload-preview .avatar-placeholder {
        font-size: 2rem;
        color: #9ca3af;
    }

    .avatar-upload-info {
        flex: 1;
    }

    .avatar-upload-info p {
        font-size: 0.82rem;
        color: #6b7280;
        margin-top: 6px;
    }

    .avatar-upload-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 16px;
        background: #fff;
        border: 1.5px solid #e5e7eb;
        border-radius: 8px;
        font-size: 0.85rem;
        font-weight: 600;
        color: #374151;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .avatar-upload-btn:hover {
        border-color: #f57c00;
        color: #f57c00;
    }

    .avatar-upload-btn input[type="file"] {
        display: none;
    }

    /* Divider */
    .form-divider {
        margin: 28px 0 20px;
        border: 0;
        border-top: 2px solid #f3f4f6;
    }

    /* Submit Button */
    .profile-form .btn-save {
        width: 100%;
        padding: 14px;
        background: linear-gradient(135deg, #f57c00, #e65100);
        color: #fff;
        border: none;
        border-radius: 10px;
        cursor: pointer;
        font-size: 1rem;
        font-weight: 600;
        transition: all 0.3s ease;
        box-shadow: 0 4px 15px rgba(245, 124, 0, 0.3);
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        margin-top: 8px;
    }

    .profile-form .btn-save:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(245, 124, 0, 0.4);
    }

    /* Sidebar Cards */
    .sidebar-stat-card .stat-item {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 16px 0;
        border-bottom: 1px solid #f3f4f6;
    }

    .sidebar-stat-card .stat-item:last-child {
        border-bottom: none;
    }

    .sidebar-stat-card .stat-icon-box {
        width: 48px;
        height: 48px;
        border-radius: 10px;
        background: rgba(245, 124, 0, 0.1);
        color: #f57c00;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        flex-shrink: 0;
    }

    .sidebar-stat-card .stat-label {
        font-size: 0.82rem;
        color: #6b7280;
        margin-bottom: 2px;
    }

    .sidebar-stat-card .stat-value {
        font-size: 1.4rem;
        font-weight: 700;
        color: #111827;
    }

    /* Security Card */
    .security-card {
        background: linear-gradient(135deg, #111827, #1f2937);
        border: none;
    }

    .security-card .pcard-header {
        border-bottom-color: rgba(255, 255, 255, 0.1);
    }

    .security-card .pcard-header h3 {
        color: #fff;
    }

    .security-card .pcard-header i {
        color: #10b981;
    }

    .security-card .pcard-body p {
        color: rgba(255, 255, 255, 0.75);
        font-size: 0.9rem;
        line-height: 1.6;
    }

    .security-card .security-features {
        margin-top: 16px;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .security-card .sec-feature {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 0.85rem;
        color: rgba(255, 255, 255, 0.85);
    }

    .security-card .sec-feature i {
        color: #10b981;
        font-size: 0.75rem;
    }

    /* Quick Actions */
    .quick-actions {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .quick-action-link {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 14px;
        border-radius: 8px;
        text-decoration: none;
        color: #374151;
        font-size: 0.9rem;
        font-weight: 500;
        transition: all 0.2s ease;
        border: 1px solid #f3f4f6;
    }

    .quick-action-link:hover {
        background: #fff7ed;
        border-color: #f57c00;
        color: #f57c00;
    }

    .quick-action-link i {
        width: 20px;
        text-align: center;
        color: #6b7280;
        transition: color 0.2s ease;
    }

    .quick-action-link:hover i {
        color: #f57c00;
    }

    /* Responsive */
    @media (max-width: 900px) {
        .profile-layout {
            grid-template-columns: 1fr;
        }

        .profile-form .form-row {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 600px) {
        .profile-page-banner {
            padding: 40px 0 30px;
        }

        .profile-banner-avatar {
            width: 70px;
            height: 70px;
            font-size: 2rem;
        }

        .profile-banner-content h1 {
            font-size: 1.4rem;
        }

        .pcard-body {
            padding: 18px;
        }

        .avatar-upload-section {
            flex-direction: column;
            text-align: center;
        }
    }

    /* ── Saved Addresses ── */
    .addr-list {
        display: flex;
        flex-direction: column;
        gap: 12px;
        margin-bottom: 20px;
    }

    .addr-card {
        display: flex;
        align-items: flex-start;
        gap: 14px;
        padding: 14px 16px;
        border: 1.5px solid #e5e7eb;
        border-radius: 10px;
        background: #fafafa;
        transition: border-color 0.2s, box-shadow 0.2s;
    }

    .addr-card.is-default {
        border-color: #f57c00;
        background: #fff8f0;
        box-shadow: 0 0 0 3px rgba(245, 124, 0, 0.08);
    }

    .addr-card-icon {
        width: 40px;
        height: 40px;
        border-radius: 8px;
        background: rgba(245, 124, 0, 0.1);
        color: #f57c00;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
        flex-shrink: 0;
    }

    .addr-card-body {
        flex: 1;
    }

    .addr-card-label {
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #f57c00;
        margin-bottom: 2px;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .addr-card-label .default-badge {
        background: #f57c00;
        color: #fff;
        font-size: 0.65rem;
        padding: 2px 7px;
        border-radius: 99px;
    }

    .addr-card-text {
        font-size: 0.88rem;
        color: #374151;
        line-height: 1.5;
    }

    .addr-card-actions {
        display: flex;
        gap: 8px;
        margin-top: 8px;
        flex-wrap: wrap;
    }

    .addr-btn {
        font-size: 0.78rem;
        font-weight: 600;
        padding: 4px 12px;
        border-radius: 6px;
        border: 1px solid #e5e7eb;
        background: #fff;
        cursor: pointer;
        transition: all 0.15s;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .addr-btn:hover {
        border-color: #f57c00;
        color: #f57c00;
    }

    .addr-btn.danger:hover {
        border-color: #ef4444;
        color: #ef4444;
    }

    /* Add Address Form */
    #addAddrForm {
        display: none;
        padding: 20px;
        background: #f9fafb;
        border: 1.5px dashed #d1d5db;
        border-radius: 10px;
        margin-top: 12px;
        animation: fadeSlide 0.2s ease;
    }

    #addAddrForm .form-row-3 {
        display: grid;
        grid-template-columns: 1fr 1fr 1fr;
        gap: 12px;
    }

    #addAddrForm .fld label {
        display: block;
        font-size: 0.78rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: #6b7280;
        margin-bottom: 5px;
    }

    #addAddrForm .fld input,
    #addAddrForm .fld select {
        width: 100%;
        padding: 10px 13px;
        border: 1.5px solid #e5e7eb;
        border-radius: 7px;
        font-size: 0.9rem;
        color: #1f2937;
        font-family: inherit;
        box-sizing: border-box;
        transition: border-color 0.2s;
    }

    #addAddrForm .fld input:focus,
    #addAddrForm .fld select:focus {
        outline: none;
        border-color: #f57c00;
        box-shadow: 0 0 0 3px rgba(245, 124, 0, 0.1);
    }

    .btn-add-addr {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 10px 18px;
        background: linear-gradient(135deg, #f57c00, #e65100);
        color: #fff;
        border: none;
        border-radius: 8px;
        font-size: 0.88rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s;
        box-shadow: 0 3px 10px rgba(245, 124, 0, 0.28);
    }

    .btn-add-addr:hover {
        transform: translateY(-1px);
        box-shadow: 0 5px 15px rgba(245, 124, 0, 0.38);
    }

    .btn-toggle-form {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 10px 18px;
        background: #fff;
        color: #374151;
        border: 1.5px solid #e5e7eb;
        border-radius: 8px;
        font-size: 0.88rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s;
    }

    .btn-toggle-form:hover {
        border-color: #f57c00;
        color: #f57c00;
    }

    .addr-empty {
        text-align: center;
        padding: 28px 16px;
        color: #9ca3af;
        font-size: 0.9rem;
    }

    .addr-empty i {
        font-size: 2rem;
        margin-bottom: 8px;
        display: block;
        color: #d1d5db;
    }

    .addr-msg {
        font-size: 0.85rem;
        padding: 8px 12px;
        border-radius: 7px;
        margin-bottom: 14px;
        display: none;
    }

    /* ── Sticky Sidebar ── */
    .profile-sidebar-sticky {
        position: sticky;
        top: 90px;
        align-self: start;
    }

    /* ── Tab Navigation ── */
    .profile-tabs {
        display: flex;
        gap: 4px;
        background: #f3f4f6;
        border-radius: 12px;
        padding: 5px;
        margin-bottom: 24px;
    }

    .profile-tab-btn {
        flex: 1;
        padding: 10px 14px;
        border: none;
        border-radius: 8px;
        background: transparent;
        font-family: 'Inter', sans-serif;
        font-size: 0.88rem;
        font-weight: 600;
        color: #6b7280;
        cursor: pointer;
        transition: all 0.2s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        white-space: nowrap;
    }

    .profile-tab-btn:hover {
        color: #f57c00;
        background: rgba(245, 124, 0, 0.07);
    }

    .profile-tab-btn.active {
        background: #fff;
        color: #f57c00;
        box-shadow: 0 1px 4px rgba(0, 0, 0, 0.1);
    }

    .profile-tab-btn.active i {
        color: #f57c00;
    }

    .profile-tab-pane {
        display: none;
    }

    .profile-tab-pane.active {
        display: block;
    }

    /* ── Activity Cards ── */
    .activity-item {
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        padding: 14px 16px;
        margin-bottom: 12px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        transition: border-color 0.2s;
    }

    .activity-item:hover {
        border-color: #f57c00;
    }

    .activity-item:last-child {
        margin-bottom: 0;
    }

    .view-all-link {
        display: block;
        text-align: center;
        padding: 12px;
        margin-top: 14px;
        color: #f57c00;
        font-weight: 600;
        font-size: 0.88rem;
        text-decoration: none;
        border: 1.5px dashed #fcd9b0;
        border-radius: 8px;
        transition: all 0.2s;
    }

    .view-all-link:hover {
        background: #fff7ed;
        border-color: #f57c00;
    }

    .status-badge {
        display: inline-block;
        padding: 3px 10px;
        border-radius: 99px;
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.4px;
    }

    .status-pending {
        background: #fef9c3;
        color: #854d0e;
    }

    .status-paid {
        background: #dcfce7;
        color: #166534;
    }

    .status-shipped {
        background: #dbeafe;
        color: #1e40af;
    }

    .status-delivered {
        background: #d1fae5;
        color: #065f46;
    }

    .status-default {
        background: #f3f4f6;
        color: #374151;
    }

    .status-cancelled {
        background: #fee2e2;
        color: #991b1b;
    }

    /* ── Remove Photo Btn ── */
    .btn-remove-photo {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 12px;
        border: 1.5px solid #fecaca;
        border-radius: 7px;
        background: #fff;
        color: #ef4444;
        font-size: 0.78rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s;
        margin-top: 8px;
    }

    .btn-remove-photo:hover {
        background: #fef2f2;
        border-color: #ef4444;
    }

    /* ── Security card highlight ── */
    .security-section {
        background: linear-gradient(135deg, #fafafa, #f9fafb);
        border: 1.5px solid #e5e7eb;
        border-radius: 12px;
        padding: 22px;
        margin-bottom: 20px;
    }

    .security-section-title {
        font-size: 0.8rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #6b7280;
        margin-bottom: 16px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .security-section-title i {
        color: #f57c00;
    }

    /* ── Password Change Step UI ─────────────────────────────────────── */
    .pw-steps {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0;
        margin-bottom: 32px;
    }

    .pw-step {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 8px;
    }

    .pw-step-circle {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        border: 2px solid #e5e7eb;
        background: #f9fafb;
        color: #9ca3af;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.9rem;
        font-weight: 700;
        transition: all 0.3s;
    }

    .pw-step.active .pw-step-circle {
        border-color: #f57c00;
        background: #fff7ed;
        color: #f57c00;
    }

    .pw-step.done .pw-step-circle {
        border-color: #059669;
        background: #d1fae5;
        color: #059669;
    }

    .pw-step span {
        font-size: 0.75rem;
        font-weight: 600;
        color: #9ca3af;
        white-space: nowrap;
    }

    .pw-step.active span {
        color: #f57c00;
    }

    .pw-step.done span {
        color: #059669;
    }

    .pw-step-line {
        flex: 1;
        height: 2px;
        background: #e5e7eb;
        min-width: 60px;
        margin: 0 12px;
        margin-bottom: 20px;
        transition: background 0.3s;
    }

    .pw-step-line.done {
        background: #059669;
    }

    /* Step panel */
    .pw-step-panel {
        text-align: center;
        max-width: 420px;
        margin: 0 auto;
    }

    .pw-step-icon {
        width: 68px;
        height: 68px;
        border-radius: 50%;
        background: rgba(245, 124, 0, 0.1);
        color: #f57c00;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.6rem;
        margin: 0 auto 18px;
    }

    .pw-step-title {
        font-size: 1.2rem;
        font-weight: 700;
        color: #111827;
        margin: 0 0 10px;
    }

    .pw-step-desc {
        font-size: 0.88rem;
        color: #6b7280;
        line-height: 1.7;
        margin-bottom: 24px;
    }

    /* OTP Input */
    .pw-otp-group {
        text-align: left;
        margin-bottom: 4px;
    }

    .pw-otp-group label {
        display: flex;
        align-items: center;
        gap: 7px;
        font-size: 0.88rem;
        font-weight: 600;
        color: #374151;
        margin-bottom: 8px;
    }

    .pw-otp-group label i {
        color: #f57c00;
    }

    .pw-otp-group input {
        width: 100%;
        padding: 14px 16px;
        border: 2px solid #e5e7eb;
        border-radius: 10px;
        font-family: 'Inter', monospace;
        font-size: 1.6rem;
        font-weight: 800;
        letter-spacing: 10px;
        text-align: center;
        color: #111827;
        box-sizing: border-box;
        transition: border-color 0.2s, box-shadow 0.2s;
    }

    .pw-otp-group input:focus {
        outline: none;
        border-color: #f57c00;
        box-shadow: 0 0 0 4px rgba(245, 124, 0, 0.1);
    }

    /* Password fields */
    .pw-field-group {
        text-align: left;
        margin-bottom: 16px;
    }

    .pw-field-group label {
        display: flex;
        align-items: center;
        gap: 7px;
        font-size: 0.88rem;
        font-weight: 600;
        color: #374151;
        margin-bottom: 8px;
    }

    .pw-field-group label i {
        color: #f57c00;
        font-size: 0.82rem;
    }

    .pw-input-wrap {
        position: relative;
    }

    .pw-input-wrap input {
        width: 100%;
        padding: 13px 48px 13px 16px;
        border: 2px solid #e5e7eb;
        border-radius: 10px;
        font-family: 'Inter', sans-serif;
        font-size: 0.95rem;
        color: #111827;
        box-sizing: border-box;
        transition: border-color 0.2s, box-shadow 0.2s;
    }

    .pw-input-wrap input:focus {
        outline: none;
        border-color: #f57c00;
        box-shadow: 0 0 0 4px rgba(245, 124, 0, 0.1);
    }

    .pw-toggle {
        position: absolute;
        right: 14px;
        top: 50%;
        transform: translateY(-50%);
        background: none;
        border: none;
        color: #9ca3af;
        cursor: pointer;
        font-size: 0.95rem;
        padding: 0;
        transition: color 0.15s;
    }

    .pw-toggle:hover {
        color: #f57c00;
    }

    .pw-strength,
    .pw-match {
        font-size: 0.78rem;
        font-weight: 600;
        margin-top: 5px;
        min-height: 18px;
    }

    /* Primary button */
    .pw-btn-primary {
        width: 100%;
        padding: 14px;
        background: linear-gradient(135deg, #f57c00, #e65100);
        color: #fff;
        border: none;
        border-radius: 10px;
        font-family: 'Inter', sans-serif;
        font-size: 1rem;
        font-weight: 600;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        box-shadow: 0 4px 15px rgba(245, 124, 0, 0.3);
        transition: all 0.2s;
        margin-top: 8px;
    }

    .pw-btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(245, 124, 0, 0.4);
    }
</style>
</head>

<body>



    <!-- Profile Banner -->
    <section class="profile-page-banner">
        <div class="profile-banner-content">
            <div class="profile-banner-avatar">
                <?php if (!empty($user['profile_image'])): ?>
                    <img src="uploads/profiles/<?php echo htmlspecialchars($user['profile_image']); ?>" alt="Profile">
                <?php else: ?>
                    <?php echo $initial; ?>
                <?php endif; ?>
            </div>
            <h1><?php echo htmlspecialchars($user['full_name']); ?></h1>
            <div class="member-since">
                <i class="fas fa-calendar-alt"></i> Member since <?php echo $memberSince; ?>
            </div>
        </div>
    </section>

    <!-- Profile Content -->
    <div class="profile-content">

        <?php if (!empty($message)): ?>
            <div class="profile-alert <?php echo $messageType; ?>">
                <i class="fas <?php echo $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                <span><?php echo htmlspecialchars($message); ?></span>
            </div>
        <?php endif; ?>

        <div class="profile-layout">
            <!-- Left Column: Tabbed Content -->
            <div>
                <!-- Tab Navigation -->
                <div class="profile-tabs" role="tablist">
                    <button class="profile-tab-btn <?php echo $activeTab === 'general' ? 'active' : ''; ?>" onclick="switchTab('general')" id="tab-general" role="tab">
                        <i class="fas fa-user"></i> General
                    </button>
                    <button class="profile-tab-btn <?php echo $activeTab === 'security' ? 'active' : ''; ?>" onclick="switchTab('security')" id="tab-security" role="tab">
                        <i class="fas fa-shield-halved"></i> Security
                    </button>
                    <button class="profile-tab-btn <?php echo $activeTab === 'activity' ? 'active' : ''; ?>" onclick="switchTab('activity')" id="tab-activity" role="tab">
                        <i class="fas fa-chart-line"></i> My Activity
                    </button>
                </div>

                <!-- ══ TAB: GENERAL ══════════════════════════════════════════ -->
                <div class="profile-tab-pane <?php echo $activeTab === 'general' ? 'active' : ''; ?>" id="pane-general">
                    <div class="pcard">
                        <div class="pcard-header">
                            <i class="fas fa-user-edit"></i>
                            <h3>Profile Information</h3>
                        </div>
                        <div class="pcard-body">
                            <form action="profile.php" method="POST" enctype="multipart/form-data" class="profile-form">

                                <!-- Avatar Upload -->
                                <div class="avatar-upload-section">
                                    <div class="avatar-upload-preview">
                                        <?php if (!empty($user['profile_image'])): ?>
                                            <img src="uploads/profiles/<?php echo htmlspecialchars($user['profile_image']); ?>" alt="Profile" id="avatarPreview">
                                        <?php else: ?>
                                            <i class="fa-solid fa-user avatar-placeholder" id="avatarPlaceholder"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div class="avatar-upload-info">
                                        <label class="avatar-upload-btn">
                                            <i class="fas fa-camera"></i> Change Photo
                                            <input type="file" name="profile_image" accept="image/*" id="profileImageInput">
                                        </label>
                                        <p>JPG, PNG, GIF or AVIF. Max 2MB.</p>
                                        <?php if (!empty($user['profile_image'])): ?>
                                            <button type="submit" name="remove_photo" class="btn-remove-photo"
                                                onclick="return confirm('Remove your profile photo?')">
                                                <i class="fas fa-trash-alt"></i> Remove Photo
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <!-- Personal Info -->
                                <div class="form-section-title">Personal Information</div>

                                <div class="form-group">
                                    <label for="full_name"><i class="fas fa-user"></i> Full Name</label>
                                    <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                                </div>

                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="email"><i class="fas fa-envelope"></i> Email Address</label>
                                        <input type="email" id="email" value="<?php echo htmlspecialchars($user['email']); ?>" readonly>
                                    </div>
                                    <div class="form-group">
                                        <label for="phone_number"><i class="fas fa-phone"></i> Phone Number</label>
                                        <input type="text" id="phone_number" name="phone_number" value="<?php echo htmlspecialchars($user['phone_number'] ?? ''); ?>" placeholder="+60 XX XXX XXXX">
                                    </div>
                                </div>

                                <input type="hidden" name="update_profile" value="1">
                                <button type="submit" name="update_profile" class="btn-save" style="margin-top:8px;">
                                    <i class="fas fa-check"></i> Save Changes
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Saved Addresses -->
                    <div class="pcard" style="margin-top:24px;" id="savedAddressesCard">
                        <div class="pcard-header">
                            <i class="fas fa-map-marker-alt"></i>
                            <h3>Saved Addresses</h3>
                            <button class="btn-toggle-form" id="toggleAddrFormBtn" style="margin-left:auto;" onclick="toggleAddrForm()">
                                <i class="fas fa-plus" id="toggleAddrIcon"></i>
                                <span id="toggleAddrText">Add Address</span>
                            </button>
                        </div>
                        <div class="pcard-body">
                            <div class="addr-msg" id="addrMsg"></div>
                            <div class="addr-list" id="addrList">
                                <div class="addr-empty"><i class="fas fa-map-marked-alt"></i> Loading addresses…</div>
                            </div>
                            <div id="addAddrForm">
                                <div class="form-row" style="margin-bottom:12px; display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                                    <div class="fld"><label>Address Label</label><input type="text" id="nLabel" placeholder="e.g. Head Office" value="Head Office"></div>
                                    <div class="fld"><label>Company / Organization</label><input type="text" id="nCompany" placeholder="Optional"></div>
                                </div>
                                <div class="fld" style="margin-bottom:12px;"><label>Building, Floor & Unit</label><input type="text" id="nBuilding" placeholder="e.g. Block A, 3rd Floor"></div>
                                <div class="fld" style="margin-bottom:12px;"><label>Street Address *</label><input type="text" id="nStreet" placeholder="Street name, road"></div>
                                <div class="form-row" style="margin-bottom:12px; display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                                    <div class="fld"><label>City *</label><input type="text" id="nCity" placeholder="City"></div>
                                    <div class="fld"><label>State / Province</label><input type="text" id="nState" placeholder="State"></div>
                                </div>
                                <div class="fld" style="margin-bottom:16px;"><label>Postal Code</label><input type="text" id="nPostal" placeholder="00000" style="max-width:200px;"></div>
                                <label style="display:flex;align-items:center;gap:8px;font-size:0.88rem;color:#374151;margin-bottom:16px;cursor:pointer;">
                                    <input type="checkbox" id="nIsDefault"> Set as default address
                                </label>
                                <div style="display:flex;gap:10px;">
                                    <button class="btn-add-addr" onclick="saveAddress()" type="button"><i class="fas fa-save"></i> Save Address</button>
                                    <button class="btn-toggle-form" onclick="toggleAddrForm()" type="button">Cancel</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div><!-- /pane-general -->

                <!-- ══ TAB: SECURITY ═════════════════════════════════════════ -->
                <div class="profile-tab-pane <?php echo $activeTab === 'security' ? 'active' : ''; ?>" id="pane-security">

                    <!-- Change Password Card -->
                    <div class="pcard" style="margin-bottom:24px;">
                        <div class="pcard-header">
                            <i class="fas fa-lock"></i>
                            <h3>Change Password</h3>
                        </div>
                        <div class="pcard-body" style="padding:32px;">

                            <!-- 3-Step Indicator -->
                            <?php
                            $pwStep = 1;
                            if (isset($_SESSION['otp_sent']))           $pwStep = 2;
                            if (isset($_SESSION['otp_verified_change'])) $pwStep = 3;
                            ?>
                            <div class="pw-steps">
                                <div class="pw-step <?php echo $pwStep > 1 ? 'done' : ($pwStep === 1 ? 'active' : ''); ?>">
                                    <div class="pw-step-circle"><?php echo $pwStep > 1 ? '<i class="fas fa-check"></i>' : '1'; ?></div>
                                    <span>Start</span>
                                </div>
                                <div class="pw-step-line <?php echo $pwStep > 1 ? 'done' : ''; ?>"></div>
                                <div class="pw-step <?php echo $pwStep === 2 ? 'active' : ($pwStep > 2 ? 'done' : ''); ?>">
                                    <div class="pw-step-circle"><?php echo $pwStep > 2 ? '<i class="fas fa-check"></i>' : '2'; ?></div>
                                    <span>Verification</span>
                                </div>
                                <div class="pw-step-line <?php echo $pwStep > 2 ? 'done' : ''; ?>"></div>
                                <div class="pw-step <?php echo $pwStep === 3 ? 'active' : ''; ?>">
                                    <div class="pw-step-circle">3</div>
                                    <span>Update</span>
                                </div>
                            </div>

                            <?php if ($pwStep === 1): ?>
                                <!-- ── STEP 1: Send Code ── -->
                                <form action="profile.php?tab=security" method="POST" class="pw-form" id="pwChangeForm">
                                    <input type="hidden" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>">
                                    <input type="hidden" name="phone_number" value="<?php echo htmlspecialchars($user['phone_number'] ?? ''); ?>">
                                    <div class="pw-step-panel">
                                        <div class="pw-step-icon">
                                            <i class="fas fa-shield-halved"></i>
                                        </div>
                                        <h4 class="pw-step-title">Password Security</h4>
                                        <p class="pw-step-desc">
                                            To change your password, we'll send a 6-digit verification code to<br>
                                            <strong><?php echo htmlspecialchars($user['email']); ?></strong>
                                        </p>
                                        <input type="hidden" name="request_otp" value="1">
                                        <button type="submit" name="request_otp" class="pw-btn-primary">
                                            <i class="fas fa-key"></i> Change Password
                                        </button>
                                    </div>
                                </form>

                            <?php elseif ($pwStep === 2): ?>
                                <!-- ── STEP 2: Verify OTP ── -->
                                <form action="profile.php?tab=security" method="POST" class="pw-form" id="pwChangeForm">
                                    <div class="pw-step-panel">
                                        <div class="pw-step-icon" style="background:rgba(245,124,0,0.1);color:#f57c00;">
                                            <i class="fas fa-envelope-open-text"></i>
                                        </div>
                                        <h4 class="pw-step-title">Enter Verification Code</h4>
                                        <p class="pw-step-desc">
                                            We sent a 6-digit code to <strong><?php echo htmlspecialchars($user['email']); ?></strong>.<br>
                                            <span style="font-size:0.8rem;color:#9ca3af;">Valid for 15 minutes.</span>
                                        </p>
                                        <div class="pw-otp-group">
                                            <input type="hidden" name="verify_otp_only" value="1">
                                            <label for="otp"><i class="fas fa-key"></i> Verification Code</label>
                                            <input type="text" id="otp" name="otp"
                                                placeholder="· · · · · ·"
                                                maxlength="6" inputmode="numeric" autocomplete="one-time-code"
                                                pattern="\d{6}" required>
                                        </div>
                                        <button type="submit" name="verify_otp_only" class="pw-btn-primary" style="margin-top:16px;">
                                            <i class="fas fa-check-circle"></i> Confirm Code
                                        </button>
                                        <div style="text-align:center;margin-top:14px;display:flex;flex-direction:column;gap:12px;align-items:center;">
                                            <button type="submit" name="request_otp"
                                                style="background:none;border:none;color:#f57c00;font-size:0.85rem;font-weight:600;cursor:pointer;text-decoration:underline;padding:0;">
                                                Didn't receive the code? Resend
                                            </button>
                                            <button type="submit" name="reset_pw_flow"
                                                style="background:#f1f5f9;border:none;color:#64748b;font-size:0.75rem;font-weight:600;cursor:pointer;padding:6px 12px;border-radius:6px;display:inline-flex;align-items:center;gap:5px;">
                                                <i class="fas fa-arrow-left"></i> Back / Cancel
                                            </button>
                                        </div>
                                    </div>
                                </form>

                            <?php else: ?>
                                <!-- ── STEP 3: New Password ── -->
                                <form action="profile.php?tab=security" method="POST" class="pw-form" id="pwChangeForm">
                                    <div class="pw-step-panel">
                                        <div class="pw-step-icon" style="background:rgba(16,185,129,0.1);color:#059669;">
                                            <i class="fas fa-lock-open"></i>
                                        </div>
                                        <h4 class="pw-step-title">Set New Password</h4>
                                        <p class="pw-step-desc">Identity verified! Enter your new password below.</p>
                                        <input type="hidden" name="update_password_final" value="1">
                                        <div class="pw-field-group">
                                            <label for="new_password"><i class="fas fa-lock"></i> New Password</label>
                                            <div class="pw-input-wrap">
                                                <input type="password" id="new_password" name="new_password"
                                                    placeholder="Minimum 8 characters" required autofocus>
                                                <button type="button" class="pw-toggle" onclick="togglePw('new_password', this)" tabindex="-1">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                            </div>
                                            <div class="pw-strength" id="pwStrength"></div>
                                        </div>

                                        <div class="pw-field-group">
                                            <label for="confirm_password"><i class="fas fa-lock-open"></i> Confirm Password</label>
                                            <div class="pw-input-wrap">
                                                <input type="password" id="confirm_password" name="confirm_password"
                                                    placeholder="Repeat your new password" required>
                                                <button type="button" class="pw-toggle" onclick="togglePw('confirm_password', this)" tabindex="-1">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                            </div>
                                            <div class="pw-match" id="pwMatch"></div>
                                        </div>

                                        <button type="submit" name="update_password_final" class="pw-btn-primary" id="pwSubmitBtn">
                                            <i class="fas fa-check-circle"></i> Update Password
                                        </button>
                                    </div>
                                </form>
                            <?php endif; ?>

                        </div>
                    </div>

                    <!-- Email Info Card -->
                    <div class="pcard">
                        <div class="pcard-header">
                            <i class="fas fa-envelope-circle-check"></i>
                            <h3>Email Address</h3>
                        </div>
                        <div class="pcard-body">
                            <p style="font-size:0.9rem;color:#374151;margin-bottom:6px;">
                                Registered email: <strong><?php echo htmlspecialchars($user['email']); ?></strong>
                            </p>
                            <p style="font-size:0.82rem;color:#6b7280;">To update your email address, please contact our support team.</p>
                        </div>
                    </div>
                </div><!-- /pane-security -->

                <!-- ══ TAB: MY ACTIVITY ══════════════════════════════════════ -->
                <div class="profile-tab-pane <?php echo $activeTab === 'activity' ? 'active' : ''; ?>" id="pane-activity">

                    <!-- Order History -->
                    <div class="pcard" style="margin-bottom:24px;">
                        <div class="pcard-header" style="display:flex; align-items:center; justify-content:space-between;">
                            <div style="display:flex; align-items:center; gap:10px;">
                                <i class="fas fa-shopping-bag"></i>
                                <h3>My Orders</h3>
                            </div>
                            <a href="customer/messages.php" style="color:#f57c00; text-decoration:none; font-weight:600; font-size:0.88rem;">
                                <i class="fa-solid fa-comments"></i> My Messages
                            </a>
                        </div>
                        <div class="pcard-body">
                            <?php if (empty($recentOrders)): ?>
                                <div class="addr-empty">
                                    <i class="fa-solid fa-box-open"></i>
                                    No orders yet. <a href="categories.php" style="color:#f57c00;font-weight:600;">Browse Products</a>
                                </div>
                            <?php else: ?>
                                <?php foreach ($recentOrders as $ord):
                                    $ss = strtolower($ord['shipping_status'] ?? 'pending');
                                    $badgeCls = match ($ss) {
                                        'paid' => 'status-paid',
                                        'shipped' => 'status-shipped',
                                        'delivered' => 'status-delivered',
                                        'cancelled' => 'status-cancelled',
                                        default => 'status-pending'
                                    };

                                    $product_image = !empty($ord['image'])
                                        ? ((strpos($ord['image'], 'images/') === false) ? 'images/products/' . $ord['image'] : $ord['image'])
                                        : 'images/default-product.jpg';


                                ?>
                                    <div class="activity-item">
                                        <div style="display:flex; gap:16px; align-items:center;">
                                            <?php if (!empty($ord['product_id'])): ?>
                                                <a href="product.php?id=<?php echo $ord['product_id']; ?>">
                                                    <img src="<?php echo htmlspecialchars($product_image); ?>" alt="Product" style="width: 60px; height: 60px; border-radius: 8px; object-fit: cover; border: 1px solid #e2e8f0; transition: transform 0.2s;" onmouseover="this.style.transform='scale(1.05)'" onmouseout="this.style.transform='scale(1)'">
                                                </a>
                                            <?php else: ?>
                                                <img src="<?php echo htmlspecialchars($product_image); ?>" alt="Product" style="width: 60px; height: 60px; border-radius: 8px; object-fit: cover; border: 1px solid #e2e8f0;">
                                            <?php endif; ?>
                                            <div>
                                                <div style="font-weight:700;color:#1e293b;margin-bottom:4px;">Order #<?php echo $ord['order_id']; ?></div>
                                                <div style="font-size:14px;color:#374151;font-weight:600;margin-bottom:2px;"><?php echo htmlspecialchars($ord['product_name'] ?? 'Product'); ?></div>
                                                <div style="font-size:13px;color:#64748b;"><i class="fa-regular fa-calendar"></i> <?php echo date('M j, Y', strtotime($ord['order_date'])); ?></div>
                                                <span class="status-badge <?php echo $badgeCls; ?>" style="margin-top:6px;"><?php echo htmlspecialchars($ord['shipping_status'] ?? 'Pending'); ?></span>
                                            </div>
                                        </div>
                                        <div style="text-align:right;flex-shrink:0;">
                                            <div style="font-weight:700;color:#059669;font-size:1.1rem;margin-bottom:8px;">SDG <?php echo number_format($ord['total_amount'], 2); ?></div>
                                            <div style="display:flex;gap:6px;justify-content:flex-end;flex-wrap:wrap;">
                                                <a href="customer/messages.php?order=<?php echo $ord['order_id']; ?>" style="padding:5px 10px;font-size:12px;border-radius:5px;text-decoration:none;color:#f57c00;border:1px solid #f57c00;display:inline-block;"><i class="fa-solid fa-comments"></i> Chat</a>
                                                <a href="customer/track_order.php?order_id=<?php echo $ord['order_id']; ?>" style="padding:5px 10px;font-size:12px;border-radius:5px;text-decoration:none;color:#3b82f6;border:1px solid #3b82f6;display:inline-block;"><i class="fa-solid fa-truck-fast"></i> Track</a>
                                                <a href="customer/receipt.php?order_id=<?php echo $ord['order_id']; ?>" target="_blank" style="padding:5px 10px;font-size:12px;border-radius:5px;text-decoration:none;color:#fff;background:#059669;border:1px solid #059669;display:inline-block;"><i class="fa-solid fa-file-invoice"></i> Receipt</a>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                                <?php if ($totalOrders > 5): ?>
                                    <a href="customer/my_orders.php" class="view-all-link"><i class="fas fa-list"></i> View All <?php echo $totalOrders; ?> Orders</a>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- RFQ Submissions (Full) -->
                    <div class="pcard">
                        <div class="pcard-header">
                            <i class="fa-solid fa-file-invoice-dollar"></i>
                            <h3>RFQ Submissions</h3>
                            <span style="margin-left:auto;background:#f1f5f9;padding:4px 10px;border-radius:20px;font-size:12px;color:#64748b;font-weight:600;">
                                <?php echo count($allRFQs); ?> RFQ<?php echo count($allRFQs) !== 1 ? 's' : ''; ?>
                            </span>
                        </div>
                        <div class="pcard-body">
                            <?php if (empty($allRFQs)): ?>
                                <div class="addr-empty">
                                    <i class="fa-solid fa-inbox"></i>
                                    No RFQ submissions found yet.<br>
                                    <a href="categories.php" style="color:#f57c00;font-weight:600;">Browse Products to Request a Quote</a>
                                </div>
                            <?php else: ?>
                                <?php foreach ($allRFQs as $rfq):
                                    $rfq_product_image = !empty($rfq['image'])
                                        ? ((strpos($rfq['image'], 'images/') === false) ? 'images/products/' . $rfq['image'] : $rfq['image'])
                                        : 'images/default-product.jpg';
                                    $rfq_resps = $rfqResponses[$rfq['rfq_id']] ?? [];
                                    $rfq_status = $rfq['status'] ?? 'Pending';
                                    $rfqStatusCls = match (strtolower($rfq_status)) {
                                        'responded' => 'status-shipped',
                                        'accepted' => 'status-paid',
                                        'rejected'  => 'status-default',
                                        'closed'   => 'status-default',
                                        default     => 'status-pending'
                                    };
                                ?>
                                    <div style="border:1px solid #e2e8f0;border-radius:12px;padding:20px;margin-bottom:16px;">
                                        <!-- RFQ Header -->
                                        <div style="display:flex;gap:16px;align-items:flex-start;">
                                            <img src="<?php echo htmlspecialchars($rfq_product_image); ?>" alt="Product"
                                                onerror="this.src='images/default-product.jpg'"
                                                style="width:90px;height:90px;object-fit:cover;border-radius:8px;border:1px solid #e2e8f0;flex-shrink:0;">
                                            <div style="flex:1;">
                                                <div style="font-size:1rem;font-weight:700;color:#1e293b;margin-bottom:8px;">
                                                    <?php echo htmlspecialchars($rfq['product_name']); ?>
                                                </div>
                                                <div style="display:flex;gap:14px;font-size:13px;color:#64748b;flex-wrap:wrap;margin-bottom:10px;">
                                                    <span><i class="fa-solid fa-calendar"></i> <?php echo date('M j, Y', strtotime($rfq['submitted_at'])); ?></span>
                                                    <span><i class="fa-solid fa-box"></i> Qty: <?php echo (int)$rfq['quantity']; ?></span>
                                                    <span class="status-badge <?php echo $rfqStatusCls; ?>">
                                                        <i class="fa-solid fa-circle" style="font-size:5px;"></i> <?php echo htmlspecialchars($rfq_status); ?>
                                                    </span>
                                                </div>
                                                <?php if (!empty($rfq['message'])): ?>
                                                    <div style="font-size:13px;color:#64748b;font-style:italic;">
                                                        "<?php echo htmlspecialchars($rfq['message']); ?>"
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>

                                        <!-- Quote Responses -->
                                        <?php if (!empty($rfq_resps)): ?>
                                            <div style="margin-top:16px;">
                                                <div style="font-size:13px;font-weight:700;color:#475569;margin-bottom:10px;">
                                                    <i class="fa-solid fa-reply"></i> Support Responses (<?php echo count($rfq_resps); ?>)
                                                </div>
                                                <?php foreach ($rfq_resps as $resp):
                                                    $is_accepted = $resp['status'] === 'Accepted';
                                                    $is_pending  = $resp['status'] === 'Pending';
                                                    $is_expired  = !empty($resp['valid_until']) && strtotime($resp['valid_until']) < time() && $resp['status'] === 'Pending';
                                                ?>
                                                    <div style="background:<?php echo $is_accepted ? 'linear-gradient(135deg,#d1fae5,#a7f3d0)' : 'linear-gradient(135deg,#f8fafc,#f1f5f9)'; ?>;
                                                    border:1px solid <?php echo $is_accepted ? '#059669' : '#cbd5e1'; ?>;
                                                    border-radius:8px;padding:16px;margin-bottom:10px;">
                                                        <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:12px;flex-wrap:wrap;gap:10px;">
                                                            <div>
                                                                <div style="font-size:13px;color:#64748b;">Quote from <strong><?php echo htmlspecialchars($resp['admin_name']); ?></strong></div>
                                                                <div style="font-size:1.3rem;font-weight:800;color:#059669;margin:4px 0;">SDG <?php echo number_format($resp['quoted_price'], 2); ?></div>
                                                                <div style="font-size:13px;color:#059669;">
                                                                    <i class="fa-solid fa-truck"></i> Shipping: SDG <?php echo number_format($resp['shipping_cost'] ?? 0, 2); ?>
                                                                    &nbsp;|&nbsp; <i class="fa-solid fa-clock"></i> Est: <?php echo htmlspecialchars($resp['estimated_time'] ?? 'N/A'); ?>
                                                                </div>
                                                            </div>
                                                            <div style="text-align:right;">
                                                                <?php if (!empty($resp['valid_until'])): ?>
                                                                    <div style="font-size:12px;color:#64748b;"><i class="fa-solid fa-clock"></i> Valid until <?php echo date('M j, Y', strtotime($resp['valid_until'])); ?></div>
                                                                <?php endif; ?>
                                                                <span class="status-badge <?php echo $is_accepted ? 'status-paid' : ($is_expired ? 'status-default' : 'status-pending'); ?>" style="margin-top:6px;">
                                                                    <?php echo $resp['status']; ?>
                                                                </span>
                                                            </div>
                                                        </div>
                                                        <?php if (!empty($resp['notes'])): ?>
                                                            <div style="font-size:14px;color:#475569;font-style:italic;margin-bottom:12px;">
                                                                <i class="fa-solid fa-quote-left"></i> <?php echo nl2br(htmlspecialchars($resp['notes'])); ?>
                                                            </div>
                                                        <?php endif; ?>
                                                        <div style="display:flex;gap:8px;flex-wrap:wrap;">
                                                            <?php if ($is_pending && !$is_expired): ?>
                                                                <button onclick="profileAcceptQuote(<?php echo (int)$resp['response_id']; ?>)"
                                                                    style="padding:8px 16px;border-radius:6px;font-size:13px;font-weight:600;cursor:pointer;border:none;background:#059669;color:#fff;display:inline-flex;align-items:center;gap:6px;">
                                                                    <i class="fa-solid fa-check"></i> Accept & Proceed
                                                                </button>
                                                                <button onclick="profileRejectQuote(<?php echo (int)$resp['response_id']; ?>)"
                                                                    style="padding:8px 16px;border-radius:6px;font-size:13px;font-weight:600;cursor:pointer;background:#fff;color:#dc2626;border:1px solid #dc2626;display:inline-flex;align-items:center;gap:6px;">
                                                                    <i class="fa-solid fa-xmark"></i> Reject
                                                                </button>
                                                            <?php elseif ($is_accepted): ?>
                                                                <a href="checkout.php?response_id=<?php echo (int)$resp['response_id']; ?>"
                                                                    style="padding:8px 16px;border-radius:6px;font-size:13px;font-weight:600;background:#ea580c;color:#fff;text-decoration:none;display:inline-flex;align-items:center;gap:6px;">
                                                                    <i class="fa-solid fa-cart-shopping"></i> Complete Request
                                                                </a>
                                                            <?php elseif ($is_expired): ?>
                                                                <span style="color:#dc2626;font-size:13px;"><i class="fa-solid fa-triangle-exclamation"></i> This quote has expired</span>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php else: ?>
                                            <div style="margin-top:14px;padding:12px;background:#f8fafc;border-radius:6px;font-size:13px;color:#64748b;">
                                                <i class="fa-solid fa-clock"></i> Waiting for supplier response...
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                </div><!-- /pane-activity -->
            </div>

            <!-- Right Column: Sticky Sidebar -->
            <div class="profile-sidebar-sticky">
                <!-- Stats Card -->
                <div class="pcard sidebar-stat-card" style="margin-bottom:20px;">
                    <div class="pcard-header">
                        <i class="fas fa-chart-bar"></i>
                        <h3>Account Summary</h3>
                    </div>
                    <div class="pcard-body">
                        <div class="stat-item">
                            <div class="stat-icon-box"><i class="fa-solid fa-box-open"></i></div>
                            <div>
                                <div class="stat-label">my Orders</div>
                                <div class="stat-value"><?php echo number_format($totalOrders); ?></div>
                            </div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-icon-box"><i class="fa-solid fa-file-invoice-dollar"></i></div>
                            <div>
                                <div class="stat-label">My RFQs</div>
                                <div class="stat-value"><?php echo number_format($totalRFQs); ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="pcard" style="margin-bottom:20px;">
                    <div class="pcard-header">
                        <i class="fas fa-bolt"></i>
                        <h3>Quick Actions</h3>
                    </div>
                    <div class="pcard-body">
                        <div class="quick-actions">
                            <a href="services.php" class="quick-action-link"><i class="fas fa-headset"></i> Technical Support</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>





    </div>



    <!-- RFQ Quote Actions -->
    <script>
        function profileAcceptQuote(responseId) {
            if (!confirm('Accept this quote and proceed to checkout?')) return;
            fetch('api/rfq_response_api.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: 'action=accept_quote&response_id=' + responseId
                })
                .then(r => r.json())
                .then(d => {
                    if (d.status === 'success') window.location.href = 'checkout.php?response_id=' + responseId;
                    else alert('Error: ' + d.message);
                }).catch(e => alert('Error: ' + e));
        }

        function profileRejectQuote(responseId) {
            if (!confirm('Reject this quote? This cannot be undone.')) return;
            fetch('api/rfq_response_api.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: 'action=reject_quote&response_id=' + responseId
                })
                .then(r => r.json())
                .then(d => {
                    if (d.status === 'success') location.reload();
                    else alert('Error: ' + d.message);
                })
                .catch(e => alert('Error: ' + e));
        }
    </script>

    <script>
        // Tab switching
        function switchTab(tab) {
            document.querySelectorAll('.profile-tab-btn').forEach(b => b.classList.remove('active'));
            document.querySelectorAll('.profile-tab-pane').forEach(p => p.classList.remove('active'));
            document.getElementById('tab-' + tab).classList.add('active');
            document.getElementById('pane-' + tab).classList.add('active');
            history.replaceState(null, '', '?tab=' + tab);
        }

        // Preview uploaded image
        document.getElementById('profileImageInput').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.getElementById('avatarPreview');
                    const placeholder = document.getElementById('avatarPlaceholder');
                    if (preview) {
                        preview.src = e.target.result;
                    } else if (placeholder) {
                        const container = placeholder.parentElement;
                        container.innerHTML = '<img src="' + e.target.result + '" alt="Preview" id="avatarPreview">';
                    }
                };
                reader.readAsDataURL(file);
            }
        });
    </script>

    <!-- Password Change JS -->
    <script>
        // ── Show/Hide password toggle ───────────────────────────────────────────
        function togglePw(fieldId, btn) {
            var inp = document.getElementById(fieldId);
            var icon = btn.querySelector('i');
            if (inp.type === 'password') {
                inp.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                inp.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }

        // ── OTP: auto-submit when 6 digits entered ──────────────────────────────
        var otpInput = document.getElementById('otp');
        if (otpInput) {
            otpInput.addEventListener('input', function() {
                this.value = this.value.replace(/\D/g, '').slice(0, 6);
                if (this.value.length === 6) {
                    // Slight delay for UX — let user see the filled digit
                    setTimeout(function() {
                        document.getElementById('pwChangeForm') &&
                            document.getElementById('pwChangeForm').requestSubmit ?
                            document.getElementById('pwChangeForm').requestSubmit(document.querySelector('[name="verify_and_update_password"]')) :
                            null;
                    }, 300);
                }
            });
        }

        // ── Password strength meter ─────────────────────────────────────────────
        var newPwInput = document.getElementById('new_password');
        var strengthEl = document.getElementById('pwStrength');
        if (newPwInput && strengthEl) {
            newPwInput.addEventListener('input', function() {
                var v = this.value;
                var score = 0;
                if (v.length >= 8) score++;
                if (/[A-Z]/.test(v)) score++;
                if (/[0-9]/.test(v)) score++;
                if (/[^A-Za-z0-9]/.test(v)) score++;
                if (v.length === 0) {
                    strengthEl.textContent = '';
                    return;
                }
                var levels = [{
                        t: 'Too short',
                        c: '#ef4444'
                    },
                    {
                        t: 'Weak',
                        c: '#f59e0b'
                    },
                    {
                        t: 'Fair',
                        c: '#f59e0b'
                    },
                    {
                        t: 'Good',
                        c: '#10b981'
                    },
                    {
                        t: 'Strong 💪',
                        c: '#059669'
                    },
                ];
                var l = levels[Math.min(score, 4)];
                strengthEl.textContent = 'Strength: ' + l.t;
                strengthEl.style.color = l.c;
                checkMatch();
            });
        }

        // ── Password match indicator ────────────────────────────────────────────
        var confirmPwInput = document.getElementById('confirm_password');
        var matchEl = document.getElementById('pwMatch');

        function checkMatch() {
            if (!confirmPwInput || !matchEl || !confirmPwInput.value) {
                matchEl && (matchEl.textContent = '');
                return;
            }
            if (newPwInput.value === confirmPwInput.value) {
                matchEl.textContent = '✓ Passwords match';
                matchEl.style.color = '#059669';
            } else {
                matchEl.textContent = '✗ Passwords do not match';
                matchEl.style.color = '#ef4444';
            }
        }
        if (confirmPwInput) confirmPwInput.addEventListener('input', checkMatch);
    </script>

    <!-- Saved Addresses JS -->

    <script>
        var addrFormOpen = false;

        function toggleAddrForm() {
            addrFormOpen = !addrFormOpen;
            document.getElementById('addAddrForm').style.display = addrFormOpen ? 'block' : 'none';
            document.getElementById('toggleAddrText').textContent = addrFormOpen ? 'Cancel' : 'Add Address';
            document.getElementById('toggleAddrIcon').className = addrFormOpen ? 'fas fa-times' : 'fas fa-plus';
        }

        function showAddrMsg(msg, type) {
            var el = document.getElementById('addrMsg');
            el.textContent = msg;
            el.className = 'addr-msg ' + type;
            setTimeout(function() {
                el.className = 'addr-msg';
            }, 4000);
        }

        function labelIcon(label) {
            var l = (label || '').toLowerCase();
            if (l.includes('office') || l.includes('head') || l.includes('hq')) return 'fa-briefcase';
            if (l.includes('warehouse') || l.includes('factory') || l.includes('plant')) return 'fa-warehouse';
            if (l.includes('branch') || l.includes('store') || l.includes('shop')) return 'fa-store';
            if (l.includes('port') || l.includes('freight') || l.includes('logistic')) return 'fa-ship';
            return 'fa-building';
        }

        function renderAddresses(addresses) {
            var list = document.getElementById('addrList');
            if (!addresses.length) {
                list.innerHTML = '<div class="addr-empty"><i class="fas fa-map-marked-alt"></i>No saved addresses yet.<br>Click "Add Address" to save one.</div>';
                return;
            }
            list.innerHTML = addresses.map(function(a) {
                var lines = [a.company, a.building, a.street, a.city, a.state, a.postal_code].filter(Boolean);
                return '<div class="addr-card' + (a.is_default == 1 ? ' is-default' : '') + '" id="addr-' + a.address_id + '">' +
                    '<div class="addr-card-icon"><i class="fas ' + labelIcon(a.label) + '"></i></div>' +
                    '<div class="addr-card-body">' +
                    '<div class="addr-card-label">' + escHtml(a.label) +
                    (a.is_default == 1 ? '<span class="default-badge">Default</span>' : '') +
                    '</div>' +
                    '<div class="addr-card-text">' + escHtml(lines.join(', ')) + '</div>' +
                    '<div class="addr-card-actions">' +
                    (a.is_default != 1 ? '<button class="addr-btn" onclick="setDefault(' + a.address_id + ')" title="Set as default"><i class="fas fa-check-circle"></i> Set as Default</button>' : '') +
                    '<button class="addr-btn" onclick="editAddr(' + a.address_id + ', ' + JSON.stringify(a) + ')" title="Edit address"><i class="fas fa-pencil"></i> Edit</button>' +
                    '<button class="addr-btn danger" onclick="deleteAddr(' + a.address_id + ')" title="Delete address"><i class="fas fa-trash"></i> Delete</button>' +
                    '</div>' +
                    '</div>' +
                    '</div>';
            }).join('');
        }

        function escHtml(str) {
            return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        }

        function loadAddresses() {
            fetch('api/addresses.php?action=list')
                .then(function(r) {
                    return r.json();
                })
                .then(function(d) {
                    if (d.status === 'success') renderAddresses(d.addresses);
                })
                .catch(function() {
                    document.getElementById('addrList').innerHTML = '<div class="addr-empty">Could not load addresses.</div>';
                });
        }

        function saveAddress() {
            var payload = {
                label: document.getElementById('nLabel').value.trim() || 'Head Office',
                company: document.getElementById('nCompany') ? document.getElementById('nCompany').value.trim() : '',
                building: document.getElementById('nBuilding') ? document.getElementById('nBuilding').value.trim() : '',
                street: document.getElementById('nStreet').value.trim(),
                city: document.getElementById('nCity').value.trim(),
                state: document.getElementById('nState').value.trim(),
                postal_code: document.getElementById('nPostal').value.trim(),
                country: '',
                is_default: document.getElementById('nIsDefault').checked,
            };
            if (!payload.street || !payload.city) {
                showAddrMsg('Please fill in at least Street Address and City.', 'error');
                return;
            }
            fetch('api/addresses.php?action=add', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(payload),
                })
                .then(function(r) {
                    return r.json();
                })
                .then(function(d) {
                    if (d.status === 'success') {
                        showAddrMsg('Address saved!', 'success');
                        // Reset form
                        ['nLabel', 'nCompany', 'nBuilding', 'nStreet', 'nCity', 'nState', 'nPostal'].forEach(function(id) {
                            var el = document.getElementById(id);
                            if (el) el.value = id === 'nLabel' ? 'Head Office' : '';
                        });
                        document.getElementById('nIsDefault').checked = false;
                        toggleAddrForm();
                        loadAddresses();
                    } else {
                        showAddrMsg(d.message || 'Error saving address.', 'error');
                    }
                })
                .catch(function() {
                    showAddrMsg('Network error. Please try again.', 'error');
                });
        }

        function deleteAddr(id) {
            if (!confirm('Delete this address?')) return;
            fetch('api/addresses.php?action=delete', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        address_id: id
                    }),
                })
                .then(function(r) {
                    return r.json();
                })
                .then(function(d) {
                    if (d.status === 'success') {
                        showAddrMsg('Address deleted.', 'success');
                        loadAddresses();
                    } else showAddrMsg(d.message || 'Error.', 'error');
                });
        }

        function setDefault(id) {
            fetch('api/addresses.php?action=set_default', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        address_id: id
                    }),
                })
                .then(function(r) {
                    return r.json();
                })
                .then(function(d) {
                    if (d.status === 'success') {
                        showAddrMsg('Default address updated.', 'success');
                        loadAddresses();
                    } else showAddrMsg(d.message || 'Error.', 'error');
                });
        }

        // Load on page ready
        loadAddresses();

        // ── Edit Address ────────────────────────────────────────────────────────
        var editingAddressId = null;

        function editAddr(id, a) {
            editingAddressId = id;
            document.getElementById('nLabel').value = a.label || '';
            document.getElementById('nCompany').value = a.company || '';
            document.getElementById('nBuilding').value = a.building || '';
            document.getElementById('nStreet').value = a.street || '';
            document.getElementById('nCity').value = a.city || '';
            document.getElementById('nState').value = a.state || '';
            document.getElementById('nPostal').value = a.postal_code || '';
            document.getElementById('nIsDefault').checked = (a.is_default == 1);
            if (!addrFormOpen) toggleAddrForm();
            document.getElementById('addAddrForm').scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }

        // Override saveAddress to support edit mode
        var _origSaveAddress = saveAddress;
        saveAddress = function() {
            if (!editingAddressId) {
                _origSaveAddress();
                return;
            }
            var payload = {
                address_id: editingAddressId,
                label: document.getElementById('nLabel').value.trim() || 'Head Office',
                company: document.getElementById('nCompany').value.trim(),
                building: document.getElementById('nBuilding').value.trim(),
                street: document.getElementById('nStreet').value.trim(),
                city: document.getElementById('nCity').value.trim(),
                state: document.getElementById('nState').value.trim(),
                postal_code: document.getElementById('nPostal').value.trim(),
                is_default: document.getElementById('nIsDefault').checked,
            };
            if (!payload.street || !payload.city) {
                showAddrMsg('Street and City are required.', 'error');
                return;
            }
            fetch('api/addresses.php?action=update', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(payload),
                })
                .then(function(r) {
                    return r.json();
                })
                .then(function(d) {
                    if (d.status === 'success') {
                        showAddrMsg('Address updated!', 'success');
                        editingAddressId = null;
                        toggleAddrForm();
                        loadAddresses();
                    } else {
                        showAddrMsg(d.message || 'Error updating address.', 'error');
                    }
                })
                .catch(function() {
                    showAddrMsg('Network error.', 'error');
                });
        };
    </script>
