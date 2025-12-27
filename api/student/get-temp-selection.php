<?php
// ===== 2. api/student/get-temp-selection.php =====
// 학생 과목 선택 임시 저장 데이터 조회 API

header('Content-Type: application/json');
require_once '../config.php';

$student_id = $_GET['student_id'] ?? 0;
$school_id = $_GET['school_id'] ?? 0;

if (!$student_id || !$school_id) {
    echo json_encode(['success' => false, 'message' => '학생 ID와 학교 ID가 필요합니다.']);
    exit;
}

try {
    $pdo = getDB();
    
    // 1. 임시 저장 데이터 조회
    $stmt = $pdo->prepare("
        SELECT 
            id,
            total_credits,
            selection_data,
            graduation_status,
            created_at,
            updated_at
        FROM hs_student_temp_selections
        WHERE student_id = ? AND school_id = ?
        ORDER BY updated_at DESC
        LIMIT 1
    ");
    
    $stmt->execute([$student_id, $school_id]);
    $selection = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$selection) {
        echo json_encode([
            'success' => false,
            'message' => '임시 저장된 데이터가 없습니다.'
        ]);
        exit;
    }
    
    // 2. 과목 상세 정보 조회 (있는 경우)
    $hs_subjects = [];
    $stmt = $pdo->prepare("
        SELECT 
            subject_id,
            subject_name as name,
            area,
            credits,
            grade,
            semester,
            type,
            is_temporary
        FROM hs_student_temp_selection_details
        WHERE selection_id = ?
        ORDER BY grade, semester, subject_name
    ");
    
    $stmt->execute([$selection['id']]);
    $details = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($details)) {
        $hs_subjects = $details;
    } else {
        // 상세 테이블이 없으면 JSON 데이터 파싱
        $hs_subjects = json_decode($selection['selection_data'], true) ?? [];
    }
    
    // 3. 저장 후 경과 시간 계산
    $saved_time = strtotime($selection['updated_at']);
    $current_time = time();
    $time_diff = $current_time - $saved_time;
    
    $time_message = '';
    if ($time_diff < 60) {
        $time_message = '방금 전';
    } elseif ($time_diff < 3600) {
        $minutes = floor($time_diff / 60);
        $time_message = $minutes . '분 전';
    } elseif ($time_diff < 86400) {
        $hours = floor($time_diff / 3600);
        $time_message = $hours . '시간 전';
    } else {
        $days = floor($time_diff / 86400);
        $time_message = $days . '일 전';
    }
    
    echo json_encode([
        'success' => true,
        'message' => '임시 저장 데이터를 불러왔습니다.',
        'data' => [
            'selection_id' => $selection['id'],
            'hs_subjects' => $hs_subjects,
            'total_credits' => $selection['total_credits'],
            'graduation_status' => json_decode($selection['graduation_status'], true),
            'saved_at' => $selection['updated_at'],
            'time_ago' => $time_message,
            'subject_count' => count($hs_subjects)
        ]
    ]);
    
} catch (Exception $e) {
    error_log('임시 저장 조회 오류: ' . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => '데이터 조회 중 오류가 발생했습니다.',
        'error' => $e->getMessage()
    ]);
}
?>

<?php
// ===== 3. SQL 테이블 생성 스크립트 =====
// database/create_temp_tables.sql

/*
-- 임시 저장 메인 테이블
CREATE TABLE IF NOT EXISTS hs_student_temp_selections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    school_id INT NOT NULL,
    total_credits INT DEFAULT 0,
    selection_data JSON COMMENT '전체 선택 데이터 JSON',
    graduation_status JSON COMMENT '졸업요건 상태 JSON',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_student_school (student_id, school_id),
    UNIQUE KEY unique_student_temp (student_id, school_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='학생 과목 선택 임시 저장';

-- 임시 저장 상세 테이블 (선택적)
CREATE TABLE IF NOT EXISTS hs_student_temp_selection_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    selection_id INT NOT NULL,
    subject_id VARCHAR(50),
    subject_name VARCHAR(100) NOT NULL,
    area VARCHAR(50),
    credits INT DEFAULT 0,
    grade INT DEFAULT 2,
    semester INT DEFAULT 1,
    type VARCHAR(20) DEFAULT 'general',
    is_temporary BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_selection (selection_id),
    FOREIGN KEY (selection_id) REFERENCES hs_student_temp_selections(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='학생 과목 선택 임시 저장 상세';

-- 학생 활동 로그 테이블 (이미 있을 수 있음)
CREATE TABLE IF NOT EXISTS hs_student_activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    action_type VARCHAR(50) NOT NULL,
    action_data JSON,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_student_action (student_id, action_type),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='학생 활동 로그';

-- 기존 임시 저장 데이터 정리 (30일 이상 된 데이터 삭제)
DELETE FROM hs_student_temp_selections 
WHERE updated_at < DATE_SUB(NOW(), INTERVAL 30 DAY);
*/
?>

<?php
// ===== 4. api/student/clear-temp-selection.php (추가) =====
// 임시 저장 데이터 삭제 API

header('Content-Type: application/json');
require_once '../config.php';

// POST 데이터 받기
$input = json_decode(file_get_contents('php://input'), true);

$student_id = $input['student_id'] ?? 0;
$school_id = $input['school_id'] ?? 0;

if (!$student_id || !$school_id) {
    echo json_encode(['success' => false, 'message' => '학생 ID와 학교 ID가 필요합니다.']);
    exit;
}

try {
    $pdo = getDB();
    
    // 임시 저장 데이터 삭제
    $stmt = $pdo->prepare("
        DELETE FROM hs_student_temp_selections 
        WHERE student_id = ? AND school_id = ?
    ");
    
    $stmt->execute([$student_id, $school_id]);
    $deleted_rows = $stmt->rowCount();
    
    if ($deleted_rows > 0) {
        echo json_encode([
            'success' => true,
            'message' => '임시 저장 데이터가 삭제되었습니다.'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => '삭제할 임시 저장 데이터가 없습니다.'
        ]);
    }
    
} catch (Exception $e) {
    error_log('임시 저장 삭제 오류: ' . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => '삭제 중 오류가 발생했습니다.',
        'error' => $e->getMessage()
    ]);
}
?>