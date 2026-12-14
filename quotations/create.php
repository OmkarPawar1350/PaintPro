<?php require_once __DIR__ . "/../config/db.php"; ?>
<?php
$error = "";
$preselect_project = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;

$projects = $conn->query(
    "SELECT p.project_id, p.project_name, p.total_area_sqft, c.name AS customer_name
     FROM projects p JOIN customers c ON p.customer_id = c.customer_id
     WHERE p.total_area_sqft > 0
     ORDER BY p.created_at DESC"
);

$materials = $conn->query("SELECT * FROM materials ORDER BY name");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $project_id       = (int)$_POST["project_id"];
    $labour_cost      = (float)$_POST["labour_cost"];
    $transport_cost   = (float)$_POST["transport_cost"];
    $misc_cost        = (float)$_POST["misc_cost"];
    $profit_margin    = (float)$_POST["profit_margin_pct"];
    $validity_days    = (int)$_POST["validity_days"];
    $terms            = trim($_POST["terms"]);
    $mat_ids          = $_POST["material_id"] ?? [];
    $mat_qtys         = $_POST["quantity"] ?? [];

    if ($project_id === 0) {
        $error = "Please select a project.";
    } else {
        // Recalculate material cost server-side (never trust client-submitted prices)
        $material_cost = 0;
        $line_items = [];
        foreach ($mat_ids as $i => $mid) {
            $qty = (float)$mat_qtys[$i];
            if ($qty <= 0) continue;
            $mstmt = $conn->prepare("SELECT * FROM materials WHERE material_id = ?");
            $mstmt->bind_param("i", $mid);
            $mstmt->execute();
            $m = $mstmt->get_result()->fetch_assoc();
            if ($m) {
                $lineCost = $qty * $m['price_per_unit'];
                $material_cost += $lineCost;
                $line_items[] = [
                    'name' => $m['name'],
                    'brand' => $m['brand'],
                    'unit' => $m['unit'],
                    'qty' => $qty,
                    'price_per_unit' => $m['price_per_unit'],
                    'cost' => $lineCost,
                ];
            }
        }

        $subtotal = $material_cost + $labour_cost + $transport_cost + $misc_cost;
        $total_amount = $subtotal * (1 + $profit_margin / 100);

        $stmt = $conn->prepare(
            "INSERT INTO quotations
             (project_id, material_cost, labour_cost, transport_cost, misc_cost, line_items,
              profit_margin_pct, total_amount, validity_days, terms)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $line_items_json = json_encode($line_items);
        $stmt->bind_param(
            "idddsddiis",
            $project_id, $material_cost, $labour_cost, $transport_cost, $misc_cost,
            $line_items_json, $profit_margin, $total_amount, $validity_days, $terms
        );

        if ($stmt->execute()) {
            $qid = $stmt->insert_id;
            // Sync the project's quotation_amount and move status forward
            $conn->query("UPDATE projects SET quotation_amount = $total_amount,
                          status = IF(status IN ('Enquiry','Site Visit'), 'Quotation Sent', status)
                          WHERE project_id = $project_id");
            header("Location: view.php?id=$qid");
            exit;
        } else {
            $error = "Something went wrong: " . $stmt->error;
        }
    }
}
?>
<?php include __DIR__ . "/../includes_header.php"; ?>

<h3 class="mb-4">Create Quotation</h3>

<?php if ($error): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<?php if ($projects->num_rows === 0): ?>
  <div class="alert alert-warning">
    No projects with measurements yet. Add room measurements first so there's an area to estimate from.
    <a href="/paintpro/measurements/add.php">Add measurements</a>.
  </div>
<?php else: ?>

<form method="POST" id="quoteForm">
<div class="card p-4 mb-3">
  <label class="form-label">Project *</label>
  <select name="project_id" id="project_id" class="form-select" required onchange="updateArea()">
    <option value="">-- Select Project --</option>
    <?php
    $projectAreas = [];
    while ($p = $projects->fetch_assoc()):
        $projectAreas[$p['project_id']] = $p['total_area_sqft'];
    ?>
      <option value="<?= $p['project_id'] ?>" data-area="<?= $p['total_area_sqft'] ?>"
        <?= $p['project_id'] == $preselect_project ? 'selected' : '' ?>>
        <?= htmlspecialchars($p['project_name']) ?> — <?= htmlspecialchars($p['customer_name']) ?>
        (<?= number_format($p['total_area_sqft'], 0) ?> sqft)
      </option>
    <?php endwhile; ?>
  </select>
  <div class="form-text">Total measured area: <strong><span id="areaDisplay">0</span> sqft</strong> (wall + ceiling, from Measurements)</div>
</div>

<div class="card p-4 mb-3">
  <h5>Estimated Materials</h5>
  <p class="text-muted small">Quantities are auto-estimated from area ÷ coverage per unit. Edit any quantity before saving.</p>
  <table class="table" id="materialsTable">
    <thead>
      <tr><th>Material</th><th>Brand</th><th>Coverage/unit</th><th>Price/unit</th><th>Qty (<span id="unitLabelHead"></span>)</th><th>Line Cost</th></tr>
    </thead>
    <tbody>
      <?php while ($m = $materials->fetch_assoc()): ?>
        <tr>
          <td>
            <?= htmlspecialchars($m['name']) ?>
            <input type="hidden" name="material_id[]" value="<?= $m['material_id'] ?>">
          </td>
          <td><?= htmlspecialchars($m['brand']) ?></td>
          <td><?= $m['coverage_sqft_per_unit'] ?> sqft/<?= htmlspecialchars($m['unit']) ?></td>
          <td>₹<?= number_format($m['price_per_unit'], 2) ?></td>
          <td>
            <input type="number" step="0.1" name="quantity[]" class="form-control qty-input"
                   data-price="<?= $m['price_per_unit'] ?>" data-coverage="<?= $m['coverage_sqft_per_unit'] ?>"
                   value="0" oninput="recalcAll()">
          </td>
          <td class="line-cost">₹0.00</td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<div class="card p-4 mb-3">
  <h5>Other Costs</h5>
  <div class="row">
    <div class="col mb-3">
      <label class="form-label">Labour Cost (₹)</label>
      <input type="number" step="0.01" name="labour_cost" id="labour_cost" class="form-control" value="0" oninput="recalcAll()">
    </div>
    <div class="col mb-3">
      <label class="form-label">Transport Cost (₹)</label>
      <input type="number" step="0.01" name="transport_cost" id="transport_cost" class="form-control" value="0" oninput="recalcAll()">
    </div>
    <div class="col mb-3">
      <label class="form-label">Miscellaneous (₹)</label>
      <input type="number" step="0.01" name="misc_cost" id="misc_cost" class="form-control" value="0" oninput="recalcAll()">
    </div>
    <div class="col mb-3">
      <label class="form-label">Profit Margin (%)</label>
      <input type="number" step="0.1" name="profit_margin_pct" id="profit_margin_pct" class="form-control" value="15" oninput="recalcAll()">
    </div>
  </div>
  <div class="row">
    <div class="col-md-4 mb-3">
      <label class="form-label">Quotation Validity (days)</label>
      <input type="number" name="validity_days" class="form-control" value="15">
    </div>
  </div>
  <div class="mb-3">
    <label class="form-label">Terms & Conditions</label>
    <textarea name="terms" class="form-control" rows="3">50% advance before work starts, balance on completion. Rates valid for the validity period stated above. Any extra work beyond scope will be billed separately.</textarea>
  </div>
</div>

<div class="card p-4 mb-3 bg-light">
  <div class="d-flex justify-content-between"><span>Material Cost</span><strong id="sumMaterial">₹0.00</strong></div>
  <div class="d-flex justify-content-between"><span>Labour + Transport + Misc</span><strong id="sumOther">₹0.00</strong></div>
  <div class="d-flex justify-content-between"><span>Subtotal</span><strong id="sumSubtotal">₹0.00</strong></div>
  <div class="d-flex justify-content-between"><span>Profit Margin</span><strong id="sumMargin">₹0.00</strong></div>
  <hr>
  <div class="d-flex justify-content-between fs-5"><span>Total Quotation Amount</span><strong id="sumTotal">₹0.00</strong></div>
</div>

<button type="submit" class="btn btn-primary btn-lg">Save & Generate Quotation</button>
</form>

<script>
const projectAreas = <?= json_encode($projectAreas) ?>;

function updateArea() {
    const sel = document.getElementById('project_id');
    const area = parseFloat(sel.options[sel.selectedIndex]?.dataset.area) || 0;
    document.getElementById('areaDisplay').textContent = area.toFixed(0);

    // Auto-fill each material quantity = area / coverage
    document.querySelectorAll('.qty-input').forEach(input => {
        const coverage = parseFloat(input.dataset.coverage) || 1;
        input.value = area > 0 ? (area / coverage).toFixed(1) : 0;
    });
    recalcAll();
}

function recalcAll() {
    let materialTotal = 0;
    document.querySelectorAll('.qty-input').forEach(input => {
        const qty = parseFloat(input.value) || 0;
        const price = parseFloat(input.dataset.price) || 0;
        const cost = qty * price;
        materialTotal += cost;
        input.closest('tr').querySelector('.line-cost').textContent = '₹' + cost.toFixed(2);
    });

    const labour = parseFloat(document.getElementById('labour_cost').value) || 0;
    const transport = parseFloat(document.getElementById('transport_cost').value) || 0;
    const misc = parseFloat(document.getElementById('misc_cost').value) || 0;
    const marginPct = parseFloat(document.getElementById('profit_margin_pct').value) || 0;

    const otherTotal = labour + transport + misc;
    const subtotal = materialTotal + otherTotal;
    const margin = subtotal * (marginPct / 100);
    const total = subtotal + margin;

    document.getElementById('sumMaterial').textContent = '₹' + materialTotal.toFixed(2);
    document.getElementById('sumOther').textContent = '₹' + otherTotal.toFixed(2);
    document.getElementById('sumSubtotal').textContent = '₹' + subtotal.toFixed(2);
    document.getElementById('sumMargin').textContent = '₹' + margin.toFixed(2);
    document.getElementById('sumTotal').textContent = '₹' + total.toFixed(2);
}

// Run once on load in case a project was pre-selected via ?project_id=
updateArea();
</script>

<?php endif; ?>

<?php include __DIR__ . "/../includes_footer.php"; ?>
