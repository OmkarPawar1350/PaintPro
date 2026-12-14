<?php require_once __DIR__ . "/../config/db.php"; ?>
<?php include __DIR__ . "/../includes_header.php"; ?>

<?php $result = $conn->query("SELECT * FROM labour ORDER BY name"); ?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h3>Workers</h3>
  <a href="add.php" class="btn btn-primary">+ Add Worker</a>
</div>

<?php if (isset($_GET['added'])): ?>
  <div class="alert alert-success">Worker added successfully.</div>
<?php endif; ?>

<div class="card p-3">
  <table class="table table-hover align-middle">
    <thead>
      <tr><th>Name</th><th>Phone</th><th>Skill</th><th>Daily Rate</th><th></th></tr>
    </thead>
    <tbody>
      <?php if ($result->num_rows === 0): ?>
        <tr><td colspan="5" class="text-center text-muted py-4">No workers added yet.</td></tr>
      <?php endif; ?>
      <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
          <td><?= htmlspecialchars($row['name']) ?></td>
          <td><?= htmlspecialchars($row['phone']) ?></td>
          <td><?= htmlspecialchars($row['skill']) ?></td>
          <td>₹<?= number_format($row['daily_rate'], 2) ?></td>
          <td><a href="/paintpro/labour/attendance.php?labour_id=<?= $row['labour_id'] ?>" class="btn btn-sm btn-outline-primary">Mark Attendance</a></td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<?php include __DIR__ . "/../includes_footer.php"; ?>
