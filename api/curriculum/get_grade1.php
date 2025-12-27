<?php
// api/curriculum/get_grade1.php
require_once '../config.php';
header('Content-Type: application/json; charset=utf-8');

try {
    $school_id = getSchoolId();
    $db = getDB();

    // 1학년 공통과목만 조회
    $stmt = $db->prepare("
        SELECT name, base_credits, category 
        FROM hs_subjects 
        WHERE (school_id = 1 OR school_id = :school_id) 
        AND type = '공통과목' 
        ORDER BY category, name
    ");
    $stmt->execute([':school_id' => $school_id]);
    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 1학기/2학기 세트 메뉴로 묶기 (예: 공통영어1, 공통영어2)
    $grouped = [];
    foreach ($subjects as $sub) {
        $name = $sub['name'];
        // 이름 뒤의 1, 2, I, II 등을 떼어내서 그룹핑 키 생성
        $baseName = preg_replace('/(1|2|Ⅰ|Ⅱ|I|II)$/u', '', $name); 
        $baseName = trim($baseName);

        if (!isset($grouped[$baseName])) {
            $grouped[$baseName] = ['baseName' => $baseName, 's1' => null, 's2' => null];
        }

        if (preg_match('/(1|Ⅰ|I)$/u', $name)) {
            $grouped[$baseName]['s1'] = ['name' => $name, 'credits' => $sub['base_credits']];
        } else {
            $grouped[$baseName]['s2'] = ['name' => $name, 'credits' => $sub['base_credits']];
        }
    }

    echo json_encode(['success' => true, 'data' => array_values($grouped)]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}