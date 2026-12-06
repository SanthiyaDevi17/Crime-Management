<?php
/**
 * Global Utility Functions
 * Crime Management System
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Sanitize text input to prevent XSS
 * @param mixed $data
 * @return mixed
 */
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(trim((string)$data), ENT_QUOTES, 'UTF-8');
}

/**
 * Generate a clean, professional Complaint ID
 * e.g., CMP-202608-4821
 * @return string
 */
function generate_complaint_id() {
    $prefix = 'CMP-' . date('Ym') . '-';
    $random = mt_rand(1000, 9999);
    return $prefix . $random;
}

/**
 * Generate a unique FIR Number
 * e.g., FIR-2026-7842
 * @return string
 */
function generate_fir_number() {
    $prefix = 'FIR-' . date('Y') . '-';
    $random = mt_rand(1000, 9999);
    return $prefix . $random;
}

/**
 * Render HTML badge for complaint / FIR status
 * @param string $status
 * @return string
 */
function get_status_badge($status) {
    $status = trim($status);
    switch ($status) {
        case 'Pending':
            return '<span class="badge badge-pending"><i class="fas fa-clock"></i> Pending</span>';
        case 'Under Investigation':
            return '<span class="badge badge-investigation"><i class="fas fa-search"></i> Under Investigation</span>';
        case 'FIR Registered':
            return '<span class="badge badge-fir"><i class="fas fa-file-contract"></i> FIR Registered</span>';
        case 'Resolved':
        case 'Completed':
        case 'Closed':
            return '<span class="badge badge-resolved"><i class="fas fa-check-circle"></i> Resolved</span>';
        case 'Rejected':
            return '<span class="badge badge-rejected"><i class="fas fa-times-circle"></i> Rejected</span>';
        case 'Active':
            return '<span class="badge badge-fir"><i class="fas fa-bolt"></i> Active</span>';
        case 'Chargesheet Filed':
            return '<span class="badge badge-investigation"><i class="fas fa-file-alt"></i> Chargesheet Filed</span>';
        default:
            return '<span class="badge badge-secondary">' . htmlspecialchars($status) . '</span>';
    }
}

/**
 * Render HTML badge for Safety Level
 * @param string $level
 * @return string
 */
function get_safety_badge($level) {
    $level = trim($level);
    switch ($level) {
        case 'Safe':
            return '<span class="badge badge-safe"><i class="fas fa-shield-alt"></i> Safe</span>';
        case 'Moderate':
            return '<span class="badge badge-moderate"><i class="fas fa-exclamation-triangle"></i> Moderate</span>';
        case 'High Risk':
            return '<span class="badge badge-high-risk"><i class="fas fa-exclamation-circle"></i> High Risk</span>';
        case 'Critical':
            return '<span class="badge badge-critical"><i class="fas fa-skull-crossbones"></i> Critical Alert</span>';
        default:
            return '<span class="badge badge-secondary">' . htmlspecialchars($level) . '</span>';
    }
}

/**
 * Format a SQL Date to readable format
 * @param string $date
 * @return string
 */
function format_date($date) {
    if (empty($date) || $date === '0000-00-00') {
        return 'N/A';
    }
    return date('d M, Y', strtotime($date));
}

/**
 * Format a SQL Datetime to readable format
 * @param string $datetime
 * @return string
 */
function format_datetime($datetime) {
    if (empty($datetime) || $datetime === '0000-00-00 00:00:00') {
        return 'N/A';
    }
    return date('d M, Y h:i A', strtotime($datetime));
}

/**
 * Log an event/status change in the complaint audit trail
 * @param int $complaint_id
 * @param string $action_title
 * @param string $action_desc
 * @param string $status_at_step
 * @param int|null $performed_by
 * @return bool
 */
function log_complaint_activity($complaint_id, $action_title, $action_desc, $status_at_step, $performed_by = null) {
    try {
        $db = getDBConnection();
        $stmt = $db->prepare("INSERT INTO complaint_logs (complaint_id, action_title, action_description, status_at_step, performed_by) VALUES (?, ?, ?, ?, ?)");
        return $stmt->execute([$complaint_id, $action_title, $action_desc, $status_at_step, $performed_by]);
    } catch (Exception $e) {
        error_log("Failed to log complaint activity: " . $e->getMessage());
        return false;
    }
}

/**
 * Secure file upload helper for evidence
 * @param array $file
 * @param string $target_directory
 * @return array [success => bool, filename => string, error => string]
 */
function upload_evidence_file($file, $target_directory = '../uploads/evidence/') {
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['success' => true, 'filename' => null, 'error' => null];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'filename' => null, 'error' => 'File upload error code: ' . $file['error']];
    }

    // Size limit: 5MB
    if ($file['size'] > 5 * 1024 * 1024) {
        return ['success' => false, 'filename' => null, 'error' => 'File size exceeds maximum permitted limit of 5MB.'];
    }

    $allowed_extensions = ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx', 'mp4', 'zip'];
    $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($file_ext, $allowed_extensions)) {
        return ['success' => false, 'filename' => null, 'error' => 'Invalid file format. Allowed: JPG, PNG, PDF, DOC, DOCX, MP4, ZIP.'];
    }

    if (!is_dir($target_directory)) {
        mkdir($target_directory, 0755, true);
    }

    $unique_name = 'EVD_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $file_ext;
    $destination = rtrim($target_directory, '/') . '/' . $unique_name;

    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return ['success' => true, 'filename' => $unique_name, 'error' => null];
    }

    return ['success' => false, 'filename' => null, 'error' => 'Could not save the uploaded file on the server.'];
}

/**
 * Set flash alert message
 * @param string $type (success|danger|warning|info)
 * @param string $message
 */
function set_flash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

/**
 * Get and clear flash message
 * @return array|null
 */
function get_flash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * List of standard crime categories
 * @return array
 */
function get_crime_types() {
    return [
        'Theft / Burglary',
        'Robbery / Dacoity',
        'Cyber Crime & Online Fraud',
        'Physical Assault / Violence',
        'Harassment / Stalking',
        'Domestic Violence',
        'Missing Person',
        'Vehicle Theft',
        'Vandalism / Property Damage',
        'Drug / Narcotics Offense',
        'Cheating / Financial Forgery',
        'Extortion / Blackmail',
        'Other Criminal Activity'
    ];
}

/**
 * List of police stations
 * @return array
 */
function get_police_stations() {
    return [
        'Central Police Station',
        'Metro West Police Station',
        'North Division Station',
        'South Division Station',
        'Cyber Crime Cell HQ',
        'Industrial Suburb Police Station'
    ];
}
