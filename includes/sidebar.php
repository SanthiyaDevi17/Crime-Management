<?php
/**
 * Dashboard Navigation Sidebar Template
 * Crime Management System
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$current_page = basename($_SERVER['PHP_SELF']);
$role = get_current_user_role();
$user = get_current_user_session();
$base_url = (basename(dirname($_SERVER['PHP_SELF'])) === 'crime mini project' || basename(dirname($_SERVER['PHP_SELF'])) === 'crime-management-system') ? '.' : '..';
?>

<aside class="sidebar">
    <div class="sidebar-header">
        <a href="<?= $base_url ?>/index.php" class="navbar-brand">
            <i class="fas fa-shield-halved" style="color: var(--accent-gold); font-size: 1.4rem;"></i>
            <span>POLICE<span style="color: var(--primary-light)">CMS</span></span>
        </a>
    </div>

    <div class="sidebar-user">
        <div class="sidebar-user-avatar">
            <?= strtoupper(substr($user['name'] ?? 'U', 0, 1)) ?>
        </div>
        <div class="sidebar-user-info">
            <h4><?= htmlspecialchars($user['name'] ?? 'User') ?></h4>
            <span>
                <?php if ($role === 'police'): ?>
                    <i class="fas fa-id-badge"></i> <?= htmlspecialchars($user['badge'] ?: 'Officer') ?>
                <?php elseif ($role === 'admin'): ?>
                    <i class="fas fa-shield-cat"></i> System Admin
                <?php else: ?>
                    <i class="fas fa-user-check"></i> Citizen
                <?php endif; ?>
            </span>
        </div>
    </div>

    <ul class="sidebar-menu">
        <?php if ($role === 'citizen'): ?>
            <!-- Citizen Menu Items -->
            <li class="menu-category">Citizen Portal</li>
            <li class="menu-item <?= ($current_page == 'dashboard.php') ? 'active' : '' ?>">
                <a href="<?= $base_url ?>/citizen/dashboard.php">
                    <i class="fas fa-gauge"></i> <span>Dashboard</span>
                </a>
            </li>
            <li class="menu-item <?= ($current_page == 'complaint.php') ? 'active' : '' ?>">
                <a href="<?= $base_url ?>/citizen/complaint.php">
                    <i class="fas fa-plus-circle"></i> <span>File Complaint</span>
                </a>
            </li>
            <li class="menu-item <?= ($current_page == 'my-complaints.php' || $current_page == 'complaint-details.php') ? 'active' : '' ?>">
                <a href="<?= $base_url ?>/citizen/my-complaints.php">
                    <i class="fas fa-folder-open"></i> <span>My Complaints</span>
                </a>
            </li>
            <li class="menu-item <?= ($current_page == 'track.php') ? 'active' : '' ?>">
                <a href="<?= $base_url ?>/track.php">
                    <i class="fas fa-location-crosshairs"></i> <span>Track Status</span>
                </a>
            </li>
            <li class="menu-item <?= ($current_page == 'safety-info.php') ? 'active' : '' ?>">
                <a href="<?= $base_url ?>/safety-info.php">
                    <i class="fas fa-chart-pie"></i> <span>Crime & Safety Info</span>
                </a>
            </li>
            <li class="menu-item <?= ($current_page == 'profile.php') ? 'active' : '' ?>">
                <a href="<?= $base_url ?>/citizen/profile.php">
                    <i class="fas fa-user-gear"></i> <span>My Profile</span>
                </a>
            </li>

        <?php elseif ($role === 'police'): ?>
            <!-- Police Officer Menu Items -->
            <li class="menu-category">Police Command</li>
            <li class="menu-item <?= ($current_page == 'dashboard.php') ? 'active' : '' ?>">
                <a href="<?= $base_url ?>/police/dashboard.php">
                    <i class="fas fa-gauge-high"></i> <span>Station Dashboard</span>
                </a>
            </li>
            <li class="menu-item <?= ($current_page == 'complaints.php' || $current_page == 'complaint-view.php') ? 'active' : '' ?>">
                <a href="<?= $base_url ?>/police/complaints.php">
                    <i class="fas fa-clipboard-list"></i> <span>Citizen Complaints</span>
                </a>
            </li>
            <li class="menu-item <?= ($current_page == 'fir.php' || $current_page == 'fir-create.php') ? 'active' : '' ?>">
                <a href="<?= $base_url ?>/police/fir.php">
                    <i class="fas fa-file-shield"></i> <span>FIR Records</span>
                </a>
            </li>
            <li class="menu-item <?= ($current_page == 'investigations.php') ? 'active' : '' ?>">
                <a href="<?= $base_url ?>/police/investigations.php">
                    <i class="fas fa-magnifying-glass-chart"></i> <span>Investigations</span>
                </a>
            </li>
            <li class="menu-item <?= ($current_page == 'cases.php') ? 'active' : '' ?>">
                <a href="<?= $base_url ?>/police/cases.php">
                    <i class="fas fa-box-archive"></i> <span>All Case Records</span>
                </a>
            </li>
            <li class="menu-item <?= ($current_page == 'statistics.php') ? 'active' : '' ?>">
                <a href="<?= $base_url ?>/police/statistics.php">
                    <i class="fas fa-map-location-dot"></i> <span>Area Crime Stats</span>
                </a>
            </li>

        <?php elseif ($role === 'admin'): ?>
            <!-- Admin Menu Items -->
            <li class="menu-category">Administration</li>
            <li class="menu-item <?= ($current_page == 'dashboard.php') ? 'active' : '' ?>">
                <a href="<?= $base_url ?>/admin/dashboard.php">
                    <i class="fas fa-gauge-high"></i> <span>Admin Overview</span>
                </a>
            </li>
            <li class="menu-item <?= ($current_page == 'officers.php') ? 'active' : '' ?>">
                <a href="<?= $base_url ?>/admin/officers.php">
                    <i class="fas fa-user-shield"></i> <span>Manage Officers</span>
                </a>
            </li>
            <li class="menu-item">
                <a href="<?= $base_url ?>/police/complaints.php">
                    <i class="fas fa-list-check"></i> <span>All Complaints</span>
                </a>
            </li>
            <li class="menu-item">
                <a href="<?= $base_url ?>/police/fir.php">
                    <i class="fas fa-file-contract"></i> <span>All FIRs</span>
                </a>
            </li>
            <li class="menu-item <?= ($current_page == 'safety-info.php') ? 'active' : '' ?>">
                <a href="<?= $base_url ?>/safety-info.php">
                    <i class="fas fa-chart-line"></i> <span>Public Crime View</span>
                </a>
            </li>
        <?php endif; ?>
    </ul>

    <div class="sidebar-footer">
        <a href="<?= $base_url ?>/logout.php" class="btn btn-outline btn-block btn-sm" style="color: #cbd5e1; border-color: rgba(255,255,255,0.15);">
            <i class="fas fa-right-from-bracket"></i> Sign Out
        </a>
    </div>
</aside>

