<?php
// Redirect to the new improved attendance system
$params = [];
if (isset($_GET['project_id'])) $params['project_id'] = (int)$_GET['project_id'];
$url = "/paintpro/attendance/project_summary.php" . ($params ? '?' . http_build_query($params) : '');
header("Location: $url");
exit;