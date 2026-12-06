<?php
/**
 * Public Crime & Safety Information Page
 * Visual charts & area-wise statistics
 */
$page_title = "Crime & Public Safety Statistics";
$show_public_nav = true;
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$stats = [];
$area_labels = [];
$crime_type_counts = [];
$safety_counts = ['Safe' => 0, 'Moderate' => 0, 'High Risk' => 0, 'Critical' => 0];

try {
    $db = getDBConnection();
    
    // Fetch all crime statistics
    $stmt = $db->query("SELECT * FROM crime_statistics ORDER BY reported_cases DESC");
    $stats = $stmt->fetchAll();

    // Prepare chart aggregations
    foreach ($stats as $s) {
        $cType = $s['crime_type'];
        $sLevel = $s['safety_level'];
        $cases = (int)$s['reported_cases'];

        if (!isset($crime_type_counts[$cType])) {
            $crime_type_counts[$cType] = 0;
        }
        $crime_type_counts[$cType] += $cases;

        if (isset($safety_counts[$sLevel])) {
            $safety_counts[$sLevel]++;
        }
    }
} catch (Exception $e) {
    $error = $e->getMessage();
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="content-wrapper">

    <div style="margin-bottom: 2rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
        <div>
            <h1 style="font-size: 1.85rem; color: var(--primary-dark);"><i class="fas fa-chart-pie" style="color: var(--primary-light);"></i> Crime & Public Safety Information</h1>
            <p style="color: var(--text-muted); font-size: 0.95rem;">Official safety level indicators, crime frequency by zone, and public awareness statistics.</p>
        </div>
        <button id="printReportBtn" class="btn btn-outline btn-sm">
            <i class="fas fa-print"></i> Print Safety Report
        </button>
    </div>

    <!-- Safety Summary Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon green">
                <i class="fas fa-shield-check"></i>
            </div>
            <div class="stat-info">
                <h3><?= $safety_counts['Safe'] ?></h3>
                <p>Safe Zones</p>
            </div>
        </div>

        <div class="stat-card stat-pending">
            <div class="stat-icon amber">
                <i class="fas fa-triangle-exclamation"></i>
            </div>
            <div class="stat-info">
                <h3><?= $safety_counts['Moderate'] ?></h3>
                <p>Moderate Vigilance Zones</p>
            </div>
        </div>

        <div class="stat-card stat-fir">
            <div class="stat-icon purple">
                <i class="fas fa-bell"></i>
            </div>
            <div class="stat-info">
                <h3><?= $safety_counts['High Risk'] ?></h3>
                <p>High Risk Hotspots</p>
            </div>
        </div>

        <div class="stat-card stat-danger">
            <div class="stat-icon red">
                <i class="fas fa-skull-crossbones"></i>
            </div>
            <div class="stat-info">
                <h3><?= $safety_counts['Critical'] ?></h3>
                <p>Critical Patrol Zones</p>
            </div>
        </div>
    </div>

    <!-- Visual Charts Grid -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
        
        <!-- Crime Type Distribution Chart -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-chart-column"></i> Reported Incidents by Crime Category</h3>
            </div>
            <div class="card-body">
                <canvas id="crimeTypeChart" style="max-height: 280px;"></canvas>
            </div>
        </div>

        <!-- Safety Level Zone Distribution Chart -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-chart-pie"></i> Area Safety Level Classification</h3>
            </div>
            <div class="card-body" style="display: flex; align-items: center; justify-content: center;">
                <div style="width: 100%; max-width: 320px;">
                    <canvas id="safetyLevelChart" style="max-height: 280px;"></canvas>
                </div>
            </div>
        </div>

    </div>

    <!-- Area-wise Crime Statistics Table -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-table-list"></i> Area-wise Crime Statistics</h3>
            
            <div style="display: flex; gap: 0.75rem; align-items: center; flex-wrap: wrap;">
                <input type="text" id="tableSearch" class="form-control" placeholder="Search area or crime type..." style="width: 250px; padding: 0.4rem 0.8rem; font-size: 0.85rem;">
                <select id="statusFilter" class="form-control" style="width: 180px; padding: 0.4rem 0.8rem; font-size: 0.85rem;">
                    <option value="">All Safety Levels</option>
                    <option value="Safe">Safe</option>
                    <option value="Moderate">Moderate</option>
                    <option value="High Risk">High Risk</option>
                    <option value="Critical">Critical</option>
                </select>
            </div>
        </div>
        <div class="card-body" style="padding: 0;">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Area Name</th>
                            <th>City</th>
                            <th>Reported Crime Type</th>
                            <th>Reported Cases</th>
                            <th>Safety Index</th>
                            <th>Reporting Period</th>
                            <th>Last Updated</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($stats)): ?>
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 2rem; color: var(--text-muted);">
                                    No crime statistics records found in the database.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($stats as $index => $row): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td>
                                        <strong><i class="fas fa-map-pin text-primary"></i> <?= htmlspecialchars($row['area_name']) ?></strong>
                                    </td>
                                    <td><?= htmlspecialchars($row['city']) ?></td>
                                    <td><?= htmlspecialchars($row['crime_type']) ?></td>
                                    <td>
                                        <span class="mono-font" style="font-weight: 700; font-size: 1rem; color: var(--primary-dark);">
                                            <?= number_format($row['reported_cases']) ?>
                                        </span> cases
                                    </td>
                                    <td>
                                        <?= get_safety_badge($row['safety_level']) ?>
                                    </td>
                                    <td><?= htmlspecialchars($row['month']) ?> <?= htmlspecialchars($row['year']) ?></td>
                                    <td style="font-size: 0.8rem; color: var(--text-muted);"><?= format_datetime($row['updated_at']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Citizen Safety Advisory Notice Box -->
    <div style="background: linear-gradient(135deg, #1e3a8a, #0f172a); color: white; border-radius: var(--radius-lg); padding: 1.75rem 2rem; margin-top: 2rem;">
        <h3 style="color: var(--accent-gold); margin-bottom: 0.5rem; display: flex; align-items: center; gap: 0.5rem;">
            <i class="fas fa-shield-halved"></i> Public Safety Tips & Precautions
        </h3>
        <ul style="list-style: none; display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1rem; font-size: 0.9rem; margin-top: 1rem; opacity: 0.95;">
            <li><i class="fas fa-check-circle text-success" style="color: #10b981; margin-right: 0.5rem;"></i> Always park vehicles in well-lit designated surveillance areas.</li>
            <li><i class="fas fa-check-circle text-success" style="color: #10b981; margin-right: 0.5rem;"></i> Never share banking OTPs, CVV, or PINs with unsolicited callers.</li>
            <li><i class="fas fa-check-circle text-success" style="color: #10b981; margin-right: 0.5rem;"></i> Report any suspicious activity immediately via emergency helpline <strong>112</strong>.</li>
            <li><i class="fas fa-check-circle text-success" style="color: #10b981; margin-right: 0.5rem;"></i> Keep digital invoice copies and vehicle registration documents accessible.</li>
        </ul>
    </div>

</div>

<!-- Chart.js Setup Script -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Crime Categories Bar Chart
    const ctxBar = document.getElementById('crimeTypeChart');
    if (ctxBar) {
        new Chart(ctxBar, {
            type: 'bar',
            data: {
                labels: <?= json_encode(array_keys($crime_type_counts)) ?>,
                datasets: [{
                    label: 'Reported Cases',
                    data: <?= json_encode(array_values($crime_type_counts)) ?>,
                    backgroundColor: [
                        'rgba(59, 130, 246, 0.85)',
                        'rgba(245, 158, 11, 0.85)',
                        'rgba(139, 92, 246, 0.85)',
                        'rgba(239, 68, 68, 0.85)',
                        'rgba(16, 185, 129, 0.85)',
                        'rgba(6, 182, 212, 0.85)',
                        'rgba(236, 72, 153, 0.85)'
                    ],
                    borderColor: '#ffffff',
                    borderWidth: 1.5,
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 10 }
                    }
                }
            }
        });
    }

    // 2. Safety Level Doughnut Chart
    const ctxPie = document.getElementById('safetyLevelChart');
    if (ctxPie) {
        new Chart(ctxPie, {
            type: 'doughnut',
            data: {
                labels: ['Safe', 'Moderate', 'High Risk', 'Critical'],
                datasets: [{
                    data: [
                        <?= (int)$safety_counts['Safe'] ?>,
                        <?= (int)$safety_counts['Moderate'] ?>,
                        <?= (int)$safety_counts['High Risk'] ?>,
                        <?= (int)$safety_counts['Critical'] ?>
                    ],
                    backgroundColor: [
                        '#10b981',
                        '#f59e0b',
                        '#f97316',
                        '#ef4444'
                    ],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
