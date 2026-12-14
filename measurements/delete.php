<?php
require_once __DIR__ . "/../config/db.php";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['measurement_id'])) {
    $measurement_id = (int)$_POST['measurement_id'];

    $stmt = $conn->prepare("DELETE FROM measurements WHERE measurement_id = ?");
    $stmt->bind_param("i", $measurement_id);

    if ($stmt->execute()) {
        $redirect = isset($_POST['project_id']) ? "list.php?project_id=" . (int)$_POST['project_id'] . "&deleted=1" : "list.php?deleted=1";
        header("Location: $redirect");
        exit;
    } else {
        header("Location: list.php?error=delete_failed");
        exit;
    }
} else {
    header("Location: list.php");
    exit;
}
