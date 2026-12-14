<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
echo "1 start<br>";
require_once __DIR__ . "/config/db.php";
echo "2 config db OK<br>";
require_once __DIR__ . "/config/auth.php";
echo "3 auth OK<br>";
include __DIR__ . "/includes_header.php";
echo "4 header OK<br>";