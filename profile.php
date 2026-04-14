<?php
session_start();
require_once 'db_connection.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = "";
$messageType = "";

// Handle Form Submission for Profile Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $phone_number = trim($_POST['phone_number']);
    $address = trim($_POST['address']);

    if (empty($full_name)) {
        $message = "Full Name cannot be empty.";
        $messageType = "error";
    } else {
        $update_fields = [];
        $params = [];
        $types = "";

        $update_fields[] = "name = ?";
        $params[] = $full_name;
        $types .= "s";

        $update_fields[] = "phone = ?";
        $params[] = $phone_number;
        $types .= "s";

        $update_fields[] = "address = ?";
        $params[] = $address;
        $types .= "s";

        // Handle Image Upload
        if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'uploads/profiles/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

            $file_extension = strtolower(pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION));
            $allowed_exts = ['jpg', 'jpeg', 'png', 'gif'];

            if (in_array($file_extension, $allowed_exts)) {
                if ($_FILES['profile_image']['size'] > 5 * 1024 * 1024) {
                    $message = "Image size must be under 5MB.";
                    $messageType = "error";
                } else {
                    $new_filename = "user_" . $user_id . "_" . time() . "." . $file_extension;
                    $target_file = $upload_dir . $new_filename;

                    if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $target_file)) {
                        $update_fields[] = "profile_image = ?";
                        $params[] = $new_filename;
                        $types .= "s";
                    } else {
                        $message = "Failed to upload image.";
                        $messageType = "error";
                    }
                }
            } else {
                $message = "Invalid image format. Only JPG, PNG, and GIF allowed.";
                $messageType = "error";
            }
        }

        // Handle OTP Request (Mock)
        if (isset($_POST['request_otp'])) {
            $message = "Verification link and OTP have been sent to your email address.";
            $messageType = "success";
        }

        // Execute update if no errors
        if (empty($message)) {
            $params[] = $user_id;
            $types .= "i";

            $sql = "UPDATE users SET " . implode(", ", $update_fields) . " WHERE user_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param($types, ...$params);

            if ($stmt->execute()) {
                $message = "Profile updated successfully!";
                $messageType = "success";
                $_SESSION['full_name'] = $full_name;
            } else {
                $message = "Failed to update profile. Please try again.";
                $messageType = "error";
            }
        }
    }
}

// Fetch user's current data
$stmt = $conn->prepare("SELECT name as full_name, email, phone as phone_number, address, profile_image, created_at FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();
} else {
    session_destroy();
    header("Location: login.php");
    exit();
}

// Get user stats
$displayName = isset($_SESSION['full_name']) ? $_SESSION['full_name'] : (isset($_SESSION['username']) ? $_SESSION['username'] : 'User');
$initial = !empty($displayName) ? strtoupper(substr($displayName, 0, 1)) : 'U';
$memberSince = date('F Y', strtotime($user['created_at']));
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Manage your TICO account profile, update personal information, and change your password.">
    <title>TICO | My Profile</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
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
    </style>
</head>

