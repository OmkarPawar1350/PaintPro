<?php
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/auth.php";
requireLogin();

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['project_id'])) {
    $project_id = (int)$_POST['project_id'];
    $uid = currentUserId();

    // Delete project only if owned by current user
    $stmt = $conn->prepare("DELETE FROM projects WHERE project_id = ? AND owner_id = ?");
    $stmt->bind_param("ii", $project_id, $uid);

    if ($stmt->execute()) {
        header("Location: list.php?deleted=1");
        exit;
    } else {
        header("Location: list.php?error=delete_failed");
        exit;
    }
} else {
    header("Location: list.php");
    exit;
}