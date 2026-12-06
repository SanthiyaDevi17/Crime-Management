<?php
/**
 * Citizen Registration Page
 * Crime Management System
 */
$page_title = "Citizen Registration - Crime Reporting Portal";
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

// If already logged in, redirect
if (is_logged_in()) {
    header('Location: citizen/dashboard.php');
    exit;
}

$error = '';
$success = '';

$name = '';
$email = '';
$phone = '';
$address = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validation
    if (empty($name) || empty($email) || empty($password)) {
        $error = 'Please fill in all mandatory fields (Full Name, Email, and Password).';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please provide a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match. Please verify.';
    } else {
        try {
            $db = getDBConnection();
            
            // Check if email already exists
            $checkStmt = $db->prepare("SELECT id FROM users WHERE email = ?");
            $checkStmt->execute([$email]);
            if ($checkStmt->fetch()) {
                $error = 'An account with this email address already exists. Please login instead.';
            } else {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $db->prepare("INSERT INTO users (name, email, password, phone, address, role, status) VALUES (?, ?, ?, ?, ?, 'citizen', 'active')");
                $stmt->execute([$name, $email, $hashedPassword, $phone, $address]);

                $newUserId = $db->lastInsertId();
                
                // Fetch the new user and auto log them in
                $userStmt = $db->prepare("SELECT * FROM users WHERE id = ?");
                $userStmt->execute([$newUserId]);
                $newUser = $userStmt->fetch();

                login_user($newUser);
                set_flash('success', 'Welcome! Your citizen account has been successfully created.');
                header('Location: citizen/dashboard.php');
                exit;
            }
        } catch (Exception $e) {
            $error = 'Registration failed: ' . $e->getMessage();
        }
    }
}

$show_public_nav = true;
require_once __DIR__ . '/includes/header.php';
?>

<div class="content-wrapper" style="max-width: 600px; margin: 2rem auto; padding: 1rem;">
    
    <div class="card" style="box-shadow: var(--shadow-xl); border-top: 4px solid var(--accent-gold);">
        <div class="card-header" style="text-align: center; display: block; padding: 2rem 1.5rem 1rem;">
            <div style="width: 56px; height: 56px; background: var(--accent-gold-light); color: var(--accent-gold); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 0.75rem; font-size: 1.5rem;">
                <i class="fas fa-user-plus"></i>
            </div>
            <h2 style="font-size: 1.4rem; color: var(--primary-dark);">Citizen Registration</h2>
            <p style="color: var(--text-muted); font-size: 0.85rem; margin-top: 0.25rem;">Create a secure account to lodge complaints and track case status</p>
        </div>

        <div class="card-body" style="padding: 1.75rem;">
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">
                    <div class="alert-content">
                        <i class="fas fa-triangle-exclamation"></i>
                        <span><?= htmlspecialchars($error) ?></span>
                    </div>
                    <button class="alert-close">&times;</button>
                </div>
            <?php endif; ?>

            <form action="register.php" method="POST">
                
                <div class="form-group">
                    <label class="form-label" for="name"><i class="fas fa-user"></i> Full Legal Name <span class="required">*</span></label>
                    <input type="text" name="name" id="name" class="form-control" placeholder="e.g. John Doe" value="<?= htmlspecialchars($name) ?>" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="email"><i class="fas fa-envelope"></i> Email Address <span class="required">*</span></label>
                        <input type="email" name="email" id="email" class="form-control" placeholder="john@example.com" value="<?= htmlspecialchars($email) ?>" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="phone"><i class="fas fa-phone"></i> Mobile Phone Number</label>
                        <input type="tel" name="phone" id="phone" class="form-control" placeholder="e.g. 9876543210" value="<?= htmlspecialchars($phone) ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="address"><i class="fas fa-location-dot"></i> Residential Address</label>
                    <input type="text" name="address" id="address" class="form-control" placeholder="Street, Flat/House No, Area, City" value="<?= htmlspecialchars($address) ?>">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="password"><i class="fas fa-lock"></i> Password <span class="required">*</span></label>
                        <input type="password" name="password" id="password" class="form-control" placeholder="Minimum 6 characters" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="confirm_password"><i class="fas fa-lock"></i> Confirm Password <span class="required">*</span></label>
                        <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Re-type password" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top: 1rem;">
                    <i class="fas fa-check-circle"></i> Create Citizen Account
                </button>
            </form>
        </div>

        <div class="card-footer" style="text-align: center; font-size: 0.85rem; color: var(--text-muted);">
            Already have an account? <a href="login.php" style="font-weight: 700;">Sign In here</a>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
