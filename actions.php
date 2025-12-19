<?php
// POST 액션 처리 + 인증
$message = $message ?? '';

// 중복확인 API (GET 요청) - 직접 호출 시 bootstrap 필요
if (isset($_GET['check_username']) || isset($_GET['check_nickname'])) {
    if (!isset($db)) {
        require_once __DIR__ . '/bootstrap.php';
    }
    
    if (isset($_GET['check_username'])) {
        header('Content-Type: application/json');
        $username = trim($_GET['check_username']);
        $stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $exists = $stmt->get_result()->fetch_assoc();
        echo json_encode(['available' => !$exists]);
        exit;
    }

    if (isset($_GET['check_nickname'])) {
        header('Content-Type: application/json');
        $nickname = trim($_GET['check_nickname']);
        $stmt = $db->prepare("SELECT id FROM users WHERE nickname = ?");
        $stmt->bind_param('s', $nickname);
        $stmt->execute();
        $exists = $stmt->get_result()->fetch_assoc();
        echo json_encode(['available' => !$exists]);
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    return;
}

$action = $_POST['action'] ?? '';

function save_upload(?array $file): ?string
{
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('파일 업로드 중 오류가 발생했습니다.');
    }
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];
    $mime = $file['type'] ?? '';
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('이미지 파일(jpg, png, gif, webp)만 업로드할 수 있습니다.');
    }
    $ext = $allowed[$mime];
    $dir = __DIR__ . '/uploads';
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
    $name = uniqid('photo_', true) . '.' . $ext;
    $dest = $dir . '/' . $name;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new RuntimeException('파일 저장에 실패했습니다.');
    }
    return 'uploads/' . $name;
}

// 회원가입 (기본 role=viewer)
if ($action === 'register') {
    $username = trim($_POST['username'] ?? '');
    $nickname = trim($_POST['nickname'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $role = 'viewer';

    if (!$username || !$password) {
        $message = '아이디와 비밀번호를 모두 입력해주세요.';
        return;
    }
    if (!$nickname) {
        $nickname = $username; // 닉네임 미입력 시 아이디로 대체
    }
    $hashed = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $db->prepare("INSERT INTO users (username, nickname, password, role) VALUES (?, ?, ?, ?)");
    $stmt->bind_param('ssss', $username, $nickname, $hashed, $role);
    try {
        $stmt->execute();
        // 회원가입 완료 후 로그인 페이지로 리다이렉트
        header('Location: login.php?registered=1');
        exit;
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() === 1062) {
            $message = '이미 존재하는 아이디입니다.';
        } else {
            $message = '회원가입 중 오류가 발생했습니다.';
        }
    }
    return;
}

// 로그인
if ($action === 'login') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    $stmt = $db->prepare("SELECT id, username, nickname, password, role FROM users WHERE username = ?");
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();

    if ($res && password_verify($password, $res['password'])) {
        $_SESSION['user'] = [
            'id' => (int) $res['id'],
            'username' => $res['username'],
            'nickname' => $res['nickname'],
            'role' => $res['role'],
        ];
        header('Location: index.php');
        exit;
    } else {
        $message = '아이디 또는 비밀번호를 확인해주세요.';
    }
    return;
}

// 로그아웃
if ($action === 'logout') {
    $_SESSION = [];
    session_destroy();
    $message = '로그아웃되었습니다.';
    return;
}

// 권한 체크 헬퍼
$currentRole = $_SESSION['user']['role'] ?? 'viewer';
$currentUserId = $_SESSION['user']['id'] ?? null;

