<?php
// api/admin/create_test.php - 테스트 관리자 계정 생성
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'POST 요청만 허용됩니다'
    ]);
    exit;
}

require_once '../config.php';

$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode([
        'success' => false,
        'message' => '잘못된 JSON 데이터입니다'
    ]);
    exit;
}

$school_id = isset($input['school_id']) ? intval($input['school_id']) : 0;
$username = isset($input['username']) ? trim($input['username']) : 'admin';
$password = isset($input['password']) ? $input['password'] : '1234';

if ($school_id <= 0) {
    echo json_encode([
        'success' => false,
        'message' => '유효한 학교 ID가 필요합니다'
    ]);
    exit;
}

if (empty($username) || empty($password)) {
    echo json_encode([
        'success' => false,
        'message' => '아이디와 비밀번호를 입력해주세요'
    ]);
    exit;
}

try {
    $db = getDB();
    
    if ($db === null) {
        echo json_encode([
            'success' => false,
            'message' => '데이터베이스 연결에 실패했습니다'
        ]);
        exit;
    }
    
    // school_admins 테이블 존재 확인 및 생성
    try {
        $db->exec("
            CREATE TABLE IF NOT EXISTS school_admins (
                id INT PRIMARY KEY AUTO_INCREMENT,
                school_id INT NOT NULL,
                username VARCHAR(50) NOT NULL,
                password VARCHAR(255) NOT NULL,
                name VARCHAR(100) DEFAULT '관리자',
                email VARCHAR(100),
                is_active TINYINT DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY unique_admin (school_id, username),
                INDEX idx_school_id (school_id),
                INDEX idx_active (is_active)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    } catch (Exception $e) {
        error_log("school_admins 테이블 생성 오류: " . $e->getMessage());
    }
    
    // 학교 존재 여부 확인
    $school_stmt = $db->prepare("SELECT school_name FROM schools WHERE id = ?");
    $school_stmt->execute([$school_id]);
    $school = $school_stmt->fetch();
    
    if (!$school) {
        echo json_encode([
            'success' => false,
            'message' => '존재하지 않는 학교입니다'
        ]);
        exit;
    }
    
    // 기존 계정 확인
    $check_stmt = $db->prepare("
        SELECT id, is_active 
        FROM school_admins 
        WHERE school_id = ? AND username = ?
    ");
    $check_stmt->execute([$school_id, $username]);
    $existing = $check_stmt->fetch();
    
    if ($existing) {
        if ($existing['is_active']) {
            echo json_encode([
                'success' => false,
                'message' => '이미 활성화된 계정이 존재합니다'
            ]);
        } else {
            // 비활성 계정을 활성화
            $activate_stmt = $db->prepare("
                UPDATE school_admins 
                SET password = ?, is_active = 1, updated_at = CURRENT_TIMESTAMP 
                WHERE id = ?
            ");
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $activate_stmt->execute([$hashed_password, $existing['id']]);
            
            echo json_encode([
                'success' => true,
                'message' => '기존 계정이 활성화되었습니다',
                'action' => 'activated',
                'admin_id' => $existing['id']
            ]);
        }
        exit;
    }
    
    // 새 계정 생성
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $insert_stmt = $db->prepare("
        INSERT INTO school_admins (school_id, username, password, name, is_active, created_at) 
        VALUES (?, ?, ?, ?, 1, CURRENT_TIMESTAMP)
    ");
    
    $name = "테스트 관리자 ({$school['school_name']})";
    $insert_stmt->execute([$school_id, $username, $hashed_password, $name]);
    
    $admin_id = $db->lastInsertId();
    
    if ($admin_id) {
        echo json_encode([
            'success' => true,
            'message' => '테스트 계정이 성공적으로 생성되었습니다',
            'action' => 'created',
            'admin_id' => intval($admin_id),
            'school_name' => $school['school_name'],
            'username' => $username,
            'note' => '보안을 위해 운영 시에는 비밀번호를 변경해주세요'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => '계정 생성에 실패했습니다'
        ]);
    }
    
} catch (Exception $e) {
    error_log("테스트 계정 생성 오류: " . $e->getMessage());
    
    // 중복 키 오류 처리
    if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
        echo json_encode([
            'success' => false,
            'message' => '해당 아이디로 이미 계정이 존재합니다'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => '계정 생성 중 오류가 발생했습니다: ' . $e->getMessage()
        ]);
    }
}
?>