<?php
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/actions.php';

$currentUser = $_SESSION['user'] ?? null;
$currentRole = $currentUser['role'] ?? 'viewer';
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>로그인 | 분실물 관리</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <h1>로그인</h1>
        <p>분실물 관리 시스템</p>
    </header>
    <div class="container" style="display:flex; flex-direction:column; align-items:center; justify-content:center; min-height:60vh;">
        <div class="card" style="width:100%; max-width:400px;">
            <h2 style="text-align:center;">로그인</h2>
            <?php if (isset($_GET['registered'])): ?>
                <div class="message">회원가입이 완료되었습니다. 로그인해주세요.</div>
            <?php endif; ?>
            <?php if (!empty($message)): ?>
                <div class="message"><?= h($message) ?></div>
            <?php endif; ?>
            <?php if ($currentUser): ?>
                <p class="meta">이미 로그인됨: <?= h($currentUser['username']) ?> (<?= h($currentRole) ?>)</p>
                <form method="post" class="actions" style="margin-top:10px;">
                    <input type="hidden" name="action" value="logout">
                    <button type="submit" class="secondary">로그아웃</button>
                </form>
            <?php else: ?>
                <form method="post" class="auth-card">
                    <input type="hidden" name="action" value="login">
                    <div class="field">
                        <label for="login-username">아이디</label>
                        <input id="login-username" name="username" type="text" required>
                    </div>
                    <div class="field">
                        <label for="login-password">비밀번호</label>
                        <div style="display:flex; gap:8px;">
                            <input id="login-password" name="password" type="password" required style="flex:1;">
                            <button type="button" onclick="togglePassword()" class="secondary" style="white-space:nowrap; width:80px;">보기</button>
                        </div>
                    </div>
                    <button type="submit" class="primary" style="width:100%;">로그인</button>
                </form>
                <script>
                function togglePassword() {
                    var input = document.getElementById('login-password');
                    var btn = event.target;
                    if (input.type === 'password') {
                        input.type = 'text';
                        btn.textContent = '숨김';
                    } else {
                        input.type = 'password';
                        btn.textContent = '보기';
                    }
                }
                </script>
            <?php endif; ?>
            <div style="text-align:center; margin-top:16px;">
                <a href="index.php" style="margin-right:12px; color:#000; text-decoration:none;">메인으로</a>
                <a href="register.php" style="color:#000; text-decoration:none;">회원가입</a>
            </div>
        </div>
    </div>
</body>
</html>

