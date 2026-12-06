<?php
/**
 * Common Header Template
 * Crime Management System
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$page_title = isset($page_title) ? $page_title . ' - Crime Management Portal' : 'Crime Management Portal';
$is_logged_in = is_logged_in();
$user_role = get_current_user_role();
$user_session = get_current_user_session();
$flash = get_flash();

// Determine asset path depth
$base_url = (basename(dirname($_SERVER['PHP_SELF'])) === 'crime mini project' || basename(dirname($_SERVER['PHP_SELF'])) === 'crime-management-system') ? '.' : '..';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?></title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <!-- Custom Stylesheet -->
    <link rel="stylesheet" href="<?= $base_url ?>/assets/css/style.css">
</head>
<body>
<?php if (!isset($hide_nav) || !$hide_nav): ?>
    <?php if (!$is_logged_in || isset($show_public_nav)): ?>
        <!-- Public Navbar -->
        <nav class="public-navbar">
            <a href="<?= $base_url ?>/index.php" class="navbar-brand">
                <i class="fas fa-shield-halved text-accent" style="color: var(--accent-gold); font-size: 1.4rem;"></i>
                <span>POLICE<span style="color: var(--primary-light)">CMS</span></span>
                <span class="brand-badge">Official Portal</span>
            </a>
            
            <ul class="nav-links">
                <li><a href="<?= $base_url ?>/index.php" class="nav-link <?= (basename($_SERVER['PHP_SELF']) == 'index.php') ? 'active' : '' ?>"><i class="fas fa-home"></i> Home</a></li>
                <li><a href="<?= $base_url ?>/safety-info.php" class="nav-link <?= (basename($_SERVER['PHP_SELF']) == 'safety-info.php') ? 'active' : '' ?>"><i class="fas fa-chart-pie"></i> Crime & Safety Stats</a></li>
                <li><a href="<?= $base_url ?>/track.php" class="nav-link <?= (basename($_SERVER['PHP_SELF']) == 'track.php') ? 'active' : '' ?>"><i class="fas fa-location-crosshairs"></i> Track Complaint</a></li>
            </ul>

            <div class="nav-actions">
                <?php if ($is_logged_in): ?>
                    <?php 
                        $dashUrl = ($user_role === 'citizen') ? "$base_url/citizen/dashboard.php" : (($user_role === 'police') ? "$base_url/police/dashboard.php" : "$base_url/admin/dashboard.php");
                    ?>
                    <a href="<?= $dashUrl ?>" class="btn btn-primary btn-sm"><i class="fas fa-gauge-high"></i> Dashboard</a>
                    <a href="<?= $base_url ?>/logout.php" class="btn btn-outline btn-sm"><i class="fas fa-right-from-bracket"></i> Logout</a>
                <?php else: ?>
                    <a href="<?= $base_url ?>/login.php" class="btn btn-outline btn-sm" style="color:white; border-color: rgba(255,255,255,0.2);"><i class="fas fa-sign-in-alt"></i> Login</a>
                    <a href="<?= $base_url ?>/register.php" class="btn btn-accent btn-sm"><i class="fas fa-user-plus"></i> Citizen Register</a>
                <?php endif; ?>
            </div>
        </nav>
    <?php endif; ?>
<?php endif; ?>
