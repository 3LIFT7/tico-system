<?php
include 'config/database.php';
session_start();

if (!isset($_SESSION['otp_verified']) || $_SESSION['otp_verified'] !== true || !isset($_SESSION['reset_email'])) {
    header("Location: forgot_password.php");
    exit();
}

$email = $_SESSION['reset_email'];
$message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if ($password !== $confirm_password) {
        $message = "Passwords do not match.";
    } elseif (strlen($password) < 8) {
        $message = "Password must be at least 8 characters.";
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Update password and clear OTP fields
        $update = $pdo->prepare("UPDATE users SET password = ?, reset_otp = NULL, reset_otp_expiry = NULL WHERE email = ?");

        if ($update->execute([$hashed_password, $email])) {
            // Clear session variables
            unset($_SESSION['reset_email']);
            unset($_SESSION['otp_verified']);
            
            header("Location: auth.php?message=Password updated successfully. Please login.");
            exit();
        } else {
            $message = "Error updating password. Please try again later.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TICO | Reset Password</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="auth.css?v=<?php echo time(); ?>">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
    <div class="auth-wrapper">
        <div class="auth-container">
            <div class="auth-box">
                <div class="auth-header">
                    <a href="index.php" class="auth-logo"><span style="color: #111827; font-weight: 900; font-size: 2.2rem; letter-spacing: 2px;">T<span style="color: #f57c00;">I</span>CO</span></a>
                    <h2>Reset Password</h2>
                    <p>Enter your new password below</p>
                </div>

                <?php if ($message): ?>
                    <div class="error-msg">
                        <i class="fas fa-exclamation-circle"></i>
                        <span><?php echo htmlspecialchars($message); ?></span>
                    </div>
                <?php endif; ?>

                <form action="reset_password.php" method="post" class="auth-form">
                    <div class="form-group">
                        <label for="password">
                            <i class="fas fa-lock"></i> New Password
                        </label>
                        <input type="password" id="password" name="password" placeholder="Min. 8 characters" required minlength="8">
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">
                            <i class="fas fa-lock"></i> Confirm Password
                        </label>
                        <input type="password" id="confirm_password" name="confirm_password" placeholder="Re-enter new password" required>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">
                        <i class="fas fa-save"></i> Save New Password
                    </button>
                </form>

            </div>
        </div>

        <?php include 'includes/auth_footer.php'; ?>
    </div>

    <script>
        // Password match validation
        const password = document.getElementById('password');
        const confirmPassword = document.getElementById('confirm_password');

        function checkPasswordMatch() {
            if (confirmPassword.value && password.value !== confirmPassword.value) {
                confirmPassword.setCustomValidity('Passwords do not match');
                confirmPassword.style.borderColor = '#ef4444';
            } else {
                confirmPassword.setCustomValidity('');
                confirmPassword.style.borderColor = '';
            }
        }

        confirmPassword.addEventListener('input', checkPasswordMatch);
        password.addEventListener('input', checkPasswordMatch);

        document.querySelectorAll('.form-group input').forEach(input => {
            input.addEventListener('focus', () => {
                input.parentElement.classList.add('focused');
            });
            input.addEventListener('blur', () => {
                if (!input.value) {
                    input.parentElement.classList.remove('focused');
                }
            });
        });
    </script>
</body>
</html>

