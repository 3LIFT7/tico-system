<?php
include 'config/database.php';
session_start();

if (!isset($_SESSION['reset_email'])) {
    header("Location: forgot_password.php");
    exit();
}

$email = $_SESSION['reset_email'];
$message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $otp_entered = trim($_POST['otp']);

    $stmt = $pdo->prepare("SELECT user_id, reset_otp_expiry FROM users WHERE email = ? AND reset_otp = ?");
    $stmt->execute([$email, $otp_entered]);
    $user = $stmt->fetch();

    if ($user) {
        $current_time = date("Y-m-d H:i:s");

        if ($current_time <= $user['reset_otp_expiry']) {
            $_SESSION['otp_verified'] = true;
            header("Location: reset_password.php");
            exit();
        } else {
            $message = "The OTP has expired. Please request a new one.";
        }
    } else {
        $message = "Invalid OTP. Please check your email and try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TICO | Verify OTP</title>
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
                    <h2>Check Your Email</h2>
                    <p>We sent a 6-digit OTP to <strong><?php echo htmlspecialchars($email); ?></strong></p>
                </div>

                <?php if ($message): ?>
                    <div class="error-msg">
                        <i class="fas fa-exclamation-circle"></i>
                        <span><?php echo $message; ?></span>
                    </div>
                <?php endif; ?>

                <form action="verify_otp.php" method="post" class="auth-form">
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
                        <i class="fas fa-check-circle"></i> Verify OTP
                    </button>
                </form>

                <div class="auth-footer">
                    <p>Didn't receive the email? <a href="forgot_password.php">Resend OTP</a></p>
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
