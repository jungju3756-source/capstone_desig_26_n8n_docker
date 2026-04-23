<?php
require_once 'config.php';
$db = getDB();

// 유통기한 임박 재료 (3일 이내)
$expiring = $db->query("
    SELECT * FROM ingredients
    WHERE expiry_date IS NOT NULL AND expiry_date <= DATE_ADD(CURDATE(), INTERVAL 3 DAY) AND expiry_date >= CURDATE()
    ORDER BY expiry_date ASC
")->fetchAll();

// 만료된 재료
$expired = $db->query("
    SELECT * FROM ingredients
    WHERE expiry_date IS NOT NULL AND expiry_date < CURDATE()
    ORDER BY expiry_date ASC
")->fetchAll();

// 전체 재료 수
$total = $db->query("SELECT COUNT(*) as cnt FROM ingredients")->fetch()['cnt'];

// 최근 레시피
$recipes = $db->query("
    SELECT r.*, GROUP_CONCAT(rv.youtube_url SEPARATOR ',') as videos
    FROM recipes r
    LEFT JOIN recipe_videos rv ON r.id = rv.recipe_id
    GROUP BY r.id
    ORDER BY r.created_at DESC
    LIMIT 6
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>스마트 냉장고 레시피 시스템</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<nav class="navbar">
    <div class="nav-brand">🧊 스마트 냉장고</div>
    <div class="nav-links">
        <a href="index.php" class="active">대시보드</a>
        <a href="ingredients.php">재료 관리</a>
        <a href="recipes.php">레시피</a>
    </div>
</nav>

<main class="container">
    <h1 class="page-title">대시보드</h1>

    <!-- 상태 카드 -->
    <div class="stat-grid">
        <div class="stat-card">
            <div class="stat-num"><?= $total ?></div>
            <div class="stat-label">전체 재료</div>
        </div>
        <div class="stat-card warning">
            <div class="stat-num"><?= count($expiring) ?></div>
            <div class="stat-label">유통기한 임박 (3일)</div>
        </div>
        <div class="stat-card danger">
            <div class="stat-num"><?= count($expired) ?></div>
            <div class="stat-label">유통기한 만료</div>
        </div>
        <div class="stat-card success">
            <div class="stat-num"><?= count($recipes) ?></div>
            <div class="stat-label">추천 레시피</div>
        </div>
    </div>

    <!-- 유통기한 경고 -->
    <?php if (!empty($expired)): ?>
    <div class="alert alert-danger">
        <strong>만료된 재료:</strong>
        <?= implode(', ', array_column($expired, 'name')) ?>
        — 즉시 처리하거나 삭제하세요.
    </div>
    <?php endif; ?>

    <?php if (!empty($expiring)): ?>
    <div class="alert alert-warning">
        <strong>유통기한 임박 (3일 이내):</strong>
        <?= implode(', ', array_column($expiring, 'name')) ?>
    </div>
    <?php endif; ?>

    <div class="two-col">
        <!-- 재료 빠른 추가 -->
        <div class="card">
            <h2>재료 빠른 추가</h2>
            <form id="quick-add-form">
                <div class="form-row">
                    <input type="text" id="ingredient-name" placeholder="재료명" required>
                    <input type="text" id="ingredient-qty" placeholder="수량 (예: 2개)">
                </div>
                <div class="form-row">
                    <input type="date" id="ingredient-expiry">
                    <select id="ingredient-category">
                        <option value="채소">채소</option>
                        <option value="육류">육류</option>
                        <option value="유제품">유제품</option>
                        <option value="해산물">해산물</option>
                        <option value="조미료">조미료</option>
                        <option value="기타" selected>기타</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-success">추가 + 레시피 업데이트</button>
            </form>
            <div id="add-result"></div>
        </div>

        <!-- 레시피 바로가기 -->
        <div class="card">
            <h2>레시피 추천</h2>
            <p class="card-desc">현재 재료를 기반으로 AI가 요리를 추천하고 YouTube 레시피 영상을 찾아줍니다.</p>
            <a href="recipes.php" class="btn btn-primary">레시피 보기</a>
        </div>
    </div>

    <!-- 최근 레시피 -->
    <?php if (!empty($recipes)): ?>
    <section>
        <h2>추천 레시피</h2>
        <div class="recipe-grid">
            <?php foreach ($recipes as $r): ?>
            <div class="recipe-card">
                <h3><?= htmlspecialchars($r['name']) ?></h3>
                <p><?= htmlspecialchars(mb_substr($r['description'] ?? '', 0, 80)) ?>...</p>
                <?php if ($r['videos']): ?>
                    <?php foreach (explode(',', $r['videos']) as $v): ?>
                        <?php if (trim($v)): ?>
                        <a href="<?= htmlspecialchars(trim($v)) ?>" target="_blank" class="btn-yt">▶ YouTube</a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>
</main>

<script src="assets/js/app.js"></script>
</body>
</html>
