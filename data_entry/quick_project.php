<?php require_once __DIR__ . "/../config/db.php"; ?>
<?php
// Quick data entry form for past projects - all in one page
$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $conn->begin_transaction();
    try {
        // 1. Customer
        $cust_name = trim($_POST["customer_name"]);
        $cust_phone = trim($_POST["customer_phone"]);
        $cust_email = trim($_POST["customer_email"]);
        $property_type = $_POST["property_type"];

        $stmt = $conn->prepare("INSERT INTO customers (name, phone, email, property_type) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $cust_name, $cust_phone, $cust_email, $property_type);
        $stmt->execute();
        $customer_id = $stmt->insert_id;

        // 2. Project
        $proj_name = trim($_POST["project_name"]);
        $location = trim($_POST["location"]);
        $start_date = $_POST["start_date"];
        $end_date = $_POST["end_date"];
        $total_area = (float)$_POST["total_area_sqft"];
        $status = "Completed";

        $stmt = $conn->prepare("INSERT INTO projects (customer_id, project_name, location, start_date, end_date, status, total_area_sqft) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssssd", $customer_id, $proj_name, $location, $start_date, $end_date, $status, $total_area);
        $stmt->execute();
        $project_id = $stmt->insert_id;

        // 3. Quotation (actual costs)
        $material_cost = (float)$_POST["material_cost"];
        $labour_cost = (float)$_POST["labour_cost"];
        $transport_cost = (float)$_POST["transport_cost"];
        $misc_cost = (float)$_POST["misc_cost"];
        $total_amount = (float)$_POST["total_quoted"];
        $profit_margin = $total_amount > 0 ? (($total_amount - ($material_cost + $labour_cost + $transport_cost + $misc_cost)) / ($material_cost + $labour_cost + $transport_cost + $misc_cost)) * 100 : 0;

        $stmt = $conn->prepare("INSERT INTO quotations (project_id, material_cost, labour_cost, transport_cost, misc_cost, profit_margin_pct, total_amount) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("idddddd", $project_id, $material_cost, $labour_cost, $transport_cost, $misc_cost, $profit_margin, $total_amount);
        $stmt->execute();

        // Update project quotation amount
        $conn->query("UPDATE projects SET quotation_amount = $total_amount WHERE project_id = $project_id");

        // 4. Expenses (mirror the costs)
        $stmt = $conn->prepare("INSERT INTO expenses (project_id, category, amount, date, description) VALUES (?, ?, ?, ?, ?)");

        if ($material_cost > 0) {
            $cat = "Material"; $desc = "Material costs";
            $stmt->bind_param("isdss", $project_id, $cat, $material_cost, $end_date, $desc);
            $stmt->execute();
        }
        if ($labour_cost > 0) {
            $cat = "Labour"; $desc = "Labour costs";
            $stmt->bind_param("isdss", $project_id, $cat, $labour_cost, $end_date, $desc);
            $stmt->execute();
        }
        if ($transport_cost > 0) {
            $cat = "Transport"; $desc = "Transport costs";
            $stmt->bind_param("isdss", $project_id, $cat, $transport_cost, $end_date, $desc);
            $stmt->execute();
        }
        if ($misc_cost > 0) {
            $cat = "Other"; $desc = "Miscellaneous costs";
            $stmt->bind_param("isdss", $project_id, $cat, $misc_cost, $end_date, $desc);
            $stmt->execute();
        }

        // 5. Payment (full amount received for completed project)
        $payment_type = "Final";
        $mode = "Cash";
        $stmt = $conn->prepare("INSERT INTO payments (project_id, amount, date, payment_type, mode) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("idsss", $project_id, $total_amount, $end_date, $payment_type, $mode);
        $stmt->execute();

        $conn->commit();
        $success = "✅ Project #$project_id added successfully! <a href='quick_project.php'>Add another</a> | <a href='../projects/list.php'>View all projects</a>";

    } catch (Exception $e) {
        $conn->rollback();
        $error = "Error: " . $e->getMessage();
    }
}
?>
<?php include __DIR__ . "/../includes_header.php"; ?>

<div class="page-header">
  <h3>Quick Project Entry (Past Projects)</h3>
  <div class="subtitle">Enter completed projects for ML training data</div>
</div>

<?php if ($error): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<?php if ($success): ?>
  <div class="alert alert-success"><?= $success ?></div>
<?php endif; ?>

<form method="POST" class="needs-validation" novalidate>

  <!-- Customer Info -->
  <div class="card p-4 mb-3">
    <h5 class="mb-3">Customer Details</h5>
    <div class="row">
      <div class="col-md-6 mb-3">
        <label class="form-label">Customer Name *</label>
        <input type="text" name="customer_name" class="form-control" required>
      </div>
      <div class="col-md-3 mb-3">
        <label class="form-label">Phone *</label>
        <input type="text" name="customer_phone" class="form-control" required>
      </div>
      <div class="col-md-3 mb-3">
        <label class="form-label">Property Type *</label>
        <select name="property_type" class="form-select" required>
          <option value="Residential">Residential</option>
          <option value="Commercial">Commercial</option>
        </select>
      </div>
    </div>
    <div class="row">
      <div class="col-md-6 mb-3">
        <label class="form-label">Email (optional)</label>
        <input type="email" name="customer_email" class="form-control">
      </div>
    </div>
  </div>

  <!-- Project Info -->
  <div class="card p-4 mb-3">
    <h5 class="mb-3">Project Details</h5>
    <div class="row">
      <div class="col-md-6 mb-3">
        <label class="form-label">Project Name *</label>
        <input type="text" name="project_name" class="form-control" placeholder="e.g., 3BHK Flat Painting" required>
      </div>
      <div class="col-md-6 mb-3">
        <label class="form-label">Location *</label>
        <input type="text" name="location" class="form-control" required>
      </div>
    </div>
    <div class="row">
      <div class="col-md-4 mb-3">
        <label class="form-label">Start Date *</label>
        <input type="date" name="start_date" class="form-control" required>
      </div>
      <div class="col-md-4 mb-3">
        <label class="form-label">End Date *</label>
        <input type="date" name="end_date" class="form-control" required>
      </div>
      <div class="col-md-4 mb-3">
        <label class="form-label">Total Area (sqft) *</label>
        <input type="number" step="0.01" name="total_area_sqft" class="form-control" required>
      </div>
    </div>
  </div>

  <!-- Cost Breakdown -->
  <div class="card p-4 mb-3">
    <h5 class="mb-3">Actual Costs (What you spent)</h5>
    <div class="row">
      <div class="col-md-3 mb-3">
        <label class="form-label">Material Cost (₹) *</label>
        <input type="number" step="0.01" name="material_cost" id="material_cost" class="form-control cost-input" required>
      </div>
      <div class="col-md-3 mb-3">
        <label class="form-label">Labour Cost (₹) *</label>
        <input type="number" step="0.01" name="labour_cost" id="labour_cost" class="form-control cost-input" required>
      </div>
      <div class="col-md-3 mb-3">
        <label class="form-label">Transport Cost (₹)</label>
        <input type="number" step="0.01" name="transport_cost" id="transport_cost" class="form-control cost-input" value="0">
      </div>
      <div class="col-md-3 mb-3">
        <label class="form-label">Misc Cost (₹)</label>
        <input type="number" step="0.01" name="misc_cost" id="misc_cost" class="form-control cost-input" value="0">
      </div>
    </div>
    <div class="row">
      <div class="col-md-6 mb-3">
        <label class="form-label">Total Amount Quoted/Received (₹) *</label>
        <input type="number" step="0.01" name="total_quoted" id="total_quoted" class="form-control" required>
        <div class="form-text">What the customer actually paid</div>
      </div>
      <div class="col-md-6 mb-3">
        <label class="form-label">Calculated Profit</label>
        <div class="form-control-plaintext fs-5 fw-bold" id="profit_display">₹0</div>
      </div>
    </div>
  </div>

  <button type="submit" class="btn btn-primary btn-lg">Save Project</button>
  <a href="../projects/list.php" class="btn btn-outline-secondary btn-lg">View All Projects</a>
</form>

<script>
// Auto-calculate profit
document.querySelectorAll('.cost-input, #total_quoted').forEach(el => {
  el.addEventListener('input', calculateProfit);
});

function calculateProfit() {
  const material = parseFloat(document.getElementById('material_cost').value) || 0;
  const labour = parseFloat(document.getElementById('labour_cost').value) || 0;
  const transport = parseFloat(document.getElementById('transport_cost').value) || 0;
  const misc = parseFloat(document.getElementById('misc_cost').value) || 0;
  const quoted = parseFloat(document.getElementById('total_quoted').value) || 0;

  const totalCost = material + labour + transport + misc;
  const profit = quoted - totalCost;

  document.getElementById('profit_display').textContent = '₹' + profit.toFixed(2);
  document.getElementById('profit_display').style.color = profit >= 0 ? 'var(--teal)' : 'var(--brick)';
}
</script>

<?php include __DIR__ . "/../includes_footer.php"; ?>
