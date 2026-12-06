<?php
/**
 * Police Investigation & Case Progress Management
 * Crime Management System
 */
$page_title = "Case Investigations";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Enforce Police or Admin Role
require_login(['police', 'admin']);

$current_user_id = get_current_user_id();
$db = getDBConnection();
$error = '';
$success = '';

// Handle Update Investigation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $investigation_id = (int)($_POST['investigation_id'] ?? 0);
    $suspect_name = trim($_POST['suspect_name'] ?? '');
    $suspect_details = trim($_POST['suspect_details'] ?? '');
    $evidence_details = trim($_POST['evidence_details'] ?? '');
    $current_progress = trim($_POST['current_progress'] ?? '');
    $investigation_status = trim($_POST['investigation_status'] ?? 'In Progress');
    $final_remarks = trim($_POST['final_remarks'] ?? '');

    if ($investigation_id > 0) {
        try {
            // Update investigation
            $stmt = $db->prepare("
                UPDATE investigations 
                SET suspect_name = ?, suspect_details = ?, evidence_details = ?, current_progress = ?, investigation_status = ?, final_remarks = ?, updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");
            $stmt->execute([
                $suspect_name,
                $suspect_details,
                $evidence_details,
                $current_progress,
                $investigation_status,
                $final_remarks,
                $investigation_id
            ]);

            // Get linked complaint
            $cStmt = $db->prepare("SELECT complaint_id FROM investigations WHERE id = ?");
            $cStmt->execute([$investigation_id]);
            $complaint_id = $cStmt->fetchColumn();

            if ($complaint_id) {
                // If status is completed, update complaint status to Resolved
                if ($investigation_status === 'Completed') {
                    $db->prepare("UPDATE complaints SET status = 'Resolved', updated_at = CURRENT_TIMESTAMP WHERE id = ?")->execute([$complaint_id]);
                }

                // Log timeline entry
                log_complaint_activity(
                    $complaint_id,
                    "Investigation Updated: " . $investigation_status,
                    "Milestone: " . $current_progress . ($suspect_name ? " | Suspect: " . $suspect_name : "") . ($final_remarks ? " | Final Remarks: " . $final_remarks : ""),
                    ($investigation_status === 'Completed' ? 'Resolved' : 'Under Investigation'),
                    $current_user_id
                );
            }

            set_flash('success', "Investigation details updated successfully!");
            header('Location: investigations.php');
            exit;
        } catch (Exception $e) {
            $error = 'Update failed: ' . $e->getMessage();
        }
    }
}

