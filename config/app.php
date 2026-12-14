<?php
// Loads the database and login helpers, and blocks anyone who is not logged in.
require_once __DIR__ . "/db.php";
require_once __DIR__ . "/auth.php";
requireLogin();