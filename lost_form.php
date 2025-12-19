<?php
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/actions.php';

$currentUser = $_SESSION['user'] ?? null;
$currentRole = $currentUser['role'] ?? 'viewer';
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;
$item = null;

if ($id) {
    $stmt = $db->prepare("SELECT * FROM lost_items WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $item = $stmt->get_result()->fetch_assoc();
    if (!$item) {
        $message = '존재하지 않는 항목입니다.';
    } else {
        $isOwner = $item['user_id'] && $currentUser && (int)$item['user_id'] === (int)$currentUser['id'];
        if ($currentRole !== 'admin' && !$isOwner) {
            $message = '수정 권한이 없습니다.';
            $item = null;
        }
    }
}

$isCreate = !$id;
$titleText = $isCreate ? '분실물 등록' : '분실물 수정';
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($titleText) ?> | 분실물 관리</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <h1><?= h($titleText) ?></h1>
        <p>분실물 관리 시스템</p>
    </header>
    <div class="container">
        <div class="card">
            <h2><?= h($titleText) ?></h2>
            <?php if (!empty($message)): ?>
                <div class="message"><?= h($message) ?></div>
            <?php endif; ?>

            <?php if ($isCreate && !$currentUser): ?>
                <p class="meta" style="color:#b91c1c;">등록 권한이 없습니다. 로그인 후 이용하세요.</p>
            <?php elseif (!$isCreate && !$item): ?>
                <p class="meta">수정할 항목을 불러오지 못했습니다.</p>
            <?php else: ?>
                <form method="post" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="<?= $isCreate ? 'create' : 'update' ?>">
                    <?php if (!$isCreate): ?>
                        <input type="hidden" name="id" value="<?= (int) ($item['id'] ?? 0) ?>">
                    <?php endif; ?>
                    <div class="field">
                        <label for="title">물품명 *</label>
                        <input id="title" name="title" type="text" required value="<?= h($item['title'] ?? '') ?>" placeholder="예) 검정 지갑, 갤럭시 버즈 케이스 등">
                    </div>
                    <div class="field">
                        <label>상태 *</label>
                        <div class="radio-group">
                            <?php
                            $statuses = ['분실' => '찾아요', '보관중' => '보관중이에요'];
                            $selectedStatus = $item['status'] ?? '분실';
                            foreach ($statuses as $val => $label):
                            ?>
                                <label class="radio-label">
                                    <input type="radio" name="status" value="<?= h($val) ?>" <?= $selectedStatus === $val ? 'checked' : '' ?> required>
                                    <?= h($label) ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="field">
                        <label>카테고리 *</label>
                        <div class="radio-group">
                            <?php
                            $categories = ['지갑', '카드', '전자기기', '의류', '기타'];
                            $selectedCategory = $item['category'] ?? '';
                            foreach ($categories as $cat):
                            ?>
                                <label class="radio-label">
                                    <input type="radio" name="category" value="<?= h($cat) ?>" <?= $selectedCategory === $cat ? 'checked' : '' ?> required>
                                    <?= h($cat) ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="field">
                        <label for="location">분실/습득 위치 *</label>
                        <input id="location" name="location" type="text" required value="<?= h($item['location'] ?? '') ?>" placeholder="예) 본관 3층, 도서관 열람실, 7호선 강남구청역">
                    </div>
                    <div class="field">
                        <label for="description">상세 설명</label>
                        <textarea id="description" name="description" placeholder="색상, 특징, 시간대, 보관 장소 등을 입력해주세요."><?= h($item['description'] ?? '') ?></textarea>
                    </div>
                    <div class="field">
                        <label for="contact">연락처 *</label>
                        <input id="contact" name="contact" type="text" required value="<?= h($item['contact'] ?? '') ?>" placeholder="휴대폰 번호 또는 이메일">
                    </div>
                    <div class="field">
                        <label for="photo">사진 업로드 (선택)</label>
                        <input id="photo" name="photo" type="file" accept="image/*">
                        <?php if (!empty($item['photo_path'])): ?>
                            <p class="meta">현재 파일: <a href="<?= h($item['photo_path']) ?>" target="_blank"><?= h($item['photo_path']) ?></a></p>
                        <?php endif; ?>
                    </div>
                    <div class="actions">
                        <button type="submit" class="primary"><?= $isCreate ? '등록하기' : '수정하기' ?></button>
                        <a class="btn secondary" href="index.php">취소</a>
                    </div>
                </form>

                <?php if (!$isCreate): ?>
                    <form method="post" class="actions" style="margin-top:10px;" onsubmit="return confirm('정말 삭제하시겠습니까?');">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) ($item['id'] ?? 0) ?>">
                        <button type="submit" class="danger">삭제</button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

