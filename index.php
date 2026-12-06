<?php
/**
 * Public Landing Page - Crime Management System
 */
$page_title = "Home - National Law Enforcement & Crime Reporting Portal";
$show_public_nav = true;
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

// Fetch quick live stats from database
$total_complaints = 0;
$resolved_cases = 0;
$fir_registered = 0;
$police_stations_count = 6;

try {
    $db = getDBConnection();
    $total_complaints = (int)$db->query("SELECT COUNT(*) FROM complaints")->fetchColumn();
    $resolved_cases = (int)$db->query("SELECT COUNT(*) FROM complaints WHERE status = 'Resolved'")->fetchColumn();
    $fir_registered = (int)$db->query("SELECT COUNT(*) FROM fir")->fetchColumn();
} catch (Exception $e) {
    // Fallback if db is being initialized
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero Section -->
<section class="hero-section">
    <!-- Decorative background icons -->
    <i class="fas fa-shield-halved hero-deco-icon i1"></i>
    <i class="fas fa-fingerprint hero-deco-icon i2"></i>
    <i class="fas fa-scale-balanced hero-deco-icon i3"></i>

    <div class="hero-container">
        <div class="hero-badge">
            <i class="fas fa-shield-check"></i> Official E-Governance Crime Portal
        </div>
        <h1 class="hero-title">
            Digital Law Enforcement & <br>Citizen Crime Reporting System
        </h1>
        <p class="hero-subtitle">
            Lodge online complaints, track real-time investigation progress, verify FIR records, and view area-wise safety metrics with total transparency.
        </p>
        <div class="hero-actions">
            <?php if (is_logged_in() && get_current_user_role() === 'citizen'): ?>
                <a href="citizen/complaint.php" class="btn btn-accent btn-lg">
                    <i class="fas fa-plus-circle"></i> Lodge Crime Complaint
                </a>
                <a href="citizen/my-complaints.php" class="btn btn-outline btn-lg" style="color: white; border-color: rgba(255,255,255,0.3);">
                    <i class="fas fa-folder-open"></i> My Complaints
                </a>
            <?php elseif (is_logged_in() && get_current_user_role() === 'police'): ?>
                <a href="police/dashboard.php" class="btn btn-accent btn-lg">
                    <i class="fas fa-gauge-high"></i> Police Command Center
                </a>
            <?php else: ?>
                <a href="login.php" class="btn btn-accent btn-lg">
                    <i class="fas fa-file-pen"></i> Lodge a Complaint
                </a>
                <a href="register.php" class="btn btn-outline btn-lg" style="color: white; border-color: rgba(255,255,255,0.3);">
                    <i class="fas fa-user-shield"></i> Citizen Registration
                </a>
            <?php endif; ?>
            <a href="safety-info.php" class="btn btn-outline btn-lg" style="color: white; border-color: rgba(255,255,255,0.3);">
                <i class="fas fa-chart-pie"></i> Area Safety Stats
            </a>
        </div>
    </div>
</section>

<div class="content-wrapper" style="margin-top: -30px; position: relative; z-index: 10;">
    
    <!-- Emergency Help Banner -->
    <div class="emergency-banner">
        <div style="display: flex; align-items: center; gap: 1rem;">
            <i class="fas fa-triangle-exclamation" style="font-size: 2rem;"></i>
            <div>
                <h3 style="color: white; font-size: 1.1rem; margin: 0;">24/7 Emergency Police Response</h3>
                <p style="margin: 0; font-size: 0.85rem; opacity: 0.9;">In case of an immediate life-threatening emergency, call directly.</p>
            </div>
        </div>
        <div class="emergency-numbers">
            <span class="emergency-pill"><i class="fas fa-phone"></i> Police: 112 / 100</span>
            <span class="emergency-pill"><i class="fas fa-shield"></i> Cyber Fraud: 1930</span>
            <span class="emergency-pill"><i class="fas fa-person-dress"></i> Women Helpline: 1091</span>
        </div>
    </div>

    <!-- Quick Status Tracker Card -->
    <div class="card" style="box-shadow: var(--shadow-lg); border-top: 4px solid var(--primary-light);">
        <div class="card-body" style="padding: 2rem;">
            <div style="text-align: center; max-width: 650px; margin: 0 auto 1.5rem;">
                <h2 style="font-size: 1.5rem; margin-bottom: 0.5rem; color: var(--primary-dark);">
                    <i class="fas fa-magnifying-glass-location text-primary"></i> Track Complaint or FIR Status
                </h2>
                <p style="color: var(--text-muted); font-size: 0.9rem;">
                    Enter your auto-generated Complaint ID (e.g. <code>CMP-202608-1001</code>) or FIR Number to view real-time investigation stages.
                </p>
            </div>
            
            <form action="track.php" method="GET" style="max-width: 650px; margin: 0 auto; display: flex; gap: 0.75rem; flex-wrap: wrap;">
                <input type="text" name="id" class="form-control" placeholder="Enter Complaint ID (e.g. CMP-202608-1001) or FIR No" required style="flex: 1; min-width: 250px; font-size: 1rem; padding: 0.85rem 1.25rem;">
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="fas fa-search"></i> Track Status
                </button>
            </form>
        </div>
    </div>

    <!-- System Highlights Statistics -->
    <div class="stats-grid" style="margin-top: 2rem;">
        <div class="stat-card">
            <div class="stat-icon blue">
                <i class="fas fa-clipboard-list"></i>
            </div>
            <div class="stat-info">
                <h3><?= number_format($total_complaints) ?></h3>
                <p>Reported Complaints</p>
            </div>
        </div>

        <div class="stat-card stat-fir">
            <div class="stat-icon purple">
                <i class="fas fa-file-shield"></i>
            </div>
            <div class="stat-info">
                <h3><?= number_format($fir_registered) ?></h3>
                <p>Registered FIRs</p>
            </div>
        </div>

        <div class="stat-card stat-resolved">
            <div class="stat-icon green">
                <i class="fas fa-circle-check"></i>
            </div>
            <div class="stat-info">
                <h3><?= number_format($resolved_cases) ?></h3>
                <p>Resolved Cases</p>
            </div>
        </div>

        <div class="stat-card stat-pending">
            <div class="stat-icon amber">
                <i class="fas fa-building-shield"></i>
            </div>
            <div class="stat-info">
                <h3><?= $police_stations_count ?></h3>
                <p>Police Stations Connected</p>
            </div>
        </div>
    </div>

    <!-- Feature / Module Showcase with Crime & Police Icons -->
    <div style="margin-top: 2.5rem;">
        <div style="text-align: center; max-width: 650px; margin: 0 auto 2rem;">
            <h2 style="font-size: 1.6rem; color: var(--primary-dark); margin-bottom: 0.5rem;">
                <i class="fas fa-landmark-flag" style="color: var(--primary-light);"></i> Complete Law Enforcement Toolkit
            </h2>
            <p style="color: var(--text-muted); font-size: 0.9rem;">Everything from citizen reporting to formal investigation, in one secure digital command center.</p>
        </div>

        <div class="feature-grid">
            <div class="feature-card">
                <div class="feature-icon"><i class="fas fa-fingerprint"></i></div>
                <h4 style="margin-bottom: 0.4rem;">Secure Digital Filing</h4>
                <p style="font-size: 0.85rem; color: var(--text-muted);">Encrypted citizen accounts with evidence upload for every complaint.</p>
            </div>

            <div class="feature-card">
                <div class="feature-icon gold"><i class="fas fa-handcuffs"></i></div>
                <h4 style="margin-bottom: 0.4rem;">Police Enforcement Console</h4>
                <p style="font-size: 0.85rem; color: var(--text-muted);">Officers verify, assign, and act on cases from a dedicated command center.</p>
            </div>

            <div class="feature-card">
                <div class="feature-icon purple"><i class="fas fa-gavel"></i></div>
                <h4 style="margin-bottom: 0.4rem;">Formal FIR Registration</h4>
                <p style="font-size: 0.85rem; color: var(--text-muted);">Official First Information Reports filed under applicable legal sections.</p>
            </div>

            <div class="feature-card">
                <div class="feature-icon red"><i class="fas fa-magnifying-glass"></i></div>
                <h4 style="margin-bottom: 0.4rem;">Investigation Case Diary</h4>
                <p style="font-size: 0.85rem; color: var(--text-muted);">Suspect records, evidence logs, and milestone tracking per case.</p>
            </div>

            <div class="feature-card">
                <div class="feature-icon cyan"><i class="fas fa-siren"></i></div>
                <h4 style="margin-bottom: 0.4rem;">24/7 Emergency Directory</h4>
                <p style="font-size: 0.85rem; color: var(--text-muted);">Instant access to police, cyber fraud, and women's helpline numbers.</p>
            </div>

            <div class="feature-card">
                <div class="feature-icon green"><i class="fas fa-chart-pie"></i></div>
                <h4 style="margin-bottom: 0.4rem;">Public Safety Analytics</h4>
                <p style="font-size: 0.85rem; color: var(--text-muted);">Live, area-wise crime statistics and safety-level visual charts.</p>
            </div>
        </div>
    </div>

    <!-- How the System Works (Workflow) -->
    <div class="card" style="margin-top: 2.5rem;">
        <div class="card-header">
            <h2 class="card-title"><i class="fas fa-diagram-project"></i> How Crime Reporting & Investigation Works</h2>
        </div>
        <div class="card-body">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.5rem;">
                <div style="background: #f8fafc; padding: 1.5rem; border-radius: var(--radius-md); border: 1px solid var(--border-color); text-align: center;">
                    <div style="width: 48px; height: 48px; background: #eff6ff; color: #2563eb; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem; font-weight: 800; font-size: 1.2rem;">1</div>
                    <h4 style="margin-bottom: 0.5rem;">Citizen Lodges Complaint</h4>
                    <p style="font-size: 0.85rem; color: var(--text-muted);">Citizen registers and submits crime incident details with optional evidence files. A unique Complaint ID is generated.</p>
                </div>

                <div style="background: #f8fafc; padding: 1.5rem; border-radius: var(--radius-md); border: 1px solid var(--border-color); text-align: center;">
                    <div style="width: 48px; height: 48px; background: #fef3c7; color: #d97706; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem; font-weight: 800; font-size: 1.2rem;">2</div>
                    <h4 style="margin-bottom: 0.5rem;">Police Verification</h4>
                    <p style="font-size: 0.85rem; color: var(--text-muted);">Duty officer reviews the complaint, verifies incident facts, and assigns an Investigating Officer (IO).</p>
                </div>

                <div style="background: #f8fafc; padding: 1.5rem; border-radius: var(--radius-md); border: 1px solid var(--border-color); text-align: center;">
                    <div style="width: 48px; height: 48px; background: #f3e8ff; color: #7c3aed; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem; font-weight: 800; font-size: 1.2rem;">3</div>
                    <h4 style="margin-bottom: 0.5rem;">FIR & Investigation</h4>
                    <p style="font-size: 0.85rem; color: var(--text-muted);">If cognizable, an official FIR is registered. The officer logs evidence, suspect interrogations, and case milestones.</p>
                </div>

                <div style="background: #f8fafc; padding: 1.5rem; border-radius: var(--radius-md); border: 1px solid var(--border-color); text-align: center;">
                    <div style="width: 48px; height: 48px; background: #d1fae5; color: #059669; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem; font-weight: 800; font-size: 1.2rem;">4</div>
                    <h4 style="margin-bottom: 0.5rem;">Status Tracking & Closure</h4>
                    <p style="font-size: 0.85rem; color: var(--text-muted);">The citizen tracks live progress from anywhere. The case is resolved with official closure remarks or chargesheet.</p>
                </div>
            </div>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
