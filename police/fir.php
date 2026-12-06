<?php
/**
 * Police FIR Registry & Records Management
 * Crime Management System
 */
$page_title = "First Information Reports (FIR)";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Enforce Police or Admin Role
require_login(['police', 'admin']);

$search = trim($_GET['search'] ?? '');
$crime_filter = trim($_GET['crime_type'] ?? '');
$station_filter = trim($_GET['station'] ?? '');

$firs = [];
$crime_types = get_crime_types();
$police_stations = get_police_stations();

try {
    $db = getDBConnection();

    $query = "
        SELECT f.*, c.complaint_number, c.location, c.incident_date, 
               u.name as complainant_name, u.phone as complainant_phone,
               o.name as officer_name, o.badge_number as officer_badge
        FROM fir f
        JOIN complaints c ON f.complaint_id = c.id
        LEFT JOIN users u ON c.citizen_id = u.id
        LEFT JOIN users o ON f.officer_id = o.id
        WHERE 1=1
    ";
    $params = [];

    if (!empty($search)) {
        $query .= " AND (f.fir_number LIKE ? OR c.complaint_number LIKE ? OR u.name LIKE ? OR f.acts_sections LIKE ?)";
        $like = "%$search%";
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    if (!empty($crime_filter)) {
        $query .= " AND f.crime_type = ?";
        $params[] = $crime_filter;
    }

    if (!empty($station_filter)) {
        $query .= " AND f.police_station = ?";
        $params[] = $station_filter;
    }

    $query .= " ORDER BY f.fir_date DESC, f.created_at DESC";

    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $firs = $stmt->fetchAll();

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
                <h1 class="page-title">FIR (First Information Report) Registry</h1>
            </div>
            
            <div class="topbar-right">
                <a href="fir-create.php" class="btn btn-accent btn-sm">
                    <i class="fas fa-file-circle-plus"></i> Register New FIR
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

            <!-- Filter Card -->
            <div class="card" style="margin-bottom: 1.5rem;">
                <div class="card-body" style="padding: 1.25rem;">
                    <form action="fir.php" method="GET" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; align-items: flex-end;">
                        
                        <div>
                            <label class="form-label" style="font-size: 0.8rem;">Search FIR Number / Complainant</label>
                            <input type="text" name="search" class="form-control" placeholder="FIR No (e.g. FIR-2026-8801)..." value="<?= htmlspecialchars($search) ?>" style="padding: 0.5rem 0.8rem; font-size: 0.85rem;">
                        </div>

                        <div>
                            <label class="form-label" style="font-size: 0.8rem;">Crime Nature</label>
                            <select name="crime_type" class="form-control" style="padding: 0.5rem 0.8rem; font-size: 0.85rem;">
                                <option value="">-- All Crime Types --</option>
                                <?php foreach ($crime_types as $ct): ?>
                                    <option value="<?= htmlspecialchars($ct) ?>" <?= ($crime_filter === $ct) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($ct) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label class="form-label" style="font-size: 0.8rem;">Police Station</label>
                            <select name="station" class="form-control" style="padding: 0.5rem 0.8rem; font-size: 0.85rem;">
                                <option value="">-- All Stations --</option>
                                <?php foreach ($police_stations as $ps): ?>
                                    <option value="<?= htmlspecialchars($ps) ?>" <?= ($station_filter === $ps) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($ps) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div style="display: flex; gap: 0.5rem;">
                            <button type="submit" class="btn btn-primary btn-block" style="padding: 0.55rem;">
                                <i class="fas fa-filter"></i> Filter
                            </button>
                            <a href="fir.php" class="btn btn-outline" style="padding: 0.55rem;" title="Reset">
                                <i class="fas fa-rotate-left"></i>
                            </a>
                        </div>

                    </form>
                </div>
            </div>

            <!-- FIR Table -->
            <div class="card">
                <div class="card-header" style="flex-wrap: wrap; gap: 1rem;">
                    <h3 class="card-title">
                        <i class="fas fa-file-shield text-purple" style="color: var(--purple);"></i> Registered FIR Records (<?= count($firs) ?>)
                    </h3>
                </div>

                <div class="card-body" style="padding: 0;">
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>FIR Number</th>
                                    <th>Linked Complaint</th>
                                    <th>Police Station</th>
                                    <th>Crime Nature & Sections</th>
                                    <th>Registration Date</th>
                                    <th>Filing Officer</th>
                                    <th>Status</th>
                                    <th style="text-align: right;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($firs)): ?>
                                    <tr>
                                        <td colspan="8" style="text-align: center; padding: 3rem; color: var(--text-muted);">
                                            <i class="fas fa-file-circle-exclamation" style="font-size: 2rem; color: #cbd5e1; margin-bottom: 0.5rem; display: block;"></i>
                                            No FIR records found.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($firs as $f): ?>
                                        <tr>
                                            <td>
                                                <span class="mono-font" style="font-weight: 800; color: #6b21a8; font-size: 0.95rem;">
                                                    <?= htmlspecialchars($f['fir_number']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <a href="complaint-view.php?id=<?= $f['complaint_id'] ?>" class="mono-font" style="font-weight: 600;">
                                                    <?= htmlspecialchars($f['complaint_number']) ?>
                                                </a>
                                                <span style="display: block; font-size: 0.75rem; color: var(--text-muted);">
                                                    <?= htmlspecialchars($f['complainant_name'] ?? 'Citizen') ?>
                                                </span>
                                            </td>
                                            <td>
                                                <strong><?= htmlspecialchars($f['police_station']) ?></strong>
                                            </td>
                                            <td>
                                                <strong><?= htmlspecialchars($f['crime_type']) ?></strong>
                                                <span style="display: block; font-size: 0.75rem; color: var(--text-muted); font-weight: 500;">
                                                    <?= htmlspecialchars($f['acts_sections']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?= format_date($f['fir_date']) ?>
                                            </td>
                                            <td>
                                                <span style="font-weight: 600; font-size: 0.85rem;">
                                                    <?= htmlspecialchars($f['officer_name'] ?? 'Duty Officer') ?>
                                                </span>
                                                <span style="display: block; font-size: 0.75rem; color: var(--text-muted);">
                                                    Badge: <?= htmlspecialchars($f['officer_badge'] ?? 'POL') ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge badge-fir">
                                                    <?= htmlspecialchars($f['status']) ?>
                                                </span>
                                            </td>
                                            <td style="text-align: right; white-space: nowrap;">
                                                <a href="investigations.php?fir_id=<?= $f['id'] ?>" class="btn btn-outline btn-sm" title="Manage Investigation">
                                                    <i class="fas fa-magnifying-glass"></i> Investigate
                                                </a>
                                                <a href="../track.php?id=<?= urlencode($f['fir_number']) ?>" class="btn btn-primary btn-sm" title="View Full Sheet">
                                                    <i class="fas fa-eye"></i> View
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
