<?php require_once __DIR__ . "/../config/db.php"; ?>
<?php
$error = "";

// Pre-select a project if coming from the project list (?project_id=)
$preselect_project = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;

$projects = $conn->query(
    "SELECT p.project_id, p.project_name, c.name AS customer_name
     FROM projects p JOIN customers c ON p.customer_id = c.customer_id
     ORDER BY p.created_at DESC"
);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $project_id  = (int)$_POST["project_id"];
    $room_name   = trim($_POST["room_name"]);
    $length      = (float)$_POST["length_ft"];
    $width       = (float)$_POST["width_ft"];
    $height      = (float)$_POST["height_ft"];
    $doors       = (int)$_POST["doors"];
    $windows     = (int)$_POST["windows"];
    $door_area   = (float)$_POST["door_area_sqft"];
    $window_area = (float)$_POST["window_area_sqft"];
    $coats       = (int)$_POST["coats"];

    if ($project_id === 0 || $room_name === "" || $length <= 0 || $width <= 0 || $height <= 0) {
        $error = "Project, room name, and length/width/height (greater than 0) are required.";
    } else {
        // --- Core measurement formulas ---
        $wall_area    = (2 * ($length + $width) * $height) - ($doors * $door_area) - ($windows * $window_area);
        $wall_area    = max($wall_area, 0); // never go negative
        $ceiling_area = $length * $width;

        $stmt = $conn->prepare(
            "INSERT INTO measurements
             (project_id, room_name, length_ft, width_ft, height_ft, doors, windows,
              door_area_sqft, window_area_sqft, wall_area_sqft, ceiling_area_sqft, coats)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param(
            "isdddiiddddi",
            $project_id, $room_name, $length, $width, $height, $doors, $windows,
            $door_area, $window_area, $wall_area, $ceiling_area, $coats
        );

        if ($stmt->execute()) {
            // Keep the project's total_area_sqft in sync (wall + ceiling across all rooms)
            $conn->query(
                "UPDATE projects SET total_area_sqft = (
                    SELECT COALESCE(SUM(wall_area_sqft + ceiling_area_sqft), 0)
                    FROM measurements WHERE project_id = $project_id
                 ) WHERE project_id = $project_id"
            );
            header("Location: list.php?project_id=$project_id&added=1");
            exit;
        } else {
            $error = "Something went wrong: " . $stmt->error;
        }
    }
}
?>
<?php include __DIR__ . "/../includes_header.php"; ?>

<h3 class="mb-4">Add Room Measurement</h3>

<?php if ($error): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<?php if ($projects->num_rows === 0): ?>
  <div class="alert alert-warning">
    You need at least one project before adding measurements.
    <a href="/paintpro/projects/add.php">Add a project first</a>.
  </div>
<?php else: ?>

<div class="card p-4" style="max-width:650px;">
  <form method="POST" id="measureForm">
    <div class="mb-3">
      <label class="form-label">Project *</label>
      <select name="project_id" class="form-select" required>
        <option value="">-- Select Project --</option>
        <?php while ($p = $projects->fetch_assoc()): ?>
          <option value="<?= $p['project_id'] ?>" <?= $p['project_id'] == $preselect_project ? 'selected' : '' ?>>
            <?= htmlspecialchars($p['project_name']) ?> — <?= htmlspecialchars($p['customer_name']) ?>
          </option>
        <?php endwhile; ?>
      </select>
    </div>

    <div class="mb-3">
      <label class="form-label">Room Name *</label>
      <input type="text" name="room_name" class="form-control" placeholder="e.g. Living Room" required>
    </div>

    <div class="row">
      <div class="col mb-3">
        <label class="form-label">Length (ft) *</label>
        <input type="number" step="0.1" name="length_ft" id="length_ft" class="form-control" required>
      </div>
      <div class="col mb-3">
        <label class="form-label">Width (ft) *</label>
        <input type="number" step="0.1" name="width_ft" id="width_ft" class="form-control" required>
      </div>
      <div class="col mb-3">
        <label class="form-label">Height (ft) *</label>
        <input type="number" step="0.1" name="height_ft" id="height_ft" class="form-control" required>
      </div>
    </div>

    <div class="row">
      <div class="col mb-3">
        <label class="form-label">Doors</label>
        <input type="number" name="doors" id="doors" class="form-control" value="0">
      </div>
      <div class="col mb-3">
        <label class="form-label">Door Area (sqft each)</label>
        <input type="number" step="0.1" name="door_area_sqft" id="door_area_sqft" class="form-control" value="21">
      </div>
      <div class="col mb-3">
        <label class="form-label">Windows</label>
        <input type="number" name="windows" id="windows" class="form-control" value="0">
      </div>
      <div class="col mb-3">
        <label class="form-label">Window Area (sqft each)</label>
        <input type="number" step="0.1" name="window_area_sqft" id="window_area_sqft" class="form-control" value="12">
      </div>
    </div>

    <div class="mb-3">
      <label class="form-label">Number of Coats</label>
      <input type="number" name="coats" class="form-control" value="2">
    </div>

    <div class="alert alert-info">
      <strong>Live preview:</strong><br>
      Wall Area: <span id="wallPreview">0</span> sq.ft &nbsp; | &nbsp;
      Ceiling Area: <span id="ceilingPreview">0</span> sq.ft
    </div>

    <button type="submit" class="btn btn-primary">Save Measurement</button>
    <a href="list.php" class="btn btn-outline-secondary">Cancel</a>
  </form>
</div>

<script>
// Live-calculate area as the user types, so they see the result before saving
function recalc() {
    const L = parseFloat(document.getElementById('length_ft').value) || 0;
    const W = parseFloat(document.getElementById('width_ft').value) || 0;
    const H = parseFloat(document.getElementById('height_ft').value) || 0;
    const doors = parseInt(document.getElementById('doors').value) || 0;
    const windows = parseInt(document.getElementById('windows').value) || 0;
    const doorArea = parseFloat(document.getElementById('door_area_sqft').value) || 0;
    const windowArea = parseFloat(document.getElementById('window_area_sqft').value) || 0;

    let wall = (2 * (L + W) * H) - (doors * doorArea) - (windows * windowArea);
    if (wall < 0) wall = 0;
    const ceiling = L * W;

    document.getElementById('wallPreview').textContent = wall.toFixed(2);
    document.getElementById('ceilingPreview').textContent = ceiling.toFixed(2);
}
document.getElementById('measureForm').addEventListener('input', recalc);
</script>

<?php endif; ?>

<?php include __DIR__ . "/../includes_footer.php"; ?>
