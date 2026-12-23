
<?php
require __DIR__ . '/app.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: text/plain; charset=utf-8');

    echo "POST SESSION TEST\n";
    echo "=================\n\n";

    echo "Session ID: " . session_id() . "\n";

    echo "Cookie received: ";
    echo isset($_COOKIE[session_name()]) ? "YES\n" : "NO\n";

    echo "Cookie Session ID: ";
    echo $_COOKIE[session_name()] ?? 'MISSING';
    echo "\n";

    echo "Current Session ID: " . session_id() . "\n";

    echo "Token received: ";
    echo !empty($_POST['csrf']) ? "YES\n" : "NO\n";

    echo "Token stored: ";
    echo !empty($_SESSION['csrf']) ? "YES\n" : "NO\n";

    echo "Token match: ";

    $sent = $_POST['csrf'] ?? '';
    $stored = $_SESSION['csrf'] ?? '';

    echo (
        is_string($sent) &&
        is_string($stored) &&
        $sent !== '' &&
        $stored !== '' &&
        hash_equals($stored, $sent)
    ) ? "YES\n" : "NO\n";

    exit;
}

$token = csrf();
?>

<h2>CSRF Session Test</h2>

<form method="post" action="csrf-test.php">
    <input type="hidden" name="csrf" value="<?= e($token) ?>">
    <button type="submit">Test CSRF</button>
</form>
