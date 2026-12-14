<?php
// ============================================================
// Database connection — PaintPro AI
// Edit these values to match your MySQL setup
// ============================================================

// Show real errors while setting up. Set to false once everything works.
define('PAINTPRO_DEBUG', true);

if (PAINTPRO_DEBUG) {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);
}

// PHP 8.1+ makes mysqli throw exceptions by default, which turns any
// connection problem into a blank HTTP 500 page instead of a message.
// Turn that off so we can report problems clearly.
if (function_exists('mysqli_report')) {
    mysqli_report(MYSQLI_REPORT_OFF);
}

$DB_HOST = "sql210.infinityfree.com";
$DB_USER = "if0_43270070";
$DB_PASS = "Omkar3350";
$DB_NAME = "if0_43270070_PaintProAI";

$conn = null;
$db_error = "";

try {
    $conn = @new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
    if ($conn->connect_errno) {
        $db_error = $conn->connect_error;
        $conn = null;
    }
} catch (Throwable $e) {
    $db_error = $e->getMessage();
    $conn = null;
}

if (!$conn) {
    http_response_code(503);
    echo '<!DOCTYPE html><html><head><meta charset="UTF-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>Database unavailable</title>';
    echo '<style>body{font-family:system-ui,-apple-system,sans-serif;background:#F5F5F4;color:#1C1917;';
    echo 'margin:0;padding:40px 20px;line-height:1.6}';
    echo '.box{max-width:640px;margin:0 auto;background:#fff;border:1px solid #E7E5E4;';
    echo 'border-radius:12px;padding:32px}h1{font-size:1.35rem;margin:0 0 16px}';
    echo 'code{background:#F5F5F4;padding:2px 6px;border-radius:4px;font-size:.9em}';
    echo '.err{background:#FEF2F2;border-left:4px solid #DC2626;padding:12px 16px;';
    echo 'border-radius:6px;color:#991B1B;font-family:monospace;font-size:.85rem;';
    echo 'overflow-wrap:anywhere}ul{padding-left:20px}li{margin-bottom:8px}</style>';
    echo '</head><body><div class="box">';
    echo '<h1>Database connection failed</h1>';
    echo '<p>The site cannot reach its database right now. Nothing is broken in the pages themselves.</p>';
    if ($db_error !== '') {
        echo '<div class="err">' . htmlspecialchars($db_error) . '</div>';
    }
    echo '<p><strong>Check the following:</strong></p><ul>';
    echo '<li>Open <code>config/db.php</code> and confirm the host, username, password and database name match your hosting control panel exactly.</li>';
    echo '<li>On InfinityFree the host is usually <code>sqlXXX.infinityfree.com</code> and the database name includes your account prefix.</li>';
    echo '<li>Make sure the database still exists and has not been suspended for inactivity.</li>';
    echo '<li>Run <code>debug.php</code> for a full report.</li>';
    echo '</ul></div></body></html>';
    exit;
}

if (!empty($conn->connect_error)) {
    die('Database connection failed: ' . htmlspecialchars($conn->connect_error));
}

$conn->set_charset('utf8mb4');
