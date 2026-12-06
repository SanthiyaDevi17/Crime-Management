<?php
/**
 * Police Officer Command Dashboard
 * Crime Management System
 */
$page_title = "Police Command Dashboard";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Enforce Police or Admin Role
require_login(['police', 'admin']);

$user_id = get_current_user_id();
$user_session = get_current_user_session();
$user_record = get_current_user_record();

// Metrics counters
$total_complaints = 0;
$pending_complaints = 0;
$under_investigation = 0;
$fir_registered = 0;
$resolved_cases = 0;
$recent_complaints = [];
$active_firs = [];

// Police officers should only see complaints assigned to them by admin.
// Admins continue to see everything (system-wide oversight).
$is_admin = (get_current_user_role() === 'admin');
$officer_filter_sql = $is_admin ? "" : " AND c.assigned_officer_id = ?";
$officer_filter_params = $is_admin ? [] : [$user_id];

try {
    $db = getDBConnection();

    // 1. Total Complaints
    $stmt = $db->prepare("SELECT COUNT(*) FROM complaints c WHERE 1=1" . $officer_filter_sql);
    $stmt->execute($officer_filter_params);
    $total_complaints = (int)$stmt->fetchColumn();

    // 2. Pending Complaints
    $stmt = $db->prepare("SELECT COUNT(*) FROM complaints c WHERE c.status = 'Pending'" . $officer_filter_sql);
    $stmt->execute($officer_filter_params);
    $pending_complaints = (int)$stmt->fetchColumn();

    // 3. Cases Under Investigation
    $stmt = $db->prepare("SELECT COUNT(*) FROM complaints c WHERE c.status = 'Under Investigation'" . $officer_filter_sql);
    $stmt->execute($officer_filter_params);
    $under_investigation = (int)$stmt->fetchColumn();

    // 4. FIR Registered
    $stmt = $db->prepare("SELECT COUNT(*) FROM complaints c WHERE c.status = 'FIR Registered'" . $officer_filter_sql);
    $stmt->execute($officer_filter_params);
    $fir_registered = (int)$stmt->fetchColumn();

    // 5. Resolved Cases
    $stmt = $db->prepare("SELECT COUNT(*) FROM complaints c WHERE c.status = 'Resolved'" . $officer_filter_sql);
    $stmt->execute($officer_filter_params);
    $resolved_cases = (int)$stmt->fetchColumn();

    // Recent Unverified / Pending Complaints
    $stmt = $db->prepare("
        SELECT c.*, u.name as citizen_name, u.phone as citizen_phone
        FROM complaints c
        LEFT JOIN users u ON c.citizen_id = u.id
        WHERE 1=1" . $officer_filter_sql . "
        ORDER BY (c.status = 'Pending') DESC, c.created_at DESC
        LIMIT 6
    ");
    $stmt->execute($officer_filter_params);
    $recent_complaints = $stmt->fetchAll();

    // Recent Active FIRs
    if ($is_admin) {
        $firStmt = $db->query("
            SELECT f.*, c.complaint_number, o.name as officer_name
            FROM fir f
            JOIN complaints c ON f.complaint_id = c.id
            LEFT JOIN users o ON f.officer_id = o.id
            ORDER BY f.created_at DESC
            LIMIT 5
        ");
        $active_firs = $firStmt->fetchAll();
    } else {
        $firStmt = $db->prepare("
            SELECT f.*, c.complaint_number, o.name as officer_name
            FROM fir f
            JOIN complaints c ON f.complaint_id = c.id
            LEFT JOIN users o ON f.officer_id = o.id
            WHERE c.assigned_officer_id = ?
            ORDER BY f.created_at DESC
            LIMIT 5
        ");
        $firStmt->execute([$user_id]);
        $active_firs = $firStmt->fetchAll();
    }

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
                <h1 class="page-title">Police Command Center</h1>
            </div>
            
            <div class="topbar-right">
                <span class="time-badge">
                    <i class="fas fa-building-shield"></i> <?= htmlspecialchars($user_record['police_station'] ?: 'Central Station') ?>
                </span>
                <a href="fir-create.php" class="btn btn-accent btn-sm">
                    <i class="fas fa-file-circle-plus"></i> Register FIR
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

            <!-- Officer Greeting & Station Banner -->
            <div style="background: radial-gradient(circle at top right, #1e3a8a, #0a192f); color: white; border-radius: var(--radius-lg); padding: 1.75rem 2rem; margin-bottom: 2rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1.25rem;">
                <div>
                    <div style="display: flex; align-items: center; gap: 0.65rem; margin-bottom: 0.25rem;">
                        <span class="brand-badge" style="background: var(--accent-gold); color: #0a192f;">On Duty</span>
                        <h2 style="color: white; font-size: 1.45rem; margin: 0;">
                            <?= htmlspecialchars($user_record['name'] ?? 'Officer') ?>
                        </h2>
                    </div>
                    <p style="color: #cbd5e1; font-size: 0.88rem; margin: 0;">
                        Badge: <strong><?= htmlspecialchars($user_record['badge_number'] ?: 'POL-DESK') ?></strong> | Station: <strong><?= htmlspecialchars($user_record['police_station'] ?: 'Central Command') ?></strong>
                    </p>
                </div>

                <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                    <a href="complaints.php?status=Pending" class="btn btn-accent btn-sm">
                        <i class="fas fa-bell"></i> Pending Intake (<?= $pending_complaints ?>)
                    </a>
                    <a href="fir.php" class="btn btn-outline btn-sm" style="color: white; border-color: rgba(255,255,255,0.3);">
                        <i class="fas fa-file-contract"></i> FIR Registry
                    </a>
                    <a href="investigations.php" class="btn btn-outline btn-sm" style="color: white; border-color: rgba(255,255,255,0.3);">
                        <i class="fas fa-magnifying-glass"></i> Active Investigations
                    </a>
                </div>
            </div>

            <!-- Main KPI Statistics Grid -->
            <div class="stats-grid">
                
                <!-- Total Complaints -->
                <div class="stat-card">
                    <div class="stat-icon blue">
                        <i class="fas fa-clipboard-list"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $total_complaints ?></h3>
                        <p>Total Complaints</p>
                    </div>
                </div>

                <!-- Pending Complaints -->
                <div class="stat-card stat-pending">
                    <div class="stat-icon amber">
                        <i class="fas fa-hourglass-half"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $pending_complaints ?></h3>
                        <p>Pending Review</p>
                    </div>
                </div>

                <!-- Under Investigation -->
                <div class="stat-card stat-investigation">
                    <div class="stat-icon cyan">
                        <i class="fas fa-magnifying-glass-chart"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $under_investigation ?></h3>
                        <p>Under Investigation</p>
                    </div>
                </div>

                <!-- FIR Registered -->
                <div class="stat-card stat-fir">
                    <div class="stat-icon purple">
                        <i class="fas fa-file-shield"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $fir_registered ?></h3>
                        <p>FIRs Registered</p>
                    </div>
                </div>

                <!-- Resolved Cases -->
                <div class="stat-card stat-resolved">
                    <div class="stat-icon green">
                        <i class="fas fa-circle-check"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $resolved_cases ?></h3>
                        <p>Resolved Cases</p>
                    </div>
                </div>

            </div>

            <!-- Recent Citizen Complaints for Intake Review -->
            <div class="card" style="margin-top: 1.5rem;">
                <div class="card-header" style="flex-wrap: wrap; gap: 1rem;">
                    <div>
                        <h3 class="card-title">
                            <i class="fas fa-list-check text-primary"></i> Citizen Complaints Intake Queue
                        </h3>
                    </div>
                    <a href="complaints.php" class="btn btn-outline btn-sm">
                        View Full Database <i class="fas fa-arrow-right"></i>
                    </a>
                </div>

                <div class="card-body" style="padding: 0;">
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Complaint ID</th>
                                    <th>Complainant</th>
                                    <th>Crime Nature</th>
                                    <th>Incident Date / Station</th>
                                    <th>Status</th>
                                    <th>Submitted On</th>
                                    <th style="text-align: right;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($recent_complaints)): ?>
                                    <tr>
                                        <td colspan="7" style="text-align: center; padding: 2.5rem; color: var(--text-muted);">
                                            No complaints currently registered in database.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($recent_complaints as $c): ?>
                                        <tr style="<?= ($c['status'] === 'Pending') ? 'background: #fffbeb;' : '' ?>">
                                            <td>
                                                <span class="mono-font" style="font-weight: 700; color: var(--primary);">
                                                    <?= htmlspecialchars($c['complaint_number']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <strong><?= htmlspecialchars($c['citizen_name'] ?? 'Citizen') ?></strong>
                                                <span style="display: block; font-size: 0.75rem; color: var(--text-muted);"><i class="fas fa-phone"></i> <?= htmlspecialchars($c['citizen_phone'] ?? 'N/A') ?></span>
                                            </td>
                                            <td>
                                                <strong><?= htmlspecialchars($c['crime_type']) ?></strong>
                                                <span style="display: block; font-size: 0.75rem; color: var(--text-muted);"><i class="fas fa-location-dot"></i> <?= htmlspecialchars($c['location']) ?></span>
                                            </td>
                                            <td>
                                                <?= format_date($c['incident_date']) ?>
                                                <span style="display: block; font-size: 0.75rem; color: var(--text-muted);"><?= htmlspecialchars($c['police_station'] ?: 'Central Station') ?></span>
                                            </td>
                                            <td>
                                                <?= get_status_badge($c['status']) ?>
                                            </td>
                                            <td style="font-size: 0.8rem; color: var(--text-muted);">
                                                <?= format_datetime($c['created_at']) ?>
                                            </td>
                                            <td style="text-align: right; white-space: nowrap;">
                                                <a href="complaint-view.php?id=<?= $c['id'] ?>" class="btn btn-primary btn-sm">
                                                    <i class="fas fa-magnifying-glass"></i> Review & Act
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

            <!-- Recent Active FIR Records -->
            <div class="card" style="margin-top: 1.5rem;">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-file-contract text-purple" style="color: var(--purple);"></i> Recent First Information Reports (FIRs)
                    </h3>
                    <a href="fir.php" class="btn btn-outline btn-sm">
                        View All FIRs <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
                <div class="card-body" style="padding: 0;">
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>FIR Number</th>
                                    <th>Linked Complaint</th>
                                    <th>Crime Nature</th>
                                    <th>Applicable Acts / Sections</th>
                                    <th>FIR Date</th>
                                    <th>Filing Officer</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($active_firs)): ?>
                                    <tr>
                                        <td colspan="7" style="text-align: center; padding: 2rem; color: var(--text-muted);">
                                            No FIRs registered yet.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($active_firs as $f): ?>
                                        <tr>
                                            <td>
                                                <span class="mono-font" style="font-weight: 800; color: #6b21a8;">
                                                    <?= htmlspecialchars($f['fir_number']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="mono-font"><?= htmlspecialchars($f['complaint_number']) ?></span>
                                            </td>
                                            <td><strong><?= htmlspecialchars($f['crime_type']) ?></strong></td>
                                            <td style="font-size: 0.85rem;"><?= htmlspecialchars($f['acts_sections']) ?></td>
                                            <td><?= format_date($f['fir_date']) ?></td>
                                            <td><?= htmlspecialchars($f['officer_name'] ?? 'Duty Officer') ?></td>
                                            <td>
                                                <span class="badge badge-fir"><?= htmlspecialchars($f['status']) ?></span>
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
