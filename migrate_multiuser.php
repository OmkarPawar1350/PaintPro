<?php
require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/config/auth.php";
requireLogin();

if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(16)); }

$tables = ['customers', 'projects', 'materials', 'labour', 'expenses', 'payments', 'measurements', 'quotations'];
$messages = [];
$errors = [];

function columnExists($conn, $table, $column) {
    $stmt = $conn->prepare("SELECT COUNT(*) c FROM information_schema.COLUMNS
                            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
    $stmt->bind_param("ss", $table, $column);
    $stmt->execute();
    return (int)$stmt->get_result()->fetch_assoc()['c'] > 0;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        $errors[] = "Session expired. Please reload the page and try again.";
    } elseif (($_POST['action'] ?? '') === 'migrate') {
        try {
            $uid = currentUserId();
            foreach ($tables as $t) {
                if (!columnExists($conn, $t, 'owner_id')) {
                    $conn->query("ALTER TABLE `$t` ADD COLUMN owner_id INT NULL, ADD INDEX idx_{$t}_owner (owner_id)");
                    $messages[] = "Added owner column to $t.";
                }
                $stmt = $conn->prepare("UPDATE `$t` SET owner_id = ? WHERE owner_id IS NULL");
                $stmt->bind_param("i", $uid);
                $stmt->execute();
                $messages[] = "Assigned " . $stmt->affected_rows . " existing row(s) in $t to your account.";
            }

            // Attendance table - add recorded_by if missing
            if (!columnExists($conn, 'attendance', 'recorded_by')) {
                $conn->query("ALTER TABLE `attendance` ADD COLUMN recorded_by INT NULL");
                $conn->query("ALTER TABLE `attendance` ADD FOREIGN KEY (recorded_by) REFERENCES users(user_id) ON DELETE SET NULL");
                $messages[] = "Added recorded_by column to attendance.";
            }

            // Add business_name to users if missing
            if (!columnExists($conn, 'users', 'business_name')) {
                $conn->query("ALTER TABLE users ADD COLUMN business_name VARCHAR(150) NULL");
                $messages[] = "Added business name to users.";
            }
            $biz = trim($_POST['business_name'] ?? '');
            if ($biz !== '') {
                $stmt = $conn->prepare("UPDATE users SET business_name = ? WHERE user_id = ?");
                $stmt->bind_param("si", $biz, $uid);
                $stmt->execute();
                $_SESSION['business_name'] = $biz;
                $messages[] = "Your business name is now: " . $biz;
            }
            $messages[] = "Done. Now DELETE migrate_multiuser.php from the server.";
        } catch (Throwable $e) {
            $errors[] = "Something went wrong: " . $e->getMessage();
        }
    } elseif (($_POST['action'] ?? '') === 'delete_demo') {
        try {
            $uid = currentUserId();
            $stmt = $conn->prepare("DELETE FROM users WHERE username IN ('admin','manager','user') AND user_id <> ?");
            $stmt->bind_param("i", $uid);
            $stmt->execute();
            $messages[] = "Removed " . $stmt->affected_rows . " demo account(s).";
        } catch (Throwable $e) {
            $errors[] = "Something went wrong: " . $e->getMessage();
        }
    }
}

