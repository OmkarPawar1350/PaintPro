<?php require_once __DIR__ . "/../config/db.php"; ?>
<?php include __DIR__ . "/../includes_header.php"; ?>

<?php
// Get overall statistics
$stats_sql = "
    SELECT
        COUNT(DISTINCT p.project_id) as total_projects,
        COALESCE(SUM(p.quotation_amount), 0) as total_quoted,
        COALESCE(SUM(pay.amount), 0) as total_received,
        COALESCE(SUM(exp.amount), 0) as total_expenses
    FROM projects p
    LEFT JOIN (SELECT project_id, SUM(amount) as amount FROM payments GROUP BY project_id) pay
        ON p.project_id = pay.project_id
    LEFT JOIN (SELECT project_id, SUM(amount) as amount FROM expenses GROUP BY project_id) exp
        ON p.project_id = exp.project_id
";
$stats = $conn->query($stats_sql)->fetch_assoc();

$total_profit = $stats['total_received'] - $stats['total_expenses'];
$profit_margin = $stats['total_received'] > 0 ? ($total_profit / $stats['total_received']) * 100 : 0;

// Get project-wise profit analysis
$projects_sql = "
    SELECT
        p.project_id,
        p.project_name,
        c.name as customer_name,
        p.status,
        p.quotation_amount,
        COALESCE(pay.total_paid, 0) as total_paid,
        COALESCE(exp.total_expense, 0) as total_expense,
        (COALESCE(pay.total_paid, 0) - COALESCE(exp.total_expense, 0)) as profit,
        p.start_date,
        p.end_date
    FROM projects p
    JOIN customers c ON p.customer_id = c.customer_id
    LEFT JOIN (SELECT project_id, SUM(amount) as total_paid FROM payments GROUP BY project_id) pay
        ON p.project_id = pay.project_id
    LEFT JOIN (SELECT project_id, SUM(amount) as total_expense FROM expenses GROUP BY project_id) exp
        ON p.project_id = exp.project_id
    ORDER BY p.created_at DESC
";
$projects = $conn->query($projects_sql);

// Get expense breakdown
$expense_breakdown_sql = "
    SELECT
        category,
        SUM(amount) as total,
        COUNT(*) as count
    FROM expenses
    GROUP BY category
    ORDER BY total DESC
";
$expense_breakdown = $conn->query($expense_breakdown_sql);

// Get monthly revenue trend (last 6 months)
$revenue_trend_sql = "
    SELECT
        DATE_FORMAT(date, '%Y-%m') as month,
        SUM(amount) as revenue
    FROM payments
    WHERE date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(date, '%Y-%m')
    ORDER BY month
";
$revenue_trend = $conn->query($revenue_trend_sql);
$months = [];
$revenues = [];
while($row = $revenue_trend->fetch_assoc()) {
    $months[] = date('M Y', strtotime($row['month'] . '-01'));
    $revenues[] = $row['revenue'];
}
?>

<div class="page-header">
  <h3>Profit & Analytics</h3>
  <div class="subtitle">Business performance and financial insights</div>
</div>

<!-- Overall Statistics -->
<div class="row g-4 mb-4">
  <div class="col-md-3">
    <div class="stat-card blue">
      <div class="stat-icon">
        <i class="bi bi-briefcase-fill"></i>
      </div>
      <div class="stat-label">Total Projects</div>
      <div class="stat-value"><?= $stats['total_projects'] ?></div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="stat-card coral">
      <div class="stat-icon">
        <i class="bi bi-cash-stack"></i>
      </div>
      <div class="stat-label">Revenue Received</div>
      <div class="stat-value">₹<?= number_format($stats['total_received']/1000, 0) ?>K</div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="stat-card yellow">
      <div class="stat-icon">
        <i class="bi bi-receipt"></i>
      </div>
      <div class="stat-label">Total Expenses</div>
      <div class="stat-value">₹<?= number_format($stats['total_expenses']/1000, 0) ?>K</div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="stat-card <?= $total_profit >= 0 ? 'green' : 'yellow' ?>">
      <div class="stat-icon">
        <i class="bi bi-graph-up-arrow"></i>
      </div>
      <div class="stat-label">Net Profit</div>
      <div class="stat-value">₹<?= number_format($total_profit/1000, 0) ?>K</div>
      <small class="text-muted"><?= number_format($profit_margin, 1) ?>% margin</small>
    </div>
  </div>
</div>

