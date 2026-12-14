<?php require_once __DIR__ . "/../config/db.php"; ?>
<?php
$error = "";

// Fetch customers for the dropdown
$customers = $conn->query("SELECT customer_id, name, phone FROM customers ORDER BY name");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $customer_id  = $_POST["customer_id"];
    $project_name = trim($_POST["project_name"]);
    $location     = trim($_POST["location"]);
    $start_date   = $_POST["start_date"] ?: NULL;
    $end_date     = $_POST["end_date"] ?: NULL;
    $status       = $_POST["status"];

    if ($customer_id === "" || $project_name === "") {
        $error = "Customer and project name are required.";
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO projects (customer_id, project_name, location, start_date, end_date, status)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("isssss", $customer_id, $project_name, $location, $start_date, $end_date, $status);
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

<h3 class="mb-4">Add Project</h3>

<?php if ($error): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<?php if ($customers->num_rows === 0): ?>
  <div class="alert alert-warning">
    You need at least one customer before adding a project.
    <a href="/paintpro/customers/add.php">Add a customer first</a>.
  </div>
<?php else: ?>

<div class="card p-4" style="max-width:600px;">
  <form method="POST">
    <div class="mb-3">
      <label class="form-label">Customer *</label>
      <select name="customer_id" class="form-select" required>
        <option value="">-- Select Customer --</option>
        <?php while ($c = $customers->fetch_assoc()): ?>
          <option value="<?= $c['customer_id'] ?>">
            <?= htmlspecialchars($c['name']) ?> (<?= htmlspecialchars($c['phone']) ?>)
          </option>
        <?php endwhile; ?>
      </select>
    </div>
    <div class="mb-3">
      <label class="form-label">Project Name *</label>
      <input type="text" name="project_name" class="form-control" placeholder="e.g. 2BHK Interior Painting" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Location</label>
      <input type="text" name="location" class="form-control">
    </div>
    <div class="row">
      <div class="col mb-3">
        <label class="form-label">Start Date</label>
        <input type="date" name="start_date" class="form-control">
      </div>
      <div class="col mb-3">
        <label class="form-label">End Date</label>
        <input type="date" name="end_date" class="form-control">
      </div>
    </div>
    <div class="mb-3">
      <label class="form-label">Status</label>
      <select name="status" class="form-select">
        <option value="Enquiry" selected>Enquiry</option>
        <option value="Site Visit">Site Visit</option>
        <option value="Quotation Sent">Quotation Sent</option>
        <option value="Approved">Approved</option>
        <option value="Work Started">Work Started</option>
        <option value="In Progress">In Progress</option>
        <option value="Completed">Completed</option>
        <option value="Payment Completed">Payment Completed</option>
      </select>
    </div>
    <button type="submit" class="btn btn-primary">Save Project</button>
    <a href="list.php" class="btn btn-outline-secondary">Cancel</a>
  </form>
</div>

<?php endif; ?>

<?php include __DIR__ . "/../includes_footer.php"; ?>
