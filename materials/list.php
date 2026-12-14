<?php require_once __DIR__ . "/../config/db.php"; ?>
<?php
// Quick restock handling
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["restock_id"])) {
    $id = (int)$_POST["restock_id"];
    $qty = (float)$_POST["restock_qty"];
    if ($qty > 0) {
        $stmt = $conn->prepare("UPDATE materials SET stock_qty = stock_qty + ? WHERE material_id = ?");
        $stmt->bind_param("di", $qty, $id);
        $stmt->execute();
    }
    header("Location: list.php?restocked=1");
    exit;
}
?>
<?php include __DIR__ . "/../includes_header.php"; ?>

<?php $result = $conn->query("SELECT * FROM materials ORDER BY name"); ?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h3>Materials</h3>
  <a href="add.php" class="btn btn-primary">+ Add Material</a>
</div>

<?php if (isset($_GET['added'])): ?>
  <div class="alert alert-success">Material added.</div>
<?php endif; ?>
<?php if (isset($_GET['restocked'])): ?>
  <div class="alert alert-success">Stock updated.</div>
<?php endif; ?>

<div class="card p-3">
  <table class="table table-hover align-middle">
    <thead>
      <tr><th>Name</th><th>Brand</th><th>Price/Unit</th><th>Coverage</th><th>Stock</th><th>Restock</th></tr>
    </thead>
    <tbody>
      <?php if ($result->num_rows === 0): ?>
        <tr><td colspan="6" class="text-center text-muted py-4">No materials added yet.</td></tr>
      <?php endif; ?>
      <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
          <td><?= htmlspecialchars($row['name']) ?></td>
          <td><?= htmlspecialchars($row['brand']) ?></td>
          <td>₹<?= number_format($row['price_per_unit'], 2) ?>/<?= htmlspecialchars($row['unit']) ?></td>
          <td><?= $row['coverage_sqft_per_unit'] ?> sqft/<?= htmlspecialchars($row['unit']) ?></td>
          <td>
            <?php if ($row['stock_qty'] < 20): ?>
              <span class="badge text-bg-warning"><?= number_format($row['stock_qty'], 1) ?> <?= htmlspecialchars($row['unit']) ?> (low)</span>
            <?php else: ?>
              <?= number_format($row['stock_qty'], 1) ?> <?= htmlspecialchars($row['unit']) ?>
            <?php endif; ?>
          </td>
          <td>
            <form method="POST" class="d-flex gap-1" style="display:inline-block;">
              <input type="hidden" name="restock_id" value="<?= $row['material_id'] ?>">
              <input type="number" step="0.1" name="restock_qty" class="form-control form-control-sm" style="width:90px; display:inline-block;" placeholder="Qty">
              <button type="submit" class="btn btn-sm btn-outline-primary">Add</button>
            </form>
            <form method="POST" action="delete.php" style="display:inline;" onsubmit="return confirm('⚠️ Delete this material?');">
              <input type="hidden" name="material_id" value="<?= $row['material_id'] ?>">
              <button type="submit" class="btn btn-sm btn-danger">Delete</button>
            </form>
          </td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<?php include __DIR__ . "/../includes_footer.php"; ?>
