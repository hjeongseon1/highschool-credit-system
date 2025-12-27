<?php
// api/admin/save_hs_admin.php
require_once '../config.php'; // api/config.php 불러오기
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') exit;

try {
    $pdo = getDB();
    
    $username = $_POST['username'] ?? '';
    $name = $_POST['name'] ?? '';
    $password = $_POST['password'] ?? '';
    $school_id = $_POST['school_id'] ?? 0;
    $role = $_POST['role'] ?? '관리자';

    // 1. 필수값 체크
    if (!$username || !$name || !$password || !$school_id) {
        echo json_encode(['success' => false, 'message' => '필수 정보를 모두 입력해주세요.']);
        exit;
    }

    // 2. 아이디 중복 체크
    $stmt = $pdo->prepare("SELECT id FROM hs_admins WHERE username = ?");
    $stmt->execute([$username]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => '이미 사용 중인 아이디입니다.']);
        exit;
    }

    // 3. 저장 (비밀번호 암호화)
    $hashed_pw = password_hash($password, PASSWORD_DEFAULT);
    
    $sql = "INSERT INTO hs_admins (username, name, password, school_id, role, created_at) VALUES (?, ?, ?, ?, ?, NOW())";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$username, $name, $hashed_pw, $school_id, $role]);

    echo json_encode(['success' => true]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'DB 오류: ' . $e->getMessage()]);
}
?>