<body>

    <!-- Header -->
    <header class="header" id="mainHeader">
        <div class="container header-flex">
            <a href="index.php" class="logo">TICO</a>

            <button class="header-toggle" id="mobileMenuToggle" aria-label="Toggle navigation">
                <i class="fa-solid fa-bars"></i>
            </button>

            <nav class="nav" id="mainNav">
                <a href="index.php">Home</a>
                <a href="categories.php">Products</a>
                <a href="services.php">Services</a>
                <a href="index.php#about">About Us</a>
                <a href="profile.php" class="active">My Profile</a>
                <a href="profile.php" class="user-avatar-link" title="<?php echo htmlspecialchars($displayName); ?>">
                    <div class="user-avatar">
                        <?php echo $initial; ?>
                    </div>
                </a>
                <a href="logout.php" class="btn-outline btn-logout">
                    <i class="fa-solid fa-right-from-bracket"></i> Logout
                </a>
            </nav>
        </div>
    </header>

    <script>
        const mobileMenuToggle = document.getElementById('mobileMenuToggle');
        const mainNav = document.getElementById('mainNav');
        if (mobileMenuToggle) {
            mobileMenuToggle.addEventListener('click', () => {
                mainNav.classList.toggle('active');
                const icon = mobileMenuToggle.querySelector('i');
                icon.classList.toggle('fa-bars');
                icon.classList.toggle('fa-xmark');
            });
        }
    </script>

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
            <!-- Left Column: Profile Form -->
            <div>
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
                                    <p>JPG, PNG or GIF. Max 5MB.</p>
                                </div>
                            </div>

                            <!-- Personal Info -->
                            <div class="form-section-title">Personal Information</div>

                            <div class="form-group">
                                <label for="full_name">
                                    <i class="fas fa-user"></i> Full Name
                                </label>
                                <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label for="email">
                                        <i class="fas fa-envelope"></i> Email Address
                                    </label>
                                    <input type="email" id="email" value="<?php echo htmlspecialchars($user['email']); ?>" readonly>
                                </div>
                                <div class="form-group">
                                    <label for="phone_number">
                                        <i class="fas fa-phone"></i> Phone Number
                                    </label>
                                    <input type="text" id="phone_number" name="phone_number" value="<?php echo htmlspecialchars($user['phone_number'] ?? ''); ?>" placeholder="+249 XX XXX XXXX">
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="address">
                                    <i class="fas fa-map-marker-alt"></i> Mailing Address
                                </label>
                                <textarea id="address" name="address" rows="3" placeholder="Enter your mailing address"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                            </div>

                            <!-- Password Change Request Section -->
                            <hr class="form-divider">
                            <div class="form-section-title">Change Password</div>
                            <p style="font-size: 0.85rem; color: #4b5563; margin-bottom: 14px; line-height: 1.5;">
                                To change your password, please first verify your identity with a secure email link or OTP.
                            </p>

                            <div class="form-group" style="background:#f9fafb; padding:16px; border-radius:8px; border:1px solid #e5e7eb;">
                                <div style="display:flex; align-items:center; gap:12px; margin-bottom:12px;">
                                    <i class="fa-solid fa-envelope-circle-check" style="color:#f57c00; font-size:24px;"></i>
                                    <div>
                                        <h4 style="margin:0; font-size:0.95rem; color:#1f2937;">Email Verification</h4>
                                        <p style="margin:4px 0 0; font-size:0.8rem; color:#6b7280;">We will send a secure link and OTP to <strong><?php echo htmlspecialchars($user['email']); ?></strong></p>
                                    </div>
                                </div>
                                <button type="submit" name="request_otp" class="btn-save" style="background: #fff; color: #1f2937; border: 1px solid #d1d5db; box-shadow: none; font-weight: 500; padding:10px;">
                                    <i class="fas fa-paper-plane" style="color:#4b5563;"></i> Send Verification Code
                                </button>
                            </div>

                            <button type="submit" name="update_profile" class="btn-save" style="margin-top:24px;">
                                <i class="fas fa-check"></i> Save Changes
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Right Column: Sidebar -->
            <div>
                <!-- Stats Card -->
                <div class="pcard sidebar-stat-card" style="margin-bottom: 20px;">
                    <div class="pcard-header">
                        <i class="fas fa-chart-bar"></i>
                        <h3>Account Summary</h3>
                    </div>
                    <div class="pcard-body">
                        <div class="stat-item">
                            <div class="stat-icon-box">
                                <i class="fa-solid fa-box-open"></i>
                            </div>
                            <div>
                                <div class="stat-label">Total Orders</div>
                                <div class="stat-value">0</div>
                            </div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-icon-box">
                                <i class="fa-solid fa-file-invoice-dollar"></i>
                            </div>
                            <div>
                                <div class="stat-label">RFQ Submissions</div>
                                <div class="stat-value">0</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="pcard" style="margin-bottom: 20px;">
                    <div class="pcard-header">
                        <i class="fas fa-bolt"></i>
                        <h3>Quick Actions</h3>
                    </div>
                    <div class="pcard-body">
                        <div class="quick-actions">
                            <a href="categories.php" class="quick-action-link">
                                <i class="fas fa-boxes-stacked"></i> Browse Products
                            </a>
                            <a href="index.php#contact" class="quick-action-link">
                                <i class="fas fa-envelope"></i> Contact Support
                            </a>
                            <a href="index.php" class="quick-action-link">
                                <i class="fas fa-home"></i> Return to Homepage
                            </a>
                        </div>
                    </div>
                </div>


            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <p>&copy; 2026 AL-Tarteel Investment Co. Ltd. (TICO). All rights reserved.</p>
        </div>
    </footer>

    <script>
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
</body>

</html>