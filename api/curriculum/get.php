<?php
// api/curriculum/get.php (학기 필터링 추가)

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');

$configPath = '../config.php';
if (!file_exists($configPath)) {
    die(json_encode(['success' => false, 'message' => 'config.php 파일을 찾을 수 없습니다.']));
}
require_once $configPath;

try {
    $db = getDB();
    
    // 파라미터 받기
    $grade = isset($_GET['grade']) ? (int) $_GET['grade'] : 0;
    $semester = isset($_GET['semester']) ? (int) $_GET['semester'] : 0;  // ✅ 추가
    $school_id = function_exists('getSchoolId') ? getSchoolId() : 1; 

    // 학년 검증
    if ($grade != 0 && !in_array($grade, [2, 3])) {
        echo json_encode(['success' => false, 'message' => '학년은 2 또는 3만 가능합니다.']);
        exit;
    }

    // ✅ 학기 검증 추가
    if ($semester != 0 && !in_array($semester, [1, 2])) {
        echo json_encode(['success' => false, 'message' => '학기는 1 또는 2만 가능합니다.']);
        exit;
    }

    // 학교 이름 조회
    $school_name = '학교';
    try {
        $stmt = $db->prepare("SELECT school_name FROM hs_schools WHERE id = ?");
        $stmt->execute([$school_id]);
        $school = $stmt->fetch();
        if ($school) $school_name = $school['school_name'];
    } catch (Exception $e) {}

    // 과목 설명(hs_subjects) 조회
    $subjectsData = [];
    try {
        $checkTable = $db->query("SHOW TABLES LIKE 'hs_subjects'");
        if ($checkTable->rowCount() > 0) {
            $checkCol = $db->query("SHOW COLUMNS FROM hs_subjects LIKE 'description'");
            $hasDesc = ($checkCol->rowCount() > 0);
            
            $sql = "SELECT * FROM hs_subjects ORDER BY type, name";
            $stmt = $db->query($sql);
            
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $subjectsData[$row['name']] = [
                    'id' => $row['id'],
                    'name' => $row['name'],
                    'type' => $row['type'],
                    'area' => $row['area'],
                    'credits' => (int) ($row['base_credits'] ?? 4),
                    'description' => $hasDesc ? ($row['description'] ?? '') : ''
                ];
            }
        }
    } catch (Exception $e) {}

    // 필수 과목 목록(hs_curriculum) 조회
    $requiredSubjects = [];
    try {
        $checkTable = $db->query("SHOW TABLES LIKE 'hs_curriculum'");
        if ($checkTable->rowCount() > 0) {
            $reqSql = "SELECT subject_name FROM hs_curriculum WHERE is_required = 1 AND school_id = ? AND grade = ?";
            $stmt = $db->prepare($reqSql);
            $stmt->execute([$school_id, $grade]);
            $requiredSubjects = $stmt->fetchAll(PDO::FETCH_COLUMN);
        }
    } catch (Exception $e) {}

    // 커스텀 학점 조회
    try {
        $checkTable = $db->query("SHOW TABLES LIKE 'hs_school_subject_credits'");
        if ($checkTable->rowCount() > 0) {
            $stmt = $db->prepare("SELECT subject_name, custom_credits FROM hs_school_subject_credits WHERE school_id = ?");
            $stmt->execute([$school_id]);
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $sName = $row['subject_name'];
                $sCredits = (int) $row['custom_credits'];
                if (isset($subjectsData[$sName])) {
                    $subjectsData[$sName]['credits'] = $sCredits;
                }
            }
        }
    } catch (Exception $e) {}

    // ✅ 그룹 및 과목 조회 (학기 필터 추가)
    $hs_subject_groups = [];
    
    try {
        $query = "
            SELECT cg.*, COUNT(cgs.id) as subject_count
            FROM hs_curriculum_groups cg
            LEFT JOIN hs_curriculum_group_subjects cgs ON cg.id = cgs.group_id
            WHERE cg.school_id = ?
        ";
        $params = [$school_id];
        
        // 학년 필터
        if ($grade > 0) {
            $query .= " AND cg.grade = ?";
            $params[] = $grade;
        }
        
        // ✅ 학기 필터 추가
        if ($semester > 0) {
            $query .= " AND cg.semester = ?";
            $params[] = $semester;
        }
        
        // sort_order 컬럼 확인 후 정렬
        $checkCol = $db->query("SHOW COLUMNS FROM hs_curriculum_groups LIKE 'sort_order'");
        if ($checkCol->rowCount() > 0) {
            $query .= " GROUP BY cg.id ORDER BY cg.sort_order, cg.grade, cg.semester";
        } else {
            $query .= " GROUP BY cg.id ORDER BY cg.grade, cg.semester";
        }
        
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        $groups = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($groups as $group) {
            // 그룹별 과목 조회
            $stmt = $db->prepare("SELECT subject_name FROM hs_curriculum_group_subjects WHERE group_id = ? ORDER BY id");
            $stmt->execute([$group['id']]);
            $hs_subjects = $stmt->fetchAll(PDO::FETCH_COLUMN);

            $available_subjects = [];
            
            foreach ($hs_subjects as $subject_name) {
                $subjectInfo = $subjectsData[$subject_name] ?? [
                    'id' => 0, 'name' => $subject_name, 'type' => 'general', 
                    'area' => '기타', 'credits' => 4, 'description' => ''
                ];
                
                $is_required_subject = in_array($subject_name, $requiredSubjects);

                $available_subjects[] = [
                    'id' => $subjectInfo['id'],
                    'name' => $subject_name,
                    'subject_type' => $subjectInfo['type'],
                    'category' => $subjectInfo['area'],
                    'credits' => $subjectInfo['credits'],
                    'grade' => (int) $group['grade'],
                    'semester' => (int) $group['semester'],
                    'is_required' => $is_required_subject,
                    'description' => $subjectInfo['description']
                ];
            }

            $hs_subject_groups[] = [
                'id' => (int) $group['id'],
                'grade' => (int) $group['grade'],
                'group_name' => $group['group_name'],
                'description' => $group['description'] ?? '',
                'semester' => (int) $group['semester'],
                'min_selection' => (int) $group['min_selection'],
                'max_selection' => (int) $group['max_selection'],
                'is_required' => isset($group['is_required']) && $group['is_required'] == 1,
                'school_id' => (int) $group['school_id'],
                'available_subjects' => $available_subjects,
                'subject_count' => count($available_subjects)
            ];
        }

    } catch (Exception $e) {
        throw new Exception("그룹 데이터 조회 실패: " . $e->getMessage());
    }

    // 최종 결과 출력
    echo json_encode([
        'success' => true,
        'data' => [
            'hs_subject_groups' => $hs_subject_groups,
            'school_name' => $school_name,
            'total_groups' => count($hs_subject_groups),
            'filter' => [
                'grade' => $grade,
                'semester' => $semester
            ]
        ]
    ]);

} catch (Exception $e) {
    http_response_code(200); 
    echo json_encode([
        'success' => false,
        'message' => '서버 오류 발생: ' . $e->getMessage()
    ]);
}
?>