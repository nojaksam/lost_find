<?php
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/actions.php';

$currentUser = $_SESSION['user'] ?? null;
$currentRole = $currentUser['role'] ?? 'viewer';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// 분실물 조회
$stmt = $db->prepare("SELECT * FROM lost_items WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$item = $stmt->get_result()->fetch_assoc();

if (!$item) {
    header('Location: index.php');
    exit;
}

// 댓글 목록 조회
$commentStmt = $db->prepare("
    SELECT c.*, u.username, u.nickname 
    FROM comments c 
    JOIN users u ON c.user_id = u.id 
    WHERE c.item_id = ? 
    ORDER BY c.created_at ASC
");
$commentStmt->bind_param('i', $id);
$commentStmt->execute();
$comments = $commentStmt->get_result()->fetch_all(MYSQLI_ASSOC);

$status = $item['status'];
$badgeClass = $status === '반환' ? 'done' : ($status === '보관중' ? 'keep' : 'lost');
$isOwner = $currentUser && $item['user_id'] && (int)$item['user_id'] === (int)$currentUser['id'];
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($item['title']) ?> | 분실물 관리</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <h1>분실물 상세</h1>
        <p>분실물 관리 시스템</p>
    </header>
    <div class="container">
        <div class="actions" style="justify-content:space-between; gap:8px; margin-bottom:12px;">
            <a class="btn secondary" href="index.php">← 목록으로</a>
            <?php if ($isOwner || $currentRole === 'admin'): ?>
                <div class="actions" style="margin:0; gap:8px;">
                    <a class="btn primary" href="lost_form.php?id=<?= (int) $item['id'] ?>">수정</a>
                    <form method="post" style="margin:0;" onsubmit="return confirm('정말 삭제하시겠습니까?');">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                        <button type="submit" class="danger">삭제</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($message)): ?>
            <div class="message" style="margin-bottom:12px;"><?= h($message) ?></div>
        <?php endif; ?>

        <div class="card">
            <h2><?= h($item['title']) ?></h2>
            <div class="meta" style="margin-bottom:12px;">
                <span class="badge <?= $badgeClass ?>"><?= h($status) ?></span>
                · 카테고리: <?= h($item['category']) ?>
                · 위치: <?= h($item['location']) ?>
            </div>

            <?php if (!empty($item['photo_path'])): ?>
                <div style="margin:16px 0;">
                    <img src="<?= h($item['photo_path']) ?>" alt="분실물 사진" class="photo" style="max-width:100%; max-height:400px; border-radius:8px;">
                </div>
            <?php endif; ?>

            <?php if ($item['description']): ?>
                <div style="margin:16px 0; padding:12px; background:#f8fafc; border-radius:8px;">
                    <strong>상세 설명</strong>
                    <p style="margin:8px 0 0; white-space: pre-line;"><?= h($item['description']) ?></p>
                </div>
            <?php endif; ?>

            <p class="meta">연락처: <?= h($item['contact']) ?></p>
            <p class="meta">등록일: <?= h($item['created_at']) ?>
                <?php if ($item['resolved_at']): ?>
                    · 반환일: <?= h($item['resolved_at']) ?>
                <?php endif; ?>
            </p>

        </div>

        <!-- 댓글 기능 -->
        <div class="card" style="margin-top:18px;">
            <h3>댓글 (<?= count($comments) ?>)</h3>

            <?php if (empty($comments)): ?>
                <p class="meta">아직 댓글이 없습니다.</p>
            <?php else: ?>
                <div class="comment-list">
                    <?php foreach ($comments as $comment): ?>
                        <div class="comment-item">
                            <div class="comment-header">
                                <strong><?= h($comment['nickname'] ?: $comment['username']) ?></strong>
                                <span class="meta"><?= h($comment['created_at']) ?></span>
                                <?php if ($currentUser && ((int)$comment['user_id'] === (int)$currentUser['id'] || $currentRole === 'admin')): ?>
                                    <form method="post" style="display:inline; margin-left:8px;" onsubmit="return confirm('댓글을 삭제하시겠습니까?');">
                                        <input type="hidden" name="action" value="delete_comment">
                                        <input type="hidden" name="comment_id" value="<?= (int) $comment['id'] ?>">
                                        <input type="hidden" name="item_id" value="<?= (int) $id ?>">
                                        <button type="submit" class="btn danger" style="padding:2px 8px; font-size:11px;">삭제</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                            <p style="margin:6px 0 0; white-space:pre-line;"><?= h($comment['content']) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($currentUser): ?>
                <form method="post" style="margin-top:16px;">
                    <input type="hidden" name="action" value="add_comment">
                    <input type="hidden" name="item_id" value="<?= (int) $id ?>">
                    <div class="field">
                        <label for="comment-content">댓글 작성</label>
                        <div style="display:flex; gap:8px;">
                            <textarea id="comment-content" name="content" required placeholder="댓글을 입력하세요..." style="height:60px; flex:1; resize:none; box-sizing:border-box;"></textarea>
                            <button type="submit" class="primary" style="white-space:nowrap; height: 80px; box-sizing:border-box; padding:10px 14px;">등록</button>
                        </div>
                    </div>
                </form>
            <?php else: ?>
                <p class="meta" style="margin-top:12px;">댓글을 작성하려면 <a href="login.php">로그인</a>하세요.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

