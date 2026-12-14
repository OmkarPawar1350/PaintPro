<?php require_once __DIR__ . "/../config/db.php"; ?>
<?php include __DIR__ . "/../includes_header.php"; ?>

<?php
$result = $conn->query(
    "SELECT q.quotation_id, q.total_amount, q.created_at, p.project_name, c.name AS customer_name
     FROM quotations q
     JOIN projects p ON q.project_id = p.project_id
     JOIN customers c ON p.customer_id = c.customer_id
     ORDER BY q.created_at DESC"
);
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h3>Quotations</h3>
  <a href="create.php" class="btn btn-primary">+ Create Quotation</a>
</div>

<div class="card p-3">
  <table class="table table-hover align-middle">
    <thead>
      <tr><th>#</th><th>Project</th><th>Customer</th><th>Amount</th><th>Date</th><th></th></tr>
    </thead>
    <tbody>
      <?php if ($result->num_rows === 0): ?>
        <tr><td colspan="6" class="text-center text-muted py-4">No quotations yet.</td></tr>
      <?php endif; ?>
      <?php while ($q = $result->fetch_assoc()): ?>
        <tr>
          <td>#<?= str_pad($q['quotation_id'], 4, '0', STR_PAD_LEFT) ?></td>
          <td><?= htmlspecialchars($q['project_name']) ?></td>
          <td><?= htmlspecialchars($q['customer_name']) ?></td>
          <td>₹<?= number_format($q['total_amount'], 2) ?></td>
          <td><?= date("d M Y", strtotime($q['created_at'])) ?></td>
          <td><a href="view.php?id=<?= $q['quotation_id'] ?>" class="btn btn-sm btn-outline-primary">View / Print</a></td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<?php include __DIR__ . "/../includes_footer.php"; ?>
