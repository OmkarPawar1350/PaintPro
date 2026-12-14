<?php
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/auth.php";
requireLogin();

$error = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["name"]);
    $phone = trim($_POST["phone"]);
    $email = trim($_POST["email"]);
    $address = trim($_POST["address"]);
    $property_type = $_POST["property_type"];

    if ($name === "" || $phone === "") {
        $error = "Name and phone are required.";
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO customers (name, phone, email, address, property_type, owner_id) VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("sssssi", $name, $phone, $email, $address, $property_type, currentUserId());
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

<h3 class="mb-4"><i class="bi bi-person-plus-fill me-2"></i>Add Customer</h3>

<?php if ($error): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="card p-4" style="max-width:600px;">
  <form method="POST">
    <div class="mb-3">
      <label class="form-label">Name *</label>
      <input type="text" name="name" class="form-control" required placeholder="Customer's full name">
    </div>
    <div class="mb-3">
      <label class="form-label">Phone *</label>
      <input type="text" name="phone" class="form-control" required placeholder="Contact number">
    </div>
    <div class="mb-3">
      <label class="form-label">Email</label>
      <input type="email" name="email" class="form-control" placeholder="email@example.com">
    </div>
    <div class="mb-3">
      <label class="form-label">Address</label>
      <textarea name="address" class="form-control" rows="2" placeholder="Full address for site visits"></textarea>
    </div>
    <div class="mb-3">
      <label class="form-label">Property Type</label>
      <select name="property_type" class="form-select">
        <option value="Residential">Residential</option>
        <option value="Commercial">Commercial</option>
      </select>
    </div>
    <div class="d-flex gap-2">
      <button type="submit" class="btn btn-primary"><i class="bi bi-save me-2"></i>Save Customer</button>
      <a href="list.php" class="btn btn-outline-secondary">Cancel</a>
    </div>
  </form>
</div>

<?php include __DIR__ . "/../includes_footer.php"; ?>