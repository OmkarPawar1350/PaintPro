<?php
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/auth.php";
requireLogin();
require_once __DIR__ . "/_common.php";
$uid = currentUserId();
$schemaOk = ensureMeasurementSchema($conn);
$error = $schemaOk ? "" : "The measurements table needs a database update. Run update_2_measurement_columns.sql in phpMyAdmin, then reload.";

$id = (int)($_GET['id'] ?? $_POST['measurement_id'] ?? 0);

// Load the record (only if it belongs to one of this user's projects)
$stmt = $conn->prepare(
    "SELECT m.*, p.project_name FROM measurements m JOIN projects p ON p.project_id = m.project_id
     WHERE m.measurement_id = ? AND p.owner_id = ?"
);
$stmt->bind_param("ii", $id, $uid);
$stmt->execute();
$m = $stmt->get_result()->fetch_assoc();
if (!$m) { header("Location: list.php"); exit; }

// Rows saved before the simplification only have wall + ceiling areas
if ($m['total_area'] === null) {
    $legacy = (float)$m['wall_area_sqft'] + (float)$m['ceiling_area_sqft'];
    $m['total_area'] = $legacy > 0 ? $legacy : null;
    $m['unit'] = 'sqft';
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && $schemaOk) {
    $name      = trim($_POST["name"] ?? "");
    $area_name = trim($_POST["area_name"] ?? "");
    $total     = (float)($_POST["total_area"] ?? 0);
    $unit      = ($_POST["unit"] ?? "") === "sqm" ? "sqm" : "sqft";

    if ($name === "" || $area_name === "" || $total <= 0) {
        $error = "Name, Area Name and a Measurement greater than 0 are required.";
        $m['room_name'] = $name; $m['area_name'] = $area_name; $m['total_area'] = $_POST["total_area"] ?? ''; $m['unit'] = $unit;
    } else {
        $upd = $conn->prepare(
            "UPDATE measurements m JOIN projects p ON p.project_id = m.project_id
             SET m.room_name = ?, m.area_name = ?, m.total_area = ?, m.unit = ?
             WHERE m.measurement_id = ? AND p.owner_id = ?"
        );
        $upd->bind_param("ssdsii", $name, $area_name, $total, $unit, $id, $uid);
        if ($upd->execute()) {
            syncProjectArea($conn, (int)$m['project_id']);
            header("Location: list.php?project_id=" . (int)$m['project_id'] . "&updated=1");
            exit;
        }
        $error = "Could not save: " . $upd->error;
    }
}
?>
<?php include __DIR__ . "/../includes_header.php"; ?>

<h3 class="mb-4">Edit Measurement</h3>

<?php if ($error): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="card p-4" style="max-width:560px;">
  <form method="POST">
    <input type="hidden" name="measurement_id" value="<?= (int)$m['measurement_id'] ?>">

    <div class="mb-3">
      <label class="form-label">Project</label>
      <input type="text" class="form-control" value="<?= htmlspecialchars($m['project_name']) ?>" disabled>
    </div>

    <div class="mb-3">
      <label class="form-label">Name *</label>
      <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($m['room_name'] ?? '') ?>" required>
    </div>

    <div class="mb-3">
      <label class="form-label">Area Name *</label>
      <input type="text" name="area_name" class="form-control" value="<?= htmlspecialchars($m['area_name'] ?? '') ?>" required>
    </div>

    <div class="row">
      <div class="col mb-3">
        <label class="form-label">Measurement *</label>
        <input type="number" step="0.01" min="0" name="total_area" class="form-control" value="<?= htmlspecialchars((string)($m['total_area'] ?? '')) ?>" required>
      </div>
      <div class="col-4 mb-3">
        <label class="form-label">Unit</label>
        <select name="unit" class="form-select">
          <option value="sqft" <?= $m['unit'] !== 'sqm' ? 'selected' : '' ?>>sq ft</option>
          <option value="sqm" <?= $m['unit'] === 'sqm' ? 'selected' : '' ?>>sq m</option>
        </select>
      </div>
    </div>

    <button type="submit" class="btn btn-primary">Update Measurement</button>
    <a href="list.php?project_id=<?= (int)$m['project_id'] ?>" class="btn btn-outline-secondary">Cancel</a>
  </form>
</div>

<?php include __DIR__ . "/../includes_footer.php"; ?>
