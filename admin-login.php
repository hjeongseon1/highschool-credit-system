<?php
// admin-login.php - 관리자 로그인 처리
session_start();
require_once 'api/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: admin/');
    exit;
}

$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';
$login_type = $_POST['login_type'] ?? '';

if (empty($username) || empty($password)) {
    $_SESSION['error'] = '아이디와 비밀번호를 입력해주세요.';
    header('Location: admin/');
    exit;
}

try {
    $db = getDB();
    
    if ($login_type === 'admin') {
        // admins 테이블에서 관리자 확인 (평문 비밀번호)
        $stmt = $db->prepare("
            SELECT a.*, s.school_name 
            FROM admins a
            JOIN schools s ON a.school_id = s.id
            WHERE a.username = ? AND a.password = ?
        ");
        $stmt->execute([$username, $password]);
        $admin = $stmt->fetch();
        
        if ($admin) {
            // 로그인 성공
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['school_id'] = $admin['school_id'];
            $_SESSION['school_name'] = $admin['school_name'];
            $_SESSION['username'] = $admin['username'];
            $_SESSION['user_type'] = 'admin';
            
            // curriculum.php로 리다이렉트 (dashboard.php가 없으므로)
            header('Location: admin/curriculum.php');
            exit;
        } else {
            $_SESSION['error'] = '아이디 또는 비밀번호가 일치하지 않습니다.';
            header('Location: admin/');
            exit;
        }
    } elseif ($login_type === 'teacher') {
        // 담임교사 로그인 처리
        $_SESSION['error'] = '담임교사 로그인은 준비 중입니다.';
        header('Location: admin/');
        exit;
    }
    
} catch (Exception $e) {
    error_log("관리자 로그인 오류: " . $e->getMessage());
    $_SESSION['error'] = '로그인 처리 중 오류가 발생했습니다.';
    header('Location: admin/');
    exit;
}
?>