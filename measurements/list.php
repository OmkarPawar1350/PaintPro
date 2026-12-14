<?php require_once __DIR__ . "/../config/db.php"; ?>
<?php include __DIR__ . "/../includes_header.php"; ?>

<?php
$project_id = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;

$projects = $conn->query(
    "SELECT p.project_id, p.project_name, c.name AS customer_name
     FROM projects p JOIN customers c ON p.customer_id = c.customer_id
     ORDER BY p.created_at DESC"
);

$rows = null;
$totalWall = 0;
$totalCeiling = 0;

if ($project_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM measurements WHERE project_id = ? ORDER BY measurement_id");
    $stmt->bind_param("i", $project_id);
    $stmt->execute();
    $rows = $stmt->get_result();

    $totals = $conn->query(
        "SELECT COALESCE(SUM(wall_area_sqft),0) w, COALESCE(SUM(ceiling_area_sqft),0) c
         FROM measurements WHERE project_id = $project_id"
    )->fetch_assoc();
    $totalWall = $totals['w'];
    $totalCeiling = $totals['c'];
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h3>Room Measurements</h3>
  <a href="add.php<?= $project_id ? '?project_id=' . $project_id : '' ?>" class="btn btn-primary">+ Add Measurement</a>
</div>

<?php if (isset($_GET['added'])): ?>
  <div class="alert alert-success">Measurement added and project's total area updated.</div>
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
  <div class="alert alert-info">Choose a project above to see its room measurements.</div>
<?php elseif ($rows->num_rows === 0): ?>
  <div class="alert alert-warning">No rooms measured yet for this project.</div>
<?php else: ?>

<div class="card p-3">
  <table class="table table-hover align-middle">
    <thead>
      <tr>
        <th>Room</th><th>L × W × H (ft)</th><th>Doors</th><th>Windows</th>
        <th>Wall Area (sqft)</th><th>Ceiling Area (sqft)</th><th>Coats</th><th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php while ($m = $rows->fetch_assoc()): ?>
        <tr>
          <td><?= htmlspecialchars($m['room_name']) ?></td>
          <td><?= $m['length_ft'] ?> × <?= $m['width_ft'] ?> × <?= $m['height_ft'] ?></td>
          <td><?= $m['doors'] ?></td>
          <td><?= $m['windows'] ?></td>
          <td><?= number_format($m['wall_area_sqft'], 2) ?></td>
          <td><?= number_format($m['ceiling_area_sqft'], 2) ?></td>
          <td><?= $m['coats'] ?></td>
          <td>
            <form method="POST" action="delete.php" style="display:inline;" onsubmit="return confirm('⚠️ Delete this measurement?');">
              <input type="hidden" name="measurement_id" value="<?= $m['measurement_id'] ?>">
              <input type="hidden" name="project_id" value="<?= $project_id ?>">
              <button type="submit" class="btn btn-sm btn-danger">Delete</button>
            </form>
          </td>
        </tr>
      <?php endwhile; ?>
    </tbody>
    <tfoot>
      <tr class="fw-bold table-light">
        <td colspan="4">Total</td>
        <td><?= number_format($totalWall, 2) ?></td>
        <td><?= number_format($totalCeiling, 2) ?></td>
        <td></td>
      </tr>
    </tfoot>
  </table>
  <div class="text-muted small">
    Combined total area (wall + ceiling): <strong><?= number_format($totalWall + $totalCeiling, 2) ?> sq.ft</strong>
    — this is auto-saved to the project record.
  </div>
  <a href="/paintpro/quotations/create.php?project_id=<?= $project_id ?>" class="btn btn-primary mt-3">Create Quotation for this Project</a>
</div>

<?php endif; ?>

<?php include __DIR__ . "/../includes_footer.php"; ?>
