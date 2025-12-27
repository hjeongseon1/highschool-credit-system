<?php
// api/curriculum/add_test_data.php - 테스트용 교육과정 데이터 생성
require_once '../config.php';

// 실행 확인
if (!isset($_GET['confirm']) || $_GET['confirm'] !== 'yes') {
    die("URL에 ?confirm=yes 를 추가하여 실행하세요. (예: add_test_data.php?confirm=yes&school_id=2)");
}

$school_id = isset($_GET['school_id']) ? (int)$_GET['school_id'] : 2; // 기본값: 우성고등학교

try {
    $pdo = getDB();
    if ($pdo === null) {
        jsonResponse(false, null, '데이터베이스 연결 실패', 500);
    }
    
    $pdo->beginTransaction();
    
    // 테스트 그룹 데이터
    $test_groups = [
        // 2학년 그룹들
        [
            'grade' => 2,
            'group_name' => '2학년 국어 선택',
            'description' => '2학년 국어 일반선택 과목',
            'semester' => 1,
            'min_selection' => 1,
            'max_selection' => 2,
            'is_required' => 1,
            'hs_subjects' => ['화법과 언어', '독서와 작문', '문학']
        ],
        [
            'grade' => 2,
            'group_name' => '2학년 수학 선택',
            'description' => '2학년 수학 일반선택 과목',
            'semester' => 1,
            'min_selection' => 1,
            'max_selection' => 2,
            'is_required' => 1,
            'hs_subjects' => ['대수', '미적분Ⅰ', '확률과 통계']
        ],
        [
            'grade' => 2,
            'group_name' => '2학년 영어 선택',
            'description' => '2학년 영어 일반선택 과목',
            'semester' => 1,
            'min_selection' => 1,
            'max_selection' => 1,
            'is_required' => 1,
            'hs_subjects' => ['영어Ⅰ', '영어Ⅱ', '영어 독해와 작문']
        ],
        [
            'grade' => 2,
            'group_name' => '2학년 사회 선택',
            'description' => '2학년 사회 일반선택 과목',
            'semester' => 1,
            'min_selection' => 1,
            'max_selection' => 2,
            'is_required' => 1,
            'hs_subjects' => ['세계시민과 지리', '세계사', '사회와 문화', '현대사회와 윤리']
        ],
        [
            'grade' => 2,
            'group_name' => '2학년 과학 선택',
            'description' => '2학년 과학 일반선택 과목',
            'semester' => 1,
            'min_selection' => 2,
            'max_selection' => 3,
            'is_required' => 1,
            'hs_subjects' => ['물리학', '화학', '생명과학', '지구과학']
        ],
        
        // 3학년 그룹들
        [
            'grade' => 3,
            'group_name' => '3학년 진로선택 A',
            'description' => '3학년 진로선택 과목 그룹 A',
            'semester' => 1,
            'min_selection' => 2,
            'max_selection' => 3,
            'is_required' => 1,
            'hs_subjects' => ['기하', '미적분Ⅱ', '경제 수학', '물질과 에너지', '역학과 에너지', '세포와 물질대사']
        ],
        [
            'grade' => 3,
            'group_name' => '3학년 진로선택 B',
            'description' => '3학년 진로선택 과목 그룹 B',
            'semester' => 1,
            'min_selection' => 1,
            'max_selection' => 2,
            'is_required' => 1,
            'hs_subjects' => ['주제 탐구 독서', '문학과 영상', '영미 문학 읽기', '심화 영어']
        ],
        [
            'grade' => 3,
            'group_name' => '3학년 진로선택 C',
            'description' => '3학년 진로선택 과목 그룹 C',
            'semester' => 1,
            'min_selection' => 1,
            'max_selection' => 2,
            'is_required' => 1,
            'hs_subjects' => ['한국지리 탐구', '정치', '경제', '법과 사회', '윤리와 사상']
        ]
    ];
    
    $created_groups = 0;
    $created_subjects = 0;
    
    foreach ($test_groups as $group_data) {
        // 그룹 생성
        $stmt = $pdo->prepare("
            INSERT INTO hs_curriculum_groups 
            (grade, group_name, description, semester, min_selection, max_selection, 
             is_required, target_track, school_id, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, '전체', ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
        ");
        
        $stmt->execute([
            $group_data['grade'],
            $group_data['group_name'],
            $group_data['description'],
            $group_data['semester'],
            $group_data['min_selection'],
            $group_data['max_selection'],
            $group_data['is_required'],
            $school_id
        ]);
        
        $group_id = $pdo->lastInsertId();
        $created_groups++;
        
        // 과목 연결
        $stmt = $pdo->prepare("
            INSERT INTO hs_curriculum_group_subjects (group_id, subject_name, created_at)
            VALUES (?, ?, CURRENT_TIMESTAMP)
        ");
        
        foreach ($group_data['hs_subjects'] as $subject_name) {
            $stmt->execute([$group_id, $subject_name]);
            $created_subjects++;
        }
    }
    
    $pdo->commit();
    
    // 성공 응답
    jsonResponse(true, [
        'school_id' => $school_id,
        'created_groups' => $created_groups,
        'created_subjects' => $created_subjects,
        'groups' => $test_groups
    ], "테스트 데이터 생성 완료: {$created_groups}개 그룹, {$created_subjects}개 과목 연결");
    
} catch (Exception $e) {
    if (isset($pdo)) {
        $pdo->rollBack();
    }
    
    error_log('add_test_data.php 오류: ' . $e->getMessage());
    jsonResponse(false, null, '테스트 데이터 생성 실패: ' . $e->getMessage(), 500);
}
?>