<?php require_once __DIR__ . "/../config/db.php"; ?>
<?php
$error = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["name"]);
    $brand = trim($_POST["brand"]);
    $unit = trim($_POST["unit"]);
    $price = (float)$_POST["price_per_unit"];
    $stock = (float)$_POST["stock_qty"];
    $coverage = (float)$_POST["coverage_sqft_per_unit"];

    if ($name === "" || $price <= 0 || $coverage <= 0) {
        $error = "Name, price, and coverage per unit (all greater than 0) are required.";
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO materials (name, brand, unit, price_per_unit, stock_qty, coverage_sqft_per_unit)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("sssddd", $name, $brand, $unit, $price, $stock, $coverage);
        if ($stmt->execute()) {
            header("Location: list.php?added=1");
            exit;
        } else {
            $error = "Something went wrong: " . $stmt->error;
        }
    }
}
?>
<?php include __DIR__ . "/../includes_header.php"; ?>

<h3 class="mb-4">Add Material</h3>

<?php if ($error): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="card p-4" style="max-width:600px;">
  <form method="POST">
    <div class="mb-3">
      <label class="form-label">Name *</label>
      <input type="text" name="name" class="form-control" placeholder="e.g. Putty, Primer, Emulsion Paint" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Brand</label>
      <input type="text" name="brand" class="form-control">
    </div>
    <div class="row">
      <div class="col mb-3">
        <label class="form-label">Unit</label>
        <input type="text" name="unit" class="form-control" placeholder="litre, kg, bag" value="litre">
      </div>
      <div class="col mb-3">
        <label class="form-label">Price per Unit (₹) *</label>
        <input type="number" step="0.01" name="price_per_unit" class="form-control" required>
      </div>
    </div>
    <div class="row">
      <div class="col mb-3">
        <label class="form-label">Current Stock</label>
        <input type="number" step="0.1" name="stock_qty" class="form-control" value="0">
      </div>
      <div class="col mb-3">
        <label class="form-label">Coverage (sqft per unit) *</label>
        <input type="number" step="0.1" name="coverage_sqft_per_unit" class="form-control" required>
        <div class="form-text">Used by the quotation estimator to calculate quantity needed.</div>
      </div>
    </div>
    <button type="submit" class="btn btn-primary">Save Material</button>
    <a href="list.php" class="btn btn-outline-secondary">Cancel</a>
  </form>
</div>

<?php include __DIR__ . "/../includes_footer.php"; ?>
