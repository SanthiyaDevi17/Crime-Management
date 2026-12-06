<?php
/**
 * Citizen Complaint Full Details View
 * Crime Management System
 */
$page_title = "Complaint Details";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Enforce Citizen Role
require_login('citizen');

$user_id = get_current_user_id();
$complaint_id = (int)($_GET['id'] ?? 0);

if (!$complaint_id) {
    header('Location: my-complaints.php');
    exit;
}

$complaint = null;
$fir = null;
$investigation = null;
$logs = [];

try {
    $db = getDBConnection();

    // Fetch complaint ensuring it belongs to current citizen
    $stmt = $db->prepare("
        SELECT c.*, o.name as officer_name, o.badge_number as officer_badge, o.phone as officer_phone, o.email as officer_email
        FROM complaints c
        LEFT JOIN users o ON c.assigned_officer_id = o.id
        WHERE c.id = ? AND c.citizen_id = ?
        LIMIT 1
    ");
    $stmt->execute([$complaint_id, $user_id]);
    $complaint = $stmt->fetch();

    if (!$complaint) {
        set_flash('danger', 'Complaint record not found or access denied.');
        header('Location: my-complaints.php');
        exit;
    }

    // Fetch FIR if registered
    $firStmt = $db->prepare("
        SELECT f.*, o.name as filing_officer_name 
        FROM fir f
        LEFT JOIN users o ON f.officer_id = o.id
        WHERE f.complaint_id = ?
        LIMIT 1
    ");
    $firStmt->execute([$complaint_id]);
    $fir = $firStmt->fetch();

    // Fetch Investigation record if any
    $invStmt = $db->prepare("
        SELECT i.*, o.name as io_name 
        FROM investigations i
        LEFT JOIN users o ON i.officer_id = o.id
        WHERE i.complaint_id = ?
        ORDER BY i.id DESC LIMIT 1
    ");
    $invStmt->execute([$complaint_id]);
    $investigation = $invStmt->fetch();

    // Fetch Audit / Status Logs
    $logStmt = $db->prepare("
        SELECT l.*, u.name as actor_name, u.role as actor_role
        FROM complaint_logs l
        LEFT JOIN users u ON l.performed_by = u.id
        WHERE l.complaint_id = ?
        ORDER BY l.created_at ASC
    ");
    $logStmt->execute([$complaint_id]);
    $logs = $logStmt->fetchAll();

} catch (Exception $e) {
    die("Error loading complaint: " . $e->getMessage());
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
                <h1 class="page-title">Complaint: <?= htmlspecialchars($complaint['complaint_number']) ?></h1>
            </div>
            
            <div class="topbar-right">
                <button id="printReportBtn" class="btn btn-outline btn-sm">
                    <i class="fas fa-print"></i> Print Details
                </button>
                <a href="my-complaints.php" class="btn btn-primary btn-sm">
                    <i class="fas fa-arrow-left"></i> Back to Complaints
                </a>
            </div>
        </header>

        <div class="content-wrapper" style="max-width: 1000px;">

            <!-- Main Complaint Card -->
            <div class="card" style="border-top: 4px solid var(--primary-light);">
                
                <div class="card-header" style="flex-wrap: wrap; gap: 1rem;">
                    <div>
                        <span class="mono-font" style="font-weight: 800; font-size: 1.3rem; color: var(--primary-dark);">
                            <?= htmlspecialchars($complaint['complaint_number']) ?>
                        </span>
                        <span style="margin-left: 0.75rem;">
                            <?= get_status_badge($complaint['status']) ?>
                        </span>
                    </div>
                    <span style="font-size: 0.85rem; color: var(--text-muted);">
                        Submitted on <?= format_datetime($complaint['created_at']) ?>
                    </span>
                </div>

                <div class="card-body">
                    
                    <!-- Metadata Info Grid -->
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.25rem; background: #f8fafc; padding: 1.25rem; border-radius: var(--radius-md); margin-bottom: 1.75rem; border: 1px solid var(--border-color);">
                        <div>
                            <span style="font-size: 0.75rem; text-transform: uppercase; color: var(--text-muted); font-weight: 700;">Crime Nature</span>
                            <p style="font-weight: 700; margin: 0.15rem 0 0; color: var(--primary-dark); font-size: 1rem;"><?= htmlspecialchars($complaint['crime_type']) ?></p>
                        </div>
                        <div>
                            <span style="font-size: 0.75rem; text-transform: uppercase; color: var(--text-muted); font-weight: 700;">Date & Time of Incident</span>
                            <p style="font-weight: 600; margin: 0.15rem 0 0; color: var(--text-main);"><?= format_date($complaint['incident_date']) ?> <?= htmlspecialchars($complaint['incident_time'] ?? '') ?></p>
                        </div>
                        <div>
                            <span style="font-size: 0.75rem; text-transform: uppercase; color: var(--text-muted); font-weight: 700;">Jurisdiction Police Station</span>
                            <p style="font-weight: 600; margin: 0.15rem 0 0; color: var(--text-main);"><?= htmlspecialchars($complaint['police_station'] ?: 'Central Police Station') ?></p>
                        </div>
                        <div>
                            <span style="font-size: 0.75rem; text-transform: uppercase; color: var(--text-muted); font-weight: 700;">Incident Location</span>
                            <p style="font-weight: 600; margin: 0.15rem 0 0; color: var(--text-main);"><?= htmlspecialchars($complaint['location']) ?>, <?= htmlspecialchars($complaint['city']) ?></p>
                        </div>
                    </div>

                    <!-- Assigned Police Officer Info -->
                    <div style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: var(--radius-md); padding: 1.25rem; margin-bottom: 1.75rem;">
                        <h4 style="color: var(--primary); font-size: 0.95rem; margin-bottom: 0.5rem; display: flex; align-items: center; gap: 0.4rem;">
                            <i class="fas fa-user-shield"></i> Investigating Officer Assignment
                        </h4>
                        <?php if (!empty($complaint['officer_name'])): ?>
                            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; font-size: 0.88rem;">
                                <div><strong>Officer Name:</strong> <?= htmlspecialchars($complaint['officer_name']) ?></div>
                                <div><strong>Badge ID:</strong> <?= htmlspecialchars($complaint['officer_badge']) ?></div>
                                <div><strong>Official Contact:</strong> <?= htmlspecialchars($complaint['officer_phone'] ?: 'Station Line 100') ?></div>
                            </div>
                        <?php else: ?>
                            <p style="margin: 0; font-size: 0.85rem; color: #1e40af;">
                                Complaint is currently under initial station intake review. An Investigating Officer (IO) will be assigned shortly.
                            </p>
                        <?php endif; ?>
                    </div>

                    <!-- Incident Description -->
                    <div style="margin-bottom: 1.75rem;">
                        <h4 style="font-size: 0.95rem; color: var(--primary-dark); margin-bottom: 0.4rem;">
                            <i class="fas fa-align-left text-primary"></i> Incident Narrative
                        </h4>
                        <div style="background: white; border: 1px solid var(--border-color); padding: 1.25rem; border-radius: var(--radius-md); font-size: 0.92rem; line-height: 1.7; color: var(--text-main);">
                            <?= nl2br(htmlspecialchars($complaint['description'])) ?>
                        </div>
                    </div>

                    <!-- Attached Evidence -->
                    <?php if (!empty($complaint['evidence_file'])): ?>
                        <div style="background: #f8fafc; border: 1px solid var(--border-color); border-radius: var(--radius-md); padding: 1.25rem; margin-bottom: 1.75rem;">
                            <h4 style="font-size: 0.95rem; color: var(--primary-dark); margin-bottom: 0.5rem; display: flex; align-items: center; gap: 0.4rem;">
                                <i class="fas fa-paperclip text-primary"></i> Attached Evidence Document
                            </h4>
                            <div style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;">
                                <span class="mono-font" style="font-size: 0.85rem; color: var(--text-muted);">
                                    <i class="fas fa-file"></i> <?= htmlspecialchars($complaint['evidence_file']) ?>
                                </span>
                                <a href="../uploads/evidence/<?= urlencode($complaint['evidence_file']) ?>" target="_blank" class="btn btn-outline btn-sm">
                                    <i class="fas fa-download"></i> View / Download File
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Rejection Notice if applicable -->
                    <?php if ($complaint['status'] === 'Rejected' && !empty($complaint['rejection_reason'])): ?>
                        <div style="background: var(--danger-light); border: 1px solid #fecaca; border-radius: var(--radius-md); padding: 1.25rem; margin-bottom: 1.75rem;">
                            <h4 style="color: #991b1b; font-size: 0.95rem; margin-bottom: 0.35rem;"><i class="fas fa-circle-xmark"></i> Official Rejection Reason</h4>
                            <p style="color: #7f1d1d; font-size: 0.88rem; margin: 0;"><?= htmlspecialchars($complaint['rejection_reason']) ?></p>
                        </div>
                    <?php endif; ?>

                    <!-- FIR Details if registered -->
                    <?php if ($fir): ?>
                        <div style="background: var(--purple-light); border: 1px solid #e9d5ff; border-radius: var(--radius-md); padding: 1.25rem; margin-bottom: 1.75rem;">
                            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.75rem; flex-wrap: wrap;">
                                <h4 style="color: #6b21a8; font-size: 1rem; margin: 0; display: flex; align-items: center; gap: 0.4rem;">
                                    <i class="fas fa-file-contract"></i> Registered First Information Report (FIR)
                                </h4>
                                <span class="mono-font" style="font-weight: 800; color: #6b21a8; background: white; padding: 0.2rem 0.6rem; border-radius: var(--radius-sm); border: 1px solid #e9d5ff;">
                                    <?= htmlspecialchars($fir['fir_number']) ?>
                                </span>
                            </div>
                            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; font-size: 0.85rem;">
                                <div><strong>Acts & Sections:</strong> <?= htmlspecialchars($fir['acts_sections']) ?></div>
                                <div><strong>Registration Date:</strong> <?= format_date($fir['fir_date']) ?></div>
                                <div><strong>Registering Officer:</strong> <?= htmlspecialchars($fir['filing_officer_name']) ?></div>
                                <div><strong>FIR Status:</strong> <?= htmlspecialchars($fir['status']) ?></div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Investigation Progress Details if active -->
                    <?php if ($investigation): ?>
                        <div style="background: var(--info-light); border: 1px solid #a5f3fc; border-radius: var(--radius-md); padding: 1.25rem; margin-bottom: 1.75rem;">
                            <h4 style="color: #0e7490; font-size: 0.95rem; margin-bottom: 0.5rem; display: flex; align-items: center; gap: 0.4rem;">
                                <i class="fas fa-magnifying-glass-chart"></i> Ongoing Investigation Updates
                            </h4>
                            <div style="font-size: 0.88rem; color: #155e75; line-height: 1.6;">
                                <p style="margin-bottom: 0.35rem;"><strong>Current Phase:</strong> <?= htmlspecialchars($investigation['investigation_status']) ?></p>
                                <?php if (!empty($investigation['current_progress'])): ?>
                                    <p style="margin-bottom: 0.35rem;"><strong>Officer Notes:</strong> <?= htmlspecialchars($investigation['current_progress']) ?></p>
                                <?php endif; ?>
                                <?php if (!empty($investigation['final_remarks'])): ?>
                                    <p style="margin: 0;"><strong>Final Case Resolution Remarks:</strong> <?= htmlspecialchars($investigation['final_remarks']) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Live Progress Tracking Timeline -->
                    <h3 style="font-size: 1.1rem; color: var(--primary-dark); margin: 2rem 0 1rem;">
                        <i class="fas fa-timeline text-primary"></i> Case Status History & Audit Log
                    </h3>

                    <div class="timeline">
                        <?php if (empty($logs)): ?>
                            <div class="timeline-item active">
                                <div class="timeline-marker"><i class="fas fa-check"></i></div>
                                <div class="timeline-content">
                                    <div class="timeline-header">
                                        <h4 class="timeline-title">Complaint Lodged</h4>
                                        <span class="timeline-date"><?= format_datetime($complaint['created_at']) ?></span>
                                    </div>
                                    <p class="timeline-desc">Complaint registered in CMS records. Awaiting officer verification.</p>
                                </div>
                            </div>
                        <?php else: ?>
                            <?php foreach ($logs as $index => $log): 
                                $isLast = ($index === count($logs) - 1);
                                $class = $isLast ? 'active' : 'completed';
                                if ($log['status_at_step'] === 'Rejected') $class = 'rejected';
                            ?>
                                <div class="timeline-item <?= $class ?>">
                                    <div class="timeline-marker">
                                        <?php if ($class === 'completed'): ?>
                                            <i class="fas fa-check"></i>
                                        <?php elseif ($class === 'rejected'): ?>
                                            <i class="fas fa-times"></i>
                                        <?php else: ?>
                                            <i class="fas fa-spinner fa-spin"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div class="timeline-content">
                                        <div class="timeline-header">
                                            <h4 class="timeline-title"><?= htmlspecialchars($log['action_title']) ?></h4>
                                            <span class="timeline-date"><?= format_datetime($log['created_at']) ?></span>
                                        </div>
                                        <p class="timeline-desc"><?= nl2br(htmlspecialchars($log['action_description'])) ?></p>
                                        <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.35rem;">
                                            Logged by: <strong><?= htmlspecialchars($log['actor_name'] ?: 'Station Duty Desk') ?></strong> (<?= ucfirst($log['actor_role'] ?? 'Staff') ?>)
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                </div>
            </div>

        </div>

    </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
