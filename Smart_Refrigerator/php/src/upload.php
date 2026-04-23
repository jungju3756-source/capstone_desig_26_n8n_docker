<?php
set_time_limit(0);
ini_set('max_execution_time', 0);
require_once 'config.php';
$message = '';
$result  = null;

function callOllama(string $imageData, string $mimeType): array {
    $ollamaUrl = getenv('OLLAMA_BASE_URL') ?: 'http://172.19.0.1:11434';
    $payload = json_encode([
        'model'  => 'llava:7b',
        'prompt' => 'Look at this refrigerator image carefully. List ALL visible food ingredients. Respond ONLY with a JSON array, no other text. Format: [{"name":"ingredient name in Korean","quantity":"amount if visible or null","category":"채소 or 육류 or 유제품 or 해산물 or 조미료 or 기타"}]',
        'images' => [$imageData],
        'stream' => false,
    ]);

    $ch = curl_init($ollamaUrl . '/api/generate');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 600,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200 || !$response) {
        return ['error' => 'Ollama 호출 실패 (HTTP ' . $httpCode . ')'];
    }

    $data = json_decode($response, true);
    $text = $data['response'] ?? '';

    // JSON 배열 추출
    preg_match('/\[.*\]/s', $text, $matches);
    if (empty($matches[0])) {
        return ['error' => '재료를 인식하지 못했습니다. 더 선명한 사진으로 다시 시도하세요.', 'raw' => $text];
    }

    $ingredients = json_decode($matches[0], true);
    if (!is_array($ingredients)) {
        return ['error' => 'JSON 파싱 실패', 'raw' => $text];
    }

    return ['ingredients' => $ingredients];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['fridge_image'])) {
    $file    = $_FILES['fridge_image'];
    $allowed = ['image/jpeg', 'image/png', 'image/webp'];

    if (!in_array($file['type'], $allowed)) {
        $message = 'error:JPG, PNG, WEBP 형식만 허용됩니다.';
    } elseif ($file['size'] > 10 * 1024 * 1024) {
        $message = 'error:파일 크기는 10MB 이하여야 합니다.';
    } else {
        $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid('fridge_', true) . '.' . $ext;
        $savePath = '/var/www/html/uploads/' . $filename;

        if (move_uploaded_file($file['tmp_name'], $savePath)) {
            // 이미지를 800x800으로 리사이즈 (Ollama 인식률 향상)
            $resizedPath = '/var/www/html/uploads/resized_' . $filename;
            $img = imagecreatefromstring(file_get_contents($savePath));
            if ($img) {
                [$w, $h] = [imagesx($img), imagesy($img)];
                $max = 800;
                if ($w > $max || $h > $max) {
                    $ratio  = min($max / $w, $max / $h);
                    $nw     = (int)($w * $ratio);
                    $nh     = (int)($h * $ratio);
                    $resized = imagecreatetruecolor($nw, $nh);
                    imagecopyresampled($resized, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
                    imagejpeg($resized, $resizedPath, 85);
                    imagedestroy($resized);
                } else {
                    imagejpeg($img, $resizedPath, 85);
                }
                imagedestroy($img);
                $imageData = base64_encode(file_get_contents($resizedPath));
            } else {
                $imageData = base64_encode(file_get_contents($savePath));
            }
            $ollamaResult = callOllama($imageData, $file['type']);

            if (isset($ollamaResult['error'])) {
                $message = 'error:' . $ollamaResult['error'];
            } else {
                $ingredients = $ollamaResult['ingredients'];
                $db = getDB();

                // 분석 이력 저장
                $stmt = $db->prepare("INSERT INTO analysis_history (image_path, detected_items) VALUES (?, ?)");
                $stmt->execute([$filename, json_encode($ingredients)]);

                // 재료 저장
                $insertStmt = $db->prepare("INSERT INTO ingredients (name, quantity, category, added_by) VALUES (?, ?, ?, 'image')");
                foreach ($ingredients as $item) {
                    $insertStmt->execute([
                        $item['name']     ?? '알 수 없음',
                        $item['quantity'] ?? null,
                        $item['category'] ?? '기타',
                    ]);
                }

                // n8n 레시피 추천 워크플로 트리거
                $webhookUrl = N8N_BASE_URL . '/webhook/ingredient-added';
                $ch = curl_init($webhookUrl);
                curl_setopt_array($ch, [
                    CURLOPT_POST           => true,
                    CURLOPT_POSTFIELDS     => json_encode(['trigger' => 'image_analysis']),
                    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT        => 5,
                ]);
                curl_exec($ch);
                curl_close($ch);

                $result  = ['ingredients' => $ingredients];
                $message = 'success:분석 완료! 재료가 저장되었습니다.';
            }
        } else {
            $message = 'error:파일 저장에 실패했습니다.';
        }
    }
}

[$msgType, $msgText] = $message ? explode(':', $message, 2) : ['', ''];
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>냉장고 사진 분석</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<nav class="navbar">
    <div class="nav-brand">🧊 스마트 냉장고</div>
    <div class="nav-links">
        <a href="index.php">대시보드</a>
        <a href="upload.php" class="active">사진 분석</a>
        <a href="ingredients.php">재료 관리</a>
        <a href="recipes.php">레시피</a>
    </div>
</nav>

<main class="container">
    <h1 class="page-title">냉장고 사진 분석</h1>

    <?php if ($msgType): ?>
    <div class="alert alert-<?= $msgType === 'success' ? 'success' : 'danger' ?>">
        <?= htmlspecialchars($msgText) ?>
    </div>
    <?php endif; ?>

    <div class="card">
        <h2>사진 업로드</h2>
        <p class="card-desc">냉장고 문을 열고 찍은 사진을 업로드하면 Ollama(llava)가 재료를 자동 인식합니다.</p>

        <form method="POST" enctype="multipart/form-data" id="upload-form">
            <div class="upload-area" id="upload-area">
                <input type="file" name="fridge_image" id="fridge_image" accept="image/*" required>
                <label for="fridge_image">
                    <div class="upload-icon">📷</div>
                    <div>사진을 클릭하거나 드래그하여 업로드</div>
                    <div class="upload-hint">JPG, PNG, WEBP / 최대 10MB</div>
                </label>
                <img id="preview" src="" alt="미리보기" style="display:none;">
            </div>
            <button type="submit" class="btn btn-primary" id="analyze-btn">AI로 재료 분석하기</button>
        </form>
    </div>

    <?php if ($result): ?>
    <div class="card">
        <h2>분석 결과</h2>
        <?php if (!empty($result['ingredients'])): ?>
        <table class="table">
            <thead><tr><th>재료명</th><th>수량</th><th>카테고리</th></tr></thead>
            <tbody>
            <?php foreach ($result['ingredients'] as $item): ?>
            <tr>
                <td><?= htmlspecialchars($item['name']) ?></td>
                <td><?= htmlspecialchars($item['quantity'] ?? '-') ?></td>
                <td><?= htmlspecialchars($item['category'] ?? '기타') ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <a href="recipes.php" class="btn btn-success">추천 레시피 보기</a>
        <?php else: ?>
        <p>재료를 인식하지 못했습니다. 더 선명한 사진으로 다시 시도하세요.</p>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</main>

<script>
const input   = document.getElementById('fridge_image');
const preview = document.getElementById('preview');
const btn     = document.getElementById('analyze-btn');

input.addEventListener('change', () => {
    const file = input.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = e => {
            preview.src = e.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(file);
    }
});

document.getElementById('upload-form').addEventListener('submit', () => {
    btn.textContent = '분석 중... (CPU 환경에서 최대 5분 소요)';
    btn.disabled = true;
});
</script>
</body>
</html>
