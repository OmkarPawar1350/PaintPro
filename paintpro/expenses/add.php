<?php require_once __DIR__ . "/../config/db.php"; ?>
<?php
$error = "";
$preselect_project = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;
$projects = $conn->query("SELECT project_id, project_name FROM projects ORDER BY created_at DESC");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $project_id  = (int)$_POST["project_id"];
    $category    = $_POST["category"];
    $amount      = (float)$_POST["amount"];
    $date        = $_POST["date"];
    $description = trim($_POST["description"]);

    if ($project_id === 0 || $amount <= 0 || $date === "") {
        $error = "Project, amount (greater than 0), and date are required.";
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO expenses (project_id, category, amount, date, description) VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("isdss", $project_id, $category, $amount, $date, $description);
        if ($stmt->execute()) {
            header("Location: list.php?project_id=$project_id&added=1");
            exit;
        } else {
            $error = "Something went wrong: " . $stmt->error;
        }
    }
}
?>
<?php include __DIR__ . "/../includes_header.php"; ?>

<h3 class="mb-4">Add Expense</h3>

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
      <select name="project_id" class="form-select" required>
        <option value="">-- Select Project --</option>
        <?php while ($p = $projects->fetch_assoc()): ?>
          <option value="<?= $p['project_id'] ?>" <?= $p['project_id'] == $preselect_project ? 'selected' : '' ?>>
            <?= htmlspecialchars($p['project_name']) ?>
          </option>
        <?php endwhile; ?>
      </select>
    </div>
    <div class="mb-3">
      <label class="form-label">Category</label>
      <select name="category" class="form-select">
        <option value="Material">Material</option>
        <option value="Labour">Labour</option>
        <option value="Transport">Transport</option>
        <option value="Other">Other</option>
      </select>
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
    <div class="mb-3">
      <label class="form-label">Description</label>
      <input type="text" name="description" class="form-control" placeholder="e.g. Extra paint tins, auto fare">
    </div>
    <button type="submit" class="btn btn-primary">Save Expense</button>
    <a href="list.php" class="btn btn-outline-secondary">Cancel</a>
  </form>
</div>

<?php endif; ?>

<?php include __DIR__ . "/../includes_footer.php"; ?>
