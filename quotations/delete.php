<?php
require_once __DIR__ . "/../config/db.php";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['quotation_id'])) {
    $quotation_id = (int)$_POST['quotation_id'];

    // Delete quotation
    $stmt = $conn->prepare("DELETE FROM quotations WHERE quotation_id = ?");
    $stmt->bind_param("i", $quotation_id);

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
