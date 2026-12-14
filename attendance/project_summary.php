<?php
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/auth.php";
requireLogin();

$uid = currentUserId();
$project_id = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;
$projects = $conn->query("SELECT project_id, project_name FROM projects WHERE owner_id = $uid ORDER BY created_at DESC");

$rows = null;
$totalWages = 0;
$totalAdvance = 0;
$workerSummary = [];

if ($project_id > 0) {
    $stmt = $conn->prepare(
        "SELECT a.*, l.name AS worker_name, l.daily_rate, u.full_name AS recorded_by_name
         FROM attendance a
         JOIN labour l ON a.labour_id = l.labour_id
         LEFT JOIN users u ON a.recorded_by = u.user_id
         WHERE a.project_id = ? AND a.owner_id = $uid
         ORDER BY a.date DESC, a.created_at DESC"
    );
    $stmt->bind_param("i", $project_id);
    $stmt->execute();
    $rows = $stmt->get_result();

    $wageStmt = $conn->prepare(
        "SELECT a.status, a.advance_paid, l.daily_rate, l.name AS worker_name
         FROM attendance a JOIN labour l ON a.labour_id = l.labour_id
         WHERE a.project_id = ? AND a.owner_id = $uid"
    );
    $wageStmt->bind_param("i", $project_id);
    $wageStmt->execute();
    $wageResult = $wageStmt->get_result();
    while ($w = $wageResult->fetch_assoc()) {
        $worker = $w['worker_name'];
        if (!isset($workerSummary[$worker])) {
            $workerSummary[$worker] = ['present' => 0, 'half' => 0, 'absent' => 0, 'advance' => 0, 'rate' => $w['daily_rate']];
        }
        if ($w['status'] === 'Present') {
            $workerSummary[$worker]['present']++;
            $totalWages += $w['daily_rate'];
        } elseif ($w['status'] === 'Half Day') {
            $workerSummary[$worker]['half']++;
            $totalWages += $w['daily_rate'] / 2;
        } elseif ($w['status'] === 'Absent') {
            $workerSummary[$worker]['absent']++;
        }
        $workerSummary[$worker]['advance'] += $w['advance_paid'];
        $totalAdvance += $w['advance_paid'];
    }
}
?>
<?php include __DIR__ . "/../includes_header.php"; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h3><i class="bi bi-clipboard-data me-2"></i>Project Labour Summary</h3>
  <a href="record.php<?= $project_id ? '?project_id=' . $project_id : '' ?>" class="btn btn-primary"><i class="bi bi-plus me-2"></i>Mark Attendance</a>
</div>

<?php if (isset($_GET['added'])): ?>
  <div class="alert alert-success">Attendance recorded.</div>
<?php endif; ?>
<?php if (isset($_GET['deleted'])): ?>
  <div class="alert alert-success">Attendance record deleted.</div>
<?php endif; ?>
<?php if (isset($_GET['error'])): ?>
  <div class="alert alert-danger">Operation failed.</div>
<?php endif; ?>

<form method="GET" class="mb-4">
  <div class="row align-items-end g-3">
    <div class="col-md-6">
      <label class="form-label">Select Project</label>
      <select name="project_id" class="form-select" onchange="this.form.submit()">
        <option value="">-- Choose a project --</option>
        <?php while ($p = $projects->fetch_assoc()): ?>
          <option value="<?= $p['project_id'] ?>" <?= $p['project_id'] == $project_id ? 'selected' : '' ?>>
            <?= htmlspecialchars($p['project_name']) ?>
          </option>
        <?php endwhile; ?>
      </select>
    </div>
    <div class="col-md-3">
      <a href="view.php<?= $project_id ? '?project_id=' . $project_id : '' ?>" class="btn btn-outline-secondary w-100">
        <i class="bi bi-list-ul me-2"></i>Detailed Records
      </a>
    </div>
  </div>
</form>

<?php if ($project_id === 0): ?>
  <div class="alert alert-info">Choose a project above to see its attendance summary and labour costs.</div>
  <div class="row g-3">
    <div class="col-md-4">
      <div class="card p-4 text-center">
        <div class="stat-number" style="font-size:2.5rem;"><?= $conn->query("SELECT COUNT(*) c FROM projects WHERE owner_id = $uid AND status NOT IN ('Completed','Payment Completed')")->fetch_assoc()['c'] ?></div>
        <div class="stat-label">Active Projects</div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card p-4 text-center">
        <div class="stat-number" style="font-size:2.5rem;"><?= $conn->query("SELECT COUNT(*) c FROM labour WHERE owner_id = $uid")->fetch_assoc()['c'] ?></div>
        <div class="stat-label">Registered Workers</div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card p-4 text-center">
        <div class="stat-number" style="font-size:2.5rem;"><?= $conn->query("SELECT COUNT(*) c FROM attendance WHERE owner_id = $uid")->fetch_assoc()['c'] ?></div>
        <div class="stat-label">Total Attendance Records</div>
      </div>
    </div>
  </div>

