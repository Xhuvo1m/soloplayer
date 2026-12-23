
<?php
require __DIR__ . '/app.php';
admin_required();

$pdo = db();
$error = '';
$success = '';

function save_site_setting(PDO $pdo, string $key, string $value): void {
    $check = $pdo->prepare(
        'SELECT COUNT(*) FROM site_settings WHERE setting_key = ?'
    );
    $check->execute([$key]);

    if ((int)$check->fetchColumn() > 0) {
        $stmt = $pdo->prepare(
            'UPDATE site_settings SET setting_value = ? WHERE setting_key = ?'
        );
        $stmt->execute([$value, $key]);
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?)'
        );
        $stmt->execute([$key, $value]);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    try {
        $name = trim($_POST['site_name'] ?? '');
        $tagline = trim($_POST['tagline'] ?? '');
        $discord = trim($_POST['discord_url'] ?? '');
        $color = trim($_POST['theme_color'] ?? '#7655ee');

        if ($name === '' || strlen($name) > 100) {
            throw new RuntimeException('Website name is required (max 100 characters).');
        }

        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
            throw new RuntimeException('Invalid theme color.');
        }

        if (!valid_http_url($discord) && $discord !== '') {
            throw new RuntimeException('Invalid Discord URL.');
        }

        $pdo->beginTransaction();

        save_site_setting($pdo, 'site_name', $name);
        save_site_setting($pdo, 'tagline', $tagline);
        save_site_setting($pdo, 'discord_url', $discord);
        save_site_setting($pdo, 'theme_color', $color);

        if (
            isset($_FILES['logo']) &&
            $_FILES['logo']['error'] !== UPLOAD_ERR_NO_FILE
        ) {
            $file = $_FILES['logo'];

            if ($file['error'] !== UPLOAD_ERR_OK) {
                throw new RuntimeException('Logo upload failed.');
            }

            if ($file['size'] > 2 * 1024 * 1024) {
                throw new RuntimeException('Logo must be smaller than 2 MB.');
            }

            $imageInfo = getimagesize($file['tmp_name']);

            if (
                !$imageInfo ||
                $imageInfo['mime'] !== 'image/png'
            ) {
                throw new RuntimeException('Please upload a valid PNG logo.');
            }

            $assets = __DIR__ . '/assets';

            if (!is_dir($assets) || !is_writable($assets)) {
                throw new RuntimeException('Assets folder is not writable.');
            }

            $target = $assets . '/logo.png';

            if (!move_uploaded_file($file['tmp_name'], $target)) {
                throw new RuntimeException('Could not save logo file.');
            }

            save_site_setting($pdo, 'logo_path', 'assets/logo.png');
        }

        $pdo->commit();
        $success = 'Website settings saved successfully!';

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $error = $e->getMessage();
    }
}

header_html('Website Settings');

$name = setting('site_name', 'SoloPlayer');
$tagline = setting('tagline', 'COMMUNITY RESOURCES');
$discord = setting('discord_url', '');
$color = setting('theme_color', '#7655ee');
$logo = setting('logo_path', '');

?>

<style>
.settings-wrap{max-width:850px;margin:30px auto 60px}
.settings-card{background:#10182b;border:1px solid #25314c;border-radius:15px;padding:25px;margin-bottom:20px}
.settings-card h2{font-size:19px;margin:0 0 20px}
.settings-field{display:block;width:100%;padding:13px;margin:8px 0 18px;background:#080d1b;border:1px solid #303c5c;border-radius:9px;color:white}
.settings-label{font-size:13px;color:#cbd5e1}
.settings-button{background:#7655ee;color:white;border:0;padding:13px 20px;border-radius:9px;cursor:pointer;font-weight:bold}
.settings-preview{max-width:160px;max-height:120px;object-fit:contain;background:#080d1b;border:1px solid #303c5c;border-radius:10px;padding:10px}
.settings-msg{padding:13px;border-radius:9px;margin-bottom:15px}
.settings-success{background:#173d32;color:#6ee7b7}
.settings-error{background:#492126;color:#ffaaaa}
</style>

<div class="settings-wrap">

    <h1>Website Settings</h1>
    <p class="muted">Manage your SoloPlayer website from this page.</p>

    <?php if ($success): ?>
        <p class="settings-msg settings-success"><?= e($success) ?></p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p class="settings-msg settings-error"><?= e($error) ?></p>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data">

        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">

        <section class="settings-card">
            <h2>Logo Management</h2>

            <?php if ($logo && is_file(__DIR__ . '/' . $logo)): ?>
                <p><img class="settings-preview" src="<?= e($logo) ?>?v=<?= time() ?>" alt="Current logo"></p>
            <?php else: ?>
                <p class="muted">No logo uploaded yet.</p>
            <?php endif; ?>

            <label class="settings-label">Upload New Logo (PNG, max 2 MB)</label>
            <input class="settings-field" type="file" name="logo" accept="image/png">
        </section>

        <section class="settings-card">
            <h2>Website Identity</h2>

            <label class="settings-label">Website Name</label>
            <input class="settings-field" name="site_name" maxlength="100" value="<?= e($name) ?>" required>

            <label class="settings-label">Tagline</label>
            <input class="settings-field" name="tagline" maxlength="150" value="<?= e($tagline) ?>">

            <label class="settings-label">Discord Invite URL</label>
            <input class="settings-field" type="url" name="discord_url" value="<?= e($discord) ?>">
        </section>

        <section class="settings-card">
            <h2>Design Settings</h2>

            <label class="settings-label">Theme Primary Color</label>
            <input class="settings-field" type="color" name="theme_color" value="<?= e($color) ?>">
        </section>

        <button class="settings-button" type="submit">Save All Settings</button>

        <a class="admin-btn" href="admin-dashboard.php">Back to Dashboard</a>

    </form>

</div>

<?php footer_html(); ?>
