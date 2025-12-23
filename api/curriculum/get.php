<?php
// api/curriculum/get.php - 하드코딩 제거된 완전한 버전
require_once '../config.php';

try {
    // GET 요청만 허용
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        jsonResponse(false, null, 'GET 요청만 허용됩니다.', 405);
    }
    
    // 파라미터 받기
    $grade = isset($_GET['grade']) ? (int)$_GET['grade'] : 0; // grade를 선택적으로 변경
    $school_id = getSchoolId(); // ✅ 하드코딩 제거 - config.php 함수 사용
    
    // 학년 검증 (0은 전체 조회)
    if ($grade != 0 && !in_array($grade, [2, 3])) {
        jsonResponse(false, null, '유효하지 않은 학년입니다. (2 또는 3만 가능)', 400);
    }
    
    // 데이터베이스 연결
    $pdo = getDB();
    if ($pdo === null) {
        jsonResponse(false, null, '데이터베이스 연결 실패', 500);
    }
    
    try {
        // 학교 정보 조회
        $stmt = $pdo->prepare("SELECT school_name FROM schools WHERE id = ?");
        $stmt->execute([$school_id]);
        $school = $stmt->fetch();
        $school_name = $school ? $school['school_name'] : '학교';
        
        // 교육과정 정보 (가상)
        $curriculum_id = 1; // 기본값
        $curriculum_name = "2025학년도 교육과정";
        $target_year = 2025;
        
        // ✅ curriculum_admin.php와 동일한 방식으로 과목 데이터 처리
        $subjectsData = [];
        
        // 간단히 기본 과목 목록 사용 (curriculum_admin.php처럼 동작)
        $defaultSubjects = [
            ['name' => '물리학', 'type' => 'general', 'area' => '과학', 'credits' => 4],
            ['name' => '화학', 'type' => 'general', 'area' => '과학', 'credits' => 4], 
            ['name' => '생명과학', 'type' => 'general', 'area' => '과학', 'credits' => 4],
            ['name' => '지구과학', 'type' => 'general', 'area' => '과학', 'credits' => 4],
            ['name' => '대수', 'type' => 'general', 'area' => '수학', 'credits' => 4],
            ['name' => '미적분', 'type' => 'general', 'area' => '수학', 'credits' => 4],
            ['name' => '확률과 통계', 'type' => 'general', 'area' => '수학', 'credits' => 4],
            ['name' => '문학', 'type' => 'general', 'area' => '국어', 'credits' => 4],
            ['name' => '독서와 작문', 'type' => 'general', 'area' => '국어', 'credits' => 4],
            ['name' => '영어 독해와 작문', 'type' => 'general', 'area' => '영어', 'credits' => 4],
            ['name' => '영어 회화', 'type' => 'general', 'area' => '영어', 'credits' => 4],
            ['name' => '세계사', 'type' => 'general', 'area' => '사회', 'credits' => 4],
            ['name' => '한국지리', 'type' => 'general', 'area' => '사회', 'credits' => 4],
            ['name' => '경제', 'type' => 'general', 'area' => '사회', 'credits' => 4]
        ];
        
        // 커스텀 학점 정보 조회
        try {
            $stmt = $pdo->prepare("
                SELECT subject_name, custom_credits 
                FROM school_subject_credits 
                WHERE school_id = ?
            ");
            $stmt->execute([$school_id]);
            $customCreditsData = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $customCreditsMap = [];
            foreach ($customCreditsData as $row) {
                $customCreditsMap[$row['subject_name']] = (int)$row['custom_credits'];
            }
        } catch (Exception $e) {
            $customCreditsMap = [];
        }
        
        // 과목 데이터를 ID를 포함하여 매핑
        $subjectId = 1;
        foreach ($defaultSubjects as $subject) {
            $baseCredits = (int)$subject['credits'];
            $finalCredits = isset($customCreditsMap[$subject['name']]) ? 
                           $customCreditsMap[$subject['name']] : $baseCredits;
                           
            $subjectsData[$subject['name']] = [
                'id' => $subjectId++,
                'name' => $subject['name'],
                'type' => $subject['type'],
                'area' => $subject['area'],
                'credits' => $finalCredits,
                'base_credits' => $baseCredits
            ];
        }
        
        // 해당 학년의 모든 그룹 조회 (grade가 0이면 전체)
        $query = "
            SELECT 
                cg.*,
                COUNT(cgs.id) as subject_count
            FROM curriculum_groups cg
            LEFT JOIN curriculum_group_subjects cgs ON cg.id = cgs.group_id
            WHERE cg.school_id = ?
        ";
        
        $params = [$school_id];
        
        if ($grade > 0) {
            $query .= " AND cg.grade = ?";
            $params[] = $grade;
        }
        
        $query .= " GROUP BY cg.id ORDER BY cg.grade, cg.semester, cg.created_at DESC";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $groups = $stmt->fetchAll();
        
        // 각 그룹의 과목들 조회
        $subject_groups = [];
        foreach ($groups as $group) {
            // 과목들 조회
            $stmt = $pdo->prepare("
                SELECT subject_name 
                FROM curriculum_group_subjects 
                WHERE group_id = ?
                ORDER BY created_at
            ");
            $stmt->execute([$group['id']]);
            $subjects = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            // 🆕 이 그룹의 과목들에 대한 커스텀 학점 정보 조회
            $subject_credits = [];
            if (!empty($subjects)) {
                $placeholders = str_repeat('?,', count($subjects) - 1) . '?';
                $stmt = $pdo->prepare("
                    SELECT subject_name, custom_credits
                    FROM school_subject_credits 
                    WHERE school_id = ? AND subject_name IN ($placeholders)
                ");
                $params = array_merge([$school_id], $subjects);
                $stmt->execute($params);
                $customCreditsData = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                // 배열 형태로 변환
                foreach ($customCreditsData as $row) {
                    $subject_credits[$row['subject_name']] = (int)$row['custom_credits'];
                }
            }
            
            // available_subjects 배열 생성 (C#이 기대하는 구조)
            $available_subjects = [];
            foreach ($subjects as $subject_name) {
                if (isset($subjectsData[$subject_name])) {
                    $subjectInfo = $subjectsData[$subject_name];
                    $available_subjects[] = [
                        'id' => $subjectInfo['id'],
                        'name' => $subject_name,
                        'subject_type' => $subjectInfo['type'],
                        'category' => $subjectInfo['area'],
                        'credits' => $subjectInfo['credits'],
                        'grade' => (int)$group['grade'],
                        'semester' => (int)$group['semester'],
                        'is_required' => false
                    ];
                }
            }
            
            // 그룹 데이터 구성
            $groupData = [
                'id' => (int)$group['id'],
                'grade' => (int)$group['grade'],
                'group_name' => $group['group_name'],
                'description' => $group['description'],
                'semester' => (int)$group['semester'],
                'min_selection' => (int)$group['min_selection'],
                'max_selection' => (int)$group['max_selection'],
                'is_required' => ((int)$group['is_required']) == 1,
                'target_track' => $group['target_track'],
                'school_id' => (int)$group['school_id'],
                'subjects' => $subjects, // 기존 구조 유지
                'available_subjects' => $available_subjects, // C#용 추가
                'subject_count' => (int)$group['subject_count'],
                'created_at' => $group['created_at'],
                'updated_at' => $group['updated_at']
            ];
            
            // 🆕 커스텀 학점 정보가 있으면 추가
            if (!empty($subject_credits)) {
                $groupData['subject_credits'] = $subject_credits;
            }
            
            $subject_groups[] = $groupData;
        }
        
        // 성공 응답 (C#이 기대하는 형식)
        jsonResponse(true, [
            'curriculum_id' => $curriculum_id,
            'curriculum_name' => $curriculum_name,
            'target_year' => $target_year,
            'school_name' => $school_name,
            'subject_groups' => $subject_groups,
            'total_groups' => count($subject_groups),
            'grade' => $grade,
            'school_id' => $school_id
        ], count($subject_groups) > 0 ? 
            ($grade > 0 ? "{$grade}학년 그룹 " : "전체 그룹 ") . count($subject_groups) . "개를 불러왔습니다." : 
            "저장된 그룹이 없습니다.");
        
    } catch (PDOException $e) {
        error_log('curriculum/get.php DB 오류: ' . $e->getMessage());
        jsonResponse(false, null, '데이터 조회 중 오류가 발생했습니다.', 500);
    }
    
} catch (Exception $e) {
    // 에러 로깅
    error_log('curriculum/get.php 오류: ' . $e->getMessage());
    
    // 에러 응답
    jsonResponse(false, [
        'error_details' => [
            'php_version' => phpversion(),
            'timestamp' => date('Y-m-d H:i:s'),
            'grade' => $grade ?? 'N/A',
            'school_id' => $school_id ?? 'N/A'
        ]
    ], $e->getMessage(), 500);
}
?>