
<?php

$configFile = __DIR__ . '/config.php';

if (!is_file($configFile)) {
    http_response_code(503);
    exit('Setup not complete. Upload config.php first, then visit /install.php.');
}

$config = require $configFile;

/*
|--------------------------------------------------------------------------
| SESSION CONFIGURATION
|--------------------------------------------------------------------------
*/

if (session_status() === PHP_SESSION_NONE) {

    session_name($config['session_name'] ?? 'soloplayer_admin');

    $isHttps = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
    );

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'secure' => $isHttps,
        'samesite' => 'Lax'
    ]);

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');

    session_start();
}

/*
|--------------------------------------------------------------------------
| DATABASE CONNECTION
|--------------------------------------------------------------------------
*/

function db(): PDO {

    static $pdo = null;
    global $config;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . $config['db_host']
        . ';dbname=' . $config['db_name']
        . ';charset=utf8mb4';

    $pdo = new PDO(
        $dsn,
        $config['db_user'],
        $config['db_pass'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );

    return $pdo;
}

/*
|--------------------------------------------------------------------------
| HTML ESCAPE
|--------------------------------------------------------------------------
*/

function e(?string $v): string {

    return htmlspecialchars(
        (string)$v,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

/*
|--------------------------------------------------------------------------
| CSRF TOKEN GENERATION
|--------------------------------------------------------------------------
*/

function csrf(): string {

    if (
        !isset($_SESSION['csrf']) ||
        !is_string($_SESSION['csrf']) ||
        strlen($_SESSION['csrf']) !== 64
    ) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf'];
}

/*
|--------------------------------------------------------------------------
| CSRF TOKEN VERIFICATION
|--------------------------------------------------------------------------
*/

function check_csrf(): void {

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }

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

        exit(
            'Invalid request token. Please refresh the page and retry.'
        );
    }
}

/*
|--------------------------------------------------------------------------
| ADMIN AUTHENTICATION
|--------------------------------------------------------------------------
*/

function admin_required(): void {

    if (empty($_SESSION['admin_id'])) {

        header('Location: admin.php');
        exit;
    }
}

/*
|--------------------------------------------------------------------------
| DATABASE SETTINGS
|--------------------------------------------------------------------------
*/

function setting(string $key, string $default = ''): string {

    $q = db()->prepare(
        'SELECT setting_value FROM site_settings WHERE setting_key=?'
    );

    $q->execute([$key]);

    $v = $q->fetchColumn();

    return $v === false ? $default : (string)$v;
}

/*
|--------------------------------------------------------------------------
| BASE URL
|--------------------------------------------------------------------------
*/

function base_url(): string {

    global $config;

    if (!empty($config['base_url'])) {
        return rtrim($config['base_url'], '/');
    }

    $https = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
    );

    $scheme = $https ? 'https' : 'http';

    return $scheme . '://'
        . ($_SERVER['HTTP_HOST'] ?? 'localhost')
        . rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/');
}

/*
|--------------------------------------------------------------------------
| REDIRECT
|--------------------------------------------------------------------------
*/

function redirect(string $to): never {

    header('Location: ' . $to);
    exit;
}

/*
|--------------------------------------------------------------------------
| URL VALIDATION
|--------------------------------------------------------------------------
*/

function valid_http_url(string $url): bool {

    if ($url === '') {
        return true;
    }

    if (filter_var($url, FILTER_VALIDATE_URL) === false) {
        return false;
    }

    return in_array(
        strtolower((string)parse_url($url, PHP_URL_SCHEME)),
        ['http', 'https'],
        true
    );
}

/*
|--------------------------------------------------------------------------
| HTML HEADER
|--------------------------------------------------------------------------
*/

function header_html(string $title): void {

    ?>
    <!doctype html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <meta name="theme-color" content="#080d1b">

        <title><?= e($title) ?> · SoloPlayer</title>

        <link rel="stylesheet" href="assets/style.css">
    </head>

    <body>

    <header class="top">

        <a class="brand" href="index.php">
            <span class="brandmark">S</span>

            <span>
                SoloPlayer
                <small>COMMUNITY RESOURCES</small>
            </span>
        </a>

        <nav>
            <a href="index.php">Home</a>
            <a href="index.php#systems">Systems</a>
            <a href="report.php">Report</a>

            <a
                class="navpill"
                href="<?= e(setting('discord_url', '#')) ?>"
                target="_blank"
                rel="noopener"
            >
                Discord ↗
            </a>
        </nav>

    </header>

    <main class="wrap">

    <?php
}

/*
|--------------------------------------------------------------------------
| HTML FOOTER
|--------------------------------------------------------------------------
*/

function footer_html(): void {

    ?>

    </main>

    <footer>
        SoloPlayer · Community resource hub

        <span>
            Independent project · Not affiliated with any game publisher
        </span>
    </footer>

    </body>
    </html>

    <?php
}
