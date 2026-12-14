<?php require_once __DIR__ . "/config/db.php"; ?>
<?php include __DIR__ . "/includes_header.php"; ?>

<?php
$customerCount = $conn->query("SELECT COUNT(*) c FROM customers")->fetch_assoc()['c'];
$projectCount  = $conn->query("SELECT COUNT(*) c FROM projects")->fetch_assoc()['c'];
$activeCount   = $conn->query("SELECT COUNT(*) c FROM projects WHERE status NOT IN ('Completed','Payment Completed')")->fetch_assoc()['c'];
$revenue       = $conn->query("SELECT COALESCE(SUM(amount),0) r FROM payments")->fetch_assoc()['r'];
$expenses      = $conn->query("SELECT COALESCE(SUM(amount),0) e FROM expenses")->fetch_assoc()['e'];
$profit        = $revenue - $expenses;
?>

<h3 class="mb-4">Dashboard</h3>

<div class="row g-3 mb-4">
  <div class="col-md-3">
    <div class="card p-3">
      <div class="text-muted small">Total Customers</div>
      <div class="fs-3 fw-bold"><?= $customerCount ?></div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card p-3">
      <div class="text-muted small">Active Projects</div>
      <div class="fs-3 fw-bold"><?= $activeCount ?> <span class="fs-6 text-muted fw-normal">/ <?= $projectCount ?></span></div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card p-3">
      <div class="text-muted small">Revenue Collected</div>
      <div class="fs-3 fw-bold">₹<?= number_format($revenue, 0) ?></div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card p-3">
      <div class="text-muted small">Net Profit</div>
      <div class="fs-3 fw-bold" style="color: <?= $profit >= 0 ? 'var(--teal)' : 'var(--brick)' ?>">₹<?= number_format($profit, 0) ?></div>
    </div>
  </div>
</div>

<div class="card p-3 mb-3">
  <h5>Core Workflow</h5>
  <a href="/paintpro/customers/add.php" class="btn btn-primary me-2 mb-2">+ Add Customer</a>
  <a href="/paintpro/projects/add.php" class="btn btn-primary me-2 mb-2">+ Add Project</a>
  <a href="/paintpro/measurements/add.php" class="btn btn-primary me-2 mb-2">+ Add Measurement</a>
  <a href="/paintpro/quotations/create.php" class="btn btn-primary me-2 mb-2">+ Create Quotation</a>
  <a href="/paintpro/projects/list.php" class="btn btn-outline-secondary mb-2">View All Projects</a>
</div>

<div class="card p-3">
  <h5>Operations</h5>
  <a href="/paintpro/labour/list.php" class="btn btn-outline-secondary me-2 mb-2">Labour</a>
  <a href="/paintpro/materials/list.php" class="btn btn-outline-secondary me-2 mb-2">Materials</a>
  <a href="/paintpro/expenses/list.php" class="btn btn-outline-secondary me-2 mb-2">Expenses</a>
  <a href="/paintpro/payments/list.php" class="btn btn-outline-secondary me-2 mb-2">Payments</a>
  <a href="/paintpro/reports/profit.php" class="btn btn-outline-secondary mb-2">Profit Report</a>
</div>

<?php include __DIR__ . "/includes_footer.php"; ?>