if ($action === 'create') {
    if (!$currentUserId) {
        $message = '등록 권한이 없습니다. 로그인 후 이용하세요.';
        return;
    }

    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $contact = trim($_POST['contact'] ?? '');
    $status = $_POST['status'] ?? '분실';
    if (!in_array($status, ['분실', '보관중'], true)) {
        $status = '분실';
    }

    try {
        $photoPath = save_upload($_FILES['photo'] ?? null);
    } catch (RuntimeException $e) {
        $message = $e->getMessage();
        return;
    }

    if ($title && $category && $location && $contact) {
        $stmt = $db->prepare("
            INSERT INTO lost_items (title, category, location, description, contact, status, user_id, photo_path)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param('ssssssis', $title, $category, $location, $description, $contact, $status, $currentUserId, $photoPath);
        $stmt->execute();
        $newId = $db->insert_id;
        header("Location: view.php?id={$newId}");
        exit;
    } else {
        $message = '필수 항목을 모두 입력해주세요.';
    }
} elseif ($action === 'status' && isset($_POST['id'], $_POST['status'])) {
    if ($currentRole !== 'admin') {
        $message = '상태 변경은 관리자만 가능합니다.';
        return;
    }
    $id = (int) $_POST['id'];
    $nextStatus = $_POST['status'];
    if (in_array($nextStatus, ['분실', '보관중', '반환'], true)) {
        $stmt = $db->prepare("
            UPDATE lost_items
            SET status = ?, resolved_at = CASE WHEN ? = '반환' THEN NOW() ELSE NULL END
            WHERE id = ?
        ");
        $stmt->bind_param('ssi', $nextStatus, $nextStatus, $id);
        $stmt->execute();
        $message = '상태가 업데이트되었습니다.';
    }
} elseif ($action === 'delete' && isset($_POST['id'])) {
    $id = (int) $_POST['id'];
    $ownerStmt = $db->prepare("SELECT user_id, photo_path FROM lost_items WHERE id = ?");
    $ownerStmt->bind_param('i', $id);
    $ownerStmt->execute();
    $owner = $ownerStmt->get_result()->fetch_assoc();
    if (!$owner) {
        $message = '존재하지 않는 항목입니다.';
        return;
    }
    $isOwner = $owner['user_id'] && (int) $owner['user_id'] === (int) $currentUserId;
    if ($currentRole !== 'admin' && !$isOwner) {
        $message = '삭제 권한이 없습니다.';
        return;
    }
    if (!empty($owner['photo_path'])) {
        $filePath = __DIR__ . '/' . $owner['photo_path'];
        if (is_file($filePath)) {
            @unlink($filePath);
        }
    }
    $stmt = $db->prepare("DELETE FROM lost_items WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $message = '해당 항목이 삭제되었습니다.';
} elseif ($action === 'update' && isset($_POST['id'])) {
    $id = (int) $_POST['id'];
    $itemStmt = $db->prepare("SELECT * FROM lost_items WHERE id = ?");
    $itemStmt->bind_param('i', $id);
    $itemStmt->execute();
    $item = $itemStmt->get_result()->fetch_assoc();
    if (!$item) {
        $message = '존재하지 않는 항목입니다.';
        return;
    }
    $isOwner = $item['user_id'] && (int) $item['user_id'] === (int) $currentUserId;
    if ($currentRole !== 'admin' && !$isOwner) {
        $message = '수정 권한이 없습니다.';
        return;
    }

    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $contact = trim($_POST['contact'] ?? '');
    $status = $_POST['status'] ?? $item['status'];
    if (!in_array($status, ['분실', '보관중', '반환'], true)) {
        $status = $item['status'];
    }
    $photoPath = $item['photo_path'];

    try {
        $newPhoto = save_upload($_FILES['photo'] ?? null);
        if ($newPhoto) {
            if (!empty($photoPath)) {
                $filePath = __DIR__ . '/' . $photoPath;
                if (is_file($filePath)) {
                    @unlink($filePath);
                }
            }
            $photoPath = $newPhoto;
        }
    } catch (RuntimeException $e) {
        $message = $e->getMessage();
        return;
    }

    if ($title && $category && $location && $contact) {
        $stmt = $db->prepare("
            UPDATE lost_items
            SET title = ?, category = ?, location = ?, description = ?, contact = ?, photo_path = ?, status = ?
            WHERE id = ?
        ");
        $stmt->bind_param('sssssssi', $title, $category, $location, $description, $contact, $photoPath, $status, $id);
        $stmt->execute();
        header("Location: view.php?id={$id}");
        exit;
    } else {
        $message = '필수 항목을 모두 입력해주세요.';
    }
}

// 댓글 추가
if ($action === 'add_comment' && isset($_POST['item_id'])) {
    if (!$currentUserId) {
        $message = '로그인 후 댓글을 작성할 수 있습니다.';
        return;
    }
    $itemId = (int) $_POST['item_id'];
    $content = trim($_POST['content'] ?? '');
    if (!$content) {
        $message = '댓글 내용을 입력해주세요.';
        return;
    }
    $stmt = $db->prepare("INSERT INTO comments (item_id, user_id, content) VALUES (?, ?, ?)");
    $stmt->bind_param('iis', $itemId, $currentUserId, $content);
    $stmt->execute();
    $message = '댓글이 등록되었습니다.';
    header("Location: view.php?id={$itemId}");
    exit;
}

// 댓글 삭제
if ($action === 'delete_comment' && isset($_POST['comment_id'])) {
    $commentId = (int) $_POST['comment_id'];
    $itemId = (int) ($_POST['item_id'] ?? 0);
    
    // 댓글 소유자 확인
    $checkStmt = $db->prepare("SELECT user_id FROM comments WHERE id = ?");
    $checkStmt->bind_param('i', $commentId);
    $checkStmt->execute();
    $commentOwner = $checkStmt->get_result()->fetch_assoc();
    
    if (!$commentOwner) {
        $message = '존재하지 않는 댓글입니다.';
        return;
    }
    
    $isCommentOwner = (int) $commentOwner['user_id'] === (int) $currentUserId;
    if ($currentRole !== 'admin' && !$isCommentOwner) {
        $message = '삭제 권한이 없습니다.';
        return;
    }
    
    $stmt = $db->prepare("DELETE FROM comments WHERE id = ?");
    $stmt->bind_param('i', $commentId);
    $stmt->execute();
    $message = '댓글이 삭제되었습니다.';
    if ($itemId) {
        header("Location: view.php?id={$itemId}");
        exit;
    }
}

