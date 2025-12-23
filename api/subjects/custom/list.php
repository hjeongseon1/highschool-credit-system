<?php
// api/subjects/custom/list.php - 커스텀 과목 목록 조회 API
header('Content-Type: application/json; charset=utf-8');

require_once '../../config.php';

try {
    $school_id = isset($_GET['school_id']) ? intval($_GET['school_id']) : getSchoolId();
    
    $db = getDB();
    
    // 커스텀 과목들만 조회
    $stmt = $db->prepare("
        SELECT 
            id,
            name as subject_name,
            type as subject_type,
            area,
            base_credits as credits,
            recommended_grade as grade,
            semester,
            is_required,
            created_at
        FROM subjects 
        WHERE school_id = ? 
        ORDER BY area, name
    ");
    
    $stmt->execute([$school_id]);
    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 통계 정보 생성
    $stats = [
        'total' => count($subjects),
        'by_area' => [],
        'by_type' => []
    ];
    
    foreach ($subjects as $subject) {
        // 교과별 통계
        if (!isset($stats['by_area'][$subject['area']])) {
            $stats['by_area'][$subject['area']] = 0;
        }
        $stats['by_area'][$subject['area']]++;
        
        // 유형별 통계
        if (!isset($stats['by_type'][$subject['subject_type']])) {
            $stats['by_type'][$subject['subject_type']] = 0;
        }
        $stats['by_type'][$subject['subject_type']]++;
    }
    
    echo json_encode([
        'success' => true,
        'data' => $subjects,
        'stats' => $stats,
        'message' => count($subjects) . '개의 과목을 조회했습니다.'
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => '과목 목록 조회 중 오류가 발생했습니다: ' . $e->getMessage(),
        'data' => []
    ], JSON_UNESCAPED_UNICODE);
}
?>