<?php
/**
 * 1-Click Auto Installer & Database Setup
 * Crime Management System
 */
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'crime_management');
define('DB_PORT', 3306);

$message = '';
$status = '';
$step = isset($_GET['action']) ? $_GET['action'] : '';

if ($step === 'install') {
    try {
        // Step 1: Connect to MySQL Server (without selecting DB)
        $rootPdo = new PDO("mysql:host=" . DB_HOST . ";port=" . DB_PORT, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);

        // Step 2: Create Database
        $rootPdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $rootPdo->exec("USE `" . DB_NAME . "`");

        // Step 3: Read and execute SQL schema & seed data
        $sqlFile = __DIR__ . '/database/crime_management.sql';
        if (!file_exists($sqlFile)) {
            throw new Exception("SQL file not found at: " . $sqlFile);
        }

        $sql = file_get_contents($sqlFile);
        
        // Execute SQL script
        $rootPdo->exec($sql);

        $status = 'success';
        $message = "Database '<strong>" . DB_NAME . "</strong>' and all demonstration tables & users have been successfully installed!";
    } catch (PDOException $e) {
        $status = 'error';
        $message = "Database connection error: " . $e->getMessage() . "<br><br><small><strong>Tip:</strong> Make sure MySQL is started in your XAMPP Control Panel.</small>";
    } catch (Exception $e) {
        $status = 'error';
        $message = "Installation error: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Easy 1-Click Setup - Crime Management System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body {
            background: radial-gradient(circle at top right, #1e3a8a, #0a192f);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            color: #1e293b;
        }
        .setup-card {
            background: white;
            border-radius: 16px;
            width: 100%;
            max-width: 650px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.35);
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        .setup-header {
            background: #0f172a;
            color: white;
            padding: 2rem;
            text-align: center;
            border-bottom: 3px solid var(--accent-gold);
        }
        .setup-body {
            padding: 2.25rem;
        }
        .feature-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 0.95rem;
            margin-bottom: 0.75rem;
            color: #334155;
        }
        .feature-item i {
            color: #10b981;
            font-size: 1.1rem;
        }
    </style>
</head>
<body>

<div class="setup-card">
    <div class="setup-header">
        <div style="width: 60px; height: 60px; background: rgba(245, 158, 11, 0.15); border: 2px solid #f59e0b; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem; color: #f59e0b; font-size: 1.75rem;">
            <i class="fas fa-shield-halved"></i>
        </div>
        <h1 style="color: white; font-size: 1.6rem; margin-bottom: 0.35rem;">Crime Management System</h1>
        <p style="color: #94a3b8; font-size: 0.9rem; margin: 0;">Easy 1-Click Laptop Setup & Demonstration Tool</p>
    </div>

    <div class="setup-body">
        
        <?php if ($status === 'success'): ?>
            <div style="background: #ecfdf5; border: 1.5px solid #10b981; border-radius: 12px; padding: 1.5rem; text-align: center; margin-bottom: 1.5rem;">
                <div style="font-size: 2.5rem; color: #10b981; margin-bottom: 0.5rem;">
                    <i class="fas fa-circle-check"></i>
                </div>
                <h3 style="color: #065f46; margin-bottom: 0.5rem; font-size: 1.3rem;">Setup Completed Successfully!</h3>
                <p style="color: #047857; font-size: 0.95rem; margin-bottom: 1.25rem;"><?= $message ?></p>
                <a href="index.php" class="btn btn-primary btn-lg btn-block" style="font-size: 1.1rem; padding: 0.9rem;">
                    <i class="fas fa-rocket"></i> Launch Crime Management Portal
                </a>
            </div>

            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 1.25rem; font-size: 0.88rem;">
                <h4 style="margin-bottom: 0.65rem; color: #0f172a;"><i class="fas fa-key text-warning" style="color: #f59e0b;"></i> Quick Demo Logins:</h4>
                <p style="margin: 0.35rem 0;"><strong>Police Officer:</strong> <code>officer.sharma@police.gov</code> (Password: <code>Password@123</code>)</p>
                <p style="margin: 0.35rem 0;"><strong>Citizen:</strong> <code>citizen.rahul@gmail.com</code> (Password: <code>Password@123</code>)</p>
                <p style="margin: 0.35rem 0;"><strong>System Admin:</strong> <code>admin@cms.gov</code> (Password: <code>Password@123</code>)</p>
            </div>

        <?php elseif ($status === 'error'): ?>
            <div style="background: #fef2f2; border: 1.5px solid #ef4444; border-radius: 12px; padding: 1.5rem; margin-bottom: 1.5rem;">
                <div style="display: flex; align-items: center; gap: 0.75rem; color: #991b1b; font-weight: 700; font-size: 1.1rem; margin-bottom: 0.5rem;">
                    <i class="fas fa-triangle-exclamation" style="font-size: 1.5rem;"></i> Database Setup Notice
                </div>
                <p style="color: #b91c1c; font-size: 0.9rem; line-height: 1.5; margin: 0;"><?= $message ?></p>
            </div>

            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 1.25rem; margin-bottom: 1.5rem;">
                <h4 style="color: #1e293b; margin-bottom: 0.5rem; font-size: 0.95rem;">Simple 2-Step Fix:</h4>
                <ol style="margin-left: 1.25rem; font-size: 0.9rem; color: #475569; line-height: 1.6;">
                    <li>Open <strong>XAMPP Control Panel</strong> on your laptop.</li>
                    <li>Click <strong>Start</strong> next to <strong>MySQL</strong>.</li>
                </ol>
            </div>

            <a href="install.php?action=install" class="btn btn-primary btn-lg btn-block">
                <i class="fas fa-rotate"></i> Retry 1-Click Installation
            </a>

        <?php else: ?>
            
            <p style="font-size: 1rem; color: #475569; margin-bottom: 1.5rem; line-height: 1.6;">
                Click the button below to automatically create the <strong>MySQL database</strong>, set up all tables, and insert demonstration sample data for immediate project demonstration.
            </p>

            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 1.25rem; margin-bottom: 1.75rem;">
                <div class="feature-item">
                    <i class="fas fa-check-circle"></i> Auto-creates database <code>crime_management</code>
                </div>
                <div class="feature-item">
                    <i class="fas fa-check-circle"></i> Creates Citizen, Police, FIR & Investigation tables
                </div>
                <div class="feature-item">
                    <i class="fas fa-check-circle"></i> Seeds realistic sample complaints and area safety stats
                </div>
                <div class="feature-item">
                    <i class="fas fa-check-circle"></i> Enables 1-click instant demo logins
                </div>
            </div>

            <a href="install.php?action=install" class="btn btn-accent btn-lg btn-block" style="font-size: 1.1rem; padding: 0.9rem;">
                <i class="fas fa-wand-magic-sparkles"></i> 1-Click Install Database & Start
            </a>

            <div style="text-align: center; margin-top: 1.25rem;">
                <a href="index.php" style="font-size: 0.85rem; color: #64748b;">Already installed? Go directly to Home &rarr;</a>
            </div>

        <?php endif; ?>

    </div>
</div>

</body>
</html>
