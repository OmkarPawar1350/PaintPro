<?php
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/auth.php";
requireLogin();

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['attendance_id'])) {
    $attendance_id = (int)$_POST['attendance_id'];
    $uid = currentUserId();

    $stmt = $conn->prepare("DELETE FROM attendance WHERE attendance_id = ? AND owner_id = ?");
    $stmt->bind_param("ii", $attendance_id, $uid);
    $stmt->execute();
}
header("Location: view.php");
exit;