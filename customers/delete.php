<?php
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/auth.php";
requireLogin();

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['customer_id'])) {
    $customer_id = (int)$_POST['customer_id'];
    $uid = currentUserId();

    // Delete customer only if owned by current user
    $stmt = $conn->prepare("DELETE FROM customers WHERE customer_id = ? AND owner_id = ?");
    $stmt->bind_param("ii", $customer_id, $uid);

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