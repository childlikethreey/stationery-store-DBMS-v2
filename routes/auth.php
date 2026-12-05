<?php
session_set_cookie_params([
    'secure' => true, 
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

function login(PDO $pdo, string $username, string $pw): bool {
    $instr = $pdo->prepare('
        select staff_id, is_active, pw_hash, role 
        from `login_info` join `Staff` using (staff_id)
        where staff_no = :username
        ');
    $instr->execute(['username'=>$username]);
    $user = $instr->fetch();

    if(!$user || !password_verify($pw, $user['pw_hash'])) {
        throw new UnauthError("帳號或密碼錯誤");
    }
    if(!$user['is_active']) {
        throw new UnauthError("該帳號已失效");
    }

    session_regenerate_id(true);
    $_SESSION['userID'] = $user['staff_id'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['lastT'] = time();
    return true;
}

function logout(): void {
    $_SESSION = [];
    
    // 清掉1小時前的cookie
    $c = session_get_cookie_params();
    setcookie(session_name(), '', time()-3600, $c['path'], $c['domain'], $c['secure'], $c['httponly']);
    
    session_destroy();
}


function RequireLogin(): void {
    // 限制使用者需要登入才能使用
    if(empty($_SESSION['userID'])) {
        throw new UnauthError("請先登入");
    }

    // 限制30分鐘不動作就登出
    if((time()-$_SESSION['lastT'] ?? 0) > 1800) {
        logout();
        throw new UnauthError("閒置超過30分鐘，請重新登入");
    }
    
    // 重新記一下時間
    $_SESSION['lastT'] = time();
}

// 權限檢查：
// - 管理層可以檢看及修改所有資料
// - 一般員工只可以查看及修改自己負責的細節
function PermissionCheck(int $staff_id): void {
    if($_SESSION['role'] === 'admin') {
        return;
    } 
    if($_SESSION['userID'] !== $staff_id) {
        throw new AuthError('權限錯誤');
    }
}