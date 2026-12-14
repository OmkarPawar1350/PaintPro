<?php require_once __DIR__ . "/../config/db.php"; ?>
<?php include __DIR__ . "/../includes_header.php"; ?>

<?php
$project_id = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;
$projects = $conn->query("SELECT project_id, project_name FROM projects ORDER BY created_at DESC");

if ($project_id > 0) {
    $stmt = $conn->prepare(
        "SELECT e.*, p.project_name FROM expenses e JOIN projects p ON e.project_id = p.project_id
         WHERE e.project_id = ? ORDER BY e.date DESC"
    );
    $stmt->bind_param("i", $project_id);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query(
        "SELECT e.*, p.project_name FROM expenses e JOIN projects p ON e.project_id = p.project_id
         ORDER BY e.date DESC"
    );
}

$totalStmt = $project_id > 0
    ? $conn->query("SELECT COALESCE(SUM(amount),0) t FROM expenses WHERE project_id = $project_id")
    : $conn->query("SELECT COALESCE(SUM(amount),0) t FROM expenses");
$total = $totalStmt->fetch_assoc()['t'];
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h3>Expenses</h3>
  <a href="add.php<?= $project_id ? '?project_id=' . $project_id : '' ?>" class="btn btn-primary">+ Add Expense</a>
</div>

<?php if (isset($_GET['added'])): ?>
  <div class="alert alert-success">Expense recorded.</div>
<?php endif; ?>

<form method="GET" class="mb-3">
  <label class="form-label">Filter by Project</label>
  <select name="project_id" class="form-select" style="max-width:400px" onchange="this.form.submit()">
    <option value="">All Projects</option>
    <?php while ($p = $projects->fetch_assoc()): ?>
      <option value="<?= $p['project_id'] ?>" <?= $p['project_id'] == $project_id ? 'selected' : '' ?>>
        <?= htmlspecialchars($p['project_name']) ?>
      </option>
    <?php endwhile; ?>
  </select>
</form>

<div class="card p-3 mb-3">
  <table class="table table-hover align-middle">
    <thead>
      <tr><th>Date</th><th>Project</th><th>Category</th><th>Description</th><th class="text-end">Amount</th><th>Actions</th></tr>
    </thead>
    <tbody>
      <?php if ($result->num_rows === 0): ?>
        <tr><td colspan="5" class="text-center text-muted py-4">No expenses recorded yet.</td></tr>
      <?php endif; ?>
      <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
          <td><?= date("d M Y", strtotime($row['date'])) ?></td>
          <td><?= htmlspecialchars($row['project_name']) ?></td>
          <td><?= htmlspecialchars($row['category']) ?></td>
          <td><?= htmlspecialchars($row['description']) ?></td>
          <td class="text-end">₹<?= number_format($row['amount'], 2) ?></td>
          <td>
            <form method="POST" action="delete.php" style="display:inline;" onsubmit="return confirm('⚠️ Delete this expense?');">
              <input type="hidden" name="expense_id" value="<?= $row['expense_id'] ?>">
              <input type="hidden" name="project_id" value="<?= $project_id ?>">
              <button type="submit" class="btn btn-sm btn-danger">Delete</button>
            </form>
          </td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<div class="card p-3 bg-light">
  <div class="d-flex justify-content-between fs-5"><span>Total Expenses</span><strong>₹<?= number_format($total, 2) ?></strong></div>
</div>

<?php include __DIR__ . "/../includes_footer.php"; ?>
