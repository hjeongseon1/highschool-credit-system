<?php
// api/student/login.php - 학생 로그인 처리 API (세션 방식)
header('Content-Type: application/json; charset=utf-8');

// 세션 시작을 가장 먼저
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config.php';

// POST 요청만 허용
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'POST 요청만 허용됩니다.']);
    exit;
}

try {
    // JSON 입력 받기
    $json = file_get_contents('php://input');
    $input = json_decode($json, true);
    
    // FormData로 왔을 경우 대비
    if (!$input || !isset($input['school_id'])) {
        $input = $_POST;
    }
    
    // 필수 필드 확인
    $school_id = isset($input['school_id']) ? intval($input['school_id']) : 0;
    $student_id = isset($input['student_id']) ? trim($input['student_id']) : '';
    $password = isset($input['password']) ? trim($input['password']) : '';
    
    // 디버깅용 로그
    error_log("Login attempt - School: $school_id, Student: $student_id");
    
    // 유효성 검사
    if (!$school_id || !$student_id || !$password) {
        echo json_encode(['success' => false, 'message' => '모든 필드를 입력해주세요.']);
        exit;
    }
    
    // 데이터베이스 연결
    $db = getDB();
    if (!$db) {
        throw new Exception('데이터베이스 연결 실패');
    }
    
    // 학생 정보 조회
    $stmt = $db->prepare("
        SELECT id, name, password, grade, class, number 
        FROM hs_students 
        WHERE school_id = :school_id 
        AND student_id = :student_id
        LIMIT 1
    ");
    
    $stmt->execute([
        ':school_id' => $school_id,
        ':student_id' => $student_id
    ]);
    
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // 디버그: 쿼리 결과 확인
    error_log("Query executed - School: $school_id, Student: $student_id");
    error_log("Student found: " . ($student ? "YES - " . $student['name'] : "NO"));
    
    if (!$student) {
        // 더 자세한 디버그 정보
        $checkStmt = $db->prepare("SELECT COUNT(*) FROM hs_students WHERE school_id = ?");
        $checkStmt->execute([$school_id]);
        $schoolCount = $checkStmt->fetchColumn();
        
        echo json_encode([
            'success' => false, 
            'message' => '학번을 찾을 수 없습니다.',
            'debug' => [
                'school_id' => $school_id,
                'student_id' => $student_id,
                'students_in_school' => $schoolCount
            ]
        ]);
        exit;
    }
    
    // 비밀번호 확인
    $password_valid = false;
    
    // 1. 정식 비밀번호 확인 (해시)
    if (!empty($student['password'])) {
        $password_valid = password_verify($password, $student['password']);
        error_log("Password hash check: " . ($password_valid ? 'valid' : 'invalid'));
    }
    
    // 2. 기본 비밀번호 확인 (평문)
    if (!$password_valid) {
        // 기본 비밀번호 목록
        $default_passwords = [$password, '1234', '0000', $student_id];
        
        foreach ($default_passwords as $default_pw) {
            if ($password === $default_pw && $password === $student['password']) {
                $password_valid = true;
                error_log("Plain password matched: $default_pw");
                break;
            }
        }
    }
    
    if (!$password_valid) {
        echo json_encode(['success' => false, 'message' => '비밀번호가 일치하지 않습니다.']);
        exit;
    }
    
    // 로그인 성공 - 세션 생성
    $_SESSION['student_id'] = $student['id'];
    $_SESSION['student_number'] = $student_id;
    $_SESSION['student_name'] = $student['name'];
    $_SESSION['student_grade'] = $student['grade'];
    $_SESSION['student_class'] = $student['class'];
    $_SESSION['school_id'] = $school_id;
    $_SESSION['user_type'] = 'student';
    $_SESSION['login_time'] = date('Y-m-d H:i:s');
    
    // 세션이 제대로 생성되었는지 확인
    error_log("Session created - ID: " . session_id() . ", Student: " . $_SESSION['student_id']);
    
    // 로그인 시간 기록
    try {
        $logStmt = $db->prepare("
            UPDATE hs_students 
            SET last_login = NOW() 
            WHERE id = :id
        ");
        $logStmt->execute([':id' => $student['id']]);
    } catch (Exception $e) {
        // 로그 실패해도 로그인은 진행
        error_log("Failed to update last_login: " . $e->getMessage());
    }
    
    // 성공 응답
    echo json_encode([
        'success' => true,
        'message' => '로그인 성공',
        'data' => [
            'student_id' => $student['id'],
            'student_number' => $student_id,
            'name' => $student['name'],
            'grade' => $student['grade'],
            'class' => $student['class'],
            'redirect' => 'student/subject-selection.php'
        ]
    ]);
    
} catch (Exception $e) {
    error_log('학생 로그인 오류: ' . $e->getMessage());
    error_log('Stack trace: ' . $e->getTraceAsString());
    
    echo json_encode([
        'success' => false,
        'message' => '로그인 처리 중 오류가 발생했습니다.',
        'debug' => $e->getMessage() // 개발 중에만 사용
    ]);
}