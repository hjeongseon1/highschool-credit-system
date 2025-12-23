<?php
// api/student/setup_password.php - 디버그 버전
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// OPTIONS 요청 처리
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../config.php';

// POST 요청만 허용
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, null, 'POST 요청만 허용됩니다.');
}

// 디버깅을 위한 로그
error_log("=== 비밀번호 설정 API 호출 시작 ===");

// POST 데이터 받기
$rawInput = file_get_contents('php://input');
error_log("Raw input: " . $rawInput);

$input = json_decode($rawInput, true);
error_log("Decoded input: " . json_encode($input));

// 필수 필드 확인
$requiredFields = ['school_id', 'student_id', 'name', 'password'];
$missingFields = [];

foreach ($requiredFields as $field) {
    if (!isset($input[$field]) || empty(trim($input[$field]))) {
        $missingFields[] = $field;
    }
}

if (!empty($missingFields)) {
    error_log("Missing fields: " . implode(', ', $missingFields));
    jsonResponse(false, null, '필수 정보가 누락되었습니다: ' . implode(', ', $missingFields));
}

$school_id = intval($input['school_id']);
$student_id = trim($input['student_id']);
$name = trim($input['name']);
$password = trim($input['password']);

// 입력값 로그
error_log("School ID: $school_id, Student ID: $student_id, Name: $name, Password length: " . strlen($password));

// 비밀번호 검증
if (strlen($password) < 4 || strlen($password) > 8) {
    error_log("Password length invalid: " . strlen($password));
    jsonResponse(false, null, '비밀번호는 4~8자리로 설정해주세요.');
}

try {
    // 데이터베이스 연결 확인
    $db = getDB();
    
    if ($db === null) {
        error_log("Database connection failed");
        jsonResponse(false, null, '데이터베이스 연결에 실패했습니다.');
    }
    
    error_log("Database connected successfully");
    
    // 트랜잭션 시작
    $db->beginTransaction();
    error_log("Transaction started");
    
    // 1. 학생 존재 여부 확인
    $checkSql = "SELECT id, name, password FROM students 
                 WHERE school_id = :school_id AND student_id = :student_id";
    $checkStmt = $db->prepare($checkSql);
    $checkStmt->execute([
        ':school_id' => $school_id,
        ':student_id' => $student_id
    ]);
    
    $existingStudent = $checkStmt->fetch(PDO::FETCH_ASSOC);
    error_log("Student query result: " . json_encode($existingStudent));
    
    if ($existingStudent) {
        // 기존 학생 - 이름 확인 및 비밀번호 설정
        if (trim($existingStudent['name']) !== $name) {
            $db->rollback();
            error_log("Name mismatch: Expected '{$existingStudent['name']}', Got '$name'");
            jsonResponse(false, null, "입력한 이름이 등록된 이름과 일치하지 않습니다. 등록된 이름: '{$existingStudent['name']}'");
        }
        
        if (!empty($existingStudent['password'])) {
            $db->rollback();
            error_log("Password already set for student");
            jsonResponse(false, null, '이미 비밀번호가 설정된 학생입니다.');
        }
        
        // 기존 학생의 비밀번호 설정
        $updateSql = "UPDATE students 
                      SET password = :password, password_set_at = NOW(), updated_at = NOW()
                      WHERE id = :student_db_id";
        $updateStmt = $db->prepare($updateSql);
        $updateStmt->execute([
            ':password' => password_hash($password, PASSWORD_DEFAULT),
            ':student_db_id' => $existingStudent['id']
        ]);
        
        $message = "기존 학생의 비밀번호가 설정되었습니다.";
        $action = "password_set";
        error_log("Password set for existing student: " . $existingStudent['id']);
        
    } else {
        // 신규 학생 - 완전 새로 등록
        error_log("Creating new student");
        
        // 학교 존재 확인
        $schoolCheckSql = "SELECT id, school_name FROM schools WHERE id = :school_id";
        $schoolCheckStmt = $db->prepare($schoolCheckSql);
        $schoolCheckStmt->execute([':school_id' => $school_id]);
        $school = $schoolCheckStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$school) {
            $db->rollback();
            error_log("School not found: $school_id");
            jsonResponse(false, null, '존재하지 않는 학교입니다.');
        }
        
        // 다음 출석번호 계산
        $numberSql = "SELECT COALESCE(MAX(number), 0) + 1 as next_number 
                      FROM students 
                      WHERE school_id = :school_id AND grade = 1 AND class = 1";
        $numberStmt = $db->prepare($numberSql);
        $numberStmt->execute([':school_id' => $school_id]);
        $nextNumber = $numberStmt->fetchColumn();
        
        error_log("Next number for new student: $nextNumber");
        
        // 신규 학생 등록
        $insertSql = "INSERT INTO students 
                      (school_id, student_id, name, grade, class, number, department, 
                       password, password_set_at, created_at, updated_at) 
                      VALUES 
                      (:school_id, :student_id, :name, 1, 1, :number, 
                       '일반', :password, NOW(), NOW(), NOW())";
        
        $insertStmt = $db->prepare($insertSql);
        $insertStmt->execute([
            ':school_id' => $school_id,
            ':student_id' => $student_id,
            ':name' => $name,
            ':number' => $nextNumber,
            ':password' => password_hash($password, PASSWORD_DEFAULT)
        ]);
        
        $message = "신규 학생으로 등록되었습니다.";
        $action = "student_registered";
        error_log("New student created with ID: " . $db->lastInsertId());
    }
    
    $db->commit();
    error_log("Transaction committed successfully");
    
    // 성공 응답
    $responseData = [
        'Action' => $action,
        'StudentId' => $student_id,
        'Name' => $name,
        'SchoolId' => $school_id,
        'PasswordSetAt' => date('Y-m-d H:i:s')
    ];
    
    error_log("Password setup success: $name ($student_id) - $action");
    
    jsonResponse(true, $responseData, $message);
    
} catch (Exception $e) {
    if (isset($db)) {
        $db->rollback();
    }
    
    error_log("Password setup error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    
    jsonResponse(false, null, '비밀번호 설정 중 오류가 발생했습니다: ' . $e->getMessage());
}
?>