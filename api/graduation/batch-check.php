<?php
// api/graduation/batch-check.php - 전체 학생 졸업요건 일괄 검증 API
require_once '../config.php';
require_once './check_logic.php';

header('Content-Type: application/json; charset=utf-8');

try {
    // 1. 권한 체크 (학교 ID 가져오기)
    $school_id = getSchoolId();
    if (!$school_id) {
        jsonResponse(false, null, '학교 ID가 필요합니다.', 400);
    }

    $db = getDB();
    $verifier = new GraduationVerifier($school_id);

    // 2. 학생 목록 및 필터링 
    $grade = isset($_GET['grade']) ? (int) $_GET['grade'] : null;
    $class = isset($_GET['class']) ? (int) $_GET['class'] : null;

    $sql = "SELECT id, student_id, name, grade, class, number, entrance_year 
            FROM hs_students 
            WHERE school_id = ?";
    $params = [$school_id];

    if ($grade !== null) {
        $sql .= " AND grade = ?";
        $params[] = $grade;
    }
    if ($class !== null) {
        $sql .= " AND class = ?";
        $params[] = $class;
    }

    $sql .= " ORDER BY grade, class, number";

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $hs_students = $stmt->fetchAll();

    if (empty($hs_students)) {
        jsonResponse(true, ['hs_students' => [], 'summary' => []], '학생 데이터가 없습니다.');
    }

    // 3. 일괄 검증 수행
    $results = [];
    $summary = [
        'total' => count($hs_students),
        'ready' => 0,
        'warning' => 0,
        'danger' => 0
    ];

    foreach ($hs_students as $student) {
        $check = $verifier->checkGraduation($student['id'], $student['entrance_year'] ?? 2025);

        $studentResult = [
            'id' => $student['id'],
            'student_id' => $student['student_id'],
            'name' => $student['name'],
            'grade' => (int) $student['grade'],
            'class' => (int) $student['class'],
            'number' => (int) $student['number'],
            'status' => $check['status'],
            'total_credits' => $check['total_credits'],
            'subject_credits' => $check['subject_credits'],
            'creative_credits' => $check['creative_credits'],
            'issues' => $check['issues'],
            'area_details' => $check['area_details'],
            'is_passed' => $check['is_passed']
        ];

        // 요약 데이터 업데이트
        $summary[$check['status']]++;
        $results[] = $studentResult;
    }

    // 4. 성공 응답
    jsonResponse(true, [
        'hs_students' => $results,
        'summary' => $summary,
        'school_id' => $school_id,
        'timestamp' => date('Y-m-d H:i:s')
    ], '전체 학생 검증 완료');

} catch (Exception $e) {
    error_log("Batch Check Error: " . $e->getMessage());
    jsonResponse(false, null, '검증 중 오류가 발생했습니다: ' . $e->getMessage(), 500);
}
