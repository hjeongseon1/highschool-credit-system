<?php
// api/student/reset_all_passwords.php - 전체 학생 비밀번호 초기화
require_once '../config.php';

// POST 요청만 허용
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, null, 'POST 요청만 허용됩니다.', 405);
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        jsonResponse(false, null, '잘못된 JSON 데이터입니다.', 400);
    }
    
    $school_id = $input['school_id'] ?? 0;
    
    if ($school_id <= 0) {
        jsonResponse(false, null, '유효한 학교 ID가 필요합니다.', 400);
    }
    
    $pdo = getDB();
    if ($pdo === null) {
        jsonResponse(false, null, '데이터베이스 연결 실패', 500);
    }
    
    // 해당 학교의 모든 학생 비밀번호 초기화
    $stmt = $pdo->prepare("
        UPDATE hs_students 
        SET 
            password = NULL,
            password_hash = NULL,
            password_set_at = NULL,
            login_attempts = 0,
            account_locked = 0,
            locked_until = NULL,
            updated_at = CURRENT_TIMESTAMP
        WHERE school_id = ?
    ");
    
    $stmt->execute([$school_id]);
    $updated_count = $stmt->rowCount();
    
    jsonResponse(true, [
        'updated_count' => $updated_count,
        'school_id' => $school_id
    ], "{$updated_count}명의 학생 비밀번호가 초기화되었습니다.");
    
} catch (Exception $e) {
    error_log('전체 비밀번호 초기화 API 오류: ' . $e->getMessage());
    jsonResponse(false, null, '초기화 실패: ' . $e->getMessage(), 500);
}
?>