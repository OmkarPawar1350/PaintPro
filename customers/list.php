<?php
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/auth.php";
requireLogin();

$uid = currentUserId();
$search = isset($_GET['q']) ? trim($_GET['q']) : "";

if ($search !== "") {
    $stmt = $conn->prepare(
        "SELECT * FROM customers WHERE owner_id = ? AND (name LIKE ? OR phone LIKE ?) ORDER BY created_at DESC"
    );
    $like = "%$search%";
    $stmt->bind_param("iss", $uid, $like, $like);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query("SELECT * FROM customers WHERE owner_id = $uid ORDER BY created_at DESC");
}
?>
<?php include __DIR__ . "/../includes_header.php"; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h3><i class="bi bi-people me-2"></i>Customers</h3>
  <a href="add.php" class="btn btn-primary"><i class="bi bi-plus me-2"></i>Add Customer</a>
</div>

<?php if (isset($_GET['added'])): ?>
  <div class="alert alert-success"><i class="bi bi-check-circle me-2"></i>Customer added successfully.</div>
<?php endif; ?>
<?php if (isset($_GET['deleted'])): ?>
  <div class="alert alert-success"><i class="bi bi-check-circle me-2"></i>Customer deleted successfully.</div>
<?php endif; ?>
<?php if (isset($_GET['error'])): ?>
  <div class="alert alert-danger"><i class="bi bi-x-circle me-2"></i>Failed to delete customer.</div>
<?php endif; ?>

<form method="GET" class="mb-3">
  <input type="text" name="q" class="form-control" style="max-width:300px"
         placeholder="Search by name or phone" value="<?= htmlspecialchars($search) ?>">
</form>

<div class="card p-3">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr>
          <th>Name</th><th>Phone</th><th>Email</th><th>Property Type</th><th>Added</th><th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($result->num_rows === 0): ?>
          <tr><td colspan="6" class="text-center text-muted py-4">No customers yet. <a href="add.php">Add your first customer</a></td></tr>
        <?php endif; ?>
        <?php while ($row = $result->fetch_assoc()): ?>
          <tr>
            <td><?= htmlspecialchars($row['name']) ?></td>
            <td><?= htmlspecialchars($row['phone']) ?></td>
            <td><?= htmlspecialchars($row['email'] ?? '—') ?></td>
            <td>
              <span class="badge text-bg-<?= $row['property_type'] === 'Commercial' ? 'primary' : 'success' ?>">
                <?= htmlspecialchars($row['property_type']) ?>
              </span>
            </td>
            <td><?= date("d M Y", strtotime($row['created_at'])) ?></td>
            <td>
              <a href="/paintpro/projects/add.php?customer_id=<?= $row['customer_id'] ?>" class="btn btn-sm btn-outline-primary" title="Create Project">
                <i class="bi bi-briefcase-plus"></i>
              </a>
              <form method="POST" action="delete.php" style="display:inline;" onsubmit="return confirm('⚠️ Delete this customer? This will also delete all their projects, quotations, and related data.');">
                <input type="hidden" name="customer_id" value="<?= $row['customer_id'] ?>">
                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                  <i class="bi bi-trash"></i>
                </button>
              </form>
            </td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . "/../includes_footer.php"; ?>