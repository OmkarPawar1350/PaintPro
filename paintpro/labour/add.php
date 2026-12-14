<?php require_once __DIR__ . "/../config/db.php"; ?>
<?php
$error = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name  = trim($_POST["name"]);
    $phone = trim($_POST["phone"]);
    $skill = trim($_POST["skill"]);
    $rate  = (float)$_POST["daily_rate"];

    if ($name === "" || $rate <= 0) {
        $error = "Name and a daily rate greater than 0 are required.";
    } else {
        $stmt = $conn->prepare("INSERT INTO labour (name, phone, skill, daily_rate) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("sssd", $name, $phone, $skill, $rate);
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

<h3 class="mb-4">Add Worker</h3>

<?php if ($error): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="card p-4" style="max-width:600px;">
  <form method="POST">
    <div class="mb-3">
      <label class="form-label">Name *</label>
      <input type="text" name="name" class="form-control" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Phone</label>
      <input type="text" name="phone" class="form-control">
    </div>
    <div class="mb-3">
      <label class="form-label">Skill</label>
      <input type="text" name="skill" class="form-control" placeholder="e.g. Painter, Helper, Supervisor">
    </div>
    <div class="mb-3">
      <label class="form-label">Daily Rate (₹) *</label>
      <input type="number" step="0.01" name="daily_rate" class="form-control" required>
    </div>
    <button type="submit" class="btn btn-primary">Save Worker</button>
    <a href="list.php" class="btn btn-outline-secondary">Cancel</a>
  </form>
</div>

<?php include __DIR__ . "/../includes_footer.php"; ?>
