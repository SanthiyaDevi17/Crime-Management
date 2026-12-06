<?php
/**
 * Manage Area Crime Statistics & Safety Levels
 * Crime Management System
 */
$page_title = "Manage Area Crime Statistics";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Enforce Police or Admin Role
require_login(['police', 'admin']);

$db = getDBConnection();
$error = '';
$success = '';

// Handle Add / Edit / Delete Stats
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $area_name = trim($_POST['area_name'] ?? '');
        $city = trim($_POST['city'] ?? 'Metro City');
        $crime_type = trim($_POST['crime_type'] ?? '');
        $reported_cases = (int)($_POST['reported_cases'] ?? 0);
        $safety_level = trim($_POST['safety_level'] ?? 'Moderate');
        $year = (int)($_POST['year'] ?? date('Y'));
        $month = trim($_POST['month'] ?? date('F'));

        if (empty($area_name) || empty($crime_type)) {
            $error = 'Area Name and Crime Type are required.';
        } else {
            try {
                $stmt = $db->prepare("
                    INSERT INTO crime_statistics (area_name, city, crime_type, reported_cases, safety_level, year, month)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$area_name, $city, $crime_type, $reported_cases, $safety_level, $year, $month]);
                set_flash('success', "Area crime statistic record added for: " . $area_name);
                header('Location: statistics.php');
                exit;
            } catch (Exception $e) {
                $error = 'Failed to insert: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'edit') {
        $id = (int)($_POST['stat_id'] ?? 0);
        $area_name = trim($_POST['area_name'] ?? '');
        $city = trim($_POST['city'] ?? 'Metro City');
        $crime_type = trim($_POST['crime_type'] ?? '');
        $reported_cases = (int)($_POST['reported_cases'] ?? 0);
        $safety_level = trim($_POST['safety_level'] ?? 'Moderate');

        if ($id > 0 && !empty($area_name)) {
            try {
                $stmt = $db->prepare("
                    UPDATE crime_statistics 
                    SET area_name = ?, city = ?, crime_type = ?, reported_cases = ?, safety_level = ?, updated_at = CURRENT_TIMESTAMP
                    WHERE id = ?
                ");
                $stmt->execute([$area_name, $city, $crime_type, $reported_cases, $safety_level, $id]);
                set_flash('success', "Record updated for " . $area_name);
                header('Location: statistics.php');
                exit;
            } catch (Exception $e) {
                $error = 'Failed to update: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['stat_id'] ?? 0);
        if ($id > 0) {
            try {
                $stmt = $db->prepare("DELETE FROM crime_statistics WHERE id = ?");
                $stmt->execute([$id]);
                set_flash('success', "Statistic record deleted successfully.");
                header('Location: statistics.php');
                exit;
            } catch (Exception $e) {
                $error = 'Failed to delete: ' . $e->getMessage();
            }
        }
    }
}

$stats = [];
try {
    $stats = $db->query("SELECT * FROM crime_statistics ORDER BY reported_cases DESC")->fetchAll();
} catch (Exception $e) {
    $error = $e->getMessage();
}

$crime_types = get_crime_types();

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
                <h1 class="page-title">Area Crime & Safety Statistics Management</h1>
            </div>
            
            <div class="topbar-right">
                <button type="button" class="btn btn-primary btn-sm" onclick="openModal('addStatModal')">
                    <i class="fas fa-plus"></i> Add Area Statistic
                </button>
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
                            <i class="fas fa-map-location-dot text-primary"></i> Area Safety Level Index (<?= count($stats) ?>)
                        </h3>
                    </div>
                    
                    <input type="text" id="tableSearch" class="form-control" placeholder="Search area or crime nature..." style="width: 260px; padding: 0.4rem 0.8rem; font-size: 0.85rem;">
                </div>

                <div class="card-body" style="padding: 0;">
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Area Name</th>
                                    <th>City</th>
                                    <th>Crime Nature</th>
                                    <th>Reported Cases</th>
                                    <th>Safety Level</th>
                                    <th>Period</th>
                                    <th>Last Updated</th>
                                    <th style="text-align: right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($stats)): ?>
                                    <tr>
                                        <td colspan="9" style="text-align: center; padding: 3rem; color: var(--text-muted);">
                                            No area statistics records found.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($stats as $idx => $s): ?>
                                        <tr>
                                            <td><?= $idx + 1 ?></td>
                                            <td>
                                                <strong><i class="fas fa-map-pin text-primary"></i> <?= htmlspecialchars($s['area_name']) ?></strong>
                                            </td>
                                            <td><?= htmlspecialchars($s['city']) ?></td>
                                            <td><?= htmlspecialchars($s['crime_type']) ?></td>
                                            <td>
                                                <span class="mono-font" style="font-weight: 700; font-size: 1rem; color: var(--primary-dark);">
                                                    <?= number_format($s['reported_cases']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?= get_safety_badge($s['safety_level']) ?>
                                            </td>
                                            <td><?= htmlspecialchars($s['month']) ?> <?= htmlspecialchars($s['year']) ?></td>
                                            <td style="font-size: 0.8rem; color: var(--text-muted);"><?= format_datetime($s['updated_at']) ?></td>
                                            <td style="text-align: right; white-space: nowrap;">
                                                <button type="button" class="btn btn-outline btn-sm" onclick='openEditStatModal(<?= json_encode($s) ?>)' title="Edit Record">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <form action="statistics.php" method="POST" style="display: inline-block;" onsubmit="return confirm('Are you sure you want to delete this record?');">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="stat_id" value="<?= $s['id'] ?>">
                                                    <button type="submit" class="btn btn-danger btn-sm" title="Delete">
                                                        <i class="fas fa-trash-can"></i>
                                                    </button>
                                                </form>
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

<!-- Modal: Add Statistic -->
<div id="addStatModal" class="modal-overlay">
    <div class="modal-card">
        <div class="modal-header">
            <h3 class="card-title"><i class="fas fa-plus text-primary"></i> Add Area Crime Statistic</h3>
            <button type="button" class="alert-close" onclick="closeModal('addStatModal')">&times;</button>
        </div>
        <form action="statistics.php" method="POST">
            <input type="hidden" name="action" value="add">
            <div class="modal-body">
                
                <div class="form-group">
                    <label class="form-label" for="addArea">Area / Locality Name <span class="required">*</span></label>
                    <input type="text" name="area_name" id="addArea" class="form-control" placeholder="e.g. MG Road / Sector 5" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="addCity">City</label>
                        <input type="text" name="city" id="addCity" class="form-control" value="Metro City" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="addCrimeType">Crime Nature <span class="required">*</span></label>
                        <select name="crime_type" id="addCrimeType" class="form-control" required>
                            <?php foreach ($crime_types as $ct): ?>
                                <option value="<?= htmlspecialchars($ct) ?>"><?= htmlspecialchars($ct) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="addCases">Reported Incidents Count <span class="required">*</span></label>
                        <input type="number" name="reported_cases" id="addCases" class="form-control" min="0" value="10" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="addSafety">Safety Level <span class="required">*</span></label>
                        <select name="safety_level" id="addSafety" class="form-control" required>
                            <option value="Safe">Safe</option>
                            <option value="Moderate" selected>Moderate</option>
                            <option value="High Risk">High Risk</option>
                            <option value="Critical">Critical Alert</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="addMonth">Month</label>
                        <input type="text" name="month" id="addMonth" class="form-control" value="<?= date('F') ?>" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="addYear">Year</label>
                        <input type="number" name="year" id="addYear" class="form-control" value="<?= date('Y') ?>" required>
                    </div>
                </div>

            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('addStatModal')">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Statistic Record</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Edit Statistic -->
<div id="editStatModal" class="modal-overlay">
    <div class="modal-card">
        <div class="modal-header">
            <h3 class="card-title"><i class="fas fa-edit text-primary"></i> Edit Area Crime Statistic</h3>
            <button type="button" class="alert-close" onclick="closeModal('editStatModal')">&times;</button>
        </div>
        <form action="statistics.php" method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="stat_id" id="editStatId">
            <div class="modal-body">
                
                <div class="form-group">
                    <label class="form-label" for="editArea">Area / Locality Name <span class="required">*</span></label>
                    <input type="text" name="area_name" id="editArea" class="form-control" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="editCity">City</label>
                        <input type="text" name="city" id="editCity" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="editCrimeType">Crime Nature <span class="required">*</span></label>
                        <select name="crime_type" id="editCrimeType" class="form-control" required>
                            <?php foreach ($crime_types as $ct): ?>
                                <option value="<?= htmlspecialchars($ct) ?>"><?= htmlspecialchars($ct) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="editCases">Reported Incidents Count <span class="required">*</span></label>
                        <input type="number" name="reported_cases" id="editCases" class="form-control" min="0" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="editSafety">Safety Level <span class="required">*</span></label>
                        <select name="safety_level" id="editSafety" class="form-control" required>
                            <option value="Safe">Safe</option>
                            <option value="Moderate">Moderate</option>
                            <option value="High Risk">High Risk</option>
                            <option value="Critical">Critical Alert</option>
                        </select>
                    </div>
                </div>

            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('editStatModal')">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Record</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditStatModal(s) {
    document.getElementById('editStatId').value = s.id;
    document.getElementById('editArea').value = s.area_name;
    document.getElementById('editCity').value = s.city;
    document.getElementById('editCrimeType').value = s.crime_type;
    document.getElementById('editCases').value = s.reported_cases;
    document.getElementById('editSafety').value = s.safety_level;
    openModal('editStatModal');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
