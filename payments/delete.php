<?php
require_once __DIR__ . "/../config/db.php";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['payment_id'])) {
    $payment_id = (int)$_POST['payment_id'];

    $stmt = $conn->prepare("DELETE FROM payments WHERE payment_id = ?");
    $stmt->bind_param("i", $payment_id);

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
