<?php
// Redirect to the new improved attendance system
$params = [];
if (isset($_GET['labour_id'])) $params['labour_id'] = (int)$_GET['labour_id'];
if (isset($_GET['project_id'])) $params['project_id'] = (int)$_GET['project_id'];
$url = "/paintpro/attendance/record.php" . ($params ? '?' . http_build_query($params) : '');
header("Location: $url");
exit;