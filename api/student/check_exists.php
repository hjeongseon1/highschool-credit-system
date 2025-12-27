<?php
// api/student/check_exists.php - 학생 존재 확인 API (1단계 로그인)
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// OPTIONS 요청 처리 (CORS)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../config.php';

// POST 요청만 허용
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, null, 'POST 요청만 허용됩니다.');
}

// 입력 데이터 받기
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['school_id']) || !isset($input['student_id'])) {
    jsonResponse(false, null, '필수 필드가 누락되었습니다. (school_id, student_id)');
}

$school_id = intval($input['school_id']);
$student_id = trim($input['student_id']);

// 기본 검증
if ($school_id <= 0 || empty($student_id)) {
    jsonResponse(false, null, '올바르지 않은 입력값입니다.');
}

try {
    $db = getDB();
    
    // 학생 정보 조회
    $sql = "SELECT s.*, sc.school_name 
            FROM hs_students s 
            JOIN hs_schools sc ON s.school_id = sc.id 
            WHERE s.school_id = ? AND s.student_id = ?";
    
    $stmt = $db->prepare($sql);
    $stmt->execute([$school_id, $student_id]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$student) {
        // 학생이 등록되지 않음 - 신규 학생
        jsonResponse(true, [
            'IsRegistered' => false,
            'HasPassword' => false,
            'StudentName' => null
        ], '신규 학생입니다.');
    }
    
    // 비밀번호 설정 여부 확인 (password 또는 password_hash 필드 확인)
    $hasPassword = (!empty($student['password']) && $student['password'] !== null) || 
                   (!empty($student['password_hash']) && $student['password_hash'] !== null);
    
    // 성공 응답
    jsonResponse(true, [
        'IsRegistered' => true,
        'HasPassword' => $hasPassword,
        'StudentName' => $student['name']
    ], '학생 확인 완료');
    
} catch (Exception $e) {
    error_log("학생 존재 확인 오류: " . $e->getMessage());
    jsonResponse(false, [
        'IsRegistered' => false,
        'HasPassword' => false,
        'StudentName' => null
    ], '학생 확인 처리 중 오류가 발생했습니다.');
}
?>