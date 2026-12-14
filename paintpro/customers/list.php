<?php require_once __DIR__ . "/../config/db.php"; ?>
<?php include __DIR__ . "/../includes_header.php"; ?>

<?php
$search = isset($_GET['q']) ? trim($_GET['q']) : "";
if ($search !== "") {
    $stmt = $conn->prepare(
        "SELECT * FROM customers WHERE name LIKE ? OR phone LIKE ? ORDER BY created_at DESC"
    );
    $like = "%$search%";
    $stmt->bind_param("ss", $like, $like);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query("SELECT * FROM customers ORDER BY created_at DESC");
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h3>Customers</h3>
  <a href="add.php" class="btn btn-primary">+ Add Customer</a>
</div>

<?php if (isset($_GET['added'])): ?>
  <div class="alert alert-success">Customer added successfully.</div>
<?php endif; ?>

<form method="GET" class="mb-3">
  <input type="text" name="q" class="form-control" style="max-width:300px"
         placeholder="Search by name or phone" value="<?= htmlspecialchars($search) ?>">
</form>

<div class="card p-3">
  <table class="table table-hover align-middle">
    <thead>
      <tr>
        <th>Name</th><th>Phone</th><th>Email</th><th>Property Type</th><th>Added</th>
      </tr>
    </thead>
    <tbody>
      <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
          <td><?= htmlspecialchars($row['name']) ?></td>
          <td><?= htmlspecialchars($row['phone']) ?></td>
          <td><?= htmlspecialchars($row['email']) ?></td>
          <td><?= htmlspecialchars($row['property_type']) ?></td>
          <td><?= date("d M Y", strtotime($row['created_at'])) ?></td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<?php include __DIR__ . "/../includes_footer.php"; ?>
