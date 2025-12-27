<?php
// api/curriculum/fix_korean.php - 한글 데이터 문제 해결
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

define('DB_HOST', 'mysql57db.hosting.kr');
define('DB_NAME', 'hkwjyvcgfttivj9r_highschool-credit-system');
define('DB_USER', 'hkwjyvcgfttivj9r_hjeongseon');
define('DB_PASS', 'h4075923!!');

try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $pdo = new PDO($dsn, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // UTF-8 강제 설정
    $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
    
    $pdo->beginTransaction();
    
    // 1. 기존 데이터 정리 - 깨진 한글 과목들 삭제
    $deleteSql = "DELETE FROM hs_subjects WHERE name LIKE '%?%' OR name LIKE '%<%' OR name LIKE '%>%'";
    $pdo->exec($deleteSql);
    
    // 2. 그룹명 한글로 수정
    $groupUpdates = [
        1 => ['2학년 수학 선택', '수학 과목 중 1개 선택'],
        2 => ['2학년 과학 선택 1', '과학 과목 중 첫 번째 선택'],
        3 => ['2학년 과학 선택 2', '과학 과목 중 두 번째 선택'],
        4 => ['2학년 사회 선택', '사회 과목 중 1개 선택'],
        5 => ['2학년 예술 선택', '예술 과목 중 1개 선택'],
        6 => ['3학년 심화 수학', '수학 심화 과목 선택'],
        7 => ['3학년 과학 실험', '과학 실험 과목 선택'],
        8 => ['3학년 인문 선택', '인문계열 선택 과목'],
        9 => ['3학년 제2외국어', '제2외국어 과목 선택']
    ];
    
    $groupUpdateSql = "UPDATE hs_subject_groups SET group_name = ?, description = ? WHERE id = ?";
    $groupStmt = $pdo->prepare($groupUpdateSql);
    
    foreach ($groupUpdates as $id => $info) {
        $groupStmt->execute([$info[0], $info[1], $id]);
    }
    
    // 3. 올바른 한글 과목 데이터 삽입
    $koreanSubjects = [
        // 국어 과목
        ['공통국어1', 'Common', 'Korean', 'Language', 4, 3, 5, 1, 1, 'Grade', 1],
        ['공통국어2', 'Common', 'Korean', 'Language', 4, 3, 5, 1, 2, 'Grade', 1],
        ['화법과언어', 'General', 'Korean', 'Language', 4, 3, 5, 2, 1, 'Grade', 0],
        ['독서와작문', 'General', 'Korean', 'Language', 4, 3, 5, 2, 1, 'Grade', 0],
        ['문학', 'General', 'Korean', 'Language', 4, 3, 5, 2, 2, 'Grade', 0],
        
        // 수학 과목
        ['공통수학1', 'Common', 'Math', 'Mathematics', 4, 3, 5, 1, 1, 'Grade', 1],
        ['공통수학2', 'Common', 'Math', 'Mathematics', 4, 3, 5, 1, 2, 'Grade', 1],
        ['대수', 'General', 'Math', 'Mathematics', 4, 3, 5, 2, 1, 'Grade', 0],
        ['미적분Ⅰ', 'General', 'Math', 'Mathematics', 4, 3, 5, 2, 1, 'Grade', 0],
        ['확률과통계', 'General', 'Math', 'Mathematics', 4, 3, 5, 2, 2, 'Grade', 0],
        ['기하', 'Career', 'Math', 'Mathematics', 4, 3, 5, 3, 1, 'Grade', 0],
        ['심화수학', 'Career', 'Math', 'Mathematics', 4, 3, 5, 3, 1, 'Grade', 0],
        
        // 영어 과목
        ['공통영어', 'Common', 'English', 'Language', 4, 3, 5, 1, 1, 'Grade', 1],
        ['영어독해와작문', 'General', 'English', 'Language', 4, 3, 5, 2, 1, 'Grade', 0],
        ['영어회화', 'General', 'English', 'Language', 4, 3, 5, 2, 2, 'Grade', 0],
        ['심화영어', 'Career', 'English', 'Language', 4, 3, 5, 3, 1, 'Grade', 0],
        
        // 과학 과목
        ['통합과학', 'Common', 'Science', 'Natural', 4, 3, 5, 1, 1, 'Grade', 1],
        ['과학탐구실험', 'Common', 'Science', 'Natural', 2, 2, 3, 1, 2, 'Grade', 1],
        ['물리학', 'General', 'Science', 'Natural', 4, 3, 5, 2, 1, 'Grade', 0],
        ['화학', 'General', 'Science', 'Natural', 4, 3, 5, 2, 1, 'Grade', 0],
        ['생명과학', 'General', 'Science', 'Natural', 4, 3, 5, 2, 2, 'Grade', 0],
        ['지구과학', 'General', 'Science', 'Natural', 4, 3, 5, 2, 2, 'Grade', 0],
        ['물리학실험', 'Career', 'Science', 'Natural', 3, 2, 4, 3, 1, 'Grade', 0],
        ['화학실험', 'Career', 'Science', 'Natural', 3, 2, 4, 3, 2, 'Grade', 0],
        ['생명과학실험', 'Career', 'Science', 'Natural', 3, 2, 4, 3, 1, 'Grade', 0],
        
        // 사회 과목
        ['통합사회', 'Common', 'Social', 'Social', 4, 3, 5, 1, 1, 'Grade', 1],
        ['한국사', 'Common', 'Social', 'Social', 3, 2, 4, 1, 2, 'Grade', 1],
        ['세계사', 'General', 'Social', 'Social', 4, 3, 5, 2, 1, 'Grade', 0],
        ['동아시아사', 'General', 'Social', 'Social', 4, 3, 5, 2, 2, 'Grade', 0],
        ['정치와법', 'General', 'Social', 'Social', 4, 3, 5, 3, 1, 'Grade', 0],
        ['경제', 'General', 'Social', 'Social', 4, 3, 5, 3, 2, 'Grade', 0],
        
        // 예술 과목
        ['음악', 'General', 'Arts', 'Arts', 4, 3, 5, 2, 1, 'Grade', 0],
        ['미술', 'General', 'Arts', 'Arts', 4, 3, 5, 2, 1, 'Grade', 0],
        ['연극', 'Career', 'Arts', 'Arts', 4, 3, 5, 3, 1, 'Grade', 0],
        
        // 체육 과목
        ['체육', 'General', 'PE', 'Health', 4, 3, 5, 2, 1, 'Grade', 0],
        ['스포츠생활', 'Career', 'PE', 'Health', 4, 3, 5, 3, 1, 'Grade', 0],
        
        // 기술가정 과목
        ['기술가정', 'General', 'Technology', 'Practical', 4, 3, 5, 2, 1, 'Grade', 0],
        ['정보', 'General', 'Technology', 'Practical', 4, 3, 5, 2, 2, 'Grade', 0],
        
        // 제2외국어 과목
        ['중국어', 'General', 'SecondLang', 'Language', 4, 3, 5, 2, 1, 'Grade', 0],
        ['일본어', 'General', 'SecondLang', 'Language', 4, 3, 5, 2, 1, 'Grade', 0],
        ['독일어', 'General', 'SecondLang', 'Language', 4, 3, 5, 2, 2, 'Grade', 0],
        ['프랑스어', 'General', 'SecondLang', 'Language', 4, 3, 5, 2, 2, 'Grade', 0]
    ];
    
    // 4. 올바른 한글 과목 삽입
    $subjectSql = "INSERT IGNORE INTO hs_subjects 
                   (name, type, area, category, base_credits, min_credits, max_credits, 
                    recommended_grade, semester, evaluation_type, is_required, created_at) 
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
    $subjectStmt = $pdo->prepare($subjectSql);
    
    $insertedCount = 0;
    foreach ($koreanSubjects as $subject) {
        list($name, $type, $area, $category, $base_credits, $min_credits, $max_credits, 
             $recommended_grade, $semester, $evaluation_type, $is_required) = $subject;
        
        $result = $subjectStmt->execute([
            $name, $type, $area, $category, $base_credits, $min_credits, $max_credits,
            $recommended_grade, $semester, $evaluation_type, $is_required
        ]);
        
        if ($result) $insertedCount++;
    }
    
    $pdo->commit();
    
    // 결과 조회
    $totalSubjectsSql = "SELECT COUNT(*) FROM hs_subjects";
    $totalSubjects = $pdo->query($totalSubjectsSql)->fetchColumn();
    
    echo json_encode([
        'success' => true,
        'message' => '한글 데이터가 성공적으로 수정되었습니다.',
        'data' => [
            'updated_groups' => count($groupUpdates),
            'inserted_subjects' => $insertedCount,
            'total_subjects' => $totalSubjects,
            'sample_subjects' => array_slice(array_column($koreanSubjects, 0), 0, 10)
        ],
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_UNESCAPED_UNICODE);
    
} catch (PDOException $e) {
    if (isset($pdo)) {
        $pdo->rollBack();
    }
    echo json_encode([
        'success' => false,
        'message' => '데이터베이스 오류: ' . $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}
?>