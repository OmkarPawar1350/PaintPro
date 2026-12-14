<?php
require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/includes_header.php";

$uid = currentUserId();

// Safe helper: returns first column of first row, or default if query fails
function safeQuery($conn, $sql, $default = 0) {
    $res = $conn->query($sql);
    if ($res && $res->num_rows > 0) {
        return $res->fetch_assoc()['c'];
    }
    return $default;
}

$customerCount = safeQuery($conn, "SELECT COUNT(*) c FROM customers WHERE owner_id = $uid");
$projectCount  = safeQuery($conn, "SELECT COUNT(*) c FROM projects WHERE owner_id = $uid");
$activeCount   = safeQuery($conn, "SELECT COUNT(*) c FROM projects WHERE owner_id = $uid AND status NOT IN ('Completed','Payment Completed')");
$revenue       = safeQuery($conn, "SELECT COALESCE(SUM(amount),0) r FROM payments p JOIN projects pr ON p.project_id = pr.project_id WHERE pr.owner_id = $uid");
$expenses      = $conn->query("SELECT COALESCE(SUM(amount),0) e FROM expenses e JOIN projects pr ON e.project_id = pr.project_id WHERE pr.owner_id = $uid")->fetch_assoc()['e'];
$profit        = $revenue - $expenses;

$recentProjects = $conn->query("
    SELECT p.*, c.name as customer_name
    FROM projects p
    JOIN customers c ON p.customer_id = c.customer_id
    WHERE p.owner_id = $uid
    ORDER BY p.created_at DESC
    LIMIT 5
");
?>
<div class="d-flex justify-content-between align-items-start mb-5 flex-wrap gap-3">
  <div>
    <h2 class="mb-1" style="font-size:2.5rem;">Dashboard</h2>
    <p class="text-muted mb-0" style="font-size:1rem;">Welcome back, <?= htmlspecialchars(getUserName()) ?> — here's your business at a glance</p>
  </div>
  <div style="font-size:0.85rem; color:var(--text-muted); text-align:right; background:rgba(255,255,255,0.7); backdrop-filter:blur(8px); padding:10px 18px; border-radius:12px; border:1px solid rgba(226,232,240,0.6);">
    <i class="bi bi-clock me-1"></i> <?= date('l, d M Y') ?>
  </div>
</div>

<div class="row g-4 mb-5">
  <div class="col-md-3">
    <div class="simple-stat-card" style="border-top: 4px solid #0D9488;">
      <div style="font-size:2rem; margin-bottom:8px;"><i class="bi bi-people-fill" style="color:#0D9488;"></i></div>
      <div class="stat-number"><?= $customerCount ?></div>
      <div class="stat-label">Customers</div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="simple-stat-card" style="border-top: 4px solid #8B5CF6;">
      <div style="font-size:2rem; margin-bottom:8px;"><i class="bi bi-briefcase-fill" style="color:#8B5CF6;"></i></div>
      <div class="stat-number" style="background: linear-gradient(135deg, #8B5CF6 0%, #A78BFA 100%); -webkit-background-clip:text; -webkit-text-fill-color:transparent;"><?= $activeCount ?></div>
      <div class="stat-label">Active Projects</div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="simple-stat-card" style="border-top: 4px solid #F59E0B;">
      <div style="font-size:2rem; margin-bottom:8px;"><i class="bi bi-currency-rupee" style="color:#F59E0B;"></i></div>
      <div class="stat-number" style="background: linear-gradient(135deg, #F59E0B 0%, #FCD34D 100%); -webkit-background-clip:text; -webkit-text-fill-color:transparent;">₹<?= number_format($revenue/100000, 1) ?>L</div>
      <div class="stat-label">Revenue Collected</div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="simple-stat-card" style="border-top: 4px solid <?= $profit >= 0 ? '#0D9488' : '#EF4444' ?>;">
      <div style="font-size:2rem; margin-bottom:8px;"><?= $profit >= 0 ? '<i class="bi bi-graph-up-arrow" style="color:#0D9488;"></i>' : '<i class="bi bi-graph-down-arrow" style="color:#EF4444;"></i>' ?></div>
      <div class="stat-number" style="background: <?= $profit >= 0 ? 'linear-gradient(135deg, #0D9488 0%, #14B8A6 100%)' : 'linear-gradient(135deg, #EF4444 0%, #F87171 100%)' ?>; -webkit-background-clip:text; -webkit-text-fill-color:transparent;">
        <?= $profit >= 0 ? '+' : '' ?>₹<?= number_format(abs($profit)/100000, 1) ?>L
      </div>
      <div class="stat-label">Net Profit</div>
    </div>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-5">
    <div class="action-card h-100">
      <h5><i class="bi bi-lightning-fill me-2" style="-webkit-text-fill-color:inherit;"></i>Quick Actions</h5>
      <div class="d-grid gap-2">
        <a href="/paintpro/customers/add.php" class="btn btn-primary">
          <i class="bi bi-person-plus me-2"></i>Add New Customer
        </a>
        <a href="/paintpro/projects/add.php" class="btn btn-primary">
          <i class="bi bi-briefcase-plus me-2"></i>Create Project
        </a>
        <a href="/paintpro/attendance/record.php" class="btn btn-outline-secondary">
          <i class="bi bi-calendar-check me-2"></i>Record Attendance
        </a>
      </div>
    </div>
  </div>
  <div class="col-lg-7">
    <div class="action-card h-100" style="padding: 32px;">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 style="margin:0;"><i class="bi bi-clock-history me-2" style="-webkit-text-fill-color:inherit;"></i>Recent Projects</h5>
        <a href="/paintpro/projects/list.php" class="btn btn-sm btn-outline-secondary">View All</a>
      </div>
      <?php if ($recentProjects->num_rows === 0): ?>
        <div class="text-center py-4 text-muted">
          <i class="bi bi-briefcase" style="font-size:2.5rem;"></i>
          <p class="mt-2 mb-0">No projects yet.</p>
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead>
              <tr><th>Project</th><th>Customer</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
              <?php while ($p = $recentProjects->fetch_assoc()): ?>
                <tr>
                  <td><strong><?= htmlspecialchars($p['project_name']) ?></strong></td>
                  <td><?= htmlspecialchars($p['customer_name']) ?></td>
                  <td><span class="badge text-bg-secondary"><?= $p['status'] ?></span></td>
                  <td>
                    <a href="/paintpro/attendance/project_summary.php?project_id=<?= $p['project_id'] ?>" class="btn btn-sm btn-outline-primary">Labour</a>
                  </td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php include __DIR__ . "/includes_footer.php"; ?>