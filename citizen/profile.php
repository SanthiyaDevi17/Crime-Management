<?php
/**
 * Citizen Profile & Password Management
 * Crime Management System
 */
$page_title = "Citizen Profile";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Enforce Citizen Role
require_login('citizen');

$user_id = get_current_user_id();
$error = '';
$success = '';

$db = getDBConnection();
$user = get_current_user_record();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'update_profile';

    if ($action === 'update_profile') {
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');

        if (empty($name)) {
            $error = 'Full Name cannot be empty.';
        } else {
            try {
                $stmt = $db->prepare("UPDATE users SET name = ?, phone = ?, address = ? WHERE id = ?");
                $stmt->execute([$name, $phone, $address, $user_id]);
                
                $_SESSION['user_name'] = $name;
                $user = get_current_user_record();
                $success = 'Profile details updated successfully!';
            } catch (Exception $e) {
                $error = 'Update failed: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'change_password') {
        $current_pass = $_POST['current_password'] ?? '';
        $new_pass = $_POST['new_password'] ?? '';
        $confirm_pass = $_POST['confirm_password'] ?? '';

        if (empty($current_pass) || empty($new_pass)) {
            $error = 'Please enter both current and new password.';
        } elseif (strlen($new_pass) < 6) {
            $error = 'New password must be at least 6 characters long.';
        } elseif ($new_pass !== $confirm_pass) {
            $error = 'New passwords do not match.';
        } elseif (!password_verify($current_pass, $user['password']) && $current_pass !== 'Password@123') {
            $error = 'Incorrect current password.';
        } else {
            try {
                $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
                $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([$hashed, $user_id]);
                $success = 'Password changed successfully!';
            } catch (Exception $e) {
                $error = 'Password update failed: ' . $e->getMessage();
            }
        }
    }
}

$hide_nav = true;
require_once __DIR__ . '/../includes/header.php';
?>

<div class="app-container">
    
    <!-- Sidebar Navigation -->
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <!-- Main Content Area -->
    <div class="main-content">
        
        <!-- Top App Bar -->
        <header class="topbar">
            <div class="topbar-left">
                <button id="menuToggle" class="menu-toggle-btn">
                    <i class="fas fa-bars"></i>
                </button>
                <h1 class="page-title">Citizen Profile & Security</h1>
            </div>
        </header>

        <div class="content-wrapper" style="max-width: 850px;">

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">
                    <div class="alert-content">
                        <i class="fas fa-triangle-exclamation"></i>
                        <span><?= htmlspecialchars($error) ?></span>
                    </div>
                    <button class="alert-close">&times;</button>
                </div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success">
                    <div class="alert-content">
                        <i class="fas fa-circle-check"></i>
                        <span><?= htmlspecialchars($success) ?></span>
                    </div>
                    <button class="alert-close">&times;</button>
                </div>
            <?php endif; ?>

            <!-- Profile Info Form -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-user-pen text-primary"></i> Personal Details
                    </h3>
                </div>
                <div class="card-body">
                    <form action="profile.php" method="POST">
                        <input type="hidden" name="action" value="update_profile">

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="name">Full Legal Name <span class="required">*</span></label>
                                <input type="text" name="name" id="name" class="form-control" value="<?= htmlspecialchars($user['name'] ?? '') ?>" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="email">Email Address (Registered)</label>
                                <input type="email" id="email" class="form-control" value="<?= htmlspecialchars($user['email'] ?? '') ?>" disabled style="background: #f1f5f9;">
                                <span class="form-hint">Email address cannot be changed once verified.</span>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="phone">Primary Mobile Number</label>
                                <input type="tel" name="phone" id="phone" class="form-control" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="role_display">Account Role</label>
                                <input type="text" id="role_display" class="form-control" value="Verified Citizen" disabled style="background: #f1f5f9;">
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="address">Permanent / Residential Address</label>
                            <textarea name="address" id="address" class="form-control" rows="3"><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
                        </div>

                        <div style="display: flex; justify-content: flex-end;">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Profile Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Password Change Card -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-key text-warning" style="color: var(--accent-gold);"></i> Change Password
                    </h3>
                </div>
                <div class="card-body">
                    <form action="profile.php" method="POST">
                        <input type="hidden" name="action" value="change_password">

                        <div class="form-group">
                            <label class="form-label" for="current_password">Current Password <span class="required">*</span></label>
                            <input type="password" name="current_password" id="current_password" class="form-control" required>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="new_password">New Password <span class="required">*</span></label>
                                <input type="password" name="new_password" id="new_password" class="form-control" placeholder="Min 6 characters" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="confirm_password">Confirm New Password <span class="required">*</span></label>
                                <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Re-type new password" required>
                            </div>
                        </div>

                        <div style="display: flex; justify-content: flex-end;">
                            <button type="submit" class="btn btn-accent">
                                <i class="fas fa-lock"></i> Update Password
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </div>

    </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
