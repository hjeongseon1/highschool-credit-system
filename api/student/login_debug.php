<?php
// api/student/login_debug.php - 최종 수정된 로그인 API
error_reporting(E_ALL);
ini_set('display_errors', 0);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

function debugLog($message) {
    error_log("[LOGIN_DEBUG] " . $message);
}

debugLog("=== 로그인 API 디버그 시작 ===");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    debugLog("잘못된 요청 메소드: " . $_SERVER['REQUEST_METHOD']);
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'POST 요청만 허용됩니다.'
    ]);
    exit();
}

// 직접 데이터베이스 연결 정보 설정
define('DB_HOST', 'mysql57db.hosting.kr');
define('DB_NAME', 'hkwjyvcgfttivj9r_highschool-credit-system');
define('DB_USER', 'hkwjyvcgfttivj9r_hjeongseon');
define('DB_PASS', 'h4075923!!');

debugLog("데이터베이스 연결 정보: " . DB_HOST . "/" . DB_NAME);

function getDB() {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
        ];
        
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        debugLog("데이터베이스 연결 성공");
        return $pdo;
        
    } catch (PDOException $e) {
        debugLog("데이터베이스 연결 실패: " . $e->getMessage());
        return null;
    }
}

try {
    $rawInput = file_get_contents('php://input');
    debugLog("Raw input: " . $rawInput);
    
    $input = json_decode($rawInput, true);
    debugLog("Decoded input: " . json_encode($input));
    
    if (!isset($input['school_id']) || !isset($input['student_id']) || !isset($input['password'])) {
        debugLog("필수 필드 누락");
        echo json_encode([
            'success' => false,
            'message' => '필수 필드가 누락되었습니다.'
        ]);
        exit();
    }

    $school_id = intval($input['school_id']);
    $student_id = trim($input['student_id']);
    $password = trim($input['password']);

    debugLog("입력값 - School ID: $school_id, Student ID: $student_id, Password length: " . strlen($password));

    if ($school_id <= 0 || empty($student_id) || empty($password)) {
        debugLog("입력값 검증 실패");
        echo json_encode([
            'success' => false,
            'message' => '올바르지 않은 입력값입니다.'
        ]);
        exit();
    }

    $db = getDB();
    
    if ($db === null) {
        debugLog("데이터베이스 연결 실패");
        echo json_encode([
            'success' => false,
            'message' => '데이터베이스 연결에 실패했습니다.'
        ]);
        exit();
    }

    debugLog("학생 정보 조회 시작");

    // temp_password 컬럼 제거한 SQL 쿼리
    $sql = "SELECT s.id, s.school_id, s.student_id, s.name, s.grade, s.class, s.number, 
                   s.password, s.created_at, s.updated_at,
                   sc.school_name 
            FROM hs_students s 
            JOIN hs_schools sc ON s.school_id = sc.id 
            WHERE s.school_id = ? AND s.student_id = ?";

    $stmt = $db->prepare($sql);
    $stmt->execute([$school_id, $student_id]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);

    debugLog("학생 조회 결과: " . ($student ? "찾음" : "못찾음"));

    if (!$student) {
        debugLog("학생을 찾을 수 없음");
        echo json_encode([
            'success' => false,
            'message' => '등록되지 않은 학번입니다.'
        ]);
        exit();
    }

    $stored_password = $student['password'];
    
    debugLog("저장된 비밀번호 존재: " . (!empty($stored_password) ? 'YES' : 'NO'));
    
    if (empty($stored_password)) {
        debugLog("비밀번호가 설정되지 않음");
        echo json_encode([
            'success' => false,
            'message' => '비밀번호가 설정되지 않았습니다.'
        ]);
        exit();
    }

    $password_valid = password_verify($password, $stored_password);
    debugLog("비밀번호 검증 결과: " . ($password_valid ? 'SUCCESS' : 'FAILED'));
    
    if (!$password_valid) {
        debugLog("비밀번호 불일치");
        echo json_encode([
            'success' => false,
            'message' => '비밀번호가 일치하지 않습니다.'
        ]);
        exit();
    }

    debugLog("로그인 성공");
    
    $student_data = [
        'Id' => (int)$student['id'],
        'SchoolId' => (int)$student['school_id'],
        'SchoolName' => $student['school_name'],
        'StudentId' => $student['student_id'],
        'Name' => $student['name'],
        'Grade' => (int)($student['grade'] ?? 1),
        'Class' => (int)($student['class'] ?? 1),
        'Number' => (int)($student['number'] ?? 1),
        'CreatedAt' => $student['created_at'],
        'UpdatedAt' => $student['updated_at']
    ];

    echo json_encode([
        'success' => true,
        'data' => $student_data,
        'message' => '로그인 성공',
        'timestamp' => date('Y-m-d H:i:s')
    ]);

} catch (Exception $e) {
    debugLog("예외 발생: " . $e->getMessage());
    debugLog("스택 트레이스: " . $e->getTraceAsString());
    
    echo json_encode([
        'success' => false,
        'message' => '로그인 처리 중 오류가 발생했습니다.',
        'error_details' => $e->getMessage()
    ]);
}
?>