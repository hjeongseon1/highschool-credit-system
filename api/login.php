<?php
// api/login.php - 관리자 로그인 (슈퍼관리자 별도 분리)
require_once 'config.php';
header('Content-Type: application/json');

if (session_status() == PHP_SESSION_NONE) { session_start(); }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => '잘못된 접근입니다.']);
    exit;
}

// 사용자 입력 받기
$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';

// ==================================================================
// [1] 슈퍼관리자(최고관리자) 설정 (여기서 아이디/비번을 변경하세요!)
// ==================================================================
$super_id = 'super';       // 슈퍼관리자 아이디 (원하는대로 변경)
$super_pw = 'root1234';    // 슈퍼관리자 비밀번호 (원하는대로 변경)

if ($username === $super_id && $password === $super_pw) {
    $_SESSION['admin_id'] = 'super_admin'; 
    $_SESSION['username'] = $super_id;
    $_SESSION['name'] = '시스템최고관리자';
    $_SESSION['role'] = '최고관리자'; 
    $_SESSION['school_id'] = 0; 

    echo json_encode([
        'success' => true,
        'data' => ['redirect' => 'admin/super_dashboard.php'] // 슈퍼관리자용 페이지
    ]);
    exit; // 여기서 종료 (DB 조회 안 함)
}

// ==================================================================
// [2] 일반 학교 관리자 (DB 조회 - 기존 로직 유지)
// ==================================================================
try {
    $pdo = getDB();

    // 관리자 테이블 조회
    $stmt = $pdo->prepare("SELECT * FROM hs_admins WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        echo json_encode(['success' => false, 'message' => '아이디가 존재하지 않습니다.']);
        exit;
    }

    // 비밀번호 검증 (해시 or 평문)
    $pw_check = false;
    if (password_verify($password, $user['password'])) {
        $pw_check = true;
    } elseif ($password === $user['password']) {
        $pw_check = true;
    }

    if (!$pw_check) {
        echo json_encode(['success' => false, 'message' => '비밀번호가 일치하지 않습니다.']);
        exit;
    }

    // 일반 관리자 세션 설정
    $_SESSION['admin_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['name'] = $user['name'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['school_id'] = $user['school_id'];
    
    // 학교 이름
    if ($user['school_id']) {
        $schoolStmt = $pdo->prepare("SELECT school_name FROM hs_schools WHERE id = ?");
        $schoolStmt->execute([$user['school_id']]);
        $_SESSION['school_name'] = $schoolStmt->fetchColumn();
    }

    // 일반 관리자용 페이지로 이동
    echo json_encode([
        'success' => true, 
        'data' => ['redirect' => 'admin/dashboard.php'] 
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => '서버 오류 발생']);
}
?>