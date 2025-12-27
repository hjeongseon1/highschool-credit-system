<?php
// api/career/recommend.php - 진로맞춤형 과목 추천 API (해설 포함)
require_once '../config.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $db = getDB();
    $school_id = getSchoolId();
    $career_id = $_GET['career_id'] ?? '';

    if (empty($career_id)) {
        // 모든 진로 카테고리 반환
        $stmt = $db->query("SELECT DISTINCT * FROM hs_career_categories ORDER BY id");
        $categories = $stmt->fetchAll();
        jsonResponse(true, ['categories' => $categories], '진로 카테고리 목록');
    }

    // 특정 진로의 권장 과목 조회 (+해설 포함)
    $stmt = $db->prepare("
        SELECT 
            m.subject_name, 
            m.importance,
            m.description,  -- [추가] 과목 해설(서울대 권장 등) 가져오기
            s.area,
            s.type,
            s.base_credits as credits,
            c.category_name as career_name
        FROM hs_career_subject_maps m
        JOIN hs_career_categories c ON m.career_id = c.id
        LEFT JOIN hs_subjects s ON m.subject_name = s.name
        WHERE m.career_id = ?
        GROUP BY m.subject_name
    ");
    $stmt->execute([$career_id]);
    $recommendations = $stmt->fetchAll();

    if (empty($recommendations)) {
        jsonResponse(true, ['recommendations' => [], 'career_name' => ''], '추천 과목이 없습니다.');
    }

    $career_name = $recommendations[0]['career_name'];

    // 위계(Prerequisite) 정보 추가
    $hierarchy = [
        '수학Ⅱ' => ['수학Ⅰ'],
        '미적분' => ['수학Ⅰ', '수학Ⅱ'],
        '확률과 통계' => ['수학Ⅰ'],
        '물리학Ⅱ' => ['물리학Ⅰ'],
        '화학Ⅱ' => ['화학Ⅰ'],
        '생명과학Ⅱ' => ['생명과학Ⅰ'],
        '지구과학Ⅱ' => ['지구과학Ⅰ']
    ];

    foreach ($recommendations as &$rec) {
        $name = $rec['subject_name'];
        $rec['prerequisites'] = $hierarchy[$name] ?? [];
    }

    jsonResponse(true, [
        'career_id' => $career_id,
        'career_name' => $career_name,
        'recommendations' => $recommendations
    ], '진로 맞춤 과목 추천 완료');

} catch (Exception $e) {
    jsonResponse(false, null, $e->getMessage(), 500);
}
?>