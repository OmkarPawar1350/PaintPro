<?php
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/auth.php";
requireLogin();
require_once __DIR__ . "/_common.php";
$uid = currentUserId();
$schemaOk = ensureMeasurementSchema($conn);
$error = $schemaOk ? "" : "The measurements table needs a database update. Run update_2_measurement_columns.sql in phpMyAdmin, then reload.";
$preselect_project = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;

$projects = $conn->query(
    "SELECT p.project_id, p.project_name, c.name AS customer_name
     FROM projects p JOIN customers c ON p.customer_id = c.customer_id
     WHERE p.owner_id = $uid
     ORDER BY p.created_at DESC"
);

if ($_SERVER["REQUEST_METHOD"] === "POST" && $schemaOk) {
    $project_id = (int)$_POST["project_id"];
    $name       = trim($_POST["name"]);
    $area_name  = trim($_POST["area_name"]);
    $total      = (float)$_POST["total_area"];
    $unit       = $_POST["unit"] === "sqm" ? "sqm" : "sqft";

    if ($project_id === 0 || $name === "" || $area_name === "" || $total <= 0) {
        $error = "Name, Area Name and a Measurement greater than 0 are required.";
    } elseif (!$conn->query("SELECT 1 FROM projects WHERE project_id = $project_id AND owner_id = $uid")->num_rows) {
        $error = "Project not found.";
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO measurements (owner_id, project_id, room_name, area_name, total_area, unit)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        if ($stmt) $stmt->bind_param("iissds", $uid, $project_id, $name, $area_name, $total, $unit);

        if ($stmt && $stmt->execute()) {
            // Keep the project's total area (always stored in sq ft) in sync
            syncProjectArea($conn, $project_id);

            header("Location: list.php?project_id=$project_id&added=1");
            exit;
        } else {
            $error = "Could not save: " . ($stmt ? $stmt->error : $conn->error);
        }
    }
}
?>
<?php include __DIR__ . "/../includes_header.php"; ?>

<h3 class="mb-4">Add Measurement</h3>

<?php if ($error): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<?php if ($projects->num_rows === 0): ?>
  <div class="alert alert-warning">
    You need at least one project before adding measurements.
    <a href="/paintpro/projects/add.php">Add a project first</a>.
  </div>
<?php else: ?>

<div class="card p-4" style="max-width:560px;">
  <form method="POST">
    <div class="mb-3">
      <label class="form-label">Project *</label>
      <select name="project_id" class="form-select" required>
        <option value="">-- Select Project --</option>
        <?php while ($p = $projects->fetch_assoc()): ?>
          <option value="<?= $p['project_id'] ?>" <?= $p['project_id'] == ($_POST['project_id'] ?? $preselect_project) ? 'selected' : '' ?>>
            <?= htmlspecialchars($p['project_name']) ?> — <?= htmlspecialchars($p['customer_name']) ?>
          </option>
        <?php endwhile; ?>
      </select>
    </div>

    <div class="mb-3">
      <label class="form-label">Name *</label>
      <input type="text" name="name" class="form-control" placeholder="e.g. Living Room" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
    </div>

    <div class="mb-3">
      <label class="form-label">Area Name *</label>
      <input type="text" name="area_name" class="form-control" placeholder="e.g. Walls, Ceiling" value="<?= htmlspecialchars($_POST['area_name'] ?? '') ?>" required>
    </div>

    <div class="row">
      <div class="col mb-3">
        <label class="form-label">Measurement *</label>
        <input type="number" step="0.01" min="0" name="total_area" class="form-control" value="<?= htmlspecialchars($_POST['total_area'] ?? '') ?>" required>
      </div>
      <div class="col-4 mb-3">
        <label class="form-label">Unit</label>
        <select name="unit" class="form-select">
          <option value="sqft">sq ft</option>
          <option value="sqm" <?= (($_POST['unit'] ?? '') === 'sqm') ? 'selected' : '' ?>>sq m</option>
        </select>
      </div>
    </div>

    <button type="submit" class="btn btn-primary">Save Measurement</button>
    <a href="list.php<?= $preselect_project ? '?project_id=' . $preselect_project : '' ?>" class="btn btn-outline-secondary">Cancel</a>
  </form>
</div>

<?php endif; ?>

<?php include __DIR__ . "/../includes_footer.php"; ?>
