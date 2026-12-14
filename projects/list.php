<?php
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/auth.php";
requireLogin();

$uid = currentUserId();
$search = isset($_GET['q']) ? trim($_GET['q']) : "";
$statusFilter = isset($_GET['status']) ? trim($_GET['status']) : "";

$sql = "SELECT p.*, c.name AS customer_name, c.phone AS customer_phone
        FROM projects p
        JOIN customers c ON p.customer_id = c.customer_id
        WHERE p.owner_id = ?";
$params = [$uid];
$types = "i";

if ($search !== "") {
    $sql .= " AND (p.project_name LIKE ? OR c.name LIKE ?)";
    $like = "%$search%";
    $params[] = $like;
    $params[] = $like;
    $types .= "ss";
}
if ($statusFilter !== "") {
    $sql .= " AND p.status = ?";
    $params[] = $statusFilter;
    $types .= "s";
}
$sql .= " ORDER BY p.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

// Badge colour per status
function statusBadge($status) {
    $map = [
        'Enquiry' => 'secondary',
        'Site Visit' => 'info',
        'Quotation Sent' => 'warning',
        'Approved' => 'primary',
        'Work Started' => 'primary',
        'In Progress' => 'primary',
        'Completed' => 'success',
        'Payment Completed' => 'success',
    ];
    $color = $map[$status] ?? 'secondary';
    $icon = in_array($status, ['Completed','Payment Completed']) ? 'check-circle-fill' : 'clock-history';
    return '<span class="badge text-bg-' . $color . '"><i class="bi bi-' . $icon . ' me-1"></i>' . htmlspecialchars($status) . '</span>';
}
?>
<?php include __DIR__ . "/../includes_header.php"; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h3><i class="bi bi-briefcase me-2"></i>Projects</h3>
  <a href="add.php" class="btn btn-primary"><i class="bi bi-plus me-2"></i>Add Project</a>
</div>

<?php if (isset($_GET['added'])): ?>
  <div class="alert alert-success"><i class="bi bi-check-circle me-2"></i>Project added successfully.</div>
<?php endif; ?>
<?php if (isset($_GET['deleted'])): ?>
  <div class="alert alert-success"><i class="bi bi-check-circle me-2"></i>Project deleted successfully.</div>
<?php endif; ?>
<?php if (isset($_GET['error'])): ?>
  <div class="alert alert-danger"><i class="bi bi-x-circle me-2"></i>Failed to delete project.</div>
<?php endif; ?>

<form method="GET" class="row g-2 mb-3">
  <div class="col-md-4">
    <input type="text" name="q" class="form-control" placeholder="Search by project or customer name"
           value="<?= htmlspecialchars($search) ?>">
  </div>
  <div class="col-md-3">
    <select name="status" class="form-select">
      <option value="">All Statuses</option>
      <?php foreach (['Enquiry','Site Visit','Quotation Sent','Approved','Work Started','In Progress','Completed','Payment Completed'] as $s): ?>
        <option value="<?= $s ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= $s ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-2">
    <button type="submit" class="btn btn-outline-secondary w-100">Filter</button>
  </div>
  <div class="col-md-2">
    <a href="list.php" class="btn btn-outline-secondary w-100">Clear</a>
  </div>
</form>

<div class="card p-3">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr>
          <th>Project</th><th>Customer</th><th>Location</th><th>Status</th><th>Total Area</th><th>Quotation</th><th>Added</th><th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($result->num_rows === 0): ?>
          <tr><td colspan="8" class="text-center text-muted py-4">No projects found. <a href="add.php" class="fw-bold">Add your first project</a></td></tr>
        <?php endif; ?>
        <?php while ($row = $result->fetch_assoc()): ?>
          <tr>
            <td>
              <strong><?= htmlspecialchars($row['project_name']) ?></strong>
            </td>
            <td>
              <?= htmlspecialchars($row['customer_name']) ?>
              <span class="text-muted small">(<?= htmlspecialchars($row['customer_phone']) ?>)</span>
            </td>
            <td><?= htmlspecialchars($row['location'] ?? '—') ?></td>
            <td><?= statusBadge($row['status']) ?></td>
            <td><?= $row['total_area_sqft'] > 0 ? number_format($row['total_area_sqft'], 0) . ' sqft' : '<span class="text-muted">—</span>' ?></td>
            <td><?= $row['quotation_amount'] > 0 ? '₹' . number_format($row['quotation_amount'], 0) : '<span class="text-muted">—</span>' ?></td>
            <td><?= date("d M Y", strtotime($row['created_at'])) ?></td>
            <td>
              <div class="btn-group btn-group-sm">
                <a href="/paintpro/measurements/list.php?project_id=<?= $row['project_id'] ?>" class="btn btn-outline-primary" title="Measurements"><i class="bi bi-rulers"></i></a>
                <a href="/paintpro/attendance/project_summary.php?project_id=<?= $row['project_id'] ?>" class="btn btn-outline-secondary" title="Labour Summary"><i class="bi bi-clipboard-data"></i></a>
                <a href="/paintpro/expenses/list.php?project_id=<?= $row['project_id'] ?>" class="btn btn-outline-secondary" title="Expenses"><i class="bi bi-receipt"></i></a>
                <a href="/paintpro/payments/list.php?project_id=<?= $row['project_id'] ?>" class="btn btn-outline-secondary" title="Payments"><i class="bi bi-credit-card"></i></a>
                <a href="/paintpro/quotations/create.php?project_id=<?= $row['project_id'] ?>" class="btn btn-outline-success" title="Quotation"><i class="bi bi-file-text"></i></a>
                <form method="POST" action="delete.php" style="display:inline;" onsubmit="return confirm('⚠️ Delete this project? This will remove all related measurements, quotations, expenses, and payments.');">
                  <input type="hidden" name="project_id" value="<?= $row['project_id'] ?>">
                  <button type="submit" class="btn btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                </form>
              </div>
            </td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . "/../includes_footer.php"; ?>