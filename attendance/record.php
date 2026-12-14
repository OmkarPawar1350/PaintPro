<?php
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/auth.php";
requireLogin();

$error = "";
$success = "";
$preselect_labour = isset($_GET['labour_id']) ? (int)$_GET['labour_id'] : 0;
$preselect_project = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;
$preselect_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

$uid = currentUserId();

$labourList = $conn->query("SELECT labour_id, name, skill, daily_rate FROM labour WHERE owner_id = $uid ORDER BY name");
$projects = $conn->query("SELECT project_id, project_name FROM projects WHERE owner_id = $uid AND status NOT IN ('Completed','Payment Completed') ORDER BY created_at DESC");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $labour_id  = (int)$_POST["labour_id"];
    $project_id = (int)$_POST["project_id"];
    $date       = $_POST["date"];
    $status     = $_POST["status"];
    $advance    = (float)$_POST["advance_paid"];
    $notes      = trim($_POST["notes"]);

    if ($labour_id === 0 || $project_id === 0 || $date === "") {
        $error = "Worker, project, and date are required.";
    } else {
        $checkStmt = $conn->prepare("SELECT attendance_id FROM attendance WHERE labour_id = ? AND project_id = ? AND date = ?");
        $checkStmt->bind_param("iis", $labour_id, $project_id, $date);
        $checkStmt->execute();
        $existing = $checkStmt->get_result();

        if ($existing->num_rows > 0) {
            $updateStmt = $conn->prepare("UPDATE attendance SET status = ?, advance_paid = ?, notes = ?, recorded_by = ? WHERE labour_id = ? AND project_id = ? AND date = ?");
            $updateStmt->bind_param("sdsiiss", $status, $advance, $notes, $uid, $labour_id, $project_id, $date);
            if ($updateStmt->execute()) {
                $success = "Attendance updated successfully.";
            } else {
                $error = "Failed to update attendance: " . $updateStmt->error;
            }
        } else {
            $stmt = $conn->prepare("INSERT INTO attendance (owner_id, labour_id, project_id, date, status, advance_paid, notes, recorded_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("iiisdsii", $uid, $labour_id, $project_id, $date, $status, $advance, $notes, $uid);
            if ($stmt->execute()) {
                $success = "Attendance recorded successfully.";
            } else {
                $error = "Failed to record attendance: " . $stmt->error;
            }
        }
    }
}
?>
<?php include __DIR__ . "/../includes_header.php"; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h3><i class="bi bi-calendar-check me-2"></i>Record Attendance</h3>
  <a href="view.php" class="btn btn-outline-secondary">View Records</a>
</div>

<?php if ($error): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<?php if ($success): ?>
  <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<?php if (!$labourList || $labourList->num_rows === 0 || !$projects || $projects->num_rows === 0): ?>
  <div class="alert alert-warning">You need at least one worker and one active project first.</div>
<?php else: ?>

<div class="card p-4" style="max-width:700px;">
  <form method="POST">
    <div class="row">
      <div class="col-md-6 mb-3">
        <label class="form-label">Worker *</label>
        <select name="labour_id" class="form-select" required>
          <option value="">-- Select Worker --</option>
          <?php while ($l = $labourList->fetch_assoc()): ?>
            <option value="<?= $l['labour_id'] ?>" <?= $l['labour_id'] == $preselect_labour ? 'selected' : '' ?>>
              <?= htmlspecialchars($l['name']) ?> (<?= htmlspecialchars($l['skill']) ?> — ₹<?= number_format($l['daily_rate'], 0) ?>/day)
            </option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="col-md-6 mb-3">
        <label class="form-label">Project *</label>
        <select name="project_id" class="form-select" required>
          <option value="">-- Select Project --</option>
          <?php while ($p = $projects->fetch_assoc()): ?>
            <option value="<?= $p['project_id'] ?>" <?= $p['project_id'] == $preselect_project ? 'selected' : '' ?>>
              <?= htmlspecialchars($p['project_name']) ?>
            </option>
          <?php endwhile; ?>
        </select>
      </div>
    </div>

    <div class="row">
      <div class="col-md-6 mb-3">
        <label class="form-label">Date *</label>
        <input type="date" name="date" class="form-control" value="<?= htmlspecialchars($preselect_date) ?>" required max="<?= date('Y-m-d') ?>">
      </div>
      <div class="col-md-6 mb-3">
        <label class="form-label">Status *</label>
        <select name="status" class="form-select" required>
          <option value="Present">Present (Full Day)</option>
          <option value="Half Day">Half Day</option>
          <option value="Absent">Absent</option>
        </select>
      </div>
    </div>

    <div class="row">
      <div class="col-md-6 mb-3">
        <label class="form-label">Advance Paid Today (₹)</label>
        <input type="number" step="0.01" min="0" name="advance_paid" class="form-control" value="0" placeholder="0.00">
      </div>
      <div class="col-md-6 mb-3">
        <label class="form-label">Recorded By</label>
        <input type="text" class="form-control" value="<?= htmlspecialchars(getUserName()) ?>" readonly>
      </div>
    </div>

    <div class="mb-3">
      <label class="form-label">Notes (Optional)</label>
      <textarea name="notes" class="form-control" rows="3" placeholder="Any additional notes..."></textarea>
    </div>

    <div class="d-flex gap-2">
      <button type="submit" class="btn btn-primary"><i class="bi bi-save me-2"></i>Save Attendance</button>
      <a href="view.php" class="btn btn-outline-secondary">Cancel</a>
    </div>
  </form>
</div>

<?php endif; ?>
<?php include __DIR__ . "/../includes_footer.php"; ?>