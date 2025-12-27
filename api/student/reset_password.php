<?php
// api/student/reset_password.php - 개별 학생 비밀번호 초기화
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
    $student_id = $input['student_id'] ?? '';
    
    if ($school_id <= 0) {
        jsonResponse(false, null, '유효한 학교 ID가 필요합니다.', 400);
    }
    
    if (empty($student_id)) {
        jsonResponse(false, null, '학번이 필요합니다.', 400);
    }
    
    $pdo = getDB();
    if ($pdo === null) {
        jsonResponse(false, null, '데이터베이스 연결 실패', 500);
    }
    
    // 학생 존재 확인
    $checkStmt = $pdo->prepare("SELECT id, name FROM hs_students WHERE school_id = ? AND student_id = ?");
    $checkStmt->execute([$school_id, $student_id]);
    $student = $checkStmt->fetch();
    
    if (!$student) {
        jsonResponse(false, null, '해당 학생을 찾을 수 없습니다.', 404);
    }
    
    // 해당 학생의 비밀번호 초기화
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
        WHERE school_id = ? AND student_id = ?
    ");
    
    $stmt->execute([$school_id, $student_id]);
    $updated_count = $stmt->rowCount();
    
    if ($updated_count > 0) {
        jsonResponse(true, [
            'student_id' => $student_id,
            'student_name' => $student['name'],
            'updated_count' => $updated_count
        ], "{$student['name']} 학생의 비밀번호가 초기화되었습니다.");
    } else {
        jsonResponse(false, null, '비밀번호 초기화에 실패했습니다.', 500);
    }
    
} catch (Exception $e) {
    error_log('개별 비밀번호 초기화 API 오류: ' . $e->getMessage());
    jsonResponse(false, null, '초기화 실패: ' . $e->getMessage(), 500);
}
?>