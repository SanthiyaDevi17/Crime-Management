<?php
/**
 * My Complaints List - Citizen Portal
 * Crime Management System
 */
$page_title = "My Submitted Complaints";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Enforce Citizen Role
require_login('citizen');

$user_id = get_current_user_id();
$complaints = [];
$error = '';

try {
    $db = getDBConnection();
    $stmt = $db->prepare("
        SELECT c.*, o.name as officer_name, o.badge_number as officer_badge
        FROM complaints c
        LEFT JOIN users o ON c.assigned_officer_id = o.id
        WHERE c.citizen_id = ?
        ORDER BY c.created_at DESC
    ");
    $stmt->execute([$user_id]);
    $complaints = $stmt->fetchAll();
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
                <h1 class="page-title">My Submitted Complaints</h1>
            </div>
            
            <div class="topbar-right">
                <a href="complaint.php" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus"></i> File New Complaint
                </a>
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
                        <i class="fas fa-circle-exclamation"></i>
                        <span><?= htmlspecialchars($error) ?></span>
                    </div>
                    <button class="alert-close">&times;</button>
                </div>
            <?php endif; ?>

            <!-- Table Card -->
            <div class="card">
                <div class="card-header" style="flex-wrap: wrap; gap: 1rem;">
                    <div>
                        <h3 class="card-title">
                            <i class="fas fa-folder-open text-primary"></i> Complaints History (<?= count($complaints) ?>)
                        </h3>
                    </div>

                    <!-- Search and Status Filters -->
                    <div style="display: flex; gap: 0.75rem; align-items: center; flex-wrap: wrap;">
                        <input type="text" id="tableSearch" class="form-control" placeholder="Search complaint ID or crime..." style="width: 250px; padding: 0.4rem 0.8rem; font-size: 0.85rem;">
                        
                        <select id="statusFilter" class="form-control" style="width: 180px; padding: 0.4rem 0.8rem; font-size: 0.85rem;">
                            <option value="">All Statuses</option>
                            <option value="Pending">Pending</option>
                            <option value="Under Investigation">Under Investigation</option>
                            <option value="FIR Registered">FIR Registered</option>
                            <option value="Resolved">Resolved</option>
                            <option value="Rejected">Rejected</option>
                        </select>
                    </div>
                </div>

                <div class="card-body" style="padding: 0;">
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Complaint ID</th>
                                    <th>Crime Type</th>
                                    <th>Incident Location</th>
                                    <th>Incident Date</th>
                                    <th>Current Status</th>
                                    <th>Assigned Officer</th>
                                    <th>Last Updated</th>
                                    <th style="text-align: right;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($complaints)): ?>
                                    <tr>
                                        <td colspan="8" style="text-align: center; padding: 3rem; color: var(--text-muted);">
                                            <i class="fas fa-folder-open" style="font-size: 2.5rem; color: #cbd5e1; margin-bottom: 0.75rem; display: block;"></i>
                                            You have not lodged any complaints yet.
                                            <div style="margin-top: 1rem;">
                                                <a href="complaint.php" class="btn btn-primary btn-sm">
                                                    <i class="fas fa-plus"></i> Submit Complaint Now
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($complaints as $c): ?>
                                        <tr>
                                            <td>
                                                <span class="mono-font" style="font-weight: 700; color: var(--primary);">
                                                    <?= htmlspecialchars($c['complaint_number']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <strong><?= htmlspecialchars($c['crime_type']) ?></strong>
                                            </td>
                                            <td>
                                                <i class="fas fa-location-dot text-muted" style="font-size: 0.8rem;"></i> <?= htmlspecialchars($c['location']) ?>
                                            </td>
                                            <td>
                                                <?= format_date($c['incident_date']) ?>
                                            </td>
                                            <td>
                                                <?= get_status_badge($c['status']) ?>
                                            </td>
                                            <td>
                                                <?php if (!empty($c['officer_name'])): ?>
                                                    <span style="font-weight: 600; color: var(--primary-dark);">
                                                        <i class="fas fa-user-shield text-primary" style="font-size: 0.85rem;"></i> <?= htmlspecialchars($c['officer_name']) ?>
                                                    </span>
                                                    <span style="display: block; font-size: 0.75rem; color: var(--text-muted);">
                                                        Badge: <?= htmlspecialchars($c['officer_badge']) ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span style="color: var(--text-muted); font-style: italic; font-size: 0.85rem;">
                                                        Pending Desk Assignment
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td style="font-size: 0.8rem; color: var(--text-muted);">
                                                <?= format_datetime($c['updated_at']) ?>
                                            </td>
                                            <td style="text-align: right; white-space: nowrap;">
                                                <a href="complaint-details.php?id=<?= $c['id'] ?>" class="btn btn-primary btn-sm" title="View Full Details">
                                                    <i class="fas fa-eye"></i> View
                                                </a>
                                                <a href="../track.php?id=<?= urlencode($c['complaint_number']) ?>" class="btn btn-outline btn-sm" title="Live Timeline">
                                                    <i class="fas fa-location-crosshairs"></i> Track
                                                </a>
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

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
