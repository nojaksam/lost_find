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
    <title>회원가입 | 분실물 관리</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <h1>회원가입</h1>
        <p>분실물 관리 시스템</p>
    </header>
    <div class="container" style="display:flex; flex-direction:column; align-items:center; justify-content:center; min-height:60vh;">
        <div class="card" style="width:100%; max-width:400px;">
            <h2 style="text-align:center;">회원가입</h2>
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
                <form method="post" class="auth-card" onsubmit="return validateForm()">
                    <input type="hidden" name="action" value="register">
                    <div class="field">
                        <label for="reg-nickname">닉네임</label>
                        <div style="display:flex; gap:8px;">
                            <input id="reg-nickname" name="nickname" type="text" placeholder="표시될 이름 (미입력 시 아이디 사용)" style="flex:1;">
                            <button type="button" onclick="checkNickname()" class="secondary" style="white-space:nowrap; width:80px;">중복확인</button>
                        </div>
                        <span id="nickname-result" style="font-size:12px; margin-top:4px; display:block;"></span>
                    </div>
                    <div class="field">
                        <label for="reg-username">아이디</label>
                        <div style="display:flex; gap:8px;">
                            <input id="reg-username" name="username" type="text" required style="flex:1;">
                            <button type="button" onclick="checkUsername()" class="secondary" style="white-space:nowrap; width:80px;">중복확인</button>
                        </div>
                        <span id="username-result" style="font-size:12px; margin-top:4px; display:block;"></span>
                    </div>
                    <div class="field">
                        <label for="reg-password">비밀번호</label>
                        <div style="display:flex; gap:8px;">
                            <input id="reg-password" name="password" type="password" required style="flex:1;">
                            <button type="button" onclick="togglePassword()" class="secondary" style="white-space:nowrap; width:80px;">보기</button>
                        </div>
                    </div>
                    <button type="submit" class="primary" style="width:100%;">회원가입</button>
                </form>
                <script>
                var nicknameChecked = false;
                var nicknameAvailable = false;
                var usernameChecked = false;
                var usernameAvailable = false;

                // 입력값 변경 시 체크 상태 초기화
                document.getElementById('reg-nickname').addEventListener('input', function() {
                    nicknameChecked = false;
                    nicknameAvailable = false;
                    document.getElementById('nickname-result').textContent = '';
                });
                document.getElementById('reg-username').addEventListener('input', function() {
                    usernameChecked = false;
                    usernameAvailable = false;
                    document.getElementById('username-result').textContent = '';
                });

                function checkNickname() {
                    var nickname = document.getElementById('reg-nickname').value.trim();
                    var result = document.getElementById('nickname-result');
                    if (!nickname) {
                        result.textContent = '닉네임을 입력해주세요.';
                        result.style.color = '#e74c3c';
                        nicknameChecked = false;
                        nicknameAvailable = false;
                        return;
                    }
                    fetch('actions.php?check_nickname=' + encodeURIComponent(nickname))
                        .then(res => res.json())
                        .then(data => {
                            nicknameChecked = true;
                            if (data.available) {
                                nicknameAvailable = true;
                                result.textContent = '사용 가능한 닉네임입니다.';
                                result.style.color = '#27ae60';
                            } else {
                                nicknameAvailable = false;
                                result.textContent = '이미 사용 중인 닉네임입니다.';
                                result.style.color = '#e74c3c';
                            }
                        });
                }
                function checkUsername() {
                    var username = document.getElementById('reg-username').value.trim();
                    var result = document.getElementById('username-result');
                    if (!username) {
                        result.textContent = '아이디를 입력해주세요.';
                        result.style.color = '#e74c3c';
                        usernameChecked = false;
                        usernameAvailable = false;
                        return;
                    }
                    fetch('actions.php?check_username=' + encodeURIComponent(username))
                        .then(res => res.json())
                        .then(data => {
                            usernameChecked = true;
                            if (data.available) {
                                usernameAvailable = true;
                                result.textContent = '사용 가능한 아이디입니다.';
                                result.style.color = '#27ae60';
                            } else {
                                usernameAvailable = false;
                                result.textContent = '이미 사용 중인 아이디입니다.';
                                result.style.color = '#e74c3c';
                            }
                        });
                }
                function togglePassword() {
                    var input = document.getElementById('reg-password');
                    var btn = event.target;
                    if (input.type === 'password') {
                        input.type = 'text';
                        btn.textContent = '숨김';
                    } else {
                        input.type = 'password';
                        btn.textContent = '보기';
                    }
                }
                function validateForm() {
                    var nickname = document.getElementById('reg-nickname').value.trim();
                    
                    // 닉네임 중복확인 기능
                    if (nickname && !nicknameChecked) {
                        alert('닉네임 중복확인을 해주세요.');
                        return false;
                    }
                    if (nickname && !nicknameAvailable) {
                        alert('이미 사용 중인 닉네임입니다. 다른 닉네임을 사용해주세요.');
                        return false;
                    }
                    
                    // 아이디 중복확인 기능능
                    if (!usernameChecked) {
                        alert('아이디 중복확인을 해주세요.');
                        return false;
                    }
                    if (!usernameAvailable) {
                        alert('이미 사용 중인 아이디입니다. 다른 아이디를 사용해주세요.');
                        return false;
                    }
                    return true;
                }
                </script>
            <?php endif; ?>
            <div style="text-align:center; margin-top:16px;">
                <a href="index.php" style="margin-right:12px; color:#000; text-decoration:none;">메인으로</a>
                <a href="login.php" style="color:#000; text-decoration:none;">로그인</a>
            </div>
        </div>
    </div>
</body>
</html>

