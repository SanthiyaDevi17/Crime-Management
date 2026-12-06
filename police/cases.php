<?php
/**
 * Master Case Records & Archive Management
 * Crime Management System
 */
$page_title = "Master Case Records Archive";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Enforce Police or Admin Role
require_login(['police', 'admin']);

$db = getDBConnection();
$status_filter = trim($_GET['status'] ?? '');
$search = trim($_GET['search'] ?? '');

$cases = [];
try {
    $query = "
        SELECT c.*, f.fir_number, f.acts_sections, f.fir_date,
               i.suspect_name, i.investigation_status, i.final_remarks,
               u.name as complainant_name, u.phone as complainant_phone,
               o.name as officer_name, o.badge_number as officer_badge
        FROM complaints c
        LEFT JOIN fir f ON c.id = f.complaint_id
        LEFT JOIN investigations i ON c.id = i.complaint_id
        LEFT JOIN users u ON c.citizen_id = u.id
        LEFT JOIN users o ON c.assigned_officer_id = o.id
        WHERE 1=1
    ";
    $params = [];

    if (!empty($status_filter)) {
        $query .= " AND c.status = ?";
        $params[] = $status_filter;
    }

    if (!empty($search)) {
        $query .= " AND (c.complaint_number LIKE ? OR f.fir_number LIKE ? OR u.name LIKE ? OR i.suspect_name LIKE ?)";
        $like = "%$search%";
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    $query .= " ORDER BY c.created_at DESC";
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $cases = $stmt->fetchAll();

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
                <h1 class="page-title">Master Crime Case Archive</h1>
            </div>
            
            <div class="topbar-right">
                <button id="printReportBtn" class="btn btn-outline btn-sm">
                    <i class="fas fa-print"></i> Print Records Archive
                </button>
            </div>
        </header>

        <div class="content-wrapper">

            <!-- Filter Toolbar -->
            <div class="card no-print" style="margin-bottom: 1.5rem;">
                <div class="card-body" style="padding: 1.25rem;">
                    <form action="cases.php" method="GET" style="display: flex; gap: 1rem; flex-wrap: wrap;">
                        <input type="text" name="search" class="form-control" placeholder="Search by Complaint ID, FIR No, Complainant, Suspect..." value="<?= htmlspecialchars($search) ?>" style="flex: 1; min-width: 260px;">
                        
                        <select name="status" class="form-control" style="width: 220px;">
                            <option value="">-- All Case Statuses --</option>
                            <option value="Pending" <?= ($status_filter === 'Pending') ? 'selected' : '' ?>>Pending</option>
                            <option value="Under Investigation" <?= ($status_filter === 'Under Investigation') ? 'selected' : '' ?>>Under Investigation</option>
                            <option value="FIR Registered" <?= ($status_filter === 'FIR Registered') ? 'selected' : '' ?>>FIR Registered</option>
                            <option value="Resolved" <?= ($status_filter === 'Resolved') ? 'selected' : '' ?>>Resolved / Closed</option>
                            <option value="Rejected" <?= ($status_filter === 'Rejected') ? 'selected' : '' ?>>Rejected</option>
                        </select>

                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Filter Records
                        </button>
                        <a href="cases.php" class="btn btn-outline">Reset</a>
                    </form>
                </div>
            </div>

            <!-- Master Cases Table -->
            <div class="card">
                <div class="card-header" style="flex-wrap: wrap; gap: 1rem;">
                    <h3 class="card-title">
                        <i class="fas fa-box-archive text-primary"></i> Consolidated Case Files (<?= count($cases) ?> Total)
                    </h3>
                </div>

                <div class="card-body" style="padding: 0;">
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Case / FIR ID</th>
                                    <th>Complainant</th>
                                    <th>Crime Nature</th>
                                    <th>Station & Location</th>
                                    <th>Assigned IO</th>
                                    <th>Suspect Identified</th>
                                    <th>Status</th>
                                    <th style="text-align: right;" class="no-print">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($cases)): ?>
                                    <tr>
                                        <td colspan="8" style="text-align: center; padding: 3rem; color: var(--text-muted);">
                                            No case records found.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($cases as $case): ?>
                                        <tr>
                                            <td>
                                                <span class="mono-font" style="font-weight: 700; color: var(--primary);">
                                                    <?= htmlspecialchars($case['complaint_number']) ?>
                                                </span>
                                                <?php if (!empty($case['fir_number'])): ?>
                                                    <span class="mono-font" style="display: block; font-size: 0.75rem; color: #6b21a8; font-weight: 700;">
                                                        <?= htmlspecialchars($case['fir_number']) ?>
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <strong><?= htmlspecialchars($case['complainant_name'] ?? 'Citizen') ?></strong>
                                                <span style="display: block; font-size: 0.75rem; color: var(--text-muted);"><i class="fas fa-phone"></i> <?= htmlspecialchars($case['complainant_phone'] ?? 'N/A') ?></span>
                                            </td>
                                            <td>
                                                <strong><?= htmlspecialchars($case['crime_type']) ?></strong>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($case['police_station'] ?: 'Central Station') ?>
                                                <span style="display: block; font-size: 0.75rem; color: var(--text-muted);"><?= htmlspecialchars($case['location']) ?></span>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($case['officer_name'] ?: 'Unassigned') ?>
                                            </td>
                                            <td>
                                                <?php if (!empty($case['suspect_name'])): ?>
                                                    <span style="color: var(--danger); font-weight: 600; font-size: 0.85rem;">
                                                        <i class="fas fa-user-secret"></i> <?= htmlspecialchars($case['suspect_name']) ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span style="color: var(--text-muted); font-size: 0.8rem; font-style: italic;">None logged</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?= get_status_badge($case['status']) ?>
                                            </td>
                                            <td style="text-align: right; white-space: nowrap;" class="no-print">
                                                <a href="complaint-view.php?id=<?= $case['id'] ?>" class="btn btn-primary btn-sm">
                                                    <i class="fas fa-eye"></i> View File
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
