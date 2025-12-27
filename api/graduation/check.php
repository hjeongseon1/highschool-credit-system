<?php
// api/graduation/check.php - 졸업요건 검증 API (Logic Class 사용)
require_once '../config.php';
require_once 'check_logic.php';

// GET 파라미터 확인
$student_id = isset($_GET['student_id']) ? $_GET['student_id'] : '';
$school_id = isset($_GET['school_id']) ? (int) $_GET['school_id'] : getSchoolId();

if (empty($student_id)) {
    jsonResponse(false, null, 'student_id가 필요합니다.', 400);
}

try {
    $db = getDB();
    if (!$db) {
        jsonResponse(false, null, 'DB 연결 실패', 500);
    }

    // 학생 DB ID 조회 (student_id 문자열로 검색)
    // api/student/list.php와 통일성을 위해 hs_students 테이블 사용
    $stmt = $db->prepare("SELECT id, name, grade, class, entrance_year FROM hs_students WHERE student_id = ? AND school_id = ?");
    $stmt->execute([$student_id, $school_id]);
    $student = $stmt->fetch();

    if (!$student) {
        // 혹시 school_id가 틀려서 그럴 수도 있으니 school_id 없이 검색해봄 (디버깅용)
        $stmt = $db->prepare("SELECT id, name, grade, class, entrance_year FROM hs_students WHERE student_id = ?");
        $stmt->execute([$student_id]);
        $student = $stmt->fetch();

        if (!$student) {
            jsonResponse(false, null, '학생을 찾을 수 없습니다.', 404);
        }
    }

    // 검증 로직 실행
    $verifier = new GraduationVerifier($school_id);
    $result = $verifier->checkGraduation($student['id'], $student['entrance_year'] ?? 2025);

    // 응답 구성
    $response = [
        'student' => [
            'id' => $student_id,
            'name' => $student['name'],
            'grade' => $student['grade'],
            'class' => $student['class']
        ],
        'status' => $result['status'], // ready, warning, danger
        'is_passed' => $result['is_passed'],
        'total_credits' => [
            'earned' => $result['total_credits'],
            'required' => $result['requirements']['total'],
            'shortage' => max(0, $result['requirements']['total'] - $result['total_credits'])
        ],
        'area_credits' => [], // 프론트 포맷에 맞게 변환
        'issues' => $result['issues']
    ];

    // Area 상세 포맷팅
    foreach ($result['requirements']['areas'] as $code => $req) {
        $earned = $result['area_details'][$code] ?? 0;
        $shortage = max(0, $req - $earned);

        $response['area_credits'][] = [
            'area' => $code, // Korean, Math...
            'name' => array_search($code, ['Korean' => '국어', 'Math' => '수학', 'English' => '영어', 'Social' => '사회', 'Science' => '과학', 'PE' => '체육', 'Arts' => '예술', 'Technology' => '생활교양']) ?: $code,
            'earned' => $earned,
            'required' => $req,
            'shortage' => $shortage,
            'status' => $shortage > 0 ? 'insufficient' : 'completed'
        ];
    }

    jsonResponse(true, $response, '검증 완료');

} catch (Exception $e) {
    error_log("Graduation Check Error: " . $e->getMessage());
    jsonResponse(false, null, '서버 오류 발생', 500);
}
?>