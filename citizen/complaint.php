<?php
/**
 * Submit Crime Complaint - Citizen Portal
 * Crime Management System
 */
$page_title = "Lodge Crime Complaint";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Enforce Citizen Role
require_login('citizen');

$user_id = get_current_user_id();
$user_record = get_current_user_record();
$error = '';
$preview_complaint_id = generate_complaint_id();
$crime_types = get_crime_types();
$police_stations = get_police_stations();

$crime_type = '';
$incident_date = date('Y-m-d');
$incident_time = date('H:i');
$location = '';
$city = 'Metro City';
$pincode = '';
$police_station = $police_stations[0];
$description = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $crime_type = trim($_POST['crime_type'] ?? '');
    $incident_date = trim($_POST['incident_date'] ?? '');
    $incident_time = trim($_POST['incident_time'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $pincode = trim($_POST['pincode'] ?? '');
    $police_station = trim($_POST['police_station'] ?? '');
    $description = trim($_POST['description'] ?? '');

    // Validation
    if (empty($crime_type) || empty($incident_date) || empty($location) || empty($description)) {
        $error = 'Please fill in all mandatory fields (Crime Type, Date of Incident, Location, and Description).';
    } else {
        try {
            $db = getDBConnection();
            
            // Unique Complaint Number
            $complaint_number = generate_complaint_id();
            
            // Check for collision
            $chk = $db->prepare("SELECT id FROM complaints WHERE complaint_number = ?");
            $chk->execute([$complaint_number]);
            if ($chk->fetch()) {
                $complaint_number = 'CMP-' . date('Ym') . '-' . mt_rand(10000, 99999);
            }

            // Handle Evidence File Upload
            $evidence_filename = null;
            if (isset($_FILES['evidence']) && $_FILES['evidence']['error'] !== UPLOAD_ERR_NO_FILE) {
                $uploadResult = upload_evidence_file($_FILES['evidence'], __DIR__ . '/../uploads/evidence/');
                if (!$uploadResult['success']) {
                    $error = $uploadResult['error'];
                } else {
                    $evidence_filename = $uploadResult['filename'];
                }
            }

            if (empty($error)) {
                $stmt = $db->prepare("
                    INSERT INTO complaints 
                    (complaint_number, citizen_id, crime_type, incident_date, incident_time, location, city, pincode, description, evidence_file, status, police_station, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending', ?, CURRENT_TIMESTAMP)
                ");
                $stmt->execute([
                    $complaint_number,
                    $user_id,
                    $crime_type,
                    $incident_date,
                    $incident_time,
                    $location,
                    $city,
                    $pincode,
                    $description,
                    $evidence_filename,
                    $police_station
                ]);

                $complaint_id = $db->lastInsertId();

                // Log initial activity timeline
                log_complaint_activity(
                    $complaint_id,
                    'Complaint Lodged Online',
                    'Citizen submitted crime complaint via digital portal. Awaiting duty officer desk review at ' . $police_station . '.',
                    'Pending',
                    $user_id
                );

                set_flash('success', "Complaint lodged successfully! Your unique Complaint ID is: " . $complaint_number);
                header('Location: my-complaints.php');
                exit;
            }

        } catch (Exception $e) {
            $error = 'Failed to submit complaint: ' . $e->getMessage();
        }
    }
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
                <h1 class="page-title">Submit Crime Complaint</h1>
            </div>
            
            <div class="topbar-right">
                <a href="my-complaints.php" class="btn btn-outline btn-sm">
                    <i class="fas fa-list"></i> My Complaints
                </a>
            </div>
        </header>

        <div class="content-wrapper" style="max-width: 900px;">

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">
                    <div class="alert-content">
                        <i class="fas fa-triangle-exclamation"></i>
                        <span><?= htmlspecialchars($error) ?></span>
                    </div>
                    <button class="alert-close">&times;</button>
                </div>
            <?php endif; ?>

            <div class="card" style="box-shadow: var(--shadow-md); border-top: 4px solid var(--primary-light);">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">
                            <i class="fas fa-file-pen text-primary"></i> Citizen Incident Report Form
                        </h2>
                        <p style="color: var(--text-muted); font-size: 0.85rem; margin: 0.2rem 0 0;">
                            Please furnish accurate details regarding the criminal incident for swift police verification.
                        </p>
                    </div>
                    
                    <div style="background: #eff6ff; border: 1px solid #bfdbfe; padding: 0.4rem 0.85rem; border-radius: var(--radius-md); font-size: 0.8rem; font-weight: 700; color: var(--primary);">
                        <i class="fas fa-hashtag"></i> Auto-ID Enabled
                    </div>
                </div>

                <div class="card-body">
                    
                    <form action="complaint.php" method="POST" enctype="multipart/form-data" id="complaintForm">
                        
                        <!-- Section 1: Incident Categorization -->
                        <h4 style="font-size: 0.95rem; color: var(--primary); margin-bottom: 1rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.4rem;">
                            <i class="fas fa-tags"></i> 1. Crime & Station Details
                        </h4>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="crime_type">Crime Classification / Nature of Incident <span class="required">*</span></label>
                                <select name="crime_type" id="crime_type" class="form-control" required>
                                    <option value="">-- Select Crime Nature --</option>
                                    <?php foreach ($crime_types as $type): ?>
                                        <option value="<?= htmlspecialchars($type) ?>" <?= ($crime_type === $type) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($type) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="police_station">Jurisdiction Police Station <span class="required">*</span></label>
                                <select name="police_station" id="police_station" class="form-control" required>
                                    <?php foreach ($police_stations as $station): ?>
                                        <option value="<?= htmlspecialchars($station) ?>" <?= ($police_station === $station) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($station) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <!-- Section 2: Time & Location -->
                        <h4 style="font-size: 0.95rem; color: var(--primary); margin: 1.5rem 0 1rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.4rem;">
                            <i class="fas fa-location-dot"></i> 2. Date, Time & Location of Occurrence
                        </h4>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="incident_date">Date of Incident <span class="required">*</span></label>
                                <input type="date" name="incident_date" id="incident_date" class="form-control" max="<?= date('Y-m-d') ?>" value="<?= htmlspecialchars($incident_date) ?>" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="incident_time">Approximate Time of Incident</label>
                                <input type="time" name="incident_time" id="incident_time" class="form-control" value="<?= htmlspecialchars($incident_time) ?>">
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="location">Exact Incident Location / Address / Landmark <span class="required">*</span></label>
                            <input type="text" name="location" id="location" class="form-control" placeholder="e.g. Near Metro Gate 2, Cross Road, Sector 5" value="<?= htmlspecialchars($location) ?>" required>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="city">City / District <span class="required">*</span></label>
                                <input type="text" name="city" id="city" class="form-control" value="<?= htmlspecialchars($city) ?>" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="pincode">Area Pincode</label>
                                <input type="text" name="pincode" id="pincode" class="form-control" placeholder="e.g. 560001" value="<?= htmlspecialchars($pincode) ?>">
                            </div>
                        </div>

                        <!-- Section 3: Incident Description -->
                        <h4 style="font-size: 0.95rem; color: var(--primary); margin: 1.5rem 0 1rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.4rem;">
                            <i class="fas fa-align-left"></i> 3. Comprehensive Incident Description
                        </h4>

                        <div class="form-group">
                            <label class="form-label" for="description">Detailed Description & Narrative <span class="required">*</span></label>
                            <textarea name="description" id="description" class="form-control" rows="6" placeholder="Describe the sequence of events clearly. Mention suspect descriptions, vehicle numbers, stolen items, financial transaction IDs, or witnesses if known..." required><?= htmlspecialchars($description) ?></textarea>
                            <span class="form-hint">Be specific with names, times, vehicle registration, or monetary loss to speed up verification.</span>
                        </div>

                        <!-- Section 4: Evidence Attachment -->
                        <h4 style="font-size: 0.95rem; color: var(--primary); margin: 1.5rem 0 1rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.4rem;">
                            <i class="fas fa-paperclip"></i> 4. Supporting Evidence / Documents (Optional)
                        </h4>

                        <div class="form-group">
                            <label class="form-label">Attach Photos, CCTV Stills, Invoices, Bank SMS, or PDF Reports</label>
                            <div class="file-upload-box" onclick="document.getElementById('evidenceFileInput').click();">
                                <i class="fas fa-cloud-arrow-up"></i>
                                <p style="font-weight: 600; margin-bottom: 0.25rem;">Click to browse and upload evidence file</p>
                                <span style="font-size: 0.75rem; color: var(--text-muted);">Accepted formats: JPG, PNG, PDF, DOC, MP4, ZIP (Max: 5MB)</span>
                                <input type="file" name="evidence" id="evidenceFileInput" style="display: none;" accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.mp4,.zip">
                                <div id="selectedFileName" style="margin-top: 0.75rem; font-size: 0.85rem; color: var(--primary);"></div>
                            </div>
                        </div>

                        <div style="background: #f8fafc; border: 1px solid var(--border-color); border-radius: var(--radius-md); padding: 1rem; margin: 1.5rem 0; font-size: 0.85rem; color: var(--text-muted);">
                            <i class="fas fa-circle-info text-primary"></i> <strong>Declaration:</strong> I hereby declare that all information furnished above is true and authentic to the best of my knowledge. Lodging false criminal reports is a punishable offense under applicable law.
                        </div>

                        <div style="display: flex; gap: 1rem; justify-content: flex-end;">
                            <a href="dashboard.php" class="btn btn-outline">Cancel</a>
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-paper-plane"></i> Submit Crime Complaint
                            </button>
                        </div>

                    </form>

                </div>
            </div>

        </div>

    </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
