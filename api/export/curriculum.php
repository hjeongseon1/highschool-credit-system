<?php
// api/export/curriculum.php - C# 프로그램용 교육과정 데이터 출력 (수정됨)
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// OPTIONS 요청 처리 (CORS)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../config.php';

$school_id = isset($_GET['school_id']) ? intval($_GET['school_id']) : 0;
$year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');

if ($school_id == 0) {
    jsonResponse(false, null, '학교 ID가 필요합니다.');
}

try {
    $db = getDB();
    
    // 활성 교육과정 조회
    $curriculumSql = "SELECT * FROM curriculums WHERE school_id = ? AND is_active = 1 ORDER BY year DESC LIMIT 1";
    $curriculumStmt = $db->prepare($curriculumSql);
    $curriculumStmt->execute([$school_id]);
    $curriculum = $curriculumStmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$curriculum) {
        jsonResponse(false, null, '활성화된 교육과정이 없습니다.');
    }
    
    // 학교 정보 조회
    $schoolSql = "SELECT school_name FROM schools WHERE id = ?";
    $schoolStmt = $db->prepare($schoolSql);
    $schoolStmt->execute([$school_id]);
    $school = $schoolStmt->fetch(PDO::FETCH_ASSOC);
    
    // 모든 과목 조회
    $allSubjectsSql = "SELECT * FROM subjects ORDER BY name";
    $allSubjectsStmt = $db->prepare($allSubjectsSql);
    $allSubjectsStmt->execute();
    $allSubjects = $allSubjectsStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 학년별 그룹 조회
    $groups = [];
    for ($grade = 1; $grade <= 3; $grade++) {
        $groupsSql = "SELECT sg.*, 
                      COUNT(gs.subject_id) as subject_count
                      FROM subject_groups sg 
                      LEFT JOIN group_subjects gs ON sg.id = gs.group_id 
                      WHERE sg.curriculum_id = ? AND sg.grade = ? 
                      GROUP BY sg.id 
                      ORDER BY sg.semester, sg.group_name";
        
        $groupsStmt = $db->prepare($groupsSql);
        $groupsStmt->execute([$curriculum['id'], $grade]);
        $gradeGroups = $groupsStmt->fetchAll(PDO::FETCH_ASSOC);
        
        // 각 그룹의 과목들 조회
        foreach ($gradeGroups as &$group) {
            $subjectsSql = "SELECT s.*, gs.is_required as group_required 
                           FROM group_subjects gs 
                           JOIN subjects s ON gs.subject_id = s.id 
                           WHERE gs.group_id = ? 
                           ORDER BY s.name";
            
            $subjectsStmt = $db->prepare($subjectsSql);
            $subjectsStmt->execute([$group['id']]);
            $group['available_subjects'] = $subjectsStmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
        $groups[$grade] = $gradeGroups;
    }
    
    // C# 호환 형식으로 변환
    $exportData = [
        'Id' => intval($curriculum['id']),
        'Name' => $curriculum['curriculum_name'],
        'Year' => intval($curriculum['year']),
        'SchoolName' => $school['school_name'] ?? '학교명',
        'Groups' => [],
        'AllSubjects' => array_map(function($subject) {
            return [
                'Id' => intval($subject['id']),
                'Name' => $subject['name'],
                'Type' => $subject['type'] ?: 'General',
                'Area' => $subject['area'] ?: 'General',
                'BaseCredits' => intval($subject['base_credits']),
                'RecommendedGrade' => intval($subject['recommended_grade']),
                'Semester' => intval($subject['semester']),
                'IsRequired' => boolval($subject['is_required'])
            ];
        }, $allSubjects)
    ];
    
    // 모든 학년의 그룹들을 하나의 배열로 합치기
    foreach ($groups as $grade => $gradeGroups) {
        foreach ($gradeGroups as $group) {
            $exportData['Groups'][] = [
                'Id' => intval($group['id']),
                'Name' => $group['group_name'],
                'Grade' => intval($group['grade']),
                'Semester' => intval($group['semester']),
                'MinSelection' => intval($group['min_selection']),
                'MaxSelection' => intval($group['max_selection']),
                'IsRequired' => boolval($group['is_required']),
                'AvailableSubjects' => array_map(function($subject) {
                    return [
                        'Id' => intval($subject['id']),
                        'Name' => $subject['name'],
                        'Type' => $subject['type'] ?: 'General',
                        'Area' => $subject['area'] ?: 'General',
                        'BaseCredits' => intval($subject['base_credits']),
                        'RecommendedGrade' => intval($subject['recommended_grade']),
                        'Semester' => intval($subject['semester']),
                        'IsRequired' => boolval($subject['is_required'] || $subject['group_required'])
                    ];
                }, $group['available_subjects'])
            ];
        }
    }
    
    // 성공 응답 (C# ApiResponse 형식)
    $response = [
        'Success' => true,
        'Data' => $exportData,
        'Message' => '교육과정 데이터 출력 완료',
        'Timestamp' => date('Y-m-d H:i:s')
    ];
    
    echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    error_log("교육과정 데이터 출력 오류: " . $e->getMessage());
    
    $errorResponse = [
        'Success' => false,
        'Data' => null,
        'Message' => '교육과정 데이터 출력 실패: ' . $e->getMessage(),
        'Timestamp' => date('Y-m-d H:i:s')
    ];
    
    echo json_encode($errorResponse, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
}
?>