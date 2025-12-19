<?php
// DB 연결 및 테이블 준비
$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = 'tiger';
$dbName = 'lostA'; // 필요 시 이름 변경

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// mysqli_connect 방식으로 접속 (절차적)
$db = @mysqli_connect($dbHost, $dbUser, $dbPass, $dbName);

// 데이터베이스가 없을 때 생성 후 재접속
if (!$db && mysqli_connect_errno() === 1049) { // Unknown database
    $tmp = mysqli_connect($dbHost, $dbUser, $dbPass);
    if (!$tmp) {
        http_response_code(500);
        exit('DB 연결에 실패했습니다: ' . htmlspecialchars(mysqli_connect_error(), ENT_QUOTES, 'UTF-8'));
    }
    mysqli_query($tmp, "CREATE DATABASE IF NOT EXISTS `{$dbName}` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    mysqli_close($tmp);
    $db = mysqli_connect($dbHost, $dbUser, $dbPass, $dbName);
}

if (!$db) {
    http_response_code(500);
    exit('DB 연결에 실패했습니다: ' . htmlspecialchars(mysqli_connect_error(), ENT_QUOTES, 'UTF-8'));
}

mysqli_set_charset($db, 'utf8mb4');

// 테이블 생성
$db->query("
    CREATE TABLE IF NOT EXISTS lost_items (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(200) NOT NULL,
        category VARCHAR(100) NOT NULL,
        location VARCHAR(200) NOT NULL,
        description TEXT,
        contact VARCHAR(150) NOT NULL,
        photo_path VARCHAR(255) NULL,
        status ENUM('분실','보관중','반환') DEFAULT '분실',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        resolved_at TIMESTAMP NULL DEFAULT NULL,
        user_id INT UNSIGNED NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

// 사용자 테이블
$db->query("
    CREATE TABLE IF NOT EXISTS users (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        nickname VARCHAR(50) NULL,
        password VARCHAR(255) NOT NULL,
        role ENUM('admin','reporter','viewer') DEFAULT 'viewer',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

// users에 nickname 컬럼 추가 (없을 경우만)
$hasNickname = $db->query("SHOW COLUMNS FROM users LIKE 'nickname'");
if ($hasNickname && $hasNickname->num_rows === 0) {
    $db->query("ALTER TABLE users ADD COLUMN nickname VARCHAR(50) NULL AFTER username");
}

// 기본 관리자 계정이 없으면 생성 (username: admin / password: admin1234)
$adminExists = $db->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1");
if ($adminExists && $adminExists->num_rows === 0) {
    $hashed = password_hash('admin1234', PASSWORD_DEFAULT);
    $stmt = $db->prepare("INSERT INTO users (username, password, role) VALUES ('admin', ?, 'admin')");
    $stmt->bind_param('s', $hashed);
    $stmt->execute();
}

// lost_items에 작성자/사진 컬럼 추가 (없을 경우만)
$hasUserId = $db->query("SHOW COLUMNS FROM lost_items LIKE 'user_id'");
if ($hasUserId && $hasUserId->num_rows === 0) {
    $db->query("ALTER TABLE lost_items ADD COLUMN user_id INT UNSIGNED NULL");
}
$hasPhoto = $db->query("SHOW COLUMNS FROM lost_items LIKE 'photo_path'");
if ($hasPhoto && $hasPhoto->num_rows === 0) {
    $db->query("ALTER TABLE lost_items ADD COLUMN photo_path VARCHAR(255) NULL AFTER contact");
}

// 댓글 테이블
$db->query("
    CREATE TABLE IF NOT EXISTS comments (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        item_id INT UNSIGNED NOT NULL,
        user_id INT UNSIGNED NOT NULL,
        content TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (item_id) REFERENCES lost_items(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

function h(?string $v): string
{
    return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8');
}

// 상태 표시용 변환
function statusLabel(string $status): string
{
    $labels = [
        '분실' => '찾아요',
        '보관중' => '보관중이에요',
        '반환' => '반환완료',
    ];
    return $labels[$status] ?? $status;
}