<div class="row g-4 mb-4">
  <!-- Revenue Trend Chart -->
  <div class="col-md-8">
    <div class="card">
      <div class="card-body">
        <h5 class="mb-4"><i class="bi bi-graph-up text-primary"></i> Revenue Trend (Last 6 Months)</h5>
        <canvas id="revenueTrendChart" height="80"></canvas>
      </div>
    </div>
  </div>

  <!-- Expense Breakdown -->
  <div class="col-md-4">
    <div class="card">
      <div class="card-body">
        <h5 class="mb-4"><i class="bi bi-pie-chart text-primary"></i> Expense Breakdown</h5>
        <?php
        $expense_breakdown->data_seek(0);
        $total_exp = $stats['total_expenses'];
        while($exp = $expense_breakdown->fetch_assoc()):
          $percentage = $total_exp > 0 ? ($exp['total'] / $total_exp) * 100 : 0;
          $color = [
            'Material' => 'primary',
            'Labour' => 'success',
            'Transport' => 'warning',
            'Other' => 'secondary'
          ][$exp['category']];
        ?>
        <div class="mb-3">
          <div class="d-flex justify-content-between mb-1">
            <span class="badge bg-<?= $color ?>"><?= $exp['category'] ?></span>
            <strong>₹<?= number_format($exp['total'], 0) ?></strong>
          </div>
          <div class="progress" style="height: 8px;">
            <div class="progress-bar bg-<?= $color ?>" style="width: <?= $percentage ?>%"></div>
          </div>
          <small class="text-muted"><?= number_format($percentage, 1) ?>% of total expenses</small>
        </div>
        <?php endwhile; ?>
      </div>
    </div>
  </div>
</div>

<!-- Project-wise Profit Table -->
<div class="card">
  <div class="card-body">
    <h5 class="mb-4"><i class="bi bi-table text-primary"></i> Project-wise Profit Analysis</h5>
    <?php if ($projects->num_rows > 0): ?>
    <div class="table-responsive">
      <table class="table table-hover">
        <thead>
          <tr>
            <th>Project</th>
            <th>Status</th>
            <th>Quotation</th>
            <th>Received</th>
            <th>Expenses</th>
            <th>Profit/Loss</th>
            <th>Margin</th>
          </tr>
        </thead>
        <tbody>
        <?php while($row = $projects->fetch_assoc()):
          $margin = $row['total_paid'] > 0 ? ($row['profit'] / $row['total_paid']) * 100 : 0;
          $profit_class = $row['profit'] >= 0 ? 'success' : 'danger';
        ?>
          <tr>
            <td>
              <strong><?= htmlspecialchars($row['project_name']) ?></strong><br>
              <small class="text-muted"><?= htmlspecialchars($row['customer_name']) ?></small>
            </td>
            <td>
              <span class="badge bg-secondary" style="font-size: 11px;">
                <?= $row['status'] ?>
              </span>
            </td>
            <td>₹<?= number_format($row['quotation_amount'], 0) ?></td>
            <td>
              <strong class="text-primary">₹<?= number_format($row['total_paid'], 0) ?></strong><br>
              <?php
              $paid_pct = $row['quotation_amount'] > 0 ? ($row['total_paid'] / $row['quotation_amount']) * 100 : 0;
              ?>
              <small class="text-muted"><?= number_format($paid_pct, 0) ?>% received</small>
            </td>
            <td>₹<?= number_format($row['total_expense'], 0) ?></td>
            <td>
              <strong class="text-<?= $profit_class ?>">
                <?= $row['profit'] >= 0 ? '+' : '' ?>₹<?= number_format($row['profit'], 0) ?>
              </strong>
            </td>
            <td>
              <span class="badge bg-<?= $profit_class ?>">
                <?= number_format($margin, 1) ?>%
              </span>
            </td>
          </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>
    <?php else: ?>
      <div class="text-center py-5 text-muted">
        <i class="bi bi-graph-up" style="font-size: 48px;"></i>
        <p class="mt-3">No project data available yet</p>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
const ctx = document.getElementById('revenueTrendChart');
new Chart(ctx, {
  type: 'line',
  data: {
    labels: <?= json_encode($months) ?>,
    datasets: [{
      label: 'Revenue (₹)',
      data: <?= json_encode($revenues) ?>,
      borderColor: '#2C5F7E',
      backgroundColor: 'rgba(44, 95, 126, 0.1)',
      borderWidth: 3,
      fill: true,
      tension: 0.4,
      pointRadius: 5,
      pointBackgroundColor: '#2C5F7E',
      pointBorderColor: '#fff',
      pointBorderWidth: 2
    }]
  },
  options: {
    responsive: true,
    maintainAspectRatio: true,
    plugins: {
      legend: {
        display: false
      },
      tooltip: {
        backgroundColor: 'rgba(0,0,0,0.8)',
        padding: 12,
        titleFont: { size: 14, weight: 'bold' },
        bodyFont: { size: 13 },
        callbacks: {
          label: function(context) {
            return 'Revenue: ₹' + context.parsed.y.toLocaleString('en-IN');
          }
        }
      }
    },
    scales: {
      y: {
        beginAtZero: true,
        ticks: {
          callback: function(value) {
            return '₹' + (value/1000) + 'K';
          }
        }
      }
    }
  }
});
</script>

<?php include __DIR__ . "/../includes_footer.php"; ?>
