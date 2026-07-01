<?php
session_start();
$query_string = $_SERVER['QUERY_STRING'] ?? '';
header("Location: catalog.php" . (!empty($query_string) ? '?' . $query_string : ''));
exit;
