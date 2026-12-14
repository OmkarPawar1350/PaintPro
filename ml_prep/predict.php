<?php
/**
 * Simple AI Cost Predictor (Pure PHP - No Python Required)
 * Uses rule-based estimation with historical averages
 */
require_once __DIR__ . "/../config/db.php";

$prediction = null;
$error = "";
$has_data = false;

// Check if we have historical data
$data_check = $conn->query("SELECT COUNT(*) as c FROM projects WHERE status IN ('Completed', 'Payment Completed') AND total_area_sqft > 0");
$data_count = $data_check->fetch_assoc()['c'];
$has_data = $data_count >= 3;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $area = (float)$_POST["area"];
    $property_type = $_POST["property_type"];
    $num_rooms = (int)$_POST["num_rooms"];

    if ($area > 0 && $num_rooms > 0) {

        if ($has_data) {
            // Calculate from historical data (smart prediction)
            $type_filter = $property_type === "Commercial" ? "Commercial" : "Residential";

            $sql = "
                SELECT
                    AVG(q.material_cost / p.total_area_sqft) as avg_material_per_sqft,
                    AVG(q.labour_cost / p.total_area_sqft) as avg_labour_per_sqft,
                    AVG(q.transport_cost) as avg_transport,
                    AVG(q.misc_cost) as avg_misc,
                    AVG(DATEDIFF(p.end_date, p.start_date)) as avg_duration,
                    AVG(q.total_amount / p.total_area_sqft) as avg_total_per_sqft
                FROM projects p
                JOIN quotations q ON p.project_id = q.project_id
                JOIN customers c ON p.customer_id = c.customer_id
                WHERE p.status IN ('Completed', 'Payment Completed')
                  AND p.total_area_sqft > 0
                  AND c.property_type = '$type_filter'
            ";

            $result = $conn->query($sql);
            $stats = $result->fetch_assoc();

            if ($stats && $stats['avg_material_per_sqft'] > 0) {
                $material_cost = $area * $stats['avg_material_per_sqft'];
                $labour_cost = $area * $stats['avg_labour_per_sqft'];
                $transport_cost = $stats['avg_transport'];
                $misc_cost = $stats['avg_misc'];
                $total_cost = $material_cost + $labour_cost + $transport_cost + $misc_cost;
                $duration = max(ceil($area / 100) + 2, ceil($stats['avg_duration']));
                $data_source = "historical";
            } else {
                // Fallback to rule-based
                $has_data = false;
            }
        }

        if (!$has_data) {
            // Rule-based estimation (industry standard rates)
            $material_rate = $property_type === "Commercial" ? 22 : 18;
            $labour_rate = $property_type === "Commercial" ? 15 : 12;

            $material_cost = $area * $material_rate;
            $labour_cost = $area * $labour_rate;
            $transport_cost = min(3000, max(1500, $area * 1.5));
            $misc_cost = min(2500, max(1000, $area * 1));
            $total_cost = $material_cost + $labour_cost + $transport_cost + $misc_cost;
            $duration = ceil($area / 100) + rand(2, 4);
            $data_source = "rule_based";
        }

        // Calculate recommended quote (with 15-25% profit margin)
        $quote_min = $total_cost * 1.15;
        $quote_max = $total_cost * 1.25;
        $quote_recommended = $total_cost * 1.20;

        $prediction = [
            'total_cost' => $total_cost,
            'material_cost' => $material_cost,
            'labour_cost' => $labour_cost,
            'transport_cost' => $transport_cost,
            'misc_cost' => $misc_cost,
            'duration' => $duration,
            'quote_min' => $quote_min,
            'quote_max' => $quote_max,
            'quote_recommended' => $quote_recommended,
            'profit_15' => $total_cost * 0.15,
            'profit_20' => $total_cost * 0.20,
            'profit_25' => $total_cost * 0.25,
            'data_source' => $data_source,
            'projects_analyzed' => $data_count
        ];
    } else {
        $error = "Please enter valid values for area and number of rooms.";
    }
}
?>
<?php include __DIR__ . "/../includes_header.php"; ?>

<div class="page-header">
  <h3>🤖 AI Cost Predictor</h3>
  <div class="subtitle">Smart cost estimation powered by <?= $has_data ? "your historical project data" : "industry-standard rates" ?></div>
</div>

<?php if (!$has_data): ?>
<div class="alert alert-info">
  <strong>ℹ️ Note:</strong> You have <?= $data_count ?> completed project(s).
  Add at least 3 completed projects for AI-powered predictions based on your actual data.
  <br>Currently using industry-standard estimation rules.
  <br><a href="/paintpro/data_entry/generate_sample_data.php" class="alert-link">Generate sample data</a> or
  <a href="/paintpro/data_entry/quick_project.php" class="alert-link">enter real projects</a>.
</div>
<?php endif; ?>

