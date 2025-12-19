<?php
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/actions.php';

// 검색 및 데이터 조회
$currentUser = $_SESSION['user'] ?? null;
$currentRole = $currentUser['role'] ?? 'viewer';

$keyword = trim($_GET['q'] ?? '');
$category = trim($_GET['category'] ?? '');
$sort = trim($_GET['sort'] ?? 'newest');
$page = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$perPage = 12;
$offset = ($page - 1) * $perPage;

// 카테고리 목록
$categories = ['지갑', '카드', '전자기기', '의류', '기타'];

// 정렬 방식
$orderBy = $sort === 'oldest' ? 'l.created_at ASC' : 'l.created_at DESC';

// WHERE 조건 구성
$whereConditions = [];
$bindTypes = '';
$bindValues = [];

if ($keyword !== '') {
    $like = '%' . $keyword . '%';
    $whereConditions[] = "(l.title LIKE ? OR l.location LIKE ? OR l.category LIKE ?)";
    $bindTypes .= 'sss';
    $bindValues[] = $like;
    $bindValues[] = $like;
    $bindValues[] = $like;
}

if ($category !== '' && in_array($category, $categories)) {
    $whereConditions[] = "l.category = ?";
    $bindTypes .= 's';
    $bindValues[] = $category;
}

$whereClause = count($whereConditions) > 0 ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

// 전체 개수 조회
$countSql = "SELECT COUNT(*) as cnt FROM lost_items l {$whereClause}";
$countStmt = $db->prepare($countSql);
if ($bindTypes !== '') {
    $countStmt->bind_param($bindTypes, ...$bindValues);
}
$countStmt->execute();
$totalCount = $countStmt->get_result()->fetch_assoc()['cnt'];
$totalPages = ceil($totalCount / $perPage);

// 페이지네이션 적용된 데이터 조회 (작성자 정보 포함)
$sql = "
    SELECT l.*, u.username AS author_username, u.nickname AS author_nickname, u.role AS author_role
    FROM lost_items l
    LEFT JOIN users u ON l.user_id = u.id
    {$whereClause}
    ORDER BY {$orderBy}
    LIMIT ? OFFSET ?
";
$stmt = $db->prepare($sql);
$bindTypes .= 'ii';
$bindValues[] = $perPage;
$bindValues[] = $offset;
$stmt->bind_param($bindTypes, ...$bindValues);
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// URL 파라미터 생성 함수
function buildUrl($params = []) {
    global $keyword, $category, $sort;
    $defaults = ['q' => $keyword, 'category' => $category, 'sort' => $sort];
    $merged = array_merge($defaults, $params);
    $filtered = array_filter($merged, fn($v) => $v !== '');
    return '?' . http_build_query($filtered);
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>분실물</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <h1>분실물, 그것이 알고싶다.</h1>
        <p>분실된 물건을 찾아드립니다. 분실물을 등록해주세요</p>
    </header>

    <div class="container">
        <div class="actions" style="justify-content:flex-end; gap:8px; margin-bottom:12px; align-items:center;">
            <?php if ($currentUser): ?>
                <span style="font-size:14px; color:#333;">
                    <?php if ($currentRole === 'admin'): ?>
                        👑 관리자
                    <?php else: ?>
                        <?= h($currentUser['nickname'] ?: $currentUser['username']) ?>
                    <?php endif; ?>
                </span>
                <form method="post" style="margin:0;">
                    <input type="hidden" name="action" value="logout">
                    <button type="submit" class="secondary">로그아웃</button>
                </form>
            <?php else: ?>
                <a class="btn primary" href="login.php">로그인</a>
            <?php endif; ?>
        </div>

        <div class="card" style="margin-top:18px;">
            <div class="actions" style="justify-content: space-between; align-items: center;">
                <h2 style="margin:0;">분실물 목록</h2>
                <a class="btn primary" href="lost_form.php" style="text-decoration:none;">분실물 등록</a>
            </div>
            <form class="search" method="get" style="margin-top:12px;">
                <input type="text" name="q" value="<?= h($keyword) ?>" placeholder="물품명, 위치, 카테고리 검색">
                <button class="secondary" type="submit">검색</button>
            </form>
            <div style="display:flex; gap:8px; margin-top:12px; flex-wrap:wrap; align-items:center;">
                <span style="font-size:13px; color:#666;">카테고리:</span>
                <a href="<?= buildUrl(['category' => '', 'page' => 1]) ?>" class="btn <?= $category === '' ? 'primary' : 'secondary' ?>" style="padding:6px 12px; font-size:12px; text-decoration:none;">전체</a>
                <?php foreach ($categories as $cat): ?>
                    <a href="<?= buildUrl(['category' => $cat, 'page' => 1]) ?>" class="btn <?= $category === $cat ? 'primary' : 'secondary' ?>" style="padding:6px 12px; font-size:12px; text-decoration:none;"><?= h($cat) ?></a>
                <?php endforeach; ?>
                <span style="margin-left:auto; font-size:13px; color:#666;">정렬:</span>
                <a href="<?= buildUrl(['sort' => 'newest', 'page' => 1]) ?>" class="btn <?= $sort === 'newest' ? 'primary' : 'secondary' ?>" style="padding:6px 12px; font-size:12px; text-decoration:none;">최신순</a>
                <a href="<?= buildUrl(['sort' => 'oldest', 'page' => 1]) ?>" class="btn <?= $sort === 'oldest' ? 'primary' : 'secondary' ?>" style="padding:6px 12px; font-size:12px; text-decoration:none;">오래된순</a>
            </div>
            <div class="list">
                <?php if (empty($items)): ?>
                    <p>등록된 분실물이 없습니다.</p>
                <?php endif; ?>
                <?php foreach ($items as $item): ?>
                    <?php
                        $status = $item['status'];
                        $badgeClass = $status === '반환' ? 'done' : ($status === '보관중' ? 'keep' : 'lost');
                    ?>
                    <a href="view.php?id=<?= (int) $item['id'] ?>" class="item-link">
                        <div class="item">
                            <div class="item-content">
                                <div class="item-badges">
                                    <span class="badge <?= $badgeClass ?>"><?= h(statusLabel($status)) ?></span>
                                    <span class="badge-cat"><?= h($item['category']) ?></span>
                                </div>
                                <h3><?= h($item['title']) ?></h3>
                                <p class="item-location">📍 <?= h($item['location']) ?></p>
                                <p class="item-date">🕐 <?= date('Y.m.d H:i', strtotime($item['created_at'])) ?></p>
                                <p class="item-author">✍️ <?php
                                    if ($item['author_role'] === 'admin') {
                                        echo '관리자';
                                    } elseif ($item['author_nickname']) {
                                        echo h($item['author_nickname']);
                                    } elseif ($item['author_username']) {
                                        echo h($item['author_username']);
                                    } else {
                                        echo '알 수 없음';
                                    }
                                ?></p>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>

            <?php if ($totalPages > 1): ?>
                <div class="pagination" style="display:flex; justify-content:center; gap:8px; margin-top:24px;">
                    <?php if ($page > 1): ?>
                        <a href="<?= buildUrl(['page' => $page - 1]) ?>" class="btn secondary">이전</a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <?php if ($i === $page): ?>
                            <span class="btn primary"><?= $i ?></span>
                        <?php else: ?>
                            <a href="<?= buildUrl(['page' => $i]) ?>" class="btn secondary"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                        <a href="<?= buildUrl(['page' => $page + 1]) ?>" class="btn secondary">다음</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

