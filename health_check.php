<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h1>System Health Check</h1>";

echo "<h2>1. PHP Basic</h2>";
echo "PHP Version: " . phpversion() . "<br>";
echo "Status: OK<br>";

echo "<h2>2. Database Connection</h2>";
try {
    require_once 'db/config.php';
    if ($pdo) {
        echo "PDO Object: Created<br>";
        echo "Status: Connected<br>";
    } else {
        echo "Status: PDO is null<br>";
    }
} catch (Throwable $e) {
    echo "Status: FAILED - " . $e->getMessage() . "<br>";
}

echo "<h2>3. Session Check</h2>";
try {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
        echo "Session started.<br>";
    } else {
        echo "Session already active.<br>";
    }
    $_SESSION['health_check'] = 'ok';
    echo "Session write: OK<br>";
} catch (Throwable $e) {
    echo "Session Status: FAILED - " . $e->getMessage() . "<br>";
}

echo "<h2>4. File Integrity</h2>";
$login_path = __DIR__ . '/login.php';
if (file_exists($login_path)) {
    echo "login.php exists. Size: " . filesize($login_path) . " bytes<br>";
    // Check for syntax error via lint
    $output = shell_exec('php -l ' . escapeshellarg($login_path));
    echo "Syntax Check: " . htmlspecialchars($output) . "<br>";
} else {
    echo "login.php: MISSING<br>";
}
?>