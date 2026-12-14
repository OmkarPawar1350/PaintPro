<?php require_once __DIR__ . "/../config/db.php"; ?>
<?php include __DIR__ . "/../includes_header.php"; ?>

<?php
$project_id = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;
$projects = $conn->query("SELECT project_id, project_name, quotation_amount FROM projects ORDER BY created_at DESC");

if ($project_id > 0) {
    $stmt = $conn->prepare(
        "SELECT pay.*, p.project_name FROM payments pay JOIN projects p ON pay.project_id = p.project_id
         WHERE pay.project_id = ? ORDER BY pay.date DESC"
    );
    $stmt->bind_param("i", $project_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $proj = $conn->query("SELECT quotation_amount FROM projects WHERE project_id = $project_id")->fetch_assoc();
    $quoted = $proj['quotation_amount'];
    $received = $conn->query("SELECT COALESCE(SUM(amount),0) t FROM payments WHERE project_id = $project_id")->fetch_assoc()['t'];
} else {
    $result = $conn->query(
        "SELECT pay.*, p.project_name FROM payments pay JOIN projects p ON pay.project_id = p.project_id
         ORDER BY pay.date DESC"
    );
    $quoted = null;
    $received = $conn->query("SELECT COALESCE(SUM(amount),0) t FROM payments")->fetch_assoc()['t'];
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h3>Payments</h3>
  <a href="add.php<?= $project_id ? '?project_id=' . $project_id : '' ?>" class="btn btn-primary">+ Record Payment</a>
</div>

<?php if (isset($_GET['added'])): ?>
  <div class="alert alert-success">Payment recorded.</div>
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
      <tr><th>Date</th><th>Project</th><th>Type</th><th>Mode</th><th class="text-end">Amount</th><th>Actions</th></tr>
    </thead>
    <tbody>
      <?php if ($result->num_rows === 0): ?>
        <tr><td colspan="5" class="text-center text-muted py-4">No payments recorded yet.</td></tr>
      <?php endif; ?>
      <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
          <td><?= date("d M Y", strtotime($row['date'])) ?></td>
          <td><?= htmlspecialchars($row['project_name']) ?></td>
          <td><?= htmlspecialchars($row['payment_type']) ?></td>
          <td><?= htmlspecialchars($row['mode']) ?></td>
          <td class="text-end">₹<?= number_format($row['amount'], 2) ?></td>
          <td>
            <form method="POST" action="delete.php" style="display:inline;" onsubmit="return confirm('⚠️ Delete this payment record?');">
              <input type="hidden" name="payment_id" value="<?= $row['payment_id'] ?>">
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
  <?php if ($project_id > 0): ?>
    <div class="d-flex justify-content-between"><span>Quotation Amount</span><strong>₹<?= number_format($quoted, 2) ?></strong></div>
    <div class="d-flex justify-content-between"><span>Received</span><strong>₹<?= number_format($received, 2) ?></strong></div>
    <div class="d-flex justify-content-between fs-5 border-top pt-2 mt-2">
      <span>Outstanding</span><strong>₹<?= number_format(max($quoted - $received, 0), 2) ?></strong>
    </div>
  <?php else: ?>
    <div class="d-flex justify-content-between fs-5"><span>Total Received (all projects)</span><strong>₹<?= number_format($received, 2) ?></strong></div>
  <?php endif; ?>
</div>

<?php include __DIR__ . "/../includes_footer.php"; ?>
