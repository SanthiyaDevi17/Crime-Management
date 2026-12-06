<?php
/**
 * Police Citizen Complaints Management & Verification
 * Crime Management System
 */
$page_title = "Manage Citizen Complaints";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Enforce Police or Admin Role
require_login(['police', 'admin']);

$status_filter = trim($_GET['status'] ?? '');
$crime_filter = trim($_GET['crime_type'] ?? '');
$station_filter = trim($_GET['station'] ?? '');
$search = trim($_GET['search'] ?? '');

$complaints = [];
$crime_types = get_crime_types();
$police_stations = get_police_stations();

// Police officers should only see complaints assigned to them by admin.
// Admins continue to see the full registry (system-wide oversight).
$is_admin = (get_current_user_role() === 'admin');
$user_id = get_current_user_id();

try {
    $db = getDBConnection();
    
    $query = "
        SELECT c.*, u.name as citizen_name, u.phone as citizen_phone,
               o.name as officer_name, o.badge_number as officer_badge
        FROM complaints c
        LEFT JOIN users u ON c.citizen_id = u.id
        LEFT JOIN users o ON c.assigned_officer_id = o.id
        WHERE 1=1
    ";
    $params = [];

    if (!$is_admin) {
        $query .= " AND c.assigned_officer_id = ?";
        $params[] = $user_id;
    }

    if (!empty($status_filter)) {
        $query .= " AND c.status = ?";
        $params[] = $status_filter;
    }

    if (!empty($crime_filter)) {
        $query .= " AND c.crime_type = ?";
        $params[] = $crime_filter;
    }

    if (!empty($station_filter)) {
        $query .= " AND c.police_station = ?";
        $params[] = $station_filter;
    }

    if (!empty($search)) {
        $query .= " AND (c.complaint_number LIKE ? OR u.name LIKE ? OR c.location LIKE ? OR c.description LIKE ?)";
        $like = "%$search%";
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    $query .= " ORDER BY (c.status = 'Pending') DESC, c.created_at DESC";

    $stmt = $db->prepare($query);
    $stmt->execute($params);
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
                <h1 class="page-title">Citizen Complaints Registry</h1>
            </div>
            
            <div class="topbar-right">
                <a href="fir-create.php" class="btn btn-accent btn-sm">
                    <i class="fas fa-file-circle-plus"></i> Direct FIR Entry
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

            <!-- Filter & Search Toolbar Card -->
            <div class="card" style="margin-bottom: 1.5rem;">
                <div class="card-body" style="padding: 1.25rem;">
                    <form action="complaints.php" method="GET" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; align-items: flex-end;">
                        
                        <div>
                            <label class="form-label" style="font-size: 0.8rem;">Search Keyword</label>
                            <input type="text" name="search" class="form-control" placeholder="ID, Citizen name, location..." value="<?= htmlspecialchars($search) ?>" style="padding: 0.5rem 0.8rem; font-size: 0.85rem;">
                        </div>

                        <div>
                            <label class="form-label" style="font-size: 0.8rem;">Status Filter</label>
                            <select name="status" class="form-control" style="padding: 0.5rem 0.8rem; font-size: 0.85rem;">
                                <option value="">-- All Statuses --</option>
                                <option value="Pending" <?= ($status_filter === 'Pending') ? 'selected' : '' ?>>Pending Review</option>
                                <option value="Under Investigation" <?= ($status_filter === 'Under Investigation') ? 'selected' : '' ?>>Under Investigation</option>
                                <option value="FIR Registered" <?= ($status_filter === 'FIR Registered') ? 'selected' : '' ?>>FIR Registered</option>
                                <option value="Resolved" <?= ($status_filter === 'Resolved') ? 'selected' : '' ?>>Resolved</option>
                                <option value="Rejected" <?= ($status_filter === 'Rejected') ? 'selected' : '' ?>>Rejected</option>
                            </select>
                        </div>

                        <div>
                            <label class="form-label" style="font-size: 0.8rem;">Crime Type</label>
                            <select name="crime_type" class="form-control" style="padding: 0.5rem 0.8rem; font-size: 0.85rem;">
                                <option value="">-- All Crime Categories --</option>
                                <?php foreach ($crime_types as $ct): ?>
                                    <option value="<?= htmlspecialchars($ct) ?>" <?= ($crime_filter === $ct) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($ct) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label class="form-label" style="font-size: 0.8rem;">Station Jurisdiction</label>
                            <select name="station" class="form-control" style="padding: 0.5rem 0.8rem; font-size: 0.85rem;">
                                <option value="">-- All Police Stations --</option>
                                <?php foreach ($police_stations as $ps): ?>
                                    <option value="<?= htmlspecialchars($ps) ?>" <?= ($station_filter === $ps) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($ps) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div style="display: flex; gap: 0.5rem;">
                            <button type="submit" class="btn btn-primary btn-block" style="padding: 0.55rem;">
                                <i class="fas fa-filter"></i> Apply
                            </button>
                            <a href="complaints.php" class="btn btn-outline" style="padding: 0.55rem;" title="Reset filters">
                                <i class="fas fa-rotate-left"></i>
                            </a>
                        </div>

                    </form>
                </div>
            </div>

            <!-- Complaints Table -->
            <div class="card">
                <div class="card-header" style="flex-wrap: wrap; gap: 1rem;">
                    <h3 class="card-title">
                        <i class="fas fa-clipboard-list text-primary"></i> Complaints List (<?= count($complaints) ?> Total Found)
                    </h3>
                </div>

                <div class="card-body" style="padding: 0;">
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Complaint ID</th>
                                    <th>Complainant Details</th>
                                    <th>Crime Nature</th>
                                    <th>Incident Date / Location</th>
                                    <th>Station</th>
                                    <th>Status</th>
                                    <th>Assigned Officer</th>
                                    <th style="text-align: right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($complaints)): ?>
                                    <tr>
                                        <td colspan="8" style="text-align: center; padding: 3rem; color: var(--text-muted);">
                                            <i class="fas fa-folder-open" style="font-size: 2rem; color: #cbd5e1; margin-bottom: 0.5rem; display: block;"></i>
                                            No complaints matching the selected filter criteria.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($complaints as $c): ?>
                                        <tr style="<?= ($c['status'] === 'Pending') ? 'background: #fffbeb;' : '' ?>">
                                            <td>
                                                <span class="mono-font" style="font-weight: 700; color: var(--primary);">
                                                    <?= htmlspecialchars($c['complaint_number']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <strong><?= htmlspecialchars($c['citizen_name'] ?? 'Citizen') ?></strong>
                                                <span style="display: block; font-size: 0.75rem; color: var(--text-muted);">
                                                    <i class="fas fa-phone"></i> <?= htmlspecialchars($c['citizen_phone'] ?? 'N/A') ?>
                                                </span>
                                            </td>
                                            <td>
                                                <strong><?= htmlspecialchars($c['crime_type']) ?></strong>
                                            </td>
                                            <td>
                                                <?= format_date($c['incident_date']) ?>
                                                <span style="display: block; font-size: 0.75rem; color: var(--text-muted);"><i class="fas fa-location-dot"></i> <?= htmlspecialchars($c['location']) ?></span>
                                            </td>
                                            <td>
                                                <span style="font-size: 0.85rem;"><?= htmlspecialchars($c['police_station'] ?: 'Central Station') ?></span>
                                            </td>
                                            <td>
                                                <?= get_status_badge($c['status']) ?>
                                            </td>
                                            <td>
                                                <?php if (!empty($c['officer_name'])): ?>
                                                    <span style="font-size: 0.85rem; font-weight: 600;">
                                                        <?= htmlspecialchars($c['officer_name']) ?>
                                                    </span>
                                                    <span style="display: block; font-size: 0.75rem; color: var(--text-muted);">
                                                        Badge: <?= htmlspecialchars($c['officer_badge']) ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span style="color: var(--text-muted); font-size: 0.8rem; font-style: italic;">Unassigned</span>
                                                <?php endif; ?>
                                            </td>
                                            <td style="text-align: right; white-space: nowrap;">
                                                <a href="complaint-view.php?id=<?= $c['id'] ?>" class="btn btn-primary btn-sm">
                                                    <i class="fas fa-file-signature"></i> Review / Verify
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
