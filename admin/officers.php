<?php
/**
 * Police Officers Management - Admin Console
 * Crime Management System
 */
$page_title = "Manage Police Officers";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Enforce Admin Role
require_login('admin');

$db = getDBConnection();
$error = '';
$success = '';
$police_stations = get_police_stations();

// Handle Create / Update / Status Toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $badge_number = trim($_POST['badge_number'] ?? '');
        $police_station = trim($_POST['police_station'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');

        if (empty($name) || empty($email) || empty($badge_number) || empty($police_station)) {
            $error = 'Please fill in all mandatory fields (Name, Email, Badge Number, and Police Station).';
        } else {
            try {
                // Check if email already exists
                $chk = $db->prepare("SELECT id FROM users WHERE email = ?");
                $chk->execute([$email]);
                if ($chk->fetch()) {
                    $error = 'An account with this email address already exists.';
                } else {
                    $hashed = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $db->prepare("
                        INSERT INTO users (name, email, password, phone, address, role, badge_number, police_station, status)
                        VALUES (?, ?, ?, ?, ?, 'police', ?, ?, 'active')
                    ");
                    $stmt->execute([$name, $email, $hashed, $phone, $address, $badge_number, $police_station]);
                    set_flash('success', "Police Officer record created successfully for: " . $name . " (Badge: " . $badge_number . ")");
                    header('Location: officers.php');
                    exit;
                }
            } catch (Exception $e) {
                $error = 'Officer creation failed: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'toggle_status') {
        $user_id = (int)($_POST['user_id'] ?? 0);
        $new_status = ($_POST['current_status'] === 'active') ? 'inactive' : 'active';
        if ($user_id > 0) {
            try {
                $stmt = $db->prepare("UPDATE users SET status = ? WHERE id = ? AND role = 'police'");
                $stmt->execute([$new_status, $user_id]);
                set_flash('success', "Officer status updated to " . $new_status);
                header('Location: officers.php');
                exit;
            } catch (Exception $e) {
                $error = 'Failed to update status: ' . $e->getMessage();
            }
        }
    }
}

// Fetch all police officers
$officers = [];
try {
    $officers = $db->query("SELECT * FROM users WHERE role = 'police' ORDER BY created_at DESC")->fetchAll();
} catch (Exception $e) {
    $error = $e->getMessage();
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
                <h1 class="page-title">Police Officers Management</h1>
            </div>
            
            <div class="topbar-right">
                <button type="button" class="btn btn-primary btn-sm" onclick="openModal('addOfficerModal')">
                    <i class="fas fa-user-plus"></i> Add New Officer
                </button>
            </div>
        </header>

        <div class="content-wrapper">

            <?php if ($flash = get_flash()): ?>
                <div class="alert alert-<?= $flash['type'] ?>">
                    <div class="alert-content">
                        <i class="fas fa-circle-check"></i>
                        <span><?= htmlspecialchars($flash['message']) ?></span>
                    </div>
                    <button class="alert-close">&times;</button>
                </div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">
                    <div class="alert-content">
                        <i class="fas fa-triangle-exclamation"></i>
                        <span><?= htmlspecialchars($error) ?></span>
                    </div>
                    <button class="alert-close">&times;</button>
                </div>
            <?php endif; ?>

            <!-- Officers Table Card -->
            <div class="card">
                <div class="card-header" style="flex-wrap: wrap; gap: 1rem;">
                    <div>
                        <h3 class="card-title">
                            <i class="fas fa-user-shield text-primary"></i> Registered Police Officers Roster (<?= count($officers) ?>)
                        </h3>
                    </div>
                    
                    <input type="text" id="tableSearch" class="form-control" placeholder="Search officer name, badge, station..." style="width: 280px; padding: 0.4rem 0.8rem; font-size: 0.85rem;">
                </div>

                <div class="card-body" style="padding: 0;">
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Badge Number</th>
                                    <th>Officer Name</th>
                                    <th>Station Jurisdiction</th>
                                    <th>Email / Login</th>
                                    <th>Contact Phone</th>
                                    <th>Status</th>
                                    <th>Added On</th>
                                    <th style="text-align: right;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($officers)): ?>
                                    <tr>
                                        <td colspan="8" style="text-align: center; padding: 3rem; color: var(--text-muted);">
                                            No police officer accounts found.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($officers as $off): ?>
                                        <tr>
                                            <td>
                                                <span class="mono-font" style="font-weight: 800; color: var(--primary);">
                                                    <?= htmlspecialchars($off['badge_number'] ?: 'POL-PENDING') ?>
                                                </span>
                                            </td>
                                            <td>
                                                <strong><?= htmlspecialchars($off['name']) ?></strong>
                                            </td>
                                            <td>
                                                <i class="fas fa-building-shield text-muted" style="font-size: 0.85rem;"></i> <?= htmlspecialchars($off['police_station']) ?>
                                            </td>
                                            <td>
                                                <span class="mono-font" style="font-size: 0.85rem;"><?= htmlspecialchars($off['email']) ?></span>
                                            </td>
                                            <td><?= htmlspecialchars($off['phone'] ?: 'N/A') ?></td>
                                            <td>
                                                <?php if ($off['status'] === 'active'): ?>
                                                    <span class="badge badge-resolved"><i class="fas fa-circle-check"></i> Active</span>
                                                <?php else: ?>
                                                    <span class="badge badge-rejected"><i class="fas fa-ban"></i> Inactive</span>
                                                <?php endif; ?>
                                            </td>
                                            <td style="font-size: 0.8rem; color: var(--text-muted);"><?= format_date($off['created_at']) ?></td>
                                            <td style="text-align: right; white-space: nowrap;">
                                                <form action="officers.php" method="POST" style="display: inline-block;">
                                                    <input type="hidden" name="action" value="toggle_status">
                                                    <input type="hidden" name="user_id" value="<?= $off['id'] ?>">
                                                    <input type="hidden" name="current_status" value="<?= $off['status'] ?>">
                                                    <button type="submit" class="btn btn-outline btn-sm" title="Toggle Active/Inactive">
                                                        <?= ($off['status'] === 'active') ? '<i class="fas fa-user-xmark text-danger"></i> Deactivate' : '<i class="fas fa-user-check text-success"></i> Activate' ?>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>

    </div>

</div>

<!-- Modal: Add New Police Officer -->
<div id="addOfficerModal" class="modal-overlay">
    <div class="modal-card">
        <div class="modal-header">
            <h3 class="card-title"><i class="fas fa-user-plus text-primary"></i> Create Police Officer Profile</h3>
            <button type="button" class="alert-close" onclick="closeModal('addOfficerModal')">&times;</button>
        </div>
        <form action="officers.php" method="POST">
            <input type="hidden" name="action" value="create">
            <div class="modal-body">
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="offName">Officer Full Name <span class="required">*</span></label>
                        <input type="text" name="name" id="offName" class="form-control" placeholder="e.g. Inspector Rajesh Sharma" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="offBadge">Badge / Service Number <span class="required">*</span></label>
                        <input type="text" name="badge_number" id="offBadge" class="form-control mono-font" placeholder="e.g. POL-8821" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="offEmail">Official Email Address <span class="required">*</span></label>
                        <input type="email" name="email" id="offEmail" class="form-control" placeholder="officer@police.gov" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="offPhone">Mobile Contact Number</label>
                        <input type="tel" name="phone" id="offPhone" class="form-control" placeholder="e.g. 9876543220">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="offStation">Assigned Police Station <span class="required">*</span></label>
                    <select name="police_station" id="offStation" class="form-control" required>
                        <?php foreach ($police_stations as $ps): ?>
                            <option value="<?= htmlspecialchars($ps) ?>"><?= htmlspecialchars($ps) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="offPass">Default Login Password</label>
                    <input type="text" name="password" id="offPass" class="form-control mono-font" value="Password@123" required>
                    <span class="form-hint">Default password for initial login is <code>Password@123</code>. The officer can change it later.</span>
                </div>

                <div class="form-group">
                    <label class="form-label" for="offAddress">Station / Office Address</label>
                    <textarea name="address" id="offAddress" class="form-control" rows="2" placeholder="Station quarters / desk details..."></textarea>
                </div>

            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('addOfficerModal')">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Create Officer Account</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
