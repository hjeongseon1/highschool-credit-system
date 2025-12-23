<?php
// api/auth/login.php
require_once '../config.php';

// POST 데이터 받기
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['school_id']) || !isset($input['username']) || !isset($input['password'])) {
    jsonResponse(false, null, '필수 정보가 누락되었습니다.');
}

$school_id = intval($input['school_id']);
$username = trim($input['username']);
$password = $input['password'];

try {
    $db = getDB();
    
    // 관리자 정보 확인
    $sql = "SELECT a.id, a.school_id, a.username, s.school_name 
            FROM admins a 
            JOIN schools s ON a.school_id = s.id 
            WHERE a.school_id = :school_id AND a.username = :username AND a.password = :password";
    
    $stmt = $db->prepare($sql);
    $stmt->execute([
        ':school_id' => $school_id,
        ':username' => $username,
        ':password' => $password
    ]);
    
    $admin = $stmt->fetch();
    
    if ($admin) {
        // 세션에 저장
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['school_id'] = $admin['school_id'];
        $_SESSION['school_name'] = $admin['school_name'];
        $_SESSION['username'] = $admin['username'];
        
        jsonResponse(true, [
            'admin_id' => $admin['id'],
            'school_name' => $admin['school_name'],
            'username' => $admin['username']
        ], '로그인 성공');
    } else {
        jsonResponse(false, null, '아이디 또는 비밀번호가 일치하지 않습니다.');
    }
    
} catch (Exception $e) {
    jsonResponse(false, null, '로그인 처리 중 오류가 발생했습니다.');
}
?>