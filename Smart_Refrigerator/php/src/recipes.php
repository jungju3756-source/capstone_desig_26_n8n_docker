<?php
require_once 'config.php';
$db = getDB();

$recipes = $db->query("
    SELECT r.*,
           JSON_ARRAYAGG(JSON_OBJECT('url', rv.youtube_url, 'title', rv.title, 'thumbnail', rv.thumbnail, 'channel', rv.channel)) as videos_json
    FROM recipes r
    LEFT JOIN recipe_videos rv ON r.id = rv.recipe_id
    GROUP BY r.id
    ORDER BY r.created_at DESC
")->fetchAll();

// 현재 재료 목록
$ingredients = $db->query("SELECT name FROM ingredients ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>추천 레시피</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<nav class="navbar">
    <div class="nav-brand">🧊 스마트 냉장고</div>
    <div class="nav-links">
        <a href="index.php">대시보드</a>
        <a href="ingredients.php">재료 관리</a>
        <a href="recipes.php" class="active">레시피</a>
    </div>
</nav>

<main class="container">
    <h1 class="page-title">추천 레시피</h1>

    <!-- 현재 재료 -->
    <div class="card">
        <h2>현재 보유 재료</h2>
        <?php if ($ingredients): ?>
        <div class="tag-list">
            <?php foreach ($ingredients as $ing): ?>
            <span class="tag"><?= htmlspecialchars($ing) ?></span>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <p>등록된 재료가 없습니다. <a href="upload.php">사진으로 재료를 추가</a>하거나 <a href="index.php">직접 입력</a>해보세요.</p>
        <?php endif; ?>

        <button id="refresh-btn" class="btn btn-primary" onclick="refreshRecipes()">
            레시피 다시 분석하기
        </button>
        <span id="refresh-status"></span>
    </div>

    <!-- 레시피 목록 -->
    <?php if (empty($recipes)): ?>
    <div class="card text-center">
        <p>아직 추천된 레시피가 없습니다.<br>재료를 추가하면 자동으로 레시피가 추천됩니다.</p>
    </div>
    <?php endif; ?>

    <div class="recipe-grid" id="recipe-grid">
    <?php foreach ($recipes as $r):
        $videos = json_decode($r['videos_json'], true) ?? [];
        $videos = array_filter($videos, fn($v) => !empty($v['url']));
    ?>
    <div class="recipe-card">
        <h3><?= htmlspecialchars($r['name']) ?></h3>
        <p class="recipe-desc"><?= nl2br(htmlspecialchars($r['description'] ?? '')) ?></p>

        <?php if (!empty($r['ingredients'])): ?>
        <div class="recipe-ingredients">
            <strong>필요 재료:</strong>
            <?php
            $ings = json_decode($r['ingredients'], true) ?? [];
            echo htmlspecialchars(is_array($ings) ? implode(', ', $ings) : $r['ingredients']);
            ?>
        </div>
        <?php endif; ?>

        <div class="video-links">
        <?php foreach ($videos as $v): ?>
            <a href="<?= htmlspecialchars($v['url']) ?>" target="_blank" class="video-link">
                <?php if (!empty($v['thumbnail'])): ?>
                <img src="<?= htmlspecialchars($v['thumbnail']) ?>" alt="썸네일">
                <?php endif; ?>
                <div class="video-info">
                    <div class="video-title"><?= htmlspecialchars($v['title'] ?? '') ?></div>
                    <div class="video-channel"><?= htmlspecialchars($v['channel'] ?? '') ?></div>
                </div>
            </a>
        <?php endforeach; ?>
        </div>

        <div class="recipe-date">추천일: <?= date('Y-m-d', strtotime($r['created_at'])) ?></div>
    </div>
    <?php endforeach; ?>
    </div>
</main>

<script>
function refreshRecipes() {
    const btn    = document.getElementById('refresh-btn');
    const status = document.getElementById('refresh-status');
    btn.disabled = true;
    btn.textContent = '분석 중...';
    status.textContent = '';

    fetch('api/generate_recipes.php', { method: 'POST' })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                status.textContent = '완료! 잠시 후 페이지를 새로고침하세요.';
                setTimeout(() => location.reload(), 3000);
            } else {
                status.textContent = '오류: ' + (data.error || '알 수 없는 오류');
                btn.disabled = false;
                btn.textContent = '레시피 다시 분석하기';
            }
        })
        .catch(() => {
            status.textContent = '네트워크 오류';
            btn.disabled = false;
            btn.textContent = '레시피 다시 분석하기';
        });
}
</script>
</body>
</html>
