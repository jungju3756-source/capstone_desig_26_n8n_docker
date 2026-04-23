<?php
set_time_limit(0);
ini_set('max_execution_time', 0);
require_once '../config.php';
header('Content-Type: application/json');

$db = getDB();

// 현재 재료 전체 조회
$ingredients = $db->query("SELECT name FROM ingredients ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);

if (empty($ingredients)) {
    echo json_encode(['error' => '재료가 없습니다.']);
    exit;
}

$ingredientList = implode(', ', $ingredients);

// Ollama로 레시피 추천
$ollamaUrl = OLLAMA_URL;
$payload = json_encode([
    'model'  => 'llama3:8b',
    'prompt' => "You are a Korean cooking expert. Available ingredients: {$ingredientList}\n\nRecommend 3 Korean dishes that can be made with these ingredients.\nRespond ONLY with a valid JSON array. No explanation, no markdown, just JSON.\n[\n  {\"name\": \"한국어 요리명\", \"ingredients\": [\"재료1\", \"재료2\"], \"description\": \"한국어로 간단한 설명\"}\n]",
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
    echo json_encode(['error' => 'Ollama 호출 실패 (HTTP ' . $httpCode . ')']);
    exit;
}

$data = json_decode($response, true);
$text = $data['response'] ?? '';

preg_match('/\[.*\]/s', $text, $matches);
if (empty($matches[0])) {
    echo json_encode(['error' => '레시피 파싱 실패', 'raw' => $text]);
    exit;
}

$recipes = json_decode($matches[0], true);
if (!is_array($recipes)) {
    echo json_encode(['error' => 'JSON 파싱 실패']);
    exit;
}

$youtubeKey = YOUTUBE_API_KEY;
$savedRecipes = [];

foreach ($recipes as $recipe) {
    // 레시피 저장
    $stmt = $db->prepare("INSERT INTO recipes (name, ingredients, description) VALUES (?, ?, ?)");
    $stmt->execute([
        $recipe['name'],
        json_encode($recipe['ingredients'] ?? []),
        $recipe['description'] ?? '',
    ]);
    $recipeId = $db->lastInsertId();

    // YouTube 영상 검색
    if ($youtubeKey) {
        $query = urlencode($recipe['name'] . ' 레시피 만들기');
        $ytUrl = "https://www.googleapis.com/youtube/v3/search?part=snippet&q={$query}&type=video&maxResults=2&key={$youtubeKey}&relevanceLanguage=ko";

        $ch = curl_init($ytUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
        ]);
        $ytResponse = curl_exec($ch);
        curl_close($ch);

        if ($ytResponse) {
            $ytData = json_decode($ytResponse, true);
            foreach ($ytData['items'] ?? [] as $item) {
                $videoId   = $item['id']['videoId'] ?? '';
                $title     = $item['snippet']['title'] ?? '';
                $thumbnail = $item['snippet']['thumbnails']['medium']['url'] ?? '';
                $channel   = $item['snippet']['channelTitle'] ?? '';

                if ($videoId) {
                    $vstmt = $db->prepare("INSERT INTO recipe_videos (recipe_id, youtube_url, title, thumbnail, channel) VALUES (?,?,?,?,?)");
                    $vstmt->execute([
                        $recipeId,
                        "https://www.youtube.com/watch?v={$videoId}",
                        $title,
                        $thumbnail,
                        $channel,
                    ]);
                }
            }
        }
    }

    $savedRecipes[] = $recipe['name'];
}

echo json_encode(['success' => true, 'recipes' => $savedRecipes]);
