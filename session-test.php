
<?php
session_start();

if (isset($_GET['check'])) {
    echo '<h2>Session Check</h2>';
    echo 'Session ID: ' . session_id() . '<br>';
    echo 'Session Value: ' . ($_SESSION['test'] ?? 'NOT FOUND');
} else {
    $_SESSION['test'] = 'WORKING';
    echo 'Session created successfully.<br>';
    echo '<a href="session-test.php?check=1">Check Session</a>';
}
