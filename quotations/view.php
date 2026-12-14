<?php require_once __DIR__ . "/../config/db.php"; ?>
<?php
$id = (int)($_GET['id'] ?? 0);
$stmt = $conn->prepare(
    "SELECT q.*, p.project_name, p.location, p.total_area_sqft, c.name AS customer_name,
            c.phone, c.email, c.address, c.property_type
     FROM quotations q
     JOIN projects p ON q.project_id = p.project_id
     JOIN customers c ON p.customer_id = c.customer_id
     WHERE q.quotation_id = ?"
);
$stmt->bind_param("i", $id);
$stmt->execute();
$q = $stmt->get_result()->fetch_assoc();

if (!$q) {
    echo "Quotation not found.";
    exit;
}

$items = json_decode($q['line_items'] ?? '[]', true) ?: [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Quotation #<?= $q['quotation_id'] ?> — <?= htmlspecialchars($q['project_name']) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
  body { padding: 40px; }
  .no-print { }
  @media print {
    .no-print { display: none; }
    body { padding: 0; }
  }
  .letterhead { border-bottom: 3px solid #333; padding-bottom: 15px; margin-bottom: 25px; }
  table th, table td { font-size: 0.95rem; }
</style>
</head>
<body>

<div class="no-print mb-4">
  <a href="/paintpro/quotations/list.php" class="btn btn-outline-secondary">← Back to Quotations</a>
  <button onclick="window.print()" class="btn btn-primary">Print / Save as PDF</button>
</div>

<div class="container" style="max-width:800px;">

  <div class="letterhead d-flex justify-content-between align-items-center">
    <div>
      <h3 class="mb-0">Satish Pawar Enterprises</h3>
      <div class="text-muted">Residential & Commercial Painting Contractor</div>
      <div class="text-muted small">Pune, Maharashtra</div>
    </div>
    <div class="text-end">
      <div class="fw-bold fs-5">QUOTATION</div>
      <div>#<?= str_pad($q['quotation_id'], 4, '0', STR_PAD_LEFT) ?></div>
      <div class="small text-muted"><?= date("d M Y", strtotime($q['created_at'])) ?></div>
    </div>
  </div>

  <div class="row mb-4">
    <div class="col-6">
      <div class="fw-bold">Bill To:</div>
      <div><?= htmlspecialchars($q['customer_name']) ?></div>
      <div><?= htmlspecialchars($q['phone']) ?></div>
      <div><?= htmlspecialchars($q['address']) ?></div>
    </div>
    <div class="col-6 text-end">
      <div class="fw-bold">Project:</div>
      <div><?= htmlspecialchars($q['project_name']) ?></div>
      <div><?= htmlspecialchars($q['location']) ?></div>
      <div><?= htmlspecialchars($q['property_type']) ?> · <?= number_format($q['total_area_sqft'], 0) ?> sqft</div>
    </div>
  </div>

  <h6>Materials</h6>
  <table class="table table-bordered">
    <thead class="table-light">
      <tr><th>Item</th><th>Brand</th><th>Qty</th><th>Rate</th><th class="text-end">Amount</th></tr>
    </thead>
    <tbody>
      <?php foreach ($items as $it): ?>
        <tr>
          <td><?= htmlspecialchars($it['name']) ?></td>
          <td><?= htmlspecialchars($it['brand']) ?></td>
          <td><?= number_format($it['qty'], 1) ?> <?= htmlspecialchars($it['unit']) ?></td>
          <td>₹<?= number_format($it['price_per_unit'], 2) ?></td>
          <td class="text-end">₹<?= number_format($it['cost'], 2) ?></td>
        </tr>
      <?php endforeach; ?>
      <tr>
        <td colspan="4" class="text-end fw-bold">Material Subtotal</td>
        <td class="text-end fw-bold">₹<?= number_format($q['material_cost'], 2) ?></td>
      </tr>
      <tr>
        <td colspan="4" class="text-end">Labour</td>
        <td class="text-end">₹<?= number_format($q['labour_cost'], 2) ?></td>
      </tr>
      <tr>
        <td colspan="4" class="text-end">Transport</td>
        <td class="text-end">₹<?= number_format($q['transport_cost'], 2) ?></td>
      </tr>
      <tr>
        <td colspan="4" class="text-end">Miscellaneous</td>
        <td class="text-end">₹<?= number_format($q['misc_cost'], 2) ?></td>
      </tr>
      <tr>
        <td colspan="4" class="text-end">Profit Margin (<?= $q['profit_margin_pct'] ?>%)</td>
        <td class="text-end">
          ₹<?= number_format(
              ($q['material_cost'] + $q['labour_cost'] + $q['transport_cost'] + $q['misc_cost']) * $q['profit_margin_pct'] / 100,
              2
          ) ?>
        </td>
      </tr>
      <tr class="table-dark">
        <td colspan="4" class="text-end fw-bold fs-5">TOTAL</td>
        <td class="text-end fw-bold fs-5">₹<?= number_format($q['total_amount'], 2) ?></td>
      </tr>
    </tbody>
  </table>

  <div class="row mt-4">
    <div class="col-6">
      <div class="fw-bold">Validity</div>
      <div>This quotation is valid for <?= $q['validity_days'] ?> days from the date above.</div>
    </div>
  </div>

  <div class="mt-3">
    <div class="fw-bold">Terms & Conditions</div>
    <div class="text-muted"><?= nl2br(htmlspecialchars($q['terms'])) ?></div>
  </div>

  <div class="row mt-5">
    <div class="col-6"></div>
    <div class="col-6 text-end">
      <div class="mt-5 border-top d-inline-block px-4 pt-1">Authorized Signature</div>
    </div>
  </div>

</div>
</body>
</html>
