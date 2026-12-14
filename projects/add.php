<?php
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/auth.php";
requireLogin();

$uid = currentUserId();
$error = "";
$preselect_customer = isset($_GET['customer_id']) ? (int)$_GET['customer_id'] : 0;

$customers = $conn->query("SELECT customer_id, name, phone FROM customers WHERE owner_id = $uid ORDER BY name");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $customer_id  = (int)$_POST["customer_id"];
    $project_name = trim($_POST["project_name"]);
    $location     = trim($_POST["location"]);
    $start_date   = $_POST["start_date"];
    $end_date     = $_POST["end_date"];
    $status       = $_POST["status"];

    if ($customer_id === 0 || $project_name === "") {
        $error = "Customer and project name are required.";
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO projects (owner_id, customer_id, project_name, location, start_date, end_date, status) VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("iisssss", $uid, $customer_id, $project_name, $location, $start_date, $end_date, $status);
        if ($stmt->execute()) {
            header("Location: list.php?added=1");
            exit;
        } else {
            $error = "Something went wrong: " . $stmt->error;
        }
    }
}
?>
<?php include __DIR__ . "/../includes_header.php"; ?>

<h3 class="mb-4"><i class="bi bi-briefcase-plus me-2"></i>Create Project</h3>

<?php if ($error): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="card p-4" style="max-width:700px;">
  <form method="POST">
    <div class="mb-3">
      <label class="form-label">Customer *</label>
      <select name="customer_id" class="form-select" required>
        <option value="">-- Select Customer --</option>
        <?php while ($c = $customers->fetch_assoc()): ?>
          <option value="<?= $c['customer_id'] ?>" <?= $c['customer_id'] == $preselect_customer ? 'selected' : '' ?>>
            <?= htmlspecialchars($c['name']) ?> (<?= htmlspecialchars($c['phone']) ?>)
          </option>
        <?php endwhile; ?>
      </select>
    </div>

    <div class="mb-3">
      <label class="form-label">Project Name *</label>
      <input type="text" name="project_name" class="form-control" required placeholder="e.g. 3BHK Apartment Interior Painting">
    </div>

    <div class="mb-3">
      <label class="form-label">Location / Site Address</label>
      <input type="text" name="location" class="form-control" placeholder="Property address">
    </div>

    <div class="row">
      <div class="col-md-6 mb-3">
        <label class="form-label">Start Date</label>
        <input type="date" name="start_date" class="form-control" value="<?= date('Y-m-d') ?>">
      </div>
      <div class="col-md-6 mb-3">
        <label class="form-label">Target End Date</label>
        <input type="date" name="end_date" class="form-control">
      </div>
    </div>

    <div class="mb-3">
      <label class="form-label">Initial Status</label>
      <select name="status" class="form-select">
        <option value="Enquiry">Enquiry</option>
        <option value="Site Visit">Site Visit</option>
        <option value="Quotation Sent">Quotation Sent</option>
        <option value="Approved">Approved</option>
        <option value="Work Started">Work Started</option>
        <option value="In Progress">In Progress</option>
      </select>
    </div>

    <div class="d-flex gap-2">
      <button type="submit" class="btn btn-primary"><i class="bi bi-save me-2"></i>Create Project</button>
      <a href="list.php" class="btn btn-outline-secondary">Cancel</a>
    </div>
  </form>
</div>

<?php include __DIR__ . "/../includes_footer.php"; ?>