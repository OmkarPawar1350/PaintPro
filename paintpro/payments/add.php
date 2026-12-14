<?php require_once __DIR__ . "/../config/db.php"; ?>
<?php
$error = "";
$preselect_project = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;
$projects = $conn->query(
    "SELECT p.project_id, p.project_name, p.quotation_amount FROM projects p ORDER BY p.created_at DESC"
);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $project_id   = (int)$_POST["project_id"];
    $amount       = (float)$_POST["amount"];
    $date         = $_POST["date"];
    $payment_type = $_POST["payment_type"];
    $mode         = trim($_POST["mode"]);

    if ($project_id === 0 || $amount <= 0 || $date === "") {
        $error = "Project, amount (greater than 0), and date are required.";
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO payments (project_id, amount, date, payment_type, mode) VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("idsss", $project_id, $amount, $date, $payment_type, $mode);
        if ($stmt->execute()) {
            // If this is marked Final, move project status to Payment Completed
            if ($payment_type === 'Final') {
                $conn->query("UPDATE projects SET status = 'Payment Completed' WHERE project_id = $project_id");
            }
            header("Location: list.php?project_id=$project_id&added=1");
            exit;
        } else {
            $error = "Something went wrong: " . $stmt->error;
        }
    }
}
?>
<?php include __DIR__ . "/../includes_header.php"; ?>

<h3 class="mb-4">Record Payment</h3>

<?php if ($error): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<?php if ($projects->num_rows === 0): ?>
  <div class="alert alert-warning">Add a project first.</div>
<?php else: ?>

<div class="card p-4" style="max-width:600px;">
  <form method="POST">
    <div class="mb-3">
      <label class="form-label">Project *</label>
      <select name="project_id" id="project_id" class="form-select" required onchange="updateQuoted()">
        <option value="">-- Select Project --</option>
        <?php while ($p = $projects->fetch_assoc()): ?>
          <option value="<?= $p['project_id'] ?>" data-quoted="<?= $p['quotation_amount'] ?>"
            <?= $p['project_id'] == $preselect_project ? 'selected' : '' ?>>
            <?= htmlspecialchars($p['project_name']) ?>
          </option>
        <?php endwhile; ?>
      </select>
      <div class="form-text">Quotation amount: ₹<span id="quotedAmount">0</span></div>
    </div>
    <div class="row">
      <div class="col mb-3">
        <label class="form-label">Amount (₹) *</label>
        <input type="number" step="0.01" name="amount" class="form-control" required>
      </div>
      <div class="col mb-3">
        <label class="form-label">Date *</label>
        <input type="date" name="date" class="form-control" value="<?= date('Y-m-d') ?>" required>
      </div>
    </div>
    <div class="row">
      <div class="col mb-3">
        <label class="form-label">Payment Type</label>
        <select name="payment_type" class="form-select">
          <option value="Advance">Advance</option>
          <option value="Partial">Partial</option>
          <option value="Final">Final</option>
        </select>
      </div>
      <div class="col mb-3">
        <label class="form-label">Mode</label>
        <select name="mode" class="form-select">
          <option value="Cash">Cash</option>
          <option value="UPI">UPI</option>
          <option value="Bank Transfer">Bank Transfer</option>
          <option value="Cheque">Cheque</option>
        </select>
      </div>
    </div>
    <button type="submit" class="btn btn-primary">Save Payment</button>
    <a href="list.php" class="btn btn-outline-secondary">Cancel</a>
  </form>
</div>

<script>
function updateQuoted() {
    const sel = document.getElementById('project_id');
    const amt = sel.options[sel.selectedIndex]?.dataset.quoted || 0;
    document.getElementById('quotedAmount').textContent = parseFloat(amt).toFixed(2);
}
updateQuoted();
</script>

<?php endif; ?>

<?php include __DIR__ . "/../includes_footer.php"; ?>
