<?php
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/auth.php";
requireLogin();

$error = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name  = trim($_POST["name"]);
    $phone = trim($_POST["phone"]);
    $skill = trim($_POST["skill"]);
    $rate  = (float)$_POST["daily_rate"];

    if ($name === "" || $rate <= 0) {
        $error = "Name and a daily rate greater than 0 are required.";
    } else {
        $stmt = $conn->prepare("INSERT INTO labour (name, phone, skill, daily_rate, owner_id) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssdi", $name, $phone, $skill, $rate, currentUserId());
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

<h3 class="mb-4"><i class="bi bi-person-plus-fill me-2"></i>Add Worker</h3>

<?php if ($error): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="card p-4" style="max-width:600px;">
  <form method="POST">
    <div class="mb-3">
      <label class="form-label">Name *</label>
      <input type="text" name="name" class="form-control" required placeholder="Enter worker's full name">
    </div>
    <div class="mb-3">
      <label class="form-label">Phone</label>
      <input type="text" name="phone" class="form-control" placeholder="Contact number">
    </div>
    <div class="mb-3">
      <label class="form-label">Skill / Role</label>
      <select name="skill" class="form-select">
        <option value="">Select skill</option>
        <option value="Painter">Painter</option>
        <option value="Helper">Helper</option>
        <option value="Supervisor">Supervisor</option>
        <option value="Mason">Mason</option>
        <option value="Carpenter">Carpenter</option>
        <option value="Electrician">Electrician</option>
        <option value="Other">Other</option>
      </select>
    </div>
    <div class="mb-3">
      <label class="form-label">Daily Rate (₹) *</label>
      <input type="number" step="0.01" min="1" name="daily_rate" class="form-control" required placeholder="e.g. 800">
    </div>
    <div class="d-flex gap-2">
      <button type="submit" class="btn btn-primary"><i class="bi bi-save me-2"></i>Save Worker</button>
      <a href="list.php" class="btn btn-outline-secondary">Cancel</a>
    </div>
  </form>
</div>

<?php include __DIR__ . "/../includes_footer.php"; ?>