<?php
// ============================================================
// Database connection — PaintPro AI
// Edit these values to match your local MySQL setup
// ============================================================

$DB_HOST = "localhost";
$DB_USER = "root";
$DB_PASS = "";           // set your MySQL password here
$DB_NAME = "paintpro_ai";

$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}
