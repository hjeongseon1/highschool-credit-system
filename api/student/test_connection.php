<?php
// api/student/test_connection.php - 간단한 연결 테스트
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// 직접 데이터베이스 연결 정보 설정
define('DB_HOST', 'mysql57db.hosting.kr');
define('DB_NAME', 'hkwjyvcgfttivj9r_highschool-credit-system');
define('DB_USER', 'hkwjyvcgfttivj9r_hjeongseon');
define('DB_PASS', 'h4075923!!');

$test_results = [];

// 1. 기본 정보 확인
$test_results['php_version'] = phpversion();
$test_results['request_method'] = $_SERVER['REQUEST_METHOD'];

// 2. PDO 확장 확인
$test_results['pdo_available'] = extension_loaded('pdo');
$test_results['pdo_mysql_available'] = extension_loaded('pdo_mysql');

// 3. 데이터베이스 연결 테스트
try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $pdo = new PDO($dsn, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $test_results['db_connection'] = 'SUCCESS';
    
    // 4. 기본 쿼리 테스트
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM schools");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $test_results['schools_count'] = $result['count'];
    
    // 5. 학생 테이블 확인
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM students");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $test_results['students_count'] = $result['count'];
    
    // 6. 특정 학생 확인 (권보경)
    $stmt = $pdo->prepare("SELECT * FROM students WHERE school_id = 1 AND student_id = '20240002' LIMIT 1");
    $stmt->execute();
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($student) {
        $test_results['test_student'] = [
            'found' => true,
            'name' => $student['name'],
            'has_password' => !empty($student['password']),
            'password_length' => strlen($student['password'] ?? ''),
            'created_at' => $student['created_at']
        ];
    } else {
        $test_results['test_student'] = ['found' => false];
    }
    
} catch (PDOException $e) {
    $test_results['db_connection'] = 'FAILED';
    $test_results['db_error'] = $e->getMessage();
}

// 7. POST 데이터 확인 (POST 요청인 경우)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawInput = file_get_contents('php://input');
    $test_results['post_data'] = [
        'raw_input' => $rawInput,
        'json_decoded' => json_decode($rawInput, true)
    ];
}

// 결과 출력
echo json_encode([
    'success' => true,
    'message' => '연결 테스트 완료',
    'test_results' => $test_results,
    'timestamp' => date('Y-m-d H:i:s')
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
?>