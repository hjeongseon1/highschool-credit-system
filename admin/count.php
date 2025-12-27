<?php
// api/admin/count.php - 학교별 관리자 수 조회
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../config.php';

$school_id = isset($_GET['school_id']) ? intval($_GET['school_id']) : 0;

if ($school_id <= 0) {
    echo json_encode([
        'success' => false,
        'message' => '유효한 학교 ID가 필요합니다',
        'count' => 0
    ]);
    exit;
}

try {
    $db = getDB();
    
    if ($db === null) {
        echo json_encode([
            'success' => false,
            'message' => '데이터베이스 연결 실패',
            'count' => 0
        ]);
        exit;
    }
    
    // hs_school_admins 테이블 존재 확인 및 생성
    try {
        $db->exec("
            CREATE TABLE IF NOT EXISTS hs_school_admins (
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
        // 테이블 생성 실패해도 계속 진행
        error_log("hs_school_admins 테이블 생성 오류: " . $e->getMessage());
    }
    
    // 활성 관리자 수 조회
    $stmt = $db->prepare("
        SELECT COUNT(*) as admin_count 
        FROM hs_school_admins 
        WHERE school_id = ? AND is_active = 1
    ");
    $stmt->execute([$school_id]);
    $result = $stmt->fetch();
    
    $count = $result ? intval($result['admin_count']) : 0;
    
    echo json_encode([
        'success' => true,
        'school_id' => $school_id,
        'count' => $count,
        'message' => $count > 0 ? "활성 관리자 {$count}명" : "등록된 관리자 없음"
    ]);
    
} catch (Exception $e) {
    error_log("관리자 수 조회 오류: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => '조회 중 오류 발생: ' . $e->getMessage(),
        'count' => 0
    ]);
}
?>