
<?php
require __DIR__ . '/app.php';

header('Content-Type: text/plain; charset=utf-8');

echo "COOKIE DIAGNOSTIC\n";
echo "=================\n\n";

echo "PHP Version: " . PHP_VERSION . "\n";
echo "Session Name: " . session_name() . "\n";
echo "Session ID: " . session_id() . "\n";
echo "Session Status: " . session_status() . "\n";
echo "Session Save Path: " . session_save_path() . "\n";
echo "HTTPS: " . (
    (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    ? 'YES' : 'NO'
) . "\n";

echo "\nCOOKIE PARAMS:\n";
print_r(session_get_cookie_params());

echo "\nSESSION DATA:\n";
print_r($_SESSION);

echo "\nCOOKIE DATA:\n";
print_r($_COOKIE);

echo "\nRESPONSE HEADERS:\n";
print_r(headers_list());

echo "\n";
echo '<a href="cookie-debug.php">Refresh</a>';