<?php elseif ($rows->num_rows === 0): ?>
  <div class="alert alert-warning">No attendance marked yet for this project.</div>
  <div class="card p-4">
    <h5 class="mb-3">Quick Actions</h5>
    <a href="record.php?project_id=<?= $project_id ?>" class="btn btn-primary">Mark First Attendance</a>
  </div>

<?php else: ?>
  <div class="card p-3 mb-4">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr><th>Date</th><th>Worker</th><th>Status</th><th>Daily Rate</th><th>Advance Paid</th><th>Recorded By</th></tr>
        </thead>
        <tbody>
          <?php while ($a = $rows->fetch_assoc()): ?>
            <tr>
              <td><?= date("d M Y", strtotime($a['date'])) ?></td>
              <td><?= htmlspecialchars($a['worker_name']) ?></td>
              <td>
                <?php
                  $badge = $a['status'] === 'Present' ? 'success' : ($a['status'] === 'Half Day' ? 'warning' : 'secondary');
                  $icon = $a['status'] === 'Present' ? 'check-circle-fill' : ($a['status'] === 'Half Day' ? 'circle-half' : 'x-circle-fill');
                ?>
                <span class="badge text-bg-<?= $badge ?>"><i class="bi bi-<?= $icon ?> me-1"></i><?= $a['status'] ?></span>
              </td>
              <td>₹<?= number_format($a['daily_rate'], 2) ?></td>
              <td>₹<?= number_format($a['advance_paid'], 2) ?></td>
              <td>
                <small class="text-muted"><?= htmlspecialchars($a['recorded_by_name'] ?? '—') ?></small>
              </td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card p-3 mb-4">
    <h5 class="mb-3">Worker Attendance Summary</h5>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr><th>Worker</th><th>Present</th><th>Half Day</th><th>Absent</th><th>Total Days</th><th>Wages Earned</th><th>Advances Paid</th><th>Balance</th></tr>
        </thead>
        <tbody>
          <?php foreach ($workerSummary as $name => $data):
            $totalDays = $data['present'] + $data['half'] + $data['absent'];
            $wagesEarned = ($data['present'] * $data['rate']) + ($data['half'] * $data['rate'] / 2);
            $balance = $wagesEarned - $data['advance'];
          ?>
            <tr>
              <td><strong><?= htmlspecialchars($name) ?></strong></td>
              <td><span class="badge text-bg-success"><?= $data['present'] ?></span></td>
              <td><span class="badge text-bg-warning"><?= $data['half'] ?></span></td>
              <td><span class="badge text-bg-secondary"><?= $data['absent'] ?></span></td>
              <td><?= $totalDays ?></td>
              <td>₹<?= number_format($wagesEarned, 2) ?></td>
              <td>₹<?= number_format($data['advance'], 2) ?></td>
              <td class="<?= $balance >= 0 ? 'text-success' : 'text-danger' ?> fw-bold">₹<?= number_format($balance, 2) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card p-4 bg-light">
    <h5 class="mb-3">Project Labour Cost Summary</h5>
    <div class="row g-3">
      <div class="col-md-4">
        <div class="d-flex justify-content-between">
          <span>Total Wages Earned</span>
          <strong class="fs-5">₹<?= number_format($totalWages, 2) ?></strong>
        </div>
      </div>
      <div class="col-md-4">
        <div class="d-flex justify-content-between">
          <span>Total Advances Paid</span>
          <strong class="fs-5">₹<?= number_format($totalAdvance, 2) ?></strong>
        </div>
      </div>
      <div class="col-md-4">
        <div class="d-flex justify-content-between border-top pt-2 mt-2">
          <span>Balance Owed to Workers</span>
          <strong class="fs-4 <?= ($totalWages - $totalAdvance) >= 0 ? 'text-success' : 'text-danger' ?>">₹<?= number_format($totalWages - $totalAdvance, 2) ?></strong>
        </div>
      </div>
    </div>
    <div class="text-muted small mt-3">
      <i class="bi bi-info-circle me-1"></i>Use the "Total Wages Earned" figure as the Labour Cost when creating a quotation for this project.
    </div>
  </div>
<?php endif; ?>
<?php include __DIR__ . "/../includes_footer.php"; ?>