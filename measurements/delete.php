<?php
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/auth.php";
requireLogin();
require_once __DIR__ . "/_common.php";
$uid = currentUserId();

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['measurement_id'])) {
    $measurement_id = (int)$_POST['measurement_id'];

    // Find the project first (and confirm it belongs to this user) so its total can be refreshed
    $find = $conn->prepare("SELECT m.project_id FROM measurements m JOIN projects p ON p.project_id = m.project_id
         WHERE m.measurement_id = ? AND p.owner_id = ?");
    $find->bind_param("ii", $measurement_id, $uid);
    $find->execute();
    $row = $find->get_result()->fetch_assoc();

    if (!$row) {
        header("Location: list.php?error=delete_failed");
        exit;
    }
    $project_id = (int)$row['project_id'];

    $stmt = $conn->prepare("DELETE m FROM measurements m JOIN projects p ON p.project_id = m.project_id
         WHERE m.measurement_id = ? AND p.owner_id = ?");
    $stmt->bind_param("ii", $measurement_id, $uid);

    if ($stmt->execute()) {
        syncProjectArea($conn, $project_id);
        header("Location: list.php?project_id=$project_id&deleted=1");
        exit;
    } else {
        header("Location: list.php?project_id=$project_id&error=delete_failed");
        exit;
    }
} else {
    header("Location: list.php");
    exit;
}
