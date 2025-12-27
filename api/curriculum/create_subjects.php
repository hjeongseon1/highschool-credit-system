<?php
// api/curriculum/create_subjects.php - 실제 테이블 구조에 맞는 과목 데이터 생성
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

    // 학교 ID (우성고등학교)
    $school_id = 2;

    // 트랜잭션 시작
    $pdo->beginTransaction();

    // 1. 교육과정이 없으면 생성
    $checkCurriculumSql = "SELECT id FROM hs_curriculums WHERE school_id = ? LIMIT 1";
    $stmt = $pdo->prepare($checkCurriculumSql);
    $stmt->execute([$school_id]);
    $curriculum_id = $stmt->fetchColumn();

    if (!$curriculum_id) {
        // 교육과정 생성
        $curriculumSql = "INSERT INTO hs_curriculums (school_id, year, school_year, curriculum_name, description, is_active, created_at) 
                          VALUES (?, 2025, 2025, '2022 개정교육과정', '기본 교육과정', 1, NOW())";
        $pdo->prepare($curriculumSql)->execute([$school_id]);
        $curriculum_id = $pdo->lastInsertId();
    }

    // 2. 한국어 과목 데이터 (실제 테이블 구조에 맞춤)
    $hs_subjects = [
        // 국어 (Korean)
        ['공통국어1', 'Common', 'Korean', 'Language', 4, 3, 5, 1, 1, 'Grade', 1],
        ['공통국어2', 'Common', 'Korean', 'Language', 4, 3, 5, 1, 2, 'Grade', 1],
        ['화법과언어', 'General', 'Korean', 'Language', 4, 3, 5, 2, 1, 'Grade', 0],
        ['독서와작문', 'General', 'Korean', 'Language', 4, 3, 5, 2, 1, 'Grade', 0],
        ['문학', 'General', 'Korean', 'Language', 4, 3, 5, 2, 2, 'Grade', 0],

        // 수학 (Math)
        ['공통수학1', 'Common', 'Math', 'Mathematics', 4, 3, 5, 1, 1, 'Grade', 1],
        ['공통수학2', 'Common', 'Math', 'Mathematics', 4, 3, 5, 1, 2, 'Grade', 1],
        ['대수', 'General', 'Math', 'Mathematics', 4, 3, 5, 2, 1, 'Grade', 0],
        ['미적분Ⅰ', 'General', 'Math', 'Mathematics', 4, 3, 5, 2, 1, 'Grade', 0],
        ['확률과통계', 'General', 'Math', 'Mathematics', 4, 3, 5, 2, 2, 'Grade', 0],
        ['기하', 'Career', 'Math', 'Mathematics', 4, 3, 5, 3, 1, 'Grade', 0],
        ['심화수학', 'Career', 'Math', 'Mathematics', 4, 3, 5, 3, 1, 'Grade', 0],

        // 영어 (English)
        ['공통영어', 'Common', 'English', 'Language', 4, 3, 5, 1, 1, 'Grade', 1],
        ['영어독해와작문', 'General', 'English', 'Language', 4, 3, 5, 2, 1, 'Grade', 0],
        ['영어회화', 'General', 'English', 'Language', 4, 3, 5, 2, 2, 'Grade', 0],
        ['심화영어', 'Career', 'English', 'Language', 4, 3, 5, 3, 1, 'Grade', 0],

        // 과학 (Science)
        ['통합과학', 'Common', 'Science', 'Natural', 4, 3, 5, 1, 1, 'Grade', 1],
        ['과학탐구실험', 'Common', 'Science', 'Natural', 2, 2, 3, 1, 2, 'Grade', 1],
        ['물리학', 'General', 'Science', 'Natural', 4, 3, 5, 2, 1, 'Grade', 0],
        ['화학', 'General', 'Science', 'Natural', 4, 3, 5, 2, 1, 'Grade', 0],
        ['생명과학', 'General', 'Science', 'Natural', 4, 3, 5, 2, 2, 'Grade', 0],
        ['지구과학', 'General', 'Science', 'Natural', 4, 3, 5, 2, 2, 'Grade', 0],
        ['물리학실험', 'Career', 'Science', 'Natural', 3, 2, 4, 3, 1, 'Grade', 0],
        ['화학실험', 'Career', 'Science', 'Natural', 3, 2, 4, 3, 2, 'Grade', 0],
        ['생명과학실험', 'Career', 'Science', 'Natural', 3, 2, 4, 3, 1, 'Grade', 0],

        // 사회 (Social)
        ['통합사회', 'Common', 'Social', 'Social', 4, 3, 5, 1, 1, 'Grade', 1],
        ['한국사', 'Common', 'Social', 'Social', 3, 2, 4, 1, 2, 'Grade', 1],
        ['세계사', 'General', 'Social', 'Social', 4, 3, 5, 2, 1, 'Grade', 0],
        ['동아시아사', 'General', 'Social', 'Social', 4, 3, 5, 2, 2, 'Grade', 0],
        ['정치와법', 'General', 'Social', 'Social', 4, 3, 5, 3, 1, 'Grade', 0],
        ['경제', 'General', 'Social', 'Social', 4, 3, 5, 3, 2, 'Grade', 0],

        // 예술 (Arts)
        ['음악', 'General', 'Arts', 'Arts', 4, 3, 5, 2, 1, 'Grade', 0],
        ['미술', 'General', 'Arts', 'Arts', 4, 3, 5, 2, 1, 'Grade', 0],
        ['연극', 'Career', 'Arts', 'Arts', 4, 3, 5, 3, 1, 'Grade', 0],

        // 체육 (PE)
        ['체육', 'General', 'PE', 'Health', 4, 3, 5, 2, 1, 'Grade', 0],
        ['스포츠생활', 'Career', 'PE', 'Health', 4, 3, 5, 3, 1, 'Grade', 0],

        // 기술가정 (Technology)
        ['기술가정', 'General', 'Technology', 'Practical', 4, 3, 5, 2, 1, 'Grade', 0],
        ['정보', 'General', 'Technology', 'Practical', 4, 3, 5, 2, 2, 'Grade', 0],

        // 제2외국어 (Second Language)
        ['중국어', 'General', 'SecondLang', 'Language', 4, 3, 5, 2, 1, 'Grade', 0],
        ['일본어', 'General', 'SecondLang', 'Language', 4, 3, 5, 2, 1, 'Grade', 0],
        ['독일어', 'General', 'SecondLang', 'Language', 4, 3, 5, 2, 2, 'Grade', 0],
        ['프랑스어', 'General', 'SecondLang', 'Language', 4, 3, 5, 2, 2, 'Grade', 0]
    ];

    // 3. hs_subjects 테이블에 과목 삽입 (올바른 컬럼명 사용)
    $subjectSql = "INSERT IGNORE INTO hs_subjects 
                   (name, type, area, category, base_credits, min_credits, max_credits, 
                    recommended_grade, semester, evaluation_type, is_required, created_at) 
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
    $subjectStmt = $pdo->prepare($subjectSql);

    $insertedCount = 0;
    foreach ($hs_subjects as $subject) {
        list(
            $name,
            $type,
            $area,
            $category,
            $base_credits,
            $min_credits,
            $max_credits,
            $recommended_grade,
            $semester,
            $evaluation_type,
            $is_required
        ) = $subject;

        $result = $subjectStmt->execute([
            $name,
            $type,
            $area,
            $category,
            $base_credits,
            $min_credits,
            $max_credits,
            $recommended_grade,
            $semester,
            $evaluation_type,
            $is_required
        ]);

        if ($result)
            $insertedCount++;
    }

    // 4. 기본 선택 그룹 생성 (hs_subject_groups 테이블)
    $groupSql = "INSERT IGNORE INTO hs_subject_groups 
                 (curriculum_id, group_name, description, grade, semester, 
                  min_selection, max_selection, is_required, display_order, created_at) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
    $groupStmt = $pdo->prepare($groupSql);

    // 2학년 선택 그룹들
    $groups = [
        [$curriculum_id, '2학년 수학 선택', '수학 과목 중 1개 선택', 2, 1, 1, 1, 1, 1],
        [$curriculum_id, '2학년 과학 선택 1', '과학 과목 중 첫 번째 선택', 2, 1, 1, 2, 1, 2],
        [$curriculum_id, '2학년 과학 선택 2', '과학 과목 중 두 번째 선택', 2, 2, 1, 2, 1, 3],
        [$curriculum_id, '2학년 사회 선택', '사회 과목 중 1개 선택', 2, 1, 1, 1, 0, 4],
        [$curriculum_id, '2학년 예술 선택', '예술 과목 중 1개 선택', 2, 1, 1, 1, 0, 5],

        // 3학년 선택 그룹들
        [$curriculum_id, '3학년 심화 수학', '수학 심화 과목 선택', 3, 1, 0, 1, 0, 6],
        [$curriculum_id, '3학년 과학 실험', '과학 실험 과목 선택', 3, 1, 1, 2, 0, 7],
        [$curriculum_id, '3학년 인문 선택', '인문계열 선택 과목', 3, 1, 0, 2, 0, 8],
        [$curriculum_id, '3학년 제2외국어', '제2외국어 과목 선택', 3, 1, 0, 1, 0, 9]
    ];

    $groupCount = 0;
    foreach ($groups as $group) {
        $result = $groupStmt->execute($group);
        if ($result)
            $groupCount++;
    }

    // 커밋
    $pdo->commit();
    // DB에 과목 몇 개인지 확인 (디버깅용)
    $totalSubjectsSql = "SELECT COUNT(*) FROM hs_subjects";
    $cnt = $pdo->query($totalSubjectsSql)->fetchColumn();

    $totalGroupsSql = "SELECT COUNT(*) FROM hs_subject_groups WHERE curriculum_id = ?";
    $stmt = $pdo->prepare($totalGroupsSql);
    $stmt->execute([$curriculum_id]);
    $totalGroups = $stmt->fetchColumn();

    echo json_encode([
        'success' => true,
        'message' => '과목 데이터가 성공적으로 생성되었습니다.',
        'data' => [
            'curriculum_id' => $curriculum_id,
            'school_id' => $school_id,
            'inserted_subjects' => $insertedCount,
            'total_subjects' => $totalSubjects,
            'inserted_groups' => $groupCount,
            'total_groups' => $totalGroups,
            'created_subjects_list' => array_column($hs_subjects, 0)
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