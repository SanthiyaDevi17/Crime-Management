<?php
/**
 * System Administration Dashboard
 * Crime Management System
 */
$page_title = "System Admin Dashboard";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Enforce Admin Role
require_login('admin');

$db = getDBConnection();
$total_officers = 0;
$total_citizens = 0;
$total_complaints = 0;
$total_firs = 0;
$total_resolved = 0;
$recent_officers = [];
$recent_complaints = [];

try {
    $total_officers = (int)$db->query("SELECT COUNT(*) FROM users WHERE role = 'police'")->fetchColumn();
    $total_citizens = (int)$db->query("SELECT COUNT(*) FROM users WHERE role = 'citizen'")->fetchColumn();
    $total_complaints = (int)$db->query("SELECT COUNT(*) FROM complaints")->fetchColumn();
    $total_firs = (int)$db->query("SELECT COUNT(*) FROM fir")->fetchColumn();
    $total_resolved = (int)$db->query("SELECT COUNT(*) FROM complaints WHERE status = 'Resolved'")->fetchColumn();

    $recent_officers = $db->query("SELECT * FROM users WHERE role = 'police' ORDER BY created_at DESC LIMIT 5")->fetchAll();
    $recent_complaints = $db->query("SELECT c.*, u.name as citizen_name FROM complaints c LEFT JOIN users u ON c.citizen_id = u.id ORDER BY c.created_at DESC LIMIT 5")->fetchAll();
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
                <h1 class="page-title">System Administration & Control Center</h1>
            </div>
            
            <div class="topbar-right">
                <a href="officers.php" class="btn btn-primary btn-sm">
                    <i class="fas fa-user-plus"></i> Add Police Officer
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

            <!-- Admin Overview Banner -->
            <div style="background: linear-gradient(135deg, #0f172a, #1e3a8a); color: white; border-radius: var(--radius-lg); padding: 1.75rem 2rem; margin-bottom: 2rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
                <div>
                    <h2 style="color: white; font-size: 1.5rem; margin-bottom: 0.25rem;">
                        <i class="fas fa-shield-cat text-warning" style="color: var(--accent-gold);"></i> System HQ Overview
                    </h2>
                    <p style="color: #cbd5e1; font-size: 0.9rem; margin: 0;">
                        Master command console for user management, officer badge allocations, and institutional oversight.
                    </p>
                </div>
                <div style="display: flex; gap: 0.75rem;">
                    <a href="officers.php" class="btn btn-accent">
                        <i class="fas fa-user-shield"></i> Manage Officers
                    </a>
                    <a href="../police/complaints.php" class="btn btn-outline" style="color: white; border-color: rgba(255,255,255,0.3);">
                        <i class="fas fa-list-check"></i> All Complaints
                    </a>
                </div>
            </div>

            <!-- Metrics Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon blue">
                        <i class="fas fa-user-shield"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $total_officers ?></h3>
                        <p>Active Police Officers</p>
                    </div>
                </div>

                <div class="stat-card stat-pending">
                    <div class="stat-icon amber">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $total_citizens ?></h3>
                        <p>Registered Citizens</p>
                    </div>
                </div>

                <div class="stat-card stat-investigation">
                    <div class="stat-icon cyan">
                        <i class="fas fa-clipboard-list"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $total_complaints ?></h3>
                        <p>Total Complaints Logged</p>
                    </div>
                </div>

                <div class="stat-card stat-fir">
                    <div class="stat-icon purple">
                        <i class="fas fa-file-shield"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $total_firs ?></h3>
                        <p>Registered FIRs</p>
                    </div>
                </div>

                <div class="stat-card stat-resolved">
                    <div class="stat-icon green">
                        <i class="fas fa-circle-check"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $total_resolved ?></h3>
                        <p>Resolved Cases</p>
                    </div>
                </div>
            </div>

            <!-- Two Column Section -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 1.5rem; margin-top: 1.5rem;">
                
                <!-- Police Officers Roster -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-user-shield text-primary"></i> Station Officers Roster</h3>
                        <a href="officers.php" class="btn btn-outline btn-sm">Manage All</a>
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Officer Name</th>
                                        <th>Badge Number</th>
                                        <th>Station</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_officers as $off): ?>
                                        <tr>
                                            <td><strong><?= htmlspecialchars($off['name']) ?></strong></td>
                                            <td><span class="mono-font" style="font-weight: 700; color: var(--primary);"><?= htmlspecialchars($off['badge_number']) ?></span></td>
                                            <td><?= htmlspecialchars($off['police_station']) ?></td>
                                            <td><span class="badge badge-resolved"><?= htmlspecialchars($off['status']) ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Recent Complaints Intake -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-clipboard-check text-primary"></i> Recent System Complaints</h3>
                        <a href="../police/complaints.php" class="btn btn-outline btn-sm">View All</a>
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Complaint ID</th>
                                        <th>Citizen</th>
                                        <th>Crime Nature</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_complaints as $c): ?>
                                        <tr>
                                            <td><span class="mono-font" style="font-weight: 700; color: var(--primary);"><?= htmlspecialchars($c['complaint_number']) ?></span></td>
                                            <td><?= htmlspecialchars($c['citizen_name'] ?? 'Citizen') ?></td>
                                            <td><?= htmlspecialchars($c['crime_type']) ?></td>
                                            <td><?= get_status_badge($c['status']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            </div>

        </div>

    </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
