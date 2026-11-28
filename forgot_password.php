<?php
include 'config/database.php';
session_start();

// Load .env variables
function loadEnvFP(string $path): void {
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
loadEnvFP(__DIR__ . '/.env');

require_once __DIR__ . '/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Invalid email format.";
    } else {
        $stmt = $pdo->prepare("SELECT user_id, name FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {

            // Generate a cryptographically secure 6-digit OTP
            $otp    = sprintf("%06d", random_int(100000, 999999));
            $expiry = date("Y-m-d H:i:s", strtotime('+15 minutes'));

            // Save OTP to database
            $update = $pdo->prepare("UPDATE users SET reset_otp = ?, reset_otp_expiry = ? WHERE email = ?");
            
            if ($update->execute([$otp, $expiry, $email])) {
                // Send OTP via Gmail SMTP using PHPMailer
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
                    $mail->addAddress($email, $user['name']);

                    $mail->isHTML(true);
                    $mail->Subject = 'Your TICO Password Reset OTP';
                    $mail->Body    = '
                        <div style="font-family: Inter, Arial, sans-serif; max-width: 480px; margin: 0 auto; padding: 32px; background: #f9fafb; border-radius: 12px;">
                            <div style="text-align: center; margin-bottom: 24px;">
                                <h1 style="color: #f57c00; font-size: 2rem; margin: 0;">TICO</h1>
                                <p style="color: #6b7280; font-size: 0.9rem; margin-top: 4px;">AL-Tarteel Investment Co. Ltd.</p>
                            </div>
                            <h2 style="color: #111827; font-size: 1.3rem; margin-bottom: 8px;">Password Reset Request</h2>
                            <p style="color: #374151; line-height: 1.6;">Hi <strong>' . htmlspecialchars($user['name']) . '</strong>,</p>
                            <p style="color: #374151; line-height: 1.6;">We received a request to reset your TICO account password. Use the OTP below. It is valid for <strong>15 minutes</strong>.</p>
                            <div style="background: #fff; border: 2px dashed #f57c00; border-radius: 10px; text-align: center; padding: 24px; margin: 28px 0;">
                                <p style="margin: 0 0 6px; font-size: 0.82rem; color: #9ca3af; text-transform: uppercase; letter-spacing: 1px;">Your OTP Code</p>
                                <span style="font-size: 2.8rem; font-weight: 800; color: #f57c00; letter-spacing: 10px;">' . $otp . '</span>
                            </div>
                            <p style="color: #6b7280; font-size: 0.88rem; line-height: 1.6;">If you did not request a password reset, you can safely ignore this email.</p>
                            <hr style="border: none; border-top: 1px solid #e5e7eb; margin: 24px 0;">
                            <p style="color: #9ca3af; font-size: 0.8rem; text-align: center;">&copy; 2026 AL-Tarteel Investment Co. Ltd. (TICO)</p>
                        </div>';
                    $mail->AltBody = "Hi {$user['name']},\n\nYour TICO password reset OTP is: {$otp}\n\nThis code expires in 15 minutes.\n\nIf you did not request this, please ignore this email.";

                    $mail->send();

                    $_SESSION['reset_email'] = $email;
                    header("Location: verify_otp.php");
                    exit();

                } catch (Exception $e) {
                    error_log("[TICO SMTP Error] " . $mail->ErrorInfo);
                    $message = "Failed to send OTP email. Please check your SMTP settings or try again later.";
                }
            } else {
                $message = "Error generating OTP. Please try again later.";
            }
        } else {
            // Generic message to prevent email enumeration
            $message = "If that email is registered, an OTP has been sent to it.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TICO | Forgot Password</title>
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
                    <h2>Forgot Password</h2>
                    <p>Enter your email and we'll send you an OTP to reset your password</p>
                </div>

                <?php if ($message): ?>
                    <div class="<?php echo strpos($message, 'sent') !== false ? 'success-msg' : 'error-msg'; ?>">
                        <i class="fas <?php echo strpos($message, 'sent') !== false ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                        <span><?php echo htmlspecialchars($message); ?></span>
                    </div>
                <?php endif; ?>

                <form action="forgot_password.php" method="post" class="auth-form">
                    <div class="form-group">
                        <label for="email">
                            <i class="fas fa-envelope"></i> Email Address
                        </label>
                        <input type="email" id="email" name="email" placeholder="name@company.com" required
                            value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>">
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">
                        <i class="fas fa-paper-plane"></i> Send OTP to Email
                    </button>
                </form>

                <div class="auth-footer">
                    <p>Remembered your password? <a href="auth.php">Sign in here</a></p>
                </div>
            </div>
        </div>

        <?php include 'includes/auth_footer.php'; ?>
    </div>

    <script>
        document.querySelectorAll('.form-group input').forEach(input => {
            input.addEventListener('focus', () => input.parentElement.classList.add('focused'));
            input.addEventListener('blur', () => {
                if (!input.value) input.parentElement.classList.remove('focused');
            });
        });
    </script>
</body>
</html>

