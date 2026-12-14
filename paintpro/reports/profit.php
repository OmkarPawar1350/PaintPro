<?php require_once __DIR__ . "/../config/db.php"; ?>
<?php include __DIR__ . "/../includes_header.php"; ?>

<?php
$result = $conn->query(
    "SELECT p.project_id, p.project_name, p.quotation_amount, c.name AS customer_name,
            COALESCE((SELECT SUM(amount) FROM payments WHERE project_id = p.project_id), 0) AS received,
            COALESCE((SELECT SUM(amount) FROM expenses WHERE project_id = p.project_id), 0) AS total_expenses
     FROM projects p
     JOIN customers c ON p.customer_id = c.customer_id
     ORDER BY p.created_at DESC"
);

$grandQuoted = 0; $grandReceived = 0; $grandExpenses = 0;
$rows = [];
while ($r = $result->fetch_assoc()) {
    $r['profit'] = $r['received'] - $r['total_expenses'];
    $grandQuoted += $r['quotation_amount'];
    $grandReceived += $r['received'];
    $grandExpenses += $r['total_expenses'];
    $rows[] = $r;
}
$grandProfit = $grandReceived - $grandExpenses;
?>

<h3 class="mb-4">Profitability Report</h3>

<div class="row g-3 mb-4">
  <div class="col-md-3">
    <div class="card p-3">
      <div class="text-muted small">Total Quoted</div>
      <div class="fs-3 fw-bold">₹<?= number_format($grandQuoted, 0) ?></div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card p-3">
      <div class="text-muted small">Total Received</div>
      <div class="fs-3 fw-bold">₹<?= number_format($grandReceived, 0) ?></div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card p-3">
      <div class="text-muted small">Total Expenses</div>
      <div class="fs-3 fw-bold">₹<?= number_format($grandExpenses, 0) ?></div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card p-3">
      <div class="text-muted small">Net Profit</div>
      <div class="fs-3 fw-bold" style="color: <?= $grandProfit >= 0 ? 'var(--teal)' : 'var(--brick)' ?>">₹<?= number_format($grandProfit, 0) ?></div>
    </div>
  </div>
</div>

<div class="card p-3">
  <table class="table table-hover align-middle">
    <thead>
      <tr><th>Project</th><th>Customer</th><th class="text-end">Quoted</th><th class="text-end">Received</th><th class="text-end">Expenses</th><th class="text-end">Profit</th></tr>
    </thead>
    <tbody>
      <?php if (count($rows) === 0): ?>
        <tr><td colspan="6" class="text-center text-muted py-4">No projects yet.</td></tr>
      <?php endif; ?>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><?= htmlspecialchars($r['project_name']) ?></td>
          <td><?= htmlspecialchars($r['customer_name']) ?></td>
          <td class="text-end">₹<?= number_format($r['quotation_amount'], 2) ?></td>
          <td class="text-end">₹<?= number_format($r['received'], 2) ?></td>
          <td class="text-end">₹<?= number_format($r['total_expenses'], 2) ?></td>
          <td class="text-end fw-bold" style="color: <?= $r['profit'] >= 0 ? 'var(--teal)' : 'var(--brick)' ?>">
            ₹<?= number_format($r['profit'], 2) ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<div class="text-muted small mt-2">
  Profit here = payments received minus recorded expenses. Once you're routinely logging labour wages as expenses too, this becomes an accurate real profit figure per project — useful both for the business and as a chart in your college report/dashboard.
</div>

<?php include __DIR__ . "/../includes_footer.php"; ?>
