<?php
// api/subjects/custom/list.php - 커스텀 과목 목록 조회 API
header('Content-Type: application/json; charset=utf-8');

require_once '../../config.php';

try {
    $school_id = isset($_GET['school_id']) ? intval($_GET['school_id']) : getSchoolId();

    $db = getDB();

    // 커스텀 과목들만 조회
    // 1. hs_subjects 테이블에서 해당 학교/개설년도/학기의 커스텀 과목 조회
    // (type='custom' 또는 별도 플래그가 필요할 수 있음. 여기선 전체 조회를 가정하거나 'custom' 필드 확인 필요)
    // 일단 모든 과목을 가져오되, hs_subjects 테이블 구조에 따라 다름.
    $stmt = $db->prepare("
        SELECT id, name, type, area, credits, is_creative
        FROM hs_subjects 
        WHERE school_id = ? 
        ORDER BY name
    ");

    $stmt->execute([$school_id]);
    $hs_subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 통계 정보 생성
    $stats = [
        'total' => count($hs_subjects),
        'by_area' => [],
        'by_type' => []
    ];

    foreach ($hs_subjects as $subject) {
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
        'data' => $hs_subjects,
        'stats' => $stats,
        'message' => count($hs_subjects) . '개의 과목을 조회했습니다.'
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