<?php
/**
 * Live Complaint & FIR Status Tracker
 * Crime Management System
 */
$page_title = "Track Complaint Status";
$show_public_nav = true;
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$search_query = trim($_GET['id'] ?? '');
$complaint = null;
$fir = null;
$investigation = null;
$logs = [];
$error = '';

if (!empty($search_query)) {
    try {
        $db = getDBConnection();

        // Check if searching by Complaint Number or FIR Number
        $stmt = $db->prepare("
            SELECT c.*, u.name as citizen_name, u.phone as citizen_phone, 
                   o.name as officer_name, o.badge_number as officer_badge, o.phone as officer_phone
            FROM complaints c
            LEFT JOIN users u ON c.citizen_id = u.id
            LEFT JOIN users o ON c.assigned_officer_id = o.id
            WHERE c.complaint_number = ? OR c.id IN (SELECT complaint_id FROM fir WHERE fir_number = ?)
            LIMIT 1
        ");
        $stmt->execute([$search_query, $search_query]);
        $complaint = $stmt->fetch();

        if ($complaint) {
            // Fetch FIR details if any
            $firStmt = $db->prepare("
                SELECT f.*, o.name as filing_officer_name 
                FROM fir f
                LEFT JOIN users o ON f.officer_id = o.id
                WHERE f.complaint_id = ?
                LIMIT 1
            ");
            $firStmt->execute([$complaint['id']]);
            $fir = $firStmt->fetch();

            // Fetch Investigation details if any
            $invStmt = $db->prepare("
                SELECT i.*, o.name as io_name 
                FROM investigations i
                LEFT JOIN users o ON i.officer_id = o.id
                WHERE i.complaint_id = ?
                ORDER BY i.id DESC LIMIT 1
            ");
            $invStmt->execute([$complaint['id']]);
            $investigation = $invStmt->fetch();

            // Fetch Activity Logs Timeline
            $logStmt = $db->prepare("
                SELECT l.*, u.name as actor_name, u.role as actor_role
                FROM complaint_logs l
                LEFT JOIN users u ON l.performed_by = u.id
                WHERE l.complaint_id = ?
                ORDER BY l.created_at ASC
            ");
            $logStmt->execute([$complaint['id']]);
            $logs = $logStmt->fetchAll();
        } else {
            $error = "No complaint or FIR record found matching ID: " . htmlspecialchars($search_query);
        }
    } catch (Exception $e) {
        $error = "Database search error: " . $e->getMessage();
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="content-wrapper" style="max-width: 950px; margin: 2rem auto;">
    
    <div style="text-align: center; margin-bottom: 2rem;">
        <h1 style="font-size: 1.85rem; color: var(--primary-dark);">
            <i class="fas fa-location-crosshairs text-primary"></i> Track Complaint Status
        </h1>
        <p style="color: var(--text-muted); font-size: 0.95rem;">
            Real-time live progress tracking of your crime complaint and police investigation.
        </p>
    </div>

    <!-- Search Box Card -->
    <div class="card no-print" style="box-shadow: var(--shadow-md); margin-bottom: 2rem;">
        <div class="card-body" style="padding: 1.5rem;">
            <form action="track.php" method="GET" style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                <input type="text" name="id" class="form-control" placeholder="Enter Complaint Number (e.g. CMP-202608-1001) or FIR No" value="<?= htmlspecialchars($search_query) ?>" required style="flex: 1; min-width: 250px; font-size: 1rem;">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i> Search Status
                </button>
            </form>
        </div>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger">
            <div class="alert-content">
                <i class="fas fa-circle-exclamation"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
            <button class="alert-close">&times;</button>
        </div>
    <?php endif; ?>

    <?php if ($complaint): ?>
        
        <!-- Tracking Result Details -->
        <div class="card" style="box-shadow: var(--shadow-lg); border-top: 4px solid var(--primary-light);">
            
            <div class="card-header" style="flex-wrap: wrap; gap: 1rem;">
                <div>
                    <span class="mono-font" style="font-weight: 800; font-size: 1.25rem; color: var(--primary-dark);">
                        <?= htmlspecialchars($complaint['complaint_number']) ?>
                    </span>
                    <span style="margin-left: 0.75rem;">
                        <?= get_status_badge($complaint['status']) ?>
                    </span>
                </div>
                
                <div class="no-print">
                    <button id="printReportBtn" class="btn btn-outline btn-sm">
                        <i class="fas fa-print"></i> Print Summary
                    </button>
                </div>
            </div>

            <div class="card-body">
                
                <!-- Overview Info Grid -->
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.25rem; background: #f8fafc; padding: 1.25rem; border-radius: var(--radius-md); margin-bottom: 1.75rem; border: 1px solid var(--border-color);">
                    <div>
                        <span style="font-size: 0.75rem; text-transform: uppercase; color: var(--text-muted); font-weight: 700;">Crime Type</span>
                        <p style="font-weight: 600; margin: 0.15rem 0 0; color: var(--primary-dark);"><?= htmlspecialchars($complaint['crime_type']) ?></p>
                    </div>
                    <div>
                        <span style="font-size: 0.75rem; text-transform: uppercase; color: var(--text-muted); font-weight: 700;">Incident Date & Time</span>
                        <p style="font-weight: 600; margin: 0.15rem 0 0; color: var(--primary-dark);"><?= format_date($complaint['incident_date']) ?> <?= htmlspecialchars($complaint['incident_time'] ?? '') ?></p>
                    </div>
                    <div>
                        <span style="font-size: 0.75rem; text-transform: uppercase; color: var(--text-muted); font-weight: 700;">Jurisdiction Station</span>
                        <p style="font-weight: 600; margin: 0.15rem 0 0; color: var(--primary-dark);"><?= htmlspecialchars($complaint['police_station'] ?: 'Central Police Station') ?></p>
                    </div>
                    <div>
                        <span style="font-size: 0.75rem; text-transform: uppercase; color: var(--text-muted); font-weight: 700;">Assigned Officer</span>
                        <p style="font-weight: 600; margin: 0.15rem 0 0; color: var(--primary-dark);">
                            <?= htmlspecialchars($complaint['officer_name'] ? $complaint['officer_name'] . ' (' . $complaint['officer_badge'] . ')' : 'Pending Officer Assignment') ?>
                        </p>
                    </div>
                </div>

                <!-- Complaint Incident Summary -->
                <div style="margin-bottom: 1.75rem;">
                    <h4 style="font-size: 0.95rem; color: var(--primary-dark); margin-bottom: 0.4rem;"><i class="fas fa-align-left text-primary"></i> Incident Description</h4>
                    <p style="background: white; border: 1px solid var(--border-color); padding: 1rem; border-radius: var(--radius-md); font-size: 0.9rem; line-height: 1.6; color: var(--text-main);">
                        <?= nl2br(htmlspecialchars($complaint['description'])) ?>
                    </p>
                </div>

                <!-- FIR Details Card if Registered -->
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
                            <div>
                                <strong>Sections of Law:</strong> <?= htmlspecialchars($fir['acts_sections']) ?>
                            </div>
                            <div>
                                <strong>FIR Registration Date:</strong> <?= format_date($fir['fir_date']) ?>
                            </div>
                            <div>
                                <strong>Filing Officer:</strong> <?= htmlspecialchars($fir['filing_officer_name']) ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Rejection Notice if applicable -->
                <?php if ($complaint['status'] === 'Rejected' && !empty($complaint['rejection_reason'])): ?>
                    <div style="background: var(--danger-light); border: 1px solid #fecaca; border-radius: var(--radius-md); padding: 1.25rem; margin-bottom: 1.75rem;">
                        <h4 style="color: #991b1b; font-size: 0.95rem; margin-bottom: 0.35rem;"><i class="fas fa-circle-xmark"></i> Rejection Reason</h4>
                        <p style="color: #7f1d1d; font-size: 0.88rem; margin: 0;"><?= htmlspecialchars($complaint['rejection_reason']) ?></p>
                    </div>
                <?php endif; ?>

                <!-- Investigation Status Box if Active -->
                <?php if ($investigation): ?>
                    <div style="background: var(--info-light); border: 1px solid #a5f3fc; border-radius: var(--radius-md); padding: 1.25rem; margin-bottom: 1.75rem;">
                        <h4 style="color: #0e7490; font-size: 0.95rem; margin-bottom: 0.5rem; display: flex; align-items: center; gap: 0.4rem;">
                            <i class="fas fa-magnifying-glass"></i> Investigation In Progress
                        </h4>
                        <div style="font-size: 0.85rem; color: #155e75; line-height: 1.6;">
                            <p style="margin-bottom: 0.35rem;"><strong>Current Status:</strong> <?= htmlspecialchars($investigation['investigation_status']) ?></p>
                            <?php if (!empty($investigation['current_progress'])): ?>
                                <p style="margin-bottom: 0.35rem;"><strong>Latest Progress Milestone:</strong> <?= htmlspecialchars($investigation['current_progress']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($investigation['final_remarks'])): ?>
                                <p style="margin: 0;"><strong>Final IO Remarks:</strong> <?= htmlspecialchars($investigation['final_remarks']) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Progress Audit Timeline -->
                <h3 style="font-size: 1.1rem; color: var(--primary-dark); margin: 2rem 0 1rem;">
                    <i class="fas fa-clock-rotate-left text-primary"></i> Case Tracking Timeline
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
                                <p class="timeline-desc">Citizen submitted online crime complaint. Awaiting duty officer desk review.</p>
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
                                    <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.4rem;">
                                        Action by: <strong><?= htmlspecialchars($log['actor_name'] ?: 'System Desk') ?></strong> (<?= ucfirst($log['actor_role'] ?? 'Staff') ?>)
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

            </div>
        </div>

    <?php endif; ?>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
