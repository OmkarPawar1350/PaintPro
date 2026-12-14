<?php
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/auth.php";
requireLogin();

$uid = currentUserId();
$project_id = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;
$labour_id = isset($_GET['labour_id']) ? (int)$_GET['labour_id'] : 0;
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = 20;

$where = ["a.owner_id = ?"];
$params = [$uid];
$types = "i";

if ($project_id > 0) { $where[] = "a.project_id = ?"; $params[] = $project_id; $types .= "i"; }
if ($labour_id > 0) { $where[] = "a.labour_id = ?"; $params[] = $labour_id; $types .= "i"; }
if ($date_from) { $where[] = "a.date >= ?"; $params[] = $date_from; $types .= "s"; }
if ($date_to) { $where[] = "a.date <= ?"; $params[] = $date_to; $types .= "s"; }
if ($status_filter) { $where[] = "a.status = ?"; $params[] = $status_filter; $types .= "s"; }

$where_sql = implode(" AND ", $where);

$count_sql = "SELECT COUNT(*) as total FROM attendance a JOIN labour l ON a.labour_id = l.labour_id JOIN projects p ON a.project_id = p.project_id WHERE $where_sql";
$count_stmt = $conn->prepare($count_sql);
$total_records = 0;
if ($count_stmt) {
    if ($params) $count_stmt->bind_param($types, ...$params);
    $count_stmt->execute();
    $res = $count_stmt->get_result();
    if ($res) $total_records = $res->fetch_assoc()['total'];
}
$total_pages = ceil($total_records / $per_page);
$offset = ($page - 1) * $per_page;

$sql = "SELECT a.*, l.name AS worker_name, l.skill, p.project_name
        FROM attendance a
        JOIN labour l ON a.labour_id = l.labour_id
        JOIN projects p ON a.project_id = p.project_id
        WHERE $where_sql
        ORDER BY a.date DESC, a.created_at DESC
        LIMIT $per_page OFFSET $offset";

$stmt = $conn->prepare($sql);
if ($stmt) {
    if ($params) $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $rows = $stmt->get_result();
} else {
    $rows = false;
}

$projects = $conn->query("SELECT project_id, project_name FROM projects WHERE owner_id = $uid ORDER BY created_at DESC");
$workers = $conn->query("SELECT labour_id, name FROM labour WHERE owner_id = $uid ORDER BY name");
?>
<?php include __DIR__ . "/../includes_header.php"; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h3><i class="bi bi-list-ul me-2"></i>Attendance Records</h3>
  <a href="record.php" class="btn btn-primary"><i class="bi bi-plus me-2"></i>Record Attendance</a>
</div>

<div class="card p-4 mb-4">
  <form method="GET" class="row g-3">
    <div class="col-md-3">
      <label class="form-label">Project</label>
      <select name="project_id" class="form-select">
        <option value="">All Projects</option>
        <?php if ($projects): while ($p = $projects->fetch_assoc()): ?>
          <option value="<?= $p['project_id'] ?>" <?= $p['project_id'] == $project_id ? 'selected' : '' ?>>
            <?= htmlspecialchars($p['project_name']) ?>
          </option>
        <?php endwhile; endif; ?>
      </select>
    </div>
    <div class="col-md-3">
      <label class="form-label">Worker</label>
      <select name="labour_id" class="form-select">
        <option value="">All Workers</option>
        <?php if ($workers): while ($w = $workers->fetch_assoc()): ?>
          <option value="<?= $w['labour_id'] ?>" <?= $w['labour_id'] == $labour_id ? 'selected' : '' ?>>
            <?= htmlspecialchars($w['name']) ?>
          </option>
        <?php endwhile; endif; ?>
      </select>
    </div>
    <div class="col-md-2">
      <label class="form-label">From Date</label>
      <input type="date" name="date_from" class="form-control" value="<?= htmlspecialchars($date_from) ?>">
    </div>
    <div class="col-md-2">
      <label class="form-label">To Date</label>
      <input type="date" name="date_to" class="form-control" value="<?= htmlspecialchars($date_to) ?>" max="<?= date('Y-m-d') ?>">
    </div>
    <div class="col-md-2">
      <label class="form-label">Status</label>
      <select name="status" class="form-select">
        <option value="">All Status</option>
        <option value="Present" <?= $status_filter === 'Present' ? 'selected' : '' ?>>Present</option>
        <option value="Half Day" <?= $status_filter === 'Half Day' ? 'selected' : '' ?>>Half Day</option>
        <option value="Absent" <?= $status_filter === 'Absent' ? 'selected' : '' ?>>Absent</option>
      </select>
    </div>
    <div class="col-12 d-flex gap-2">
      <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-2"></i>Filter</button>
      <a href="view.php" class="btn btn-outline-secondary">Clear</a>
    </div>
  </form>
</div>

<div class="card">
  <div class="card-body p-0">
    <?php if (!$rows || $rows->num_rows === 0): ?>
      <div class="text-center py-5 text-muted">
        <i class="bi bi-calendar-x" style="font-size:3rem;"></i>
        <p class="mt-2">No attendance records found.</p>
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead>
            <tr>
              <th>Date</th>
              <th>Worker</th>
              <th>Project</th>
              <th>Status</th>
              <th>Advance Paid</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php while ($a = $rows->fetch_assoc()): ?>
              <tr>
                <td><?= date("d M Y", strtotime($a['date'])) ?></td>
                <td>
                  <strong><?= htmlspecialchars($a['worker_name']) ?></strong>
                  <br><small class="text-muted"><?= htmlspecialchars($a['skill'] ?? '—') ?></small>
                </td>
                <td><?= htmlspecialchars($a['project_name']) ?></td>
                <td>
                  <?php
                    $badge = $a['status'] === 'Present' ? 'success' : ($a['status'] === 'Half Day' ? 'warning' : 'secondary');
                  ?>
                  <span class="badge text-bg-<?= $badge ?>"><?= $a['status'] ?></span>
                </td>
                <td>₹<?= number_format($a['advance_paid'], 2) ?></td>
                <td>
                  <a href="record.php?labour_id=<?= $a['labour_id'] ?>&project_id=<?= $a['project_id'] ?>&date=<?= $a['date'] ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                    <i class="bi bi-pencil"></i>
                  </a>
                  <form method="POST" action="delete.php" style="display:inline;" onsubmit="return confirm('Delete this record?');">
                    <input type="hidden" name="attendance_id" value="<?= $a['attendance_id'] ?>">
                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                  </form>
                </td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php include __DIR__ . "/../includes_footer.php"; ?>