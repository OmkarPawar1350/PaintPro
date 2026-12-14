<?php require_once __DIR__ . "/../config/db.php"; ?>
<?php include __DIR__ . "/../includes_header.php"; ?>

<?php
$project_id = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;
$projects = $conn->query("SELECT project_id, project_name FROM projects ORDER BY created_at DESC");

$rows = null;
$totalWages = 0;
$totalAdvance = 0;

if ($project_id > 0) {
    $stmt = $conn->prepare(
        "SELECT a.*, l.name AS worker_name, l.daily_rate
         FROM attendance a JOIN labour l ON a.labour_id = l.labour_id
         WHERE a.project_id = ? ORDER BY a.date DESC"
    );
    $stmt->bind_param("i", $project_id);
    $stmt->execute();
    $rows = $stmt->get_result();

    // Compute wages in PHP: Present = full rate, Half Day = half rate, Absent = 0
    $wageStmt = $conn->prepare(
        "SELECT a.status, l.daily_rate, a.advance_paid
         FROM attendance a JOIN labour l ON a.labour_id = l.labour_id
         WHERE a.project_id = ?"
    );
    $wageStmt->bind_param("i", $project_id);
    $wageStmt->execute();
    $wageResult = $wageStmt->get_result();
    while ($w = $wageResult->fetch_assoc()) {
        if ($w['status'] === 'Present') $totalWages += $w['daily_rate'];
        elseif ($w['status'] === 'Half Day') $totalWages += $w['daily_rate'] / 2;
        $totalAdvance += $w['advance_paid'];
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h3>Attendance & Labour Cost</h3>
  <a href="attendance.php<?= $project_id ? '?project_id=' . $project_id : '' ?>" class="btn btn-primary">+ Mark Attendance</a>
</div>

<?php if (isset($_GET['added'])): ?>
  <div class="alert alert-success">Attendance recorded.</div>
<?php endif; ?>

<form method="GET" class="mb-3">
  <label class="form-label">Select Project</label>
  <select name="project_id" class="form-select" style="max-width:400px" onchange="this.form.submit()">
    <option value="">-- Choose a project --</option>
    <?php while ($p = $projects->fetch_assoc()): ?>
      <option value="<?= $p['project_id'] ?>" <?= $p['project_id'] == $project_id ? 'selected' : '' ?>>
        <?= htmlspecialchars($p['project_name']) ?>
      </option>
    <?php endwhile; ?>
  </select>
</form>

<?php if ($project_id === 0): ?>
  <div class="alert alert-info">Choose a project above to see its attendance log.</div>
<?php elseif ($rows->num_rows === 0): ?>
  <div class="alert alert-warning">No attendance marked yet for this project.</div>
<?php else: ?>

<div class="card p-3 mb-3">
  <table class="table table-hover align-middle">
    <thead>
      <tr><th>Date</th><th>Worker</th><th>Status</th><th>Daily Rate</th><th>Advance Paid</th></tr>
    </thead>
    <tbody>
      <?php while ($a = $rows->fetch_assoc()): ?>
        <tr>
          <td><?= date("d M Y", strtotime($a['date'])) ?></td>
          <td><?= htmlspecialchars($a['worker_name']) ?></td>
          <td>
            <?php
              $badge = $a['status'] === 'Present' ? 'success' : ($a['status'] === 'Half Day' ? 'warning' : 'secondary');
            ?>
            <span class="badge text-bg-<?= $badge ?>"><?= $a['status'] ?></span>
          </td>
          <td>₹<?= number_format($a['daily_rate'], 2) ?></td>
          <td>₹<?= number_format($a['advance_paid'], 2) ?></td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<div class="card p-3 bg-light">
  <div class="d-flex justify-content-between"><span>Total Wages Earned</span><strong>₹<?= number_format($totalWages, 2) ?></strong></div>
  <div class="d-flex justify-content-between"><span>Total Advances Paid</span><strong>₹<?= number_format($totalAdvance, 2) ?></strong></div>
  <div class="d-flex justify-content-between fs-5 border-top pt-2 mt-2"><span>Balance Owed to Workers</span><strong>₹<?= number_format($totalWages - $totalAdvance, 2) ?></strong></div>
</div>

<div class="text-muted small mt-2">
  Use the "Total Wages Earned" figure as the Labour Cost when creating a quotation for this project.
</div>

<?php endif; ?>

<?php include __DIR__ . "/../includes_footer.php"; ?>