$uid = currentUserId();
$status = [];
foreach ($tables as $t) {
    $has = columnExists($conn, $t, 'owner_id');
    $orphans = $has
        ? (int)$conn->query("SELECT COUNT(*) c FROM `$t` WHERE owner_id IS NULL")->fetch_assoc()['c']
        : (int)$conn->query("SELECT COUNT(*) c FROM `$t`")->fetch_assoc()['c'];
    $status[$t] = ['has' => $has, 'orphans' => $orphans];
}
$demoUsers = [];
$res = $conn->query("SELECT user_id, username, full_name FROM users WHERE username IN ('admin','manager','user')");
while ($r = $res->fetch_assoc()) { $demoUsers[] = $r; }
$iAmDemo = false;
foreach ($demoUsers as $d) { if ((int)$d['user_id'] === $uid) $iAmDemo = true; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>One-time setup - PaintPro AI</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:wght@600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<style>
  body { font-family: 'Inter', sans-serif; background: #F5F5F4; }
  h1, h2, h3, h4, h5 { font-family: 'Fraunces', serif; }
  .card { border-radius: 16px; border: 1px solid #E7E5E4; box-shadow: 0 4px 20px rgba(0,0,0,0.04); }
  .form-control, .form-select { border-radius: 8px; border: 2px solid #E7E5E4; }
  .form-control:focus, .form-select:focus { border-color: #D97706; box-shadow: 0 0 0 4px rgba(217, 119, 6, 0.1); }
  .btn { border-radius: 8px; font-weight: 600; }
  .btn-primary { background: #D97706; border-color: #D97706; }
  .btn-primary:hover { background: #B45309; border-color: #B45309; }
</style>
</head>
<body class="bg-light">
<div class="container py-5" style="max-width:720px;">
  <div class="text-center mb-4">
    <div style="width:64px; height:64px; border-radius:16px; background:#FEF3C7; color:#D97706; display:inline-flex; align-items:center; justify-content:center; font-size:2rem; margin-bottom:16px;">
      <i class="bi bi-gear-fill"></i>
    </div>
    <h3 class="mb-1">One-time Setup: Private Data</h3>
    <p class="text-muted">You are logged in as <strong><?= htmlspecialchars($_SESSION['username']) ?></strong>. All your existing data will be assigned to your account.</p>
  </div>

  <?php foreach ($errors as $m): ?><div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-2"></i><?= htmlspecialchars($m) ?></div><?php endforeach; ?>
  <?php foreach ($messages as $m): ?><div class="alert alert-success"><i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($m) ?></div><?php endforeach; ?>

  <?php if ($iAmDemo): ?>
    <div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-2"></i>You are logged in with a demo account. Create your own account on the <a href="/paintpro/signup.php" class="alert-link">sign-up page</a>, log in with it, and run this page again.</div>
  <?php endif; ?>

  <div class="card p-4 mb-4">
    <h5 class="mb-3"><i class="bi bi-shield-lock me-2"></i>Step 1: Make Data Private</h5>
    <p class="text-muted mb-4">This adds an <code>owner_id</code> column to each table and assigns all existing rows to you.</p>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-4">
        <thead class="table-light">
          <tr><th>Table</th><th>Owner Column</th><th>Rows Without Owner</th></tr>
        </thead>
        <tbody>
        <?php foreach ($status as $t => $s): ?>
          <tr>
            <td><strong><?= $t ?></strong></td>
            <td><?= $s['has'] ? '<span class="badge text-bg-success">Added</span>' : '<span class="badge text-bg-warning">Pending</span>' ?></td>
            <td><?= $s['orphans'] ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <form method="POST">
      <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
      <input type="hidden" name="action" value="migrate">
      <div class="mb-3">
        <label class="form-label">Your Business Name (shown on quotations)</label>
        <input type="text" name="business_name" class="form-control" value="Satish Pawar Enterprises" placeholder="Enter your business name">
      </div>
      <button type="submit" class="btn btn-primary btn-lg" <?= $iAmDemo ? 'disabled' : '' ?>>
        <i class="bi bi-play-fill me-2"></i>Run Setup
      </button>
    </form>
  </div>

  <div class="card p-4 mb-4">
    <h5 class="mb-3"><i class="bi bi-person-x me-2"></i>Step 2: Remove Demo Accounts</h5>
    <?php if (!$demoUsers): ?>
      <p class="mb-0 text-success"><i class="bi bi-check-circle me-2"></i>No demo accounts found.</p>
    <?php else: ?>
      <p class="mb-3">These accounts use the public password <code>admin123</code>. Anyone could log in with them:</p>
      <p class="fw-bold"><?= htmlspecialchars(implode(', ', array_column($demoUsers, 'username'))) ?></p>
      <form method="POST" onsubmit="return confirm('Delete the demo accounts? This cannot be undone.');">
        <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
        <input type="hidden" name="action" value="delete_demo">
        <button type="submit" class="btn btn-danger" <?= $iAmDemo ? 'disabled' : '' ?>>
          <i class="bi bi-trash me-2"></i>Delete Demo Accounts
        </button>
      </form>
    <?php endif; ?>
  </div>

  <div class="alert alert-info">
    <i class="bi bi-info-circle me-2"></i>When both steps are done, delete <code>migrate_multiuser.php</code> from your server for security.
  </div>
  <a href="/paintpro/index.php" class="btn btn-outline-secondary"><i class="bi bi-speedometer2 me-2"></i>Go to Dashboard</a>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>