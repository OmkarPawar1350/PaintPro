<?php
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/auth.php";
requireLogin();
require_once __DIR__ . "/_common.php";
$uid = currentUserId();
ensureMeasurementSchema($conn);
include __DIR__ . "/../includes_header.php";
$project_id = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;

$projects = $conn->query(
    "SELECT p.project_id, p.project_name, c.name AS customer_name
     FROM projects p JOIN customers c ON p.customer_id = c.customer_id
     WHERE p.owner_id = $uid
     ORDER BY p.created_at DESC"
);

$rows = [];
$totalSqft = 0;

if ($project_id > 0) {
    $stmt = $conn->prepare("SELECT m.* FROM measurements m JOIN projects p ON p.project_id = m.project_id
         WHERE m.project_id = ? AND p.owner_id = ? ORDER BY m.measurement_id");
    $stmt->bind_param("ii", $project_id, $uid);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($m = $result->fetch_assoc()) {
        // Rows saved before the simplification only have wall + ceiling areas
        if ($m['total_area'] === null) {
            $legacy = (float)$m['wall_area_sqft'] + (float)$m['ceiling_area_sqft'];
            $m['total_area'] = $legacy > 0 ? $legacy : null;
            $m['unit'] = 'sqft';
        }
        if ($m['total_area'] !== null) {
            $totalSqft += $m['unit'] === 'sqm' ? $m['total_area'] * 10.7639 : $m['total_area'];
        }
        $rows[] = $m;
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h3>Room Measurements</h3>
  <a href="add.php<?= $project_id ? '?project_id=' . $project_id : '' ?>" class="btn btn-primary">+ Add Measurement</a>
</div>

<?php if (isset($_GET['added'])): ?>
  <div class="alert alert-success">Measurement added and project's total area updated.</div>
<?php elseif (isset($_GET['updated'])): ?>
  <div class="alert alert-success">Measurement updated and project's total area refreshed.</div>
<?php elseif (isset($_GET['deleted'])): ?>
  <div class="alert alert-success">Measurement deleted and project's total area refreshed.</div>
<?php elseif (isset($_GET['error'])): ?>
  <div class="alert alert-danger">Could not complete that action. Please try again.</div>
<?php endif; ?>

<form method="GET" class="mb-3">
  <label class="form-label">Select Project</label>
  <select name="project_id" class="form-select" style="max-width:400px" onchange="this.form.submit()">
    <option value="">-- Choose a project --</option>
    <?php while ($p = $projects->fetch_assoc()): ?>
      <option value="<?= $p['project_id'] ?>" <?= $p['project_id'] == $project_id ? 'selected' : '' ?>>
        <?= htmlspecialchars($p['project_name']) ?> — <?= htmlspecialchars($p['customer_name']) ?>
      </option>
    <?php endwhile; ?>
  </select>
</form>

<?php if ($project_id === 0): ?>
  <div class="alert alert-info">Choose a project above to see its measurements.</div>
<?php elseif (count($rows) === 0): ?>
  <div class="alert alert-warning">No measurements added yet for this project.</div>
<?php else: ?>

<div class="card p-3">
  <div class="table-responsive">
  <table class="table table-hover align-middle">
    <thead>
      <tr>
        <th>Name</th>
        <th>Area Name</th>
        <th class="text-end">Measurement</th>
        <th class="text-end">Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($rows as $m): ?>
        <tr>
          <td><?= htmlspecialchars($m['room_name'] ?? '') ?></td>
          <td><?= ($m['area_name'] ?? '') !== '' ? htmlspecialchars($m['area_name']) : '-' ?></td>
          <td class="text-end"><?= formatMeasurement($m['total_area'], $m['unit']) ?></td>
          <td class="text-end text-nowrap">
            <a href="edit.php?id=<?= (int)$m['measurement_id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
            <form method="POST" action="delete.php" style="display:inline;" onsubmit="return confirm('Delete this measurement?');">
              <input type="hidden" name="measurement_id" value="<?= (int)$m['measurement_id'] ?>">
              <input type="hidden" name="project_id" value="<?= $project_id ?>">
              <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
    <tfoot>
      <tr class="fw-bold table-light">
        <td colspan="2">Total</td>
        <td class="text-end"><?= number_format($totalSqft, 2) ?> sq ft (<?= number_format($totalSqft / 10.7639, 2) ?> sq m)</td>
        <td></td>
      </tr>
    </tfoot>
  </table>
  </div>
  <div>
    <a href="/paintpro/quotations/create.php?project_id=<?= $project_id ?>" class="btn btn-primary mt-2">Create Quotation for this Project</a>
  </div>
</div>

<?php endif; ?>

<?php include __DIR__ . "/../includes_footer.php"; ?>
