<?php
require_once 'config/database.php';
session_start();

$login_message = '';
$register_message = '';
$register_success = false;


// Default active panel (empty string means login is active)
$active_panel = isset($_GET['action']) && $_GET['action'] === 'register' ? 'right-panel-active' : '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = $_POST['action'] ?? '';

    if ($action === 'login') {
        $email = trim($_POST['email']);
        $password = $_POST['password'];

        $stmt = $pdo->prepare("SELECT user_id, name, password, role, profile_image FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['full_name'] = $user['name'];
                $_SESSION['username'] = $user['name'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['email'] = $email;
                $_SESSION['profile_image'] = $user['profile_image'];

                session_regenerate_id(true);

                if (isset($_GET['redirect'])) {
                    $redirect = $_GET['redirect'];
                    $allowed_pages = ['technical_support.php', 'checkout.php', 'cart.php', 'product.php', 'services.php', 'installation_commissioning.php', 'scheduled_maintenance.php'];
                    $parsed_host   = parse_url($redirect, PHP_URL_HOST);
                    $parsed_scheme = parse_url($redirect, PHP_URL_SCHEME);
                    // Reject any redirect that includes a host or scheme (open redirect prevention)
                    if (empty($parsed_host) && empty($parsed_scheme)) {
                        $parsed_path = parse_url($redirect, PHP_URL_PATH);
                        if ($parsed_path && $parsed_path[0] === '/') {
                            $parsed_path = substr($parsed_path, 1);
                        }
                        if (in_array($parsed_path, $allowed_pages)) {
                            header("Location: " . $redirect);
                            exit();
                        }
                    }
                }

                if ($user['role'] === 'Admin') {
                    header("Location: admin/dashboard.php");
                } else {
                    header("Location: index.php");
                }
                exit();
            } else {
                $login_message = "Invalid password.";
            }
        } else {
            $login_message = "No account found with that email.";
        }
    } elseif ($action === 'register') {
        $active_panel = 'right-panel-active'; // Keep register panel open if there's an error
        
        $full_name = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        $phone_number = trim($_POST['phone_number']);
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];

        if (empty($full_name)) {
            $register_message = "Full name is required.";
        } elseif (!preg_match('/^\+?[0-9\s\-()]{7,20}$/', $phone_number)) {
            $register_message = "Invalid phone number format.";
        } elseif ($password !== $confirm_password) {
            $register_message = "Passwords do not match.";
        } elseif (strlen($password) < 8) {
            $register_message = "Password must be at least 8 characters.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $register_message = "Invalid email format.";
        } else {
            $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
            $stmt->execute([$email]);

            if ($stmt->fetch()) {
                $register_message = "Email already registered.";
            } else {
                // Generate a 6-digit OTP
                $otp = sprintf("%06d", random_int(100000, 999999));
                
                // Store registration data in session
                $_SESSION['pending_registration'] = [
                    'full_name' => $full_name,
                    'email' => $email,
                    'phone_number' => $phone_number,
                    'password' => $password, // verify_registration_otp will hash it
                    'otp' => $otp,
                    'otp_expiry' => time() + 900 // 15 mins
                ];

                require_once 'includes/mailer.php';
                
                $contentHtml = '<p style="color: #374151; line-height: 1.6;">Thank you for registering with TICO. Please use the following OTP to verify your email address. It is valid for <strong>15 minutes</strong>.</p>
                                <div style="background: #fff; border: 2px dashed #f57c00; border-radius: 10px; text-align: center; padding: 24px; margin: 28px 0;">
                                    <p style="margin: 0 0 6px; font-size: 0.82rem; color: #9ca3af; text-transform: uppercase; letter-spacing: 1px;">Your OTP Code</p>
                                    <span style="font-size: 2.8rem; font-weight: 800; color: #f57c00; letter-spacing: 10px;">' . $otp . '</span>
                                </div>';
                
                $altBody = "Hi {$full_name},\n\nYour TICO registration OTP is: {$otp}\n\nThis code expires in 15 minutes.";

                if (tico_send_mail($email, $full_name, 'Verify your TICO Registration', 'Email Verification', $contentHtml, $altBody)) {
                    $redirect_param = isset($_GET['redirect']) ? '?redirect=' . urlencode($_GET['redirect']) : '';
                    header("Location: verify_registration_otp.php" . $redirect_param);
                    exit();
                } else {
                    $register_message = "Failed to send verification email. Please try again later.";
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Sign in or create an account to access TICO industrial poultry equipment solutions.">
    <title>TICO | Authentication</title>
    <link rel="stylesheet" href="assets/css/sliding_auth.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
    <div class="auth-wrapper" style="flex-direction: column;">
        <a href="index.php" class="auth-logo" style="position: static; margin-bottom: 30px; text-decoration: none;">
            <span style="color: #ffffff; font-weight: 900; font-size: 3.5rem; letter-spacing: 3px;">T<span style="color: #f57c00;">I</span>CO</span>
        </a>
        
        <div class="container <?php echo $active_panel; ?>" id="container">
            <!-- SIGN UP PANEL -->
            <div class="form-container sign-up-container">
                <form id="registerForm" action="auth.php<?php echo isset($_GET['redirect']) ? '?redirect=' . urlencode($_GET['redirect']) : ''; ?>" method="POST" class="sliding-form">
                    <input type="hidden" name="action" value="register">
                    <h1>Create account</h1>
                    <span>Join us to access exclusive services</span>

                    <?php if ($register_message): ?>
                        <div class="slide-alert error" role="alert">
                            <i class="fas fa-exclamation-circle" aria-hidden="true"></i> <?php echo htmlspecialchars($register_message); ?>
                        </div>
                    <?php endif; ?>

                    <div class="form-group-slide">
                        <label for="reg_name" class="field-label">Full name</label>
                        <input type="text" id="reg_name" name="full_name" placeholder="e.g. Amira Hassan" required autocomplete="name" value="<?php echo isset($full_name) && !$register_success ? htmlspecialchars($full_name) : ''; ?>" />
                    </div>
                    <div class="form-group-slide">
                        <label for="reg_email" class="field-label">Email</label>
                        <input type="email" id="reg_email" name="email" placeholder="you@company.com" required autocomplete="email" value="<?php echo isset($email) && $action === 'register' && !$register_success ? htmlspecialchars($email) : ''; ?>" />
                    </div>
                    <div class="form-group-slide">
                        <label for="reg_phone" class="field-label">Phone number</label>
                        <input type="tel" id="reg_phone" name="phone_number" placeholder="+249 9X XXX XXXX" required autocomplete="tel" inputmode="tel" value="<?php echo isset($phone_number) && !$register_success ? htmlspecialchars($phone_number) : ''; ?>" />
                    </div>
                    <div class="form-group-slide">
                        <label for="reg_pwd" class="field-label">Password</label>
                        <div class="pwd-wrap">
                            <input type="password" name="password" id="reg_pwd" placeholder="At least 8 characters" required minlength="8" autocomplete="new-password" aria-describedby="reg_pwd_hint" />
                            <button type="button" class="pwd-toggle" aria-label="Show password" onclick="togglePwd('reg_pwd', 'reg_icon', this)"><i class="fas fa-eye" id="reg_icon" aria-hidden="true"></i></button>
                        </div>
                    </div>
                    <div class="form-group-slide">
                        <label for="reg_confirm" class="field-label">Confirm password</label>
                        <div class="pwd-wrap">
                            <input type="password" name="confirm_password" id="reg_confirm" placeholder="Re-enter password" required autocomplete="new-password" />
                            <button type="button" class="pwd-toggle" aria-label="Show password" onclick="togglePwd('reg_confirm', 'reg_c_icon', this)"><i class="fas fa-eye" id="reg_c_icon" aria-hidden="true"></i></button>
                        </div>
                        <p class="field-error" id="confirm_error" role="alert" hidden>Passwords do not match.</p>
                    </div>
                    <button class="slide-btn" type="submit">Sign up</button>
                    <p class="mobile-switch">Already have an account? <a href="#" id="toLogin">Sign in</a></p>
                </form>
            </div>

            <!-- SIGN IN PANEL -->
            <div class="form-container sign-in-container">
                <form id="loginForm" action="auth.php<?php echo isset($_GET['redirect']) ? '?redirect=' . urlencode($_GET['redirect']) : ''; ?>" method="POST" class="sliding-form">
                    <input type="hidden" name="action" value="login">
                    <h1>Sign in</h1>
                    <span>to continue to your account</span>

                    <?php if ($login_message && !$register_success): ?>
                        <div class="slide-alert error" role="alert">
                            <i class="fas fa-exclamation-circle" aria-hidden="true"></i> <?php echo htmlspecialchars($login_message); ?>
                        </div>
                    <?php elseif ($login_message && $register_success): ?>
                        <div class="slide-alert success" role="alert">
                            <i class="fas fa-check-circle" aria-hidden="true"></i> <?php echo htmlspecialchars($login_message); ?>
                        </div>
                    <?php endif; ?>

                    <div class="form-group-slide">
                        <label for="login_email" class="field-label">Email</label>
                        <input type="email" id="login_email" name="email" placeholder="you@company.com" required autocomplete="email" <?php echo $active_panel === '' ? 'autofocus' : ''; ?> value="<?php echo isset($email) && $action === 'login' ? htmlspecialchars($email) : ''; ?>" />
                    </div>
                    <div class="form-group-slide">
                        <label for="login_pwd" class="field-label">Password</label>
                        <div class="pwd-wrap">
                            <input type="password" name="password" id="login_pwd" placeholder="Your password" required autocomplete="current-password" />
                            <button type="button" class="pwd-toggle" aria-label="Show password" onclick="togglePwd('login_pwd', 'login_icon', this)"><i class="fas fa-eye" id="login_icon" aria-hidden="true"></i></button>
                        </div>
                        <a href="forgot_password.php" class="forgot-link">Forgot your password?</a>
                    </div>
                    <button class="slide-btn" type="submit">Sign in</button>
                    <p class="mobile-switch">New to TICO? <a href="#" id="toRegister">Create an account</a></p>
                </form>
            </div>

            <!-- OVERLAY CONTAINER -->
            <div class="overlay-container">
                <div class="overlay">
                    <div class="overlay-panel overlay-left">
                        <h1 style="color:#fff; font-size: 2.5rem; margin-bottom: 20px;">Welcome Back!</h1>
                        <p style="margin-bottom: 30px; font-size: 1.05rem; line-height: 1.6;">To keep connected with us please login with your personal info</p>
                        <button class="slide-btn ghost" id="signIn">Sign In</button>
                    </div>
                    <div class="overlay-panel overlay-right">
                        <h1 style="color:#fff; font-size: 2.5rem; margin-bottom: 20px;">Join With Us</h1>
                        <p style="margin-bottom: 30px; font-size: 1.05rem; line-height: 1.6;">Enter your personal details and start your journey with TICO</p>
                        <button class="slide-btn ghost" id="signUp">Sign Up</button>
                    </div>
                </div>
            </div>
        </div>

        <?php include 'includes/auth_footer.php'; ?>
    </div>

    <script>
        const signUpButton = document.getElementById('signUp');
        const signInButton = document.getElementById('signIn');
        const container = document.getElementById('container');

        const REDIRECT_Q = '<?php echo isset($_GET['redirect']) ? '&redirect='.urlencode($_GET['redirect']) : ''; ?>';
        const REDIRECT_Q_FIRST = '<?php echo isset($_GET['redirect']) ? '?redirect='.urlencode($_GET['redirect']) : ''; ?>';

        function showRegister() {
            container.classList.add('right-panel-active');
            window.history.pushState({}, '', 'auth.php?action=register' + REDIRECT_Q);
            const f = document.querySelector('#registerForm input[name="full_name"]');
            if (f) f.focus();
        }
        function showLogin() {
            container.classList.remove('right-panel-active');
            window.history.pushState({}, '', 'auth.php' + REDIRECT_Q_FIRST);
            const f = document.querySelector('#loginForm input[name="email"]');
            if (f) f.focus();
        }

        signUpButton.addEventListener('click', showRegister);
        signInButton.addEventListener('click', showLogin);

        // Mobile in-form switch links (overlay panel is hidden on small screens)
        document.getElementById('toRegister')?.addEventListener('click', e => { e.preventDefault(); showRegister(); });
        document.getElementById('toLogin')?.addEventListener('click', e => { e.preventDefault(); showLogin(); });

        // Toggle password visibility (+ keep the button's accessible label in sync)
        function togglePwd(inputId, iconId, btn) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
            const showing = input.type === 'password';
            input.type = showing ? 'text' : 'password';
            icon.classList.toggle('fa-eye', !showing);
            icon.classList.toggle('fa-eye-slash', showing);
            if (btn) btn.setAttribute('aria-label', showing ? 'Hide password' : 'Show password');
        }

        // Client-side password match check (saves a server round-trip).
        // Registered BEFORE wireSubmit so its preventDefault is visible there.
        const registerForm = document.getElementById('registerForm');
        if (registerForm) {
            const pwd = document.getElementById('reg_pwd');
            const confirm = document.getElementById('reg_confirm');
            const confirmErr = document.getElementById('confirm_error');
            registerForm.addEventListener('submit', e => {
                if (pwd.value !== confirm.value) {
                    e.preventDefault();
                    confirmErr.hidden = false;
                    confirm.setAttribute('aria-invalid', 'true');
                    confirm.focus();
                }
            });
            confirm.addEventListener('input', () => {
                if (confirmErr.hidden) return;
                if (pwd.value === confirm.value) {
                    confirmErr.hidden = true;
                    confirm.removeAttribute('aria-invalid');
                }
            });
        }

        // Prevent double-submit + give feedback while the request is in flight.
        // The submit event only fires after native validation passes, so we only
        // need to bail when an earlier handler (password match) prevented submit.
        function wireSubmit(form) {
            if (!form) return;
            form.addEventListener('submit', e => {
                if (e.defaultPrevented) return;
                const btn = form.querySelector('button[type="submit"]');
                if (!btn) return;
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin" aria-hidden="true"></i> Please wait&hellip;';
            });
        }

        wireSubmit(registerForm);
        wireSubmit(document.getElementById('loginForm'));
    </script>
</body>
</html>
