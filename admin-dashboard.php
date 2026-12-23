
<?php
require __DIR__ . '/app.php';
admin_required();

$pdo = db();

$stats = [
    'systems' => (int)$pdo->query("SELECT COUNT(*) FROM systems")->fetchColumn(),
    'resources' => (int)$pdo->query("SELECT COUNT(*) FROM resources")->fetchColumn(),
    'reports' => (int)$pdo->query("SELECT COUNT(*) FROM reports")->fetchColumn(),
    'new_reports' => (int)$pdo->query("SELECT COUNT(*) FROM reports WHERE status='NEW'")->fetchColumn()
];

$recentReports = $pdo->query(
    "SELECT id, name, email, message, status, created_at
     FROM reports ORDER BY id DESC LIMIT 5"
)->fetchAll();

$systems = $pdo->query(
    "SELECT id, title, slug, status, featured
     FROM systems ORDER BY sort_order ASC, id DESC LIMIT 8"
)->fetchAll();

header_html('Admin Dashboard');
?>

<style>
.admin-wrap{padding:25px 0 50px}
.admin-head{display:flex;justify-content:space-between;align-items:center;gap:15px;flex-wrap:wrap;margin-bottom:25px}
.admin-head h1{margin:0;font-size:28px}
.admin-head p{color:#9aa7c5;margin:7px 0 0}
.admin-actions{display:flex;gap:10px;flex-wrap:wrap}
.admin-btn{display:inline-block;padding:10px 16px;border-radius:9px;background:#171f38;color:#fff;text-decoration:none;border:1px solid #303c5c;font-size:13px}
.admin-btn.primary{background:#7655ee;border-color:#7655ee}
.admin-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:15px;margin-bottom:25px}
.admin-card{background:#10182b;border:1px solid #25314c;border-radius:14px;padding:20px}
.admin-card small{color:#9aa7c5}
.admin-number{font-size:30px;font-weight:800;margin-top:10px}
.admin-section{background:#10182b;border:1px solid #25314c;border-radius:14px;padding:20px;margin-bottom:20px;overflow-x:auto}
.admin-section h2{font-size:18px;margin:0 0 18px}
.admin-table{width:100%;border-collapse:collapse;min-width:500px}
.admin-table th,.admin-table td{padding:12px;text-align:left;border-bottom:1px solid #25314c;font-size:13px}
.admin-table th{color:#9aa7c5}
.admin-status{display:inline-block;padding:5px 9px;border-radius:20px;background:#173d32;color:#6ee7b7;font-size:11px}
.admin-status.new{background:#49351b;color:#facc75}
.admin-empty{color:#9aa7c5;padding:15px 0}
.admin-menu{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:22px}
.admin-menu a{color:#dce4ff;text-decoration:none;background:#151f36;padding:11px 15px;border:1px solid #293653;border-radius:9px;font-size:13px}
.admin-menu a:hover{background:#7655ee}
@media(max-width:800px){.admin-grid{grid-template-columns:repeat(2,1fr)}}
@media(max-width:450px){.admin-grid{grid-template-columns:1fr}.admin-section{padding:14px}}
</style>

<div class="admin-wrap">

    <div class="admin-head">
        <div>
            <h1>Admin Dashboard</h1>
            <p>Welcome back, <?= e($_SESSION['admin_user'] ?? 'Administrator') ?>.</p>
        </div>

        <div class="admin-actions">
            <a class="admin-btn" href="index.php">View Website ↗</a>
            <a class="admin-btn primary" href="admin-logout.php">Logout</a>
        </div>
    </div>

    <div class="admin-menu">
        <a href="#overview">Overview</a>
        <a href="#systems">Systems</a>
        <a href="#reports">Reports</a>
        <a href="admin-systems.php">Manage Systems</a>
        <a href="admin-resources.php">Manage Resources</a>
        <a href="admin-settings.php">Website Settings</a>
    </div>

    <div id="overview" class="admin-grid">

        <div class="admin-card">
            <small>Total Systems</small>
            <div class="admin-number"><?= $stats['systems'] ?></div>
        </div>

        <div class="admin-card">
            <small>Total Resources</small>
            <div class="admin-number"><?= $stats['resources'] ?></div>
        </div>

        <div class="admin-card">
            <small>Total Reports</small>
            <div class="admin-number"><?= $stats['reports'] ?></div>
        </div>

        <div class="admin-card">
            <small>New Reports</small>
            <div class="admin-number"><?= $stats['new_reports'] ?></div>
        </div>

    </div>

    <section id="systems" class="admin-section">
        <h2>Systems Overview</h2>

        <?php if (!$systems): ?>
            <p class="admin-empty">No systems added yet.</p>
        <?php else: ?>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>System</th>
                        <th>Slug</th>
                        <th>Status</th>
                        <th>Featured</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($systems as $system): ?>
                    <tr>
                        <td><?= e($system['title']) ?></td>
                        <td><?= e($system['slug']) ?></td>
                        <td><?= e($system['status']) ?></td>
                        <td><?= $system['featured'] ? 'Yes' : 'No' ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

    <section id="reports" class="admin-section">
        <h2>Recent Reports</h2>

        <?php if (!$recentReports): ?>
            <p class="admin-empty">No reports received yet.</p>
        <?php else: ?>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Message</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentReports as $report): ?>
                    <tr>
                        <td><?= e($report['name']) ?></td>
                        <td><?= e($report['email']) ?></td>
                        <td><?= e(mb_strimwidth($report['message'], 0, 55, '...')) ?></td>
                        <td>
                            <span class="admin-status <?= $report['status'] === 'NEW' ? 'new' : '' ?>">
                                <?= e($report['status']) ?>
                            </span>
                        </td>
                        <td><?= e($report['created_at']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

</div>

<?php footer_html(); ?>
