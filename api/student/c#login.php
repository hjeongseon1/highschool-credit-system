<?php
// api/student/login.php - 수정된 학생 로그인 API
error_reporting(0); // PHP 경고 숨김
ini_set('display_errors', 0);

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

try {
    // 입력 데이터 받기
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['school_id']) || !isset($input['student_id']) || !isset($input['password'])) {
        jsonResponse(false, null, '필수 필드가 누락되었습니다. (school_id, student_id, password)');
    }

    $school_id = intval($input['school_id']);
    $student_id = trim($input['student_id']);
    $password = trim($input['password']);

    // 기본 검증
    if ($school_id <= 0 || empty($student_id) || empty($password)) {
        jsonResponse(false, null, '올바르지 않은 입력값입니다.');
    }

    $db = getDB();
    
    if ($db === null) {
        jsonResponse(false, null, '데이터베이스 연결에 실패했습니다.');
    }

    // 학생 정보 조회 (필수 필드만)
    $sql = "SELECT s.id, s.school_id, s.student_id, s.name, s.grade, s.class, s.number, 
                   s.password, s.temp_password, s.created_at, s.updated_at,
                   sc.school_name 
            FROM hs_students s 
            JOIN hs_schools sc ON s.school_id = sc.id 
            WHERE s.school_id = ? AND s.student_id = ?";

    $stmt = $db->prepare($sql);
    $stmt->execute([$school_id, $student_id]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$student) {
        jsonResponse(false, null, '등록되지 않은 학번입니다.');
    }

    // 비밀번호 확인 (해시 검증)
    $stored_password = $student['password'];
    
    if (empty($stored_password)) {
        jsonResponse(false, null, '비밀번호가 설정되지 않았습니다. 먼저 비밀번호를 설정해주세요.');
    }

    // 비밀번호 검증 (해시된 비밀번호 vs 평문 비밀번호)
    if (!password_verify($password, $stored_password)) {
        jsonResponse(false, null, '비밀번호가 일치하지 않습니다.');
    }

    // 로그인 성공 - 안전한 학생 정보만 반환
    $student_data = [
        'Id' => $student['id'],
        'SchoolId' => $student['school_id'],
        'SchoolName' => $student['school_name'],
        'StudentId' => $student['student_id'],
        'Name' => $student['name'],
        'Grade' => $student['grade'] ?? 1,
        'Class' => $student['class'] ?? 1,
        'Number' => $student['number'] ?? 1,
        'BirthDate' => $student['birth_date'] ?? null,
        'Phone' => $student['phone'] ?? null,
        'Email' => $student['email'] ?? null,
        'ParentPhone' => $student['parent_phone'] ?? null,
        'Address' => $student['address'] ?? null,
        'Notes' => $student['notes'] ?? null,
        'CreatedAt' => $student['created_at'],
        'UpdatedAt' => $student['updated_at']
    ];

    // 성공 응답
    jsonResponse(true, $student_data, '로그인 성공');

} catch (Exception $e) {
    error_log("학생 로그인 오류: " . $e->getMessage());
    jsonResponse(false, null, '로그인 처리 중 오류가 발생했습니다.');
}
?>