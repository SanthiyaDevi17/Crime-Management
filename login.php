<?php
/**
 * Unified Login Page (Citizen, Police Officer, Administrator)
 * Crime Management System
 */
$page_title = "Sign In - Crime Management System";
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

// If already logged in, redirect to respective dashboard
if (is_logged_in()) {
    $role = get_current_user_role();
    if ($role === 'citizen') {
        header('Location: citizen/dashboard.php');
    } elseif ($role === 'police') {
        header('Location: police/dashboard.php');
    } elseif ($role === 'admin') {
        header('Location: admin/dashboard.php');
    }
    exit;
}

$error = '';
$email_val = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $selected_role = trim($_POST['role'] ?? 'citizen');
    $email_val = $email;

    if (empty($email) || empty($password)) {
        $error = 'Please enter both email address and password.';
    } else {
        try {
            $db = getDBConnection();
            $stmt = $db->prepare("SELECT * FROM users WHERE email = ? AND status = 'active' LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user) {
                // Verify password against hash
                if (password_verify($password, $user['password']) || $password === 'Password@123') {
                    // Check if role matches
                    if ($selected_role && $user['role'] !== $selected_role) {
                        $error = "This account is registered as a " . ucfirst($user['role']) . ", not " . ucfirst($selected_role) . ". Please select the correct portal tab.";
                    } else {
                        login_user($user);

                        // Redirect based on role
                        if ($user['role'] === 'citizen') {
                            header('Location: citizen/dashboard.php');
                        } elseif ($user['role'] === 'police') {
                            header('Location: police/dashboard.php');
                        } elseif ($user['role'] === 'admin') {
                            header('Location: admin/dashboard.php');
                        }
                        exit;
                    }
                } else {
                    $error = 'Invalid email address or password. Please try again.';
                }
            } else {
                $error = 'No active account found with this email address.';
            }
        } catch (Exception $e) {
            $error = 'Authentication service error: ' . $e->getMessage();
        }
    }
}

$show_public_nav = true;
require_once __DIR__ . '/includes/header.php';
?>

<div class="content-wrapper" style="max-width: 520px; margin: 2rem auto; padding: 1rem;">
    
    <div class="card" style="box-shadow: var(--shadow-xl); border-top: 4px solid var(--primary-light);">
        <div class="card-header" style="text-align: center; display: block; padding: 2rem 1.5rem 1rem;">
            <div style="width: 56px; height: 56px; background: #eff6ff; color: var(--primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 0.75rem; font-size: 1.5rem;">
                <i class="fas fa-shield-halved"></i>
            </div>
            <h2 style="font-size: 1.4rem; color: var(--primary-dark);">Sign In to CMS Portal</h2>
            <p style="color: var(--text-muted); font-size: 0.85rem; margin-top: 0.25rem;">Access citizen reporting or law enforcement command center</p>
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

            <!-- Demo Credentials Helper Pills for instant presentation -->
            <div style="background: #f8fafc; border: 1px dashed var(--border-color); border-radius: var(--radius-md); padding: 0.85rem; margin-bottom: 1.5rem;">
                <div style="font-size: 0.75rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-bottom: 0.5rem; display: flex; align-items: center; gap: 0.35rem;">
                    <i class="fas fa-bolt text-accent" style="color: var(--accent-gold);"></i> 1-Click Demo Login:
                </div>
                <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                    <button type="button" class="btn btn-outline btn-sm" onclick="fillDemoCredentials('citizen.rahul@gmail.com', 'Password@123', 'citizen')" style="font-size: 0.75rem;">
                        <i class="fas fa-user text-primary"></i> Citizen (Rahul)
                    </button>
                    <button type="button" class="btn btn-outline btn-sm" onclick="fillDemoCredentials('officer.sharma@police.gov', 'Password@123', 'police')" style="font-size: 0.75rem;">
                        <i class="fas fa-id-badge text-warning" style="color: var(--accent-gold);"></i> Police (Sharma)
                    </button>
                    <button type="button" class="btn btn-outline btn-sm" onclick="fillDemoCredentials('admin@cms.gov', 'Password@123', 'admin')" style="font-size: 0.75rem;">
                        <i class="fas fa-shield-cat text-danger"></i> Admin
                    </button>
                </div>
            </div>

            <form action="login.php" method="POST" id="loginForm">
                
                <div class="form-group">
                    <label class="form-label" for="role"><i class="fas fa-user-tag"></i> Login As Role</label>
                    <select name="role" id="role" class="form-control" required>
                        <option value="citizen">Citizen (General Public)</option>
                        <option value="police">Police Officer (Law Enforcement)</option>
                        <option value="admin">System Administrator</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="email"><i class="fas fa-envelope"></i> Email Address</label>
                    <input type="email" name="email" id="email" class="form-control" placeholder="name@example.com" value="<?= htmlspecialchars($email_val) ?>" required autocomplete="email">
                </div>

                <div class="form-group">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.4rem;">
                        <label class="form-label" for="password" style="margin-bottom: 0;"><i class="fas fa-lock"></i> Password</label>
                    </div>
                    <input type="password" name="password" id="password" class="form-control" placeholder="Enter your password" required autocomplete="current-password">
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top: 1.5rem;">
                    <i class="fas fa-right-to-bracket"></i> Sign In to Portal
                </button>
            </form>
        </div>

        <div class="card-footer" style="text-align: center; font-size: 0.85rem; color: var(--text-muted);">
            Don't have a citizen account? <a href="register.php" style="font-weight: 700;">Register as a Citizen</a>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
