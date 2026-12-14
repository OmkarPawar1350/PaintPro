<?php require_once __DIR__ . "/../config/db.php"; ?>
<?php
$error = "";
$preselect_labour = isset($_GET['labour_id']) ? (int)$_GET['labour_id'] : 0;
$preselect_project = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;

$labourList = $conn->query("SELECT labour_id, name, skill, daily_rate FROM labour ORDER BY name");
$projects = $conn->query("SELECT project_id, project_name FROM projects ORDER BY created_at DESC");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $labour_id  = (int)$_POST["labour_id"];
    $project_id = (int)$_POST["project_id"];
    $date       = $_POST["date"];
    $status     = $_POST["status"];
    $advance    = (float)$_POST["advance_paid"];

    if ($labour_id === 0 || $project_id === 0 || $date === "") {
        $error = "Worker, project, and date are required.";
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO attendance (labour_id, project_id, date, status, advance_paid) VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("iissd", $labour_id, $project_id, $date, $status, $advance);
        if ($stmt->execute()) {
            header("Location: project_summary.php?project_id=$project_id&added=1");
            exit;
        } else {
            $error = "Something went wrong: " . $stmt->error;
        }
    }
}
?>
<?php include __DIR__ . "/../includes_header.php"; ?>

<h3 class="mb-4">Mark Attendance</h3>

<?php if ($error): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<?php if ($labourList->num_rows === 0 || $projects->num_rows === 0): ?>
  <div class="alert alert-warning">You need at least one worker and one project first.</div>
<?php else: ?>

<div class="card p-4" style="max-width:600px;">
  <form method="POST">
    <div class="mb-3">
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
    <div class="mb-3">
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
    <div class="mb-3">
      <label class="form-label">Date *</label>
      <input type="date" name="date" class="form-control" value="<?= date('Y-m-d') ?>" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Status</label>
      <select name="status" class="form-select">
        <option value="Present">Present</option>
        <option value="Half Day">Half Day</option>
        <option value="Absent">Absent</option>
      </select>
    </div>
    <div class="mb-3">
      <label class="form-label">Advance Paid Today (₹)</label>
      <input type="number" step="0.01" name="advance_paid" class="form-control" value="0">
    </div>
    <button type="submit" class="btn btn-primary">Save Attendance</button>
    <a href="list.php" class="btn btn-outline-secondary">Cancel</a>
  </form>
</div>

<?php endif; ?>

<?php include __DIR__ . "/../includes_footer.php"; ?>
