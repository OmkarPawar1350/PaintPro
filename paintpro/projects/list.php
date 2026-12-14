<?php require_once __DIR__ . "/../config/db.php"; ?>
<?php include __DIR__ . "/../includes_header.php"; ?>

<?php
$search = isset($_GET['q']) ? trim($_GET['q']) : "";
$statusFilter = isset($_GET['status']) ? trim($_GET['status']) : "";

$sql = "SELECT p.*, c.name AS customer_name, c.phone AS customer_phone
        FROM projects p
        JOIN customers c ON p.customer_id = c.customer_id
        WHERE 1=1";
$params = [];
$types = "";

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
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Badge colour per status
function statusBadge($status) {
    $map = [
        'Enquiry' => 'secondary',
        'Site Visit' => 'info',
        'Quotation Sent' => 'primary',
        'Approved' => 'primary',
        'Work Started' => 'warning',
        'In Progress' => 'warning',
        'Completed' => 'success',
        'Payment Completed' => 'success',
    ];
    $color = $map[$status] ?? 'secondary';
    return '<span class="badge text-bg-' . $color . '">' . htmlspecialchars($status) . '</span>';
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h3>Projects</h3>
  <a href="add.php" class="btn btn-primary">+ Add Project</a>
</div>

<?php if (isset($_GET['added'])): ?>
  <div class="alert alert-success">Project added successfully.</div>
<?php endif; ?>

<form method="GET" class="row g-2 mb-3">
  <div class="col-auto">
    <input type="text" name="q" class="form-control" placeholder="Search by project or customer name"
           value="<?= htmlspecialchars($search) ?>" style="min-width:280px">
  </div>
  <div class="col-auto">
    <select name="status" class="form-select">
      <option value="">All Statuses</option>
      <?php foreach (['Enquiry','Site Visit','Quotation Sent','Approved','Work Started','In Progress','Completed','Payment Completed'] as $s): ?>
        <option value="<?= $s ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= $s ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-auto">
    <button type="submit" class="btn btn-outline-secondary">Filter</button>
  </div>
</form>

<div class="card p-3">
  <table class="table table-hover align-middle">
    <thead>
      <tr>
        <th>Project</th><th>Customer</th><th>Location</th><th>Status</th><th>Total Area</th><th>Added</th><th></th>
      </tr>
    </thead>
    <tbody>
      <?php if ($result->num_rows === 0): ?>
        <tr><td colspan="7" class="text-center text-muted py-4">No projects found.</td></tr>
      <?php endif; ?>
      <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
          <td><?= htmlspecialchars($row['project_name']) ?></td>
          <td><?= htmlspecialchars($row['customer_name']) ?> <span class="text-muted small">(<?= htmlspecialchars($row['customer_phone']) ?>)</span></td>
          <td><?= htmlspecialchars($row['location']) ?></td>
          <td><?= statusBadge($row['status']) ?></td>
          <td><?= number_format($row['total_area_sqft'], 2) ?> sqft</td>
          <td><?= date("d M Y", strtotime($row['created_at'])) ?></td>
          <td><a href="/paintpro/measurements/list.php?project_id=<?= $row['project_id'] ?>" class="btn btn-sm btn-outline-primary">Measurements</a>
              <a href="/paintpro/labour/project_summary.php?project_id=<?= $row['project_id'] ?>" class="btn btn-sm btn-outline-secondary">Labour</a>
              <a href="/paintpro/expenses/list.php?project_id=<?= $row['project_id'] ?>" class="btn btn-sm btn-outline-secondary">Expenses</a>
              <a href="/paintpro/payments/list.php?project_id=<?= $row['project_id'] ?>" class="btn btn-sm btn-outline-secondary">Payments</a></td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<?php include __DIR__ . "/../includes_footer.php"; ?>
