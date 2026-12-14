<?php
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/auth.php";
requireLogin();

$uid = currentUserId();
$result = $conn->query("SELECT * FROM labour WHERE owner_id = $uid ORDER BY name");
?>
<?php include __DIR__ . "/../includes_header.php"; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h3><i class="bi bi-people-fill me-2"></i>Workers</h3>
  <a href="add.php" class="btn btn-primary"><i class="bi bi-plus me-2"></i>Add Worker</a>
</div>

<?php if (isset($_GET['added'])): ?>
  <div class="alert alert-success">Worker added successfully.</div>
<?php endif; ?>

<div class="card p-3">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr><th>Name</th><th>Phone</th><th>Skill</th><th>Daily Rate</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php if ($result->num_rows === 0): ?>
          <tr><td colspan="5" class="text-center text-muted py-4">No workers added yet.</td></tr>
        <?php endif; ?>
        <?php while ($row = $result->fetch_assoc()): ?>
          <tr>
            <td><?= htmlspecialchars($row['name']) ?></td>
            <td><?= htmlspecialchars($row['phone']) ?></td>
            <td>
              <?php if ($row['skill']): ?>
                <span class="badge text-bg-light text-dark"><?= htmlspecialchars($row['skill']) ?></span>
              <?php else: ?>
                <span class="text-muted">—</span>
              <?php endif; ?>
            </td>
            <td>₹<?= number_format($row['daily_rate'], 2) ?></td>
            <td>
              <a href="/paintpro/attendance/record.php?labour_id=<?= $row['labour_id'] ?>" class="btn btn-sm btn-outline-primary" title="Mark Attendance">
                <i class="bi bi-calendar-check"></i>
              </a>
              <form method="POST" action="delete.php" style="display:inline;" onsubmit="return confirm('⚠️ Delete this worker? This will also delete all their attendance records.');">
                <input type="hidden" name="labour_id" value="<?= $row['labour_id'] ?>">
                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                  <i class="bi bi-trash"></i>
                </button>
              </form>
            </td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . "/../includes_footer.php"; ?>