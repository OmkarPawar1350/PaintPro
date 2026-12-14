<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>PaintPro AI Debug</title>';
echo '<style>body{font-family:system-ui,-apple-system,sans-serif;background:#F5F5F4;color:#1C1917;padding:20px;line-height:1.6;}
.box{max-width:700px;margin:0 auto;background:#fff;border:1px solid #E7E5E4;border-radius:12px;padding:28px;}
h1{font-size:1.4rem;margin-top:0;}code{background:#F5F5F4;padding:2px 6px;border-radius:4px;font-family:monospace;}
.ok{color:#166534;} .bad{color:#991B1B;} table{border-collapse:collapse;width:100%;margin-top:12px;}
th,td{border:1px solid #E7E5E4;padding:8px 10px;text-align:left;}th{background:#F5F5F4;}</style>';
echo '</head><body><div class="box"><h1>PaintPro AI Debug Report</h1>';

echo '<h3 style="margin-bottom:8px;">Database Configuration</h3>';
echo '<table><tr><th>Setting</th><th>Value</th></tr>';
echo '<tr><td>DB_HOST</td><td><code>sql210.infinityfree.com</code></td></tr>';
echo '<tr><td>DB_USER</td><td><code>if0_43270070</code></td></tr>';
echo '<tr><td>DB_PASS</td><td><code>(hidden)</code></td></tr>';
echo '<tr><td>DB_NAME</td><td><code>if0_43270070_PaintProAI</code></td></tr>';
echo '</table>';

echo '<h3 style="margin-bottom:8px;">Connection Test</h3>';
try {
    require_once 'config/db.php';
    if ($conn && $conn->connect_errno) {
        echo '<p class="bad">❌ Connection failed: ' . htmlspecialchars($conn->connect_error) . '</p>';
    } elseif ($conn) {
        echo '<p class="ok">✅ Connected successfully!</p>';
        $res = $conn->query("SELECT COUNT(*) AS c FROM users");
        echo '<p>Users table exists, row count: ' . ($res ? $res->fetch_assoc()['c'] : 'unknown') . '</p>';
        $conn->close();
    } else {
        echo '<p class="bad">❌ Connection object is null.</p>';
    }
} catch (Throwable $e) {
    echo '<p class="bad">❌ Exception: ' . htmlspecialchars($e->getMessage()) . '</p>';
}
echo '</div></body></html>';
