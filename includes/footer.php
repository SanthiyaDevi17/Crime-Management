<?php
/**
 * Common Footer Template
 * Crime Management System
 */
$base_url = (basename(dirname($_SERVER['PHP_SELF'])) === 'crime mini project' || basename(dirname($_SERVER['PHP_SELF'])) === 'crime-management-system') ? '.' : '..';
?>

<?php if (!isset($hide_footer) || !$hide_footer): ?>
    <?php if (!$is_logged_in || isset($show_public_nav)): ?>
        <footer style="background: var(--bg-sidebar); color: #94a3b8; padding: 3rem 2rem 1.5rem; margin-top: auto; border-top: 1px solid rgba(255,255,255,0.08);">
            <div style="max-width: 1200px; margin: 0 auto; display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 2rem; margin-bottom: 2rem;">
                <div>
                    <h3 style="color: white; margin-bottom: 1rem; font-size: 1.2rem; display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-shield-halved text-accent" style="color: var(--accent-gold);"></i> Crime Management System
                    </h3>
                    <p style="font-size: 0.88rem; line-height: 1.6;">
                        A centralized digital portal for citizens and law enforcement officers to lodge, track, investigate, and manage crime complaints transparently.
                    </p>
                </div>
                <div>
                    <h4 style="color: white; margin-bottom: 1rem; font-size: 1rem;">Quick Links</h4>
                    <ul style="list-style: none; font-size: 0.88rem; display: flex; flex-direction: column; gap: 0.5rem;">
                        <li><a href="<?= $base_url ?>/index.php" style="color: #cbd5e1;"><i class="fas fa-angle-right"></i> Home Portal</a></li>
                        <li><a href="<?= $base_url ?>/safety-info.php" style="color: #cbd5e1;"><i class="fas fa-angle-right"></i> Crime & Safety Statistics</a></li>
                        <li><a href="<?= $base_url ?>/track.php" style="color: #cbd5e1;"><i class="fas fa-angle-right"></i> Track Complaint Status</a></li>
                        <li><a href="<?= $base_url ?>/login.php" style="color: #cbd5e1;"><i class="fas fa-angle-right"></i> Officer & Citizen Login</a></li>
                    </ul>
                </div>
                <div>
                    <h4 style="color: white; margin-bottom: 1rem; font-size: 1rem;">Emergency Contacts</h4>
                    <ul style="list-style: none; font-size: 0.88rem; display: flex; flex-direction: column; gap: 0.5rem;">
                        <li><i class="fas fa-phone-volume text-danger" style="color: #ef4444; width: 20px;"></i> Police Emergency: <strong>112 / 100</strong></li>
                        <li><i class="fas fa-female text-warning" style="color: #f59e0b; width: 20px;"></i> Women Helpline: <strong>1091 / 1090</strong></li>
                        <li><i class="fas fa-globe text-info" style="color: #06b6d4; width: 20px;"></i> Cyber Fraud Cell: <strong>1930</strong></li>
                        <li><i class="fas fa-ambulance text-success" style="color: #10b981; width: 20px;"></i> Ambulance: <strong>108</strong></li>
                    </ul>
                </div>
            </div>
            <div style="max-width: 1200px; margin: 0 auto; padding-top: 1.5rem; border-top: 1px solid rgba(255,255,255,0.08); text-align: center; font-size: 0.8rem; color: #64748b;">
                <p>&copy; <?= date('Y') ?> Crime Management System (CMS) - Law Enforcement & Citizen e-Governance Portal. All rights reserved.</p>
            </div>
        </footer>
    <?php endif; ?>
<?php endif; ?>

<!-- Chart.js CDN for Analytics & Crime Visualizations -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<!-- Main App Scripts -->
<script src="<?= $base_url ?>/assets/js/main.js"></script>

</body>
</html>
