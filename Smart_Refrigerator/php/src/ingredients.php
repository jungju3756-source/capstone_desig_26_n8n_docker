<?php
require_once 'config.php';
$db = getDB();

// 삭제 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $stmt = $db->prepare("DELETE FROM ingredients WHERE id = ?");
    $stmt->execute([(int)$_POST['delete_id']]);
    header('Location: ingredients.php');
    exit;
}

// 수정 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_id'])) {
    $stmt = $db->prepare("
        UPDATE ingredients SET name=?, quantity=?, expiry_date=?, category=? WHERE id=?
    ");
    $stmt->execute([
        $_POST['name'],
        $_POST['quantity'],
        $_POST['expiry_date'] ?: null,
        $_POST['category'],
        (int)$_POST['edit_id'],
    ]);
    header('Location: ingredients.php');
    exit;
}

// 목록 조회
$category = $_GET['category'] ?? '';
$search   = $_GET['search'] ?? '';

$where  = [];
$params = [];
if ($category) { $where[] = 'category = ?'; $params[] = $category; }
if ($search)   { $where[] = 'name LIKE ?'; $params[] = '%' . $search . '%'; }
$sql = "SELECT * FROM ingredients" . ($where ? " WHERE " . implode(' AND ', $where) : "") . " ORDER BY expiry_date ASC, created_at DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$ingredients = $stmt->fetchAll();

$categories = $db->query("SELECT DISTINCT category FROM ingredients ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>재료 관리</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<nav class="navbar">
    <div class="nav-brand">🧊 스마트 냉장고</div>
    <div class="nav-links">
        <a href="index.php">대시보드</a>
        <a href="ingredients.php" class="active">재료 관리</a>
        <a href="recipes.php">레시피</a>
    </div>
</nav>

<main class="container">
    <h1 class="page-title">재료 관리</h1>

    <!-- 필터 -->
    <form method="GET" class="filter-form">
        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="재료명 검색">
        <select name="category">
            <option value="">전체 카테고리</option>
            <?php foreach ($categories as $c): ?>
            <option value="<?= htmlspecialchars($c) ?>" <?= $category === $c ? 'selected' : '' ?>><?= htmlspecialchars($c) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary">검색</button>
        <a href="ingredients.php" class="btn">초기화</a>
    </form>

    <!-- 재료 목록 -->
    <div class="card">
        <table class="table">
            <thead>
                <tr>
                    <th>재료명</th>
                    <th>수량</th>
                    <th>카테고리</th>
                    <th>유통기한</th>
                    <th>상태</th>
                    <th>추가방법</th>
                    <th>작업</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($ingredients)): ?>
            <tr><td colspan="7" class="text-center">재료가 없습니다.</td></tr>
            <?php endif; ?>
            <?php foreach ($ingredients as $i): ?>
            <?php
                $status = '';
                $statusClass = '';
                if ($i['expiry_date']) {
                    $diff = (strtotime($i['expiry_date']) - time()) / 86400;
                    if ($diff < 0)      { $status = '만료'; $statusClass = 'badge-danger'; }
                    elseif ($diff <= 3) { $status = '임박'; $statusClass = 'badge-warning'; }
                    else                { $status = '양호'; $statusClass = 'badge-success'; }
                }
            ?>
            <tr class="<?= $statusClass === 'badge-danger' ? 'row-danger' : ($statusClass === 'badge-warning' ? 'row-warning' : '') ?>">
                <td><?= htmlspecialchars($i['name']) ?></td>
                <td><?= htmlspecialchars($i['quantity'] ?? '-') ?></td>
                <td><?= htmlspecialchars($i['category']) ?></td>
                <td><?= $i['expiry_date'] ? htmlspecialchars($i['expiry_date']) : '-' ?></td>
                <td><?= $status ? "<span class='badge {$statusClass}'>{$status}</span>" : '-' ?></td>
                <td><?= $i['added_by'] === 'image' ? '📷 AI' : '✏️ 수동' ?></td>
                <td>
                    <button class="btn btn-sm" onclick="openEdit(<?= htmlspecialchars(json_encode($i)) ?>)">수정</button>
                    <form method="POST" style="display:inline" onsubmit="return confirm('삭제하시겠습니까?')">
                        <input type="hidden" name="delete_id" value="<?= $i['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-danger">삭제</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>

<!-- 수정 모달 -->
<div id="edit-modal" class="modal" style="display:none;">
    <div class="modal-content">
        <h2>재료 수정</h2>
        <form method="POST">
            <input type="hidden" name="edit_id" id="edit_id">
            <label>재료명</label>
            <input type="text" name="name" id="edit_name" required>
            <label>수량</label>
            <input type="text" name="quantity" id="edit_quantity">
            <label>유통기한</label>
            <input type="date" name="expiry_date" id="edit_expiry">
            <label>카테고리</label>
            <select name="category" id="edit_category">
                <option value="채소">채소</option>
                <option value="육류">육류</option>
                <option value="유제품">유제품</option>
                <option value="해산물">해산물</option>
                <option value="조미료">조미료</option>
                <option value="기타">기타</option>
            </select>
            <div class="modal-btns">
                <button type="submit" class="btn btn-success">저장</button>
                <button type="button" class="btn" onclick="closeEdit()">취소</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEdit(data) {
    document.getElementById('edit_id').value       = data.id;
    document.getElementById('edit_name').value     = data.name;
    document.getElementById('edit_quantity').value = data.quantity || '';
    document.getElementById('edit_expiry').value   = data.expiry_date || '';
    document.getElementById('edit_category').value = data.category || '기타';
    document.getElementById('edit-modal').style.display = 'flex';
}
function closeEdit() {
    document.getElementById('edit-modal').style.display = 'none';
}
</script>
</body>
</html>
