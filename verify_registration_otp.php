<?php
include 'config/database.php';
session_start();

if (!isset($_SESSION['pending_registration'])) {
    header("Location: auth.php?action=register");
    exit();
}

$pending = $_SESSION['pending_registration'];
$email = $pending['email'];
$message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = $_POST['action'] ?? '';
    if ($action === 'verify') {
        $otp_entered = trim($_POST['otp']);
        
        if (time() > $pending['otp_expiry']) {
            $message = "The OTP has expired. Please request a new one.";
        } elseif ($otp_entered === $pending['otp']) {
            // Register user
            $hashed_password = password_hash($pending['password'], PASSWORD_DEFAULT);
            $insert = $pdo->prepare("INSERT INTO users (name, email, password, phone) VALUES (?, ?, ?, ?)");
            
            if ($insert->execute([$pending['full_name'], $pending['email'], $hashed_password, $pending['phone_number']])) {
                // Clear pending registration
                unset($_SESSION['pending_registration']);
                
                // Get the newly created user id to log them in automatically
                $user_id = $pdo->lastInsertId();
                $_SESSION['user_id'] = $user_id;
                $_SESSION['full_name'] = $pending['full_name'];
                $_SESSION['username'] = $pending['full_name'];
                $_SESSION['role'] = 'Customer';
                $_SESSION['email'] = $pending['email'];
                $_SESSION['profile_image'] = null;

                session_regenerate_id(true);

                $redirect = 'index.php';
                if (isset($_GET['redirect'])) {
                    $requested_redirect = $_GET['redirect'];
                    $allowed_pages = ['technical_support.php', 'checkout.php', 'cart.php', 'product.php', 'services.php', 'installation_commissioning.php', 'scheduled_maintenance.php'];
                    $parsed_host   = parse_url($requested_redirect, PHP_URL_HOST);
                    $parsed_scheme = parse_url($requested_redirect, PHP_URL_SCHEME);
                    if (empty($parsed_host) && empty($parsed_scheme)) {
                        $parsed_path = parse_url($requested_redirect, PHP_URL_PATH);
                        if ($parsed_path && $parsed_path[0] === '/') {
                            $parsed_path = substr($parsed_path, 1);
                        }
                        if (in_array($parsed_path, $allowed_pages)) {
                            $redirect = $requested_redirect;
                        }
                    }
                }
                
                header("Location: " . $redirect);
                exit();
            } else {
                $message = "Registration failed. This email may have already been registered in the meantime. Please try again.";
            }
        } else {
            $message = "Invalid OTP. Please check your email and try again.";
        }
    } elseif ($action === 'resend') {
        // regenerate OTP
        $otp = sprintf("%06d", random_int(100000, 999999));
        $_SESSION['pending_registration']['otp'] = $otp;
        $_SESSION['pending_registration']['otp_expiry'] = time() + 900;
        
        require_once 'includes/mailer.php';
                
        $contentHtml = '<p style="color: #374151; line-height: 1.6;">Please use the following OTP to verify your email address. It is valid for <strong>15 minutes</strong>.</p>
                        <div style="background: #fff; border: 2px dashed #f57c00; border-radius: 10px; text-align: center; padding: 24px; margin: 28px 0;">
                            <p style="margin: 0 0 6px; font-size: 0.82rem; color: #9ca3af; text-transform: uppercase; letter-spacing: 1px;">Your OTP Code</p>
                            <span style="font-size: 2.8rem; font-weight: 800; color: #f57c00; letter-spacing: 10px;">' . $otp . '</span>
                        </div>';
        
        $altBody = "Hi {$pending['full_name']},\n\nYour new TICO registration OTP is: {$otp}\n\nThis code expires in 15 minutes.";

        if (tico_send_mail($pending['email'], $pending['full_name'], 'Verify your TICO Registration (Resend)', 'Email Verification', $contentHtml, $altBody)) {
            $message = "A new OTP has been sent to your email.";
        } else {
            $message = "Failed to resend verification email.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TICO | Verify Email</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="auth.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
    <div class="auth-wrapper">
        <div class="auth-container">
            <div class="auth-box">
                <div class="auth-header">
                    <a href="index.php" class="auth-logo"><span style="color: #111827; font-weight: 900; font-size: 2.2rem; letter-spacing: 2px;">T<span style="color: #f57c00;">I</span>CO</span></a>
                    <h2>Verify Your Email</h2>
                    <p>We sent a 6-digit OTP to <strong><?php echo htmlspecialchars($email); ?></strong></p>
                </div>

                <?php if ($message): ?>
                    <div class="<?php echo strpos($message, 'sent') !== false ? 'success-msg' : 'error-msg'; ?>">
                        <i class="fas <?php echo strpos($message, 'sent') !== false ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                        <span><?php echo $message; ?></span>
                    </div>
                <?php endif; ?>

                <form action="verify_registration_otp.php<?php echo isset($_GET['redirect']) ? '?redirect=' . urlencode($_GET['redirect']) : ''; ?>" method="post" class="auth-form">
                    <input type="hidden" name="action" value="verify">
                    <div class="form-group">
                        <label for="otp">
                            <i class="fas fa-key"></i> Enter OTP
                        </label>
                        <input type="text" id="otp" name="otp" placeholder="· · · · · ·"
                               required pattern="\d{6}" maxlength="6"
                               inputmode="numeric" autocomplete="one-time-code"
                               style="text-align: center; letter-spacing: 8px; font-size: 1.5rem; font-weight: 700;">
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">
                        <i class="fas fa-check-circle"></i> Verify & Complete Registration
                    </button>
                </form>

                <div class="auth-footer">
                    <form action="verify_registration_otp.php<?php echo isset($_GET['redirect']) ? '?redirect=' . urlencode($_GET['redirect']) : ''; ?>" method="post" style="display:inline;">
                        <input type="hidden" name="action" value="resend">
                        <p>Didn't receive the email? <button type="submit" style="background:none; border:none; color:#f57c00; font-weight:600; cursor:pointer; padding:0; font-size:inherit;">Resend OTP</button></p>
                    </form>
                    <p style="margin-top:8px;">
                        <a href="auth.php?action=register<?php echo isset($_GET['redirect']) ? '&redirect=' . urlencode($_GET['redirect']) : ''; ?>" style="color:#6b7280; font-weight:600; text-decoration:none;">
                            <i class="fas fa-arrow-left"></i> Back to registration
                        </a>
                    </p>
                </div>
            </div>
        </div>

        <?php include 'includes/auth_footer.php'; ?>
    </div>

    <script>
        // Auto-submit when 6 digits are entered
        document.getElementById('otp').addEventListener('input', function () {
            if (this.value.length === 6 && /^\d{6}$/.test(this.value)) {
                this.closest('form').submit();
            }
        });

        document.querySelectorAll('.form-group input').forEach(input => {
            input.addEventListener('focus', () => input.parentElement.classList.add('focused'));
            input.addEventListener('blur', () => {
                if (!input.value) input.parentElement.classList.remove('focused');
            });
        });
    </script>
</body>
</html>
