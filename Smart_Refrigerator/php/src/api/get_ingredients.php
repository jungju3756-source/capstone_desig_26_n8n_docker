<?php
require_once '../config.php';
header('Content-Type: application/json');

$db = getDB();
$ingredients = $db->query("SELECT * FROM ingredients ORDER BY expiry_date ASC, created_at DESC")->fetchAll();
echo json_encode($ingredients);