// Fetch all investigations
$investigations = [];
try {
    $stmt = $db->query("
        SELECT i.*, c.complaint_number, c.crime_type, c.location, c.status as complaint_status,
               f.fir_number, u.name as citizen_name, o.name as officer_name, o.badge_number as officer_badge
        FROM investigations i
        JOIN complaints c ON i.complaint_id = c.id
        LEFT JOIN fir f ON i.fir_id = f.id
        LEFT JOIN users u ON c.citizen_id = u.id
        LEFT JOIN users o ON i.officer_id = o.id
        ORDER BY i.updated_at DESC, i.created_at DESC
    ");
    $investigations = $stmt->fetchAll();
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
                <h1 class="page-title">Active Investigations & Case Diary</h1>
            </div>
            
            <div class="topbar-right">
                <a href="cases.php" class="btn btn-outline btn-sm">
                    <i class="fas fa-box-archive"></i> Master Case Records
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

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">
                    <div class="alert-content">
                        <i class="fas fa-triangle-exclamation"></i>
                        <span><?= htmlspecialchars($error) ?></span>
                    </div>
                    <button class="alert-close">&times;</button>
                </div>
            <?php endif; ?>

            <!-- Table Card -->
            <div class="card">
                <div class="card-header" style="flex-wrap: wrap; gap: 1rem;">
                    <div>
                        <h3 class="card-title">
                            <i class="fas fa-magnifying-glass-chart text-primary"></i> Investigations Registry (<?= count($investigations) ?>)
                        </h3>
                    </div>
                    
                    <input type="text" id="tableSearch" class="form-control" placeholder="Search case, suspect, or officer..." style="width: 280px; padding: 0.4rem 0.8rem; font-size: 0.85rem;">
                </div>

                <div class="card-body" style="padding: 0;">
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Case ID / FIR</th>
                                    <th>Crime Nature</th>
                                    <th>Investigating Officer</th>
                                    <th>Start Date</th>
                                    <th>Suspect Identified</th>
                                    <th>Investigation Status</th>
                                    <th>Current Progress Milestone</th>
                                    <th style="text-align: right;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($investigations)): ?>
                                    <tr>
                                        <td colspan="8" style="text-align: center; padding: 3rem; color: var(--text-muted);">
                                            No active investigation records found.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($investigations as $inv): ?>
                                        <tr>
                                            <td>
                                                <span class="mono-font" style="font-weight: 700; color: var(--primary);">
                                                    <?= htmlspecialchars($inv['complaint_number']) ?>
                                                </span>
                                                <?php if (!empty($inv['fir_number'])): ?>
                                                    <span class="mono-font" style="display: block; font-size: 0.75rem; color: #6b21a8; font-weight: 700;">
                                                        <?= htmlspecialchars($inv['fir_number']) ?>
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <strong><?= htmlspecialchars($inv['crime_type']) ?></strong>
                                                <span style="display: block; font-size: 0.75rem; color: var(--text-muted);"><?= htmlspecialchars($inv['location']) ?></span>
                                            </td>
                                            <td>
                                                <strong><?= htmlspecialchars($inv['officer_name'] ?? 'Assigned IO') ?></strong>
                                                <span style="display: block; font-size: 0.75rem; color: var(--text-muted);">Badge: <?= htmlspecialchars($inv['officer_badge'] ?? 'N/A') ?></span>
                                            </td>
                                            <td><?= format_date($inv['start_date']) ?></td>
                                            <td>
                                                <?php if (!empty($inv['suspect_name'])): ?>
                                                    <span style="color: var(--danger); font-weight: 600;">
                                                        <i class="fas fa-user-secret"></i> <?= htmlspecialchars($inv['suspect_name']) ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span style="color: var(--text-muted); font-size: 0.8rem; font-style: italic;">Unidentified / In Search</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php 
                                                    $iStat = $inv['investigation_status'];
                                                    $bClass = ($iStat === 'Completed') ? 'badge-resolved' : (($iStat === 'Suspect Interrogated') ? 'badge-fir' : 'badge-investigation');
                                                ?>
                                                <span class="badge <?= $bClass ?>"><?= htmlspecialchars($iStat) ?></span>
                                            </td>
                                            <td style="max-width: 250px; font-size: 0.85rem;">
                                                <?= htmlspecialchars($inv['current_progress'] ?: 'Initial case study underway') ?>
                                            </td>
                                            <td style="text-align: right; white-space: nowrap;">
                                                <button type="button" class="btn btn-primary btn-sm" onclick='openEditModal(<?= json_encode($inv) ?>)'>
                                                    <i class="fas fa-edit"></i> Update Case
                                                </button>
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

<!-- Modal Dialog for Updating Investigation Details -->
<div id="investigationModal" class="modal-overlay">
    <div class="modal-card">
        <div class="modal-header">
            <h3 class="card-title" id="modalTitle">
                <i class="fas fa-magnifying-glass text-primary"></i> Update Investigation Case File
            </h3>
            <button type="button" class="alert-close" onclick="closeModal('investigationModal')">&times;</button>
        </div>
        
        <form action="investigations.php" method="POST">
            <input type="hidden" name="investigation_id" id="modalInvId">

            <div class="modal-body">
                
                <div class="form-group">
                    <label class="form-label" for="modalStatus">Investigation Status Phase <span class="required">*</span></label>
                    <select name="investigation_status" id="modalStatus" class="form-control" required>
                        <option value="In Progress">In Progress</option>
                        <option value="Evidence Collected">Evidence Collected</option>
                        <option value="Suspect Interrogated">Suspect Interrogated</option>
                        <option value="Completed">Completed / Case Closed</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="modalSuspectName"><i class="fas fa-user-secret"></i> Suspect Identified (Name / Alias)</label>
                    <input type="text" name="suspect_name" id="modalSuspectName" class="form-control" placeholder="e.g. Ramesh Kumar @ Chhotu">
                </div>

                <div class="form-group">
                    <label class="form-label" for="modalSuspectDetails">Suspect Details / Address / Description</label>
                    <textarea name="suspect_details" id="modalSuspectDetails" class="form-control" rows="2" placeholder="Age, physical marks, previous criminal records, known hideouts..."></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label" for="modalEvidence">Forensics & Evidence Collected</label>
                    <textarea name="evidence_details" id="modalEvidence" class="form-control" rows="2" placeholder="CCTV stills, weapon recovery, call detail records (CDR), bank statements..."></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label" for="modalProgress">Current Progress Update / Milestone <span class="required">*</span></label>
                    <textarea name="current_progress" id="modalProgress" class="form-control" rows="3" placeholder="Describe the latest breakthrough or action taken..." required></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label" for="modalRemarks">Final Closure Remarks / Chargesheet Summary</label>
                    <textarea name="final_remarks" id="modalRemarks" class="form-control" rows="2" placeholder="Summary if case is resolved or chargesheet is filed..."></textarea>
                </div>

            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('investigationModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Save Investigation Updates
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditModal(inv) {
    document.getElementById('modalInvId').value = inv.id;
    document.getElementById('modalTitle').innerHTML = '<i class="fas fa-magnifying-glass text-primary"></i> Update Case: ' + inv.complaint_number;
    document.getElementById('modalStatus').value = inv.investigation_status || 'In Progress';
    document.getElementById('modalSuspectName').value = inv.suspect_name || '';
    document.getElementById('modalSuspectDetails').value = inv.suspect_details || '';
    document.getElementById('modalEvidence').value = inv.evidence_details || '';
    document.getElementById('modalProgress').value = inv.current_progress || '';
    document.getElementById('modalRemarks').value = inv.final_remarks || '';
    openModal('investigationModal');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
