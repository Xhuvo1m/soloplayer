
<?php
require __DIR__ . '/app.php';

$done = false;
$error = '';

try {
    $count = (int) db()->query('SELECT COUNT(*) FROM admins')->fetchColumn();
} catch (Throwable $e) {
    $count = -1;
    $error = 'Database connection failed: ' . $e->getMessage();
}

if ($count > 0) {
    http_response_code(403);
    exit('Admin already exists. Delete install.php now.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $sent = $_POST['csrf'] ?? '';
    $stored = $_SESSION['csrf'] ?? '';

    if (
        !is_string($sent) ||
        !is_string($stored) ||
        $sent === '' ||
        $stored === '' ||
        !hash_equals($stored, $sent)
    ) {
        http_response_code(403);
        exit('Invalid request token. Please refresh and retry.');
    }

    $u = trim($_POST['username'] ?? '');
    $p = $_POST['password'] ?? '';
    $p2 = $_POST['confirm'] ?? '';

    if (strlen($u) < 4 || strlen($u) > 60) {
        $error = 'Username must be 4-60 characters.';
    } elseif (strlen($p) < 12) {
        $error = 'Password must be at least 12 characters.';
    } elseif ($p !== $p2) {
        $error = 'Passwords do not match.';
    } else {

        $pdo = db();

        try {
            $pdo->beginTransaction();

            $hash = password_hash($p, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare(
                'INSERT INTO admins (username, password_hash) VALUES (?, ?)'
            );

            $stmt->execute([$u, $hash]);

            // Six values for six SQL placeholders
            $seed = [
                ['free-panel', 'FREE PANEL', 'NEW PC PANEL · GUIDES & RESOURCES', '▣', 1, 1],
                ['free-bypass', 'FREE BYPASS', 'Setup guides and troubleshooting resources', '▣', 1, 2],
                ['emulator', 'EMULATOR', 'Working emulator setup guides', '▣', 1, 3],
                ['free-fire-apk', 'FREE FIRE APK', 'Official and safe app resources', '▣', 1, 4],
                ['error-fix', 'ERROR FIX', 'All error issue fixes and tutorials', '▣', 1, 5]
            ];

            $ins = $pdo->prepare(
                'INSERT INTO systems
                (slug, title, subtitle, icon, featured, sort_order)
                VALUES (?, ?, ?, ?, ?, ?)'
            );

            foreach ($seed as $s) {
                $ins->execute($s);
            }

            $pdo->commit();

            $done = true;
            unset($_SESSION['csrf']);

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $error = 'Database Error: ' . $e->getMessage();
        }
    }
}

?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Install SoloPlayer</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>

<main class="wrap">
<section class="details form">

<div class="verified">FIRST-TIME SETUP</div>

<h1>Create Admin</h1>

<?php if ($done): ?>

<p class="success">
Admin created successfully! Delete install.php from hosting, then sign in at admin.php.
</p>

<a class="btn" href="admin.php">Go to Admin Login</a>

<?php else: ?>

<?php if ($error): ?>
<p class="danger"><?= e($error) ?></p>
<?php endif; ?>

<p class="muted">
Create your private administrator account. Use a unique password of at least 12 characters.
</p>

<form method="post" action="install.php">

<input type="hidden" name="csrf" value="<?= e(csrf()) ?>">

<label>Admin username</label>
<input class="field" name="username" minlength="4" maxlength="60" required>

<label>Password</label>
<input class="field" type="password" name="password" minlength="12" required>

<label>Confirm password</label>
<input class="field" type="password" name="confirm" minlength="12" required>

<button class="primary" type="submit">Create Secure Admin</button>

</form>

<?php endif; ?>

</section>
</main>

</body>
</html>
