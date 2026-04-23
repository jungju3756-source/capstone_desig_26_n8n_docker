<?php
require_once '../config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$body = json_decode(file_get_contents('php://input'), true);
$name     = trim($body['name'] ?? '');
$quantity = trim($body['quantity'] ?? '');
$expiry   = $body['expiry_date'] ?? null;
$category = $body['category'] ?? '기타';

if (!$name) {
    http_response_code(400);
    echo json_encode(['error' => '재료명은 필수입니다.']);
    exit;
}

$db = getDB();
$stmt = $db->prepare("INSERT INTO ingredients (name, quantity, expiry_date, category, added_by) VALUES (?,?,?,?,'manual')");
$stmt->execute([$name, $quantity ?: null, $expiry ?: null, $category]);
$newId = $db->lastInsertId();

// 레시피 재분석 (비동기로 백그라운드 실행)
$selfUrl = 'http://localhost/api/generate_recipes.php';
$ch = curl_init($selfUrl);
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 1, // 바로 반환 (백그라운드 처리)
]);
curl_exec($ch);
curl_close($ch);

echo json_encode(['success' => true, 'id' => $newId]);
