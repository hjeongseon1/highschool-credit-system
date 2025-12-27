<?php
// api/logout.php
session_start();

// 세션 변수 모두 삭제
$_SESSION = array();

// 세션 쿠키 삭제
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 세션 파괴
session_destroy();

// JSON 응답 반환 (AJAX 요청용)
header('Content-Type: application/json');
echo json_encode(['success' => true, 'message' => '로그아웃되었습니다.']);
exit;
?>