<div class="row">
  <div class="col-md-5">
    <div class="card p-4">
      <h5 class="mb-3">Project Details</h5>
      <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="POST">
        <div class="mb-3">
          <label class="form-label">Total Area (sqft) *</label>
          <input type="number" step="0.01" name="area" class="form-control" required
                 value="<?= isset($_POST['area']) ? $_POST['area'] : '' ?>" placeholder="e.g., 1200">
        </div>
        <div class="mb-3">
          <label class="form-label">Number of Rooms *</label>
          <input type="number" name="num_rooms" class="form-control" required
                 value="<?= isset($_POST['num_rooms']) ? $_POST['num_rooms'] : '' ?>" placeholder="e.g., 3">
        </div>
        <div class="mb-3">
          <label class="form-label">Property Type *</label>
          <select name="property_type" class="form-select" required>
            <option value="Residential" <?= (isset($_POST['property_type']) && $_POST['property_type'] === 'Residential') ? 'selected' : '' ?>>Residential</option>
            <option value="Commercial" <?= (isset($_POST['property_type']) && $_POST['property_type'] === 'Commercial') ? 'selected' : '' ?>>Commercial</option>
          </select>
        </div>
        <button type="submit" class="btn btn-primary w-100 btn-lg">Get Prediction</button>
      </form>
    </div>

    <?php if ($prediction): ?>
    <div class="card p-3 mt-3 bg-light">
      <small>
        <strong>📊 Data Source:</strong>
        <?php if ($prediction['data_source'] === 'historical'): ?>
          AI analyzed <strong><?= $prediction['projects_analyzed'] ?> completed projects</strong> from your database
        <?php else: ?>
          Industry-standard rates (add more projects for personalized predictions)
        <?php endif; ?>
      </small>
    </div>
    <?php endif; ?>
  </div>

  <div class="col-md-7">
    <?php if ($prediction): ?>

      <!-- Main Prediction -->
      <div class="card p-4 mb-3">
        <h5 class="mb-4">💰 Cost Prediction</h5>
        <div class="row g-3 mb-4">
          <div class="col-6">
            <div class="text-center p-3" style="background: #E8F5F1; border-radius: 8px;">
              <div style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: #666; margin-bottom: 6px;">Total Cost</div>
              <div style="font-size: 2rem; font-weight: 800; color: var(--teal);">₹<?= number_format($prediction['total_cost'], 0) ?></div>
              <small class="text-muted">Material + Labour + Other</small>
            </div>
          </div>
          <div class="col-6">
            <div class="text-center p-3" style="background: #FFF4E6; border-radius: 8px;">
              <div style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: #666; margin-bottom: 6px;">Duration</div>
              <div style="font-size: 2rem; font-weight: 800; color: var(--ochre);"><?= $prediction['duration'] ?> days</div>
              <small class="text-muted">~<?= ceil($prediction['duration'] / 7) ?> weeks</small>
            </div>
          </div>
        </div>

        <!-- Cost Breakdown -->
        <h6 class="mb-3">Cost Breakdown:</h6>
        <div class="mb-3">
          <div class="d-flex justify-content-between mb-1">
            <span class="fw-bold">Material Cost</span>
            <strong>₹<?= number_format($prediction['material_cost'], 0) ?></strong>
          </div>
          <div class="progress" style="height: 8px;">
            <div class="progress-bar" style="width: <?= ($prediction['material_cost']/$prediction['total_cost'])*100 ?>%; background: var(--teal);"></div>
          </div>
        </div>
        <div class="mb-3">
          <div class="d-flex justify-content-between mb-1">
            <span class="fw-bold">Labour Cost</span>
            <strong>₹<?= number_format($prediction['labour_cost'], 0) ?></strong>
          </div>
          <div class="progress" style="height: 8px;">
            <div class="progress-bar bg-success" style="width: <?= ($prediction['labour_cost']/$prediction['total_cost'])*100 ?>%"></div>
          </div>
        </div>
        <div class="mb-3">
          <div class="d-flex justify-content-between mb-1">
            <span class="fw-bold">Transport + Misc</span>
            <strong>₹<?= number_format($prediction['transport_cost'] + $prediction['misc_cost'], 0) ?></strong>
          </div>
          <div class="progress" style="height: 8px;">
            <div class="progress-bar bg-warning" style="width: <?= (($prediction['transport_cost']+$prediction['misc_cost'])/$prediction['total_cost'])*100 ?>%"></div>
          </div>
        </div>
      </div>

      <!-- Quotation Recommendation -->
      <div class="card p-4" style="border: 2px solid var(--teal); background: linear-gradient(135deg, #E8F5F1 0%, #fff 100%);">
        <h5 class="mb-3" style="color: var(--teal);">📋 Recommended Quotation Range</h5>

        <div class="row g-3 mb-3">
          <div class="col-4">
            <div class="text-center">
              <small class="d-block text-muted fw-bold" style="font-size: 0.7rem;">MINIMUM (15%)</small>
              <div class="fw-bold" style="font-size: 1.25rem; color: var(--ink);">₹<?= number_format($prediction['quote_min'], 0) ?></div>
            </div>
          </div>
          <div class="col-4">
            <div class="text-center" style="background: var(--teal); color: #fff; padding: 10px; border-radius: 8px;">
              <small class="d-block fw-bold" style="font-size: 0.7rem; opacity: 0.9;">RECOMMENDED (20%)</small>
              <div class="fw-bold" style="font-size: 1.35rem;">₹<?= number_format($prediction['quote_recommended'], 0) ?></div>
            </div>
          </div>
          <div class="col-4">
            <div class="text-center">
              <small class="d-block text-muted fw-bold" style="font-size: 0.7rem;">MAXIMUM (25%)</small>
              <div class="fw-bold" style="font-size: 1.25rem; color: var(--ink);">₹<?= number_format($prediction['quote_max'], 0) ?></div>
            </div>
          </div>
        </div>

        <div class="alert alert-light mb-0 mt-2" style="font-size: 0.9rem;">
          <strong>💡 Tip:</strong> Quote ₹<?= number_format($prediction['quote_recommended'], 0) ?> for 20% profit
          (₹<?= number_format($prediction['profit_20'], 0) ?> profit margin)
        </div>
      </div>

    <?php else: ?>
      <div class="card p-5 text-center text-muted" style="height: 100%;">
        <div style="font-size: 4rem; opacity: 0.2;">🤖</div>
        <h5 class="mt-3">Enter project details to get instant predictions</h5>
        <p>Our AI will estimate costs and duration based on <?= $has_data ? "your actual project history" : "industry standards" ?></p>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php include __DIR__ . "/../includes_footer.php"; ?>
