
<?php
// ===== 1. api/student/save-temp-selection.php =====
// 학생 과목 선택 임시 저장 API

header('Content-Type: application/json');
require_once '../config.php';

// POST 데이터 받기
$input = json_decode(file_get_contents('php://input'), true);

$student_id = $input['student_id'] ?? 0;
$school_id = $input['school_id'] ?? 0;
$hs_subjects = $input['hs_subjects'] ?? [];
$graduation_status = $input['graduation_status'] ?? null;
$save_type = $input['save_type'] ?? 'temporary';

if (!$student_id || !$school_id) {
    echo json_encode(['success' => false, 'message' => '학생 ID와 학교 ID가 필요합니다.']);
    exit;
}

try {
    $pdo = getDB();
    $pdo->beginTransaction();
    
    // 1. 기존 임시 저장 데이터 삭제
    $stmt = $pdo->prepare("
        DELETE FROM hs_student_temp_selections 
        WHERE student_id = ? AND school_id = ?
    ");
    $stmt->execute([$student_id, $school_id]);
    
    // 2. 새로운 임시 저장 데이터 생성
    $stmt = $pdo->prepare("
        INSERT INTO hs_student_temp_selections 
        (student_id, school_id, total_credits, selection_data, graduation_status, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?, NOW(), NOW())
    ");
    
    // 총 학점 계산
    $total_credits = 0;
    foreach ($hs_subjects as $subject) {
        $total_credits += $subject['credits'];
    }
    
    $stmt->execute([
        $student_id,
        $school_id,
        $total_credits,
        json_encode($hs_subjects, JSON_UNESCAPED_UNICODE),
        json_encode($graduation_status, JSON_UNESCAPED_UNICODE)
    ]);
    
    $selection_id = $pdo->lastInsertId();
    
    // 3. 과목별 상세 저장 (선택적)
    if (!empty($hs_subjects)) {
        $stmt = $pdo->prepare("
            INSERT INTO hs_student_temp_selection_details 
            (selection_id, subject_id, subject_name, area, credits, grade, semester, type, is_temporary)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        foreach ($hs_subjects as $subject) {
            $stmt->execute([
                $selection_id,
                $subject['subject_id'] ?? null,
                $subject['name'],
                $subject['area'],
                $subject['credits'],
                $subject['grade'] ?? 2,
                $subject['semester'] ?? 1,
                $subject['type'] ?? 'general',
                $subject['is_temporary'] ?? 1
            ]);
        }
    }
    
    // 4. 학생 활동 로그 기록
    $stmt = $pdo->prepare("
        INSERT INTO hs_student_activity_logs 
        (student_id, action_type, action_data, ip_address, created_at)
        VALUES (?, 'temp_save', ?, ?, NOW())
    ");
    
    $stmt->execute([
        $student_id,
        json_encode([
            'total_subjects' => count($hs_subjects),
            'total_credits' => $total_credits,
            'save_type' => $save_type
        ], JSON_UNESCAPED_UNICODE),
        $_SERVER['REMOTE_ADDR'] ?? ''
    ]);
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => '임시 저장이 완료되었습니다.',
        'data' => [
            'selection_id' => $selection_id,
            'total_subjects' => count($hs_subjects),
            'total_credits' => $total_credits,
            'saved_at' => date('Y-m-d H:i:s')
        ]
    ]);
    
} catch (Exception $e) {
    $pdo->rollBack();
    
    error_log('임시 저장 오류: ' . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => '임시 저장 중 오류가 발생했습니다.',
        'error' => $e->getMessage()
    ]);
}
?>