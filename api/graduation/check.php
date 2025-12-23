<?php
// api/graduation/check.php - 개별 학생 졸업 요건 체크 API (실제 DB 구조 반영)
require_once '../config.php';

// GET 파라미터 확인
$student_id = isset($_GET['student_id']) ? $_GET['student_id'] : '';
$school_id = isset($_GET['school_id']) ? (int)$_GET['school_id'] : 0;

if (empty($student_id)) {
    jsonResponse(false, null, 'student_id가 필요합니다.', 400);
}

try {
    $db = getDB();
    if (!$db) {
        jsonResponse(false, null, 'DB 연결 실패', 500);
    }
    
    // 1. 학생 정보 조회 (student_id는 문자열 "10101")
    $stmt = $db->prepare("
        SELECT 
            id,
            student_id,
            name,
            grade,
            class,
            entrance_year
        FROM students
        WHERE student_id = :student_id
        LIMIT 1
    ");
    $stmt->execute(['student_id' => $student_id]);
    $student = $stmt->fetch();
    
    if (!$student) {
        jsonResponse(false, null, '학생을 찾을 수 없습니다.', 404);
    }
    
    $student_db_id = $student['id']; // DB의 숫자 ID
    $entrance_year = $student['entrance_year'] ?? 2025; // NULL이면 2025
    
    // 2. 졸업 요건 조회
    $stmt = $db->prepare("
        SELECT total_credits, common_required, elective_required, creative_required
        FROM graduation_requirements
        WHERE entrance_year = :entrance_year
        LIMIT 1
    ");
    $stmt->execute(['entrance_year' => $entrance_year]);
    $grad_req = $stmt->fetch();
    
    // 기본값
    $required_total = 192;
    $required_course = 174; // 교과 = 총 - 창체
    if ($grad_req) {
        $required_total = (int)$grad_req['total_credits'];
        $required_course = $required_total - (int)$grad_req['creative_required'];
    }
    
    // 3. 교과군별 요건 조회
    $stmt = $db->prepare("
        SELECT area, min_credits
        FROM area_requirements
        WHERE entrance_year = :entrance_year
    ");
    $stmt->execute(['entrance_year' => $entrance_year]);
    $area_reqs = $stmt->fetchAll();
    
    $area_requirements = [];
    $area_name_map = [
        'Korean' => '국어',
        'Math' => '수학',
        'English' => '영어',
        'Social' => '사회',
        'Science' => '과학',
        'PE' => '체육',
        'Arts' => '예술',
        'Technology' => '기술가정/제2외국어'
    ];
    
    foreach ($area_reqs as $req) {
        $area_code = $req['area'];
        $area_name = $area_name_map[$area_code] ?? $area_code;
        $area_requirements[$area_code] = [
            'name' => $area_name,
            'required' => (int)$req['min_credits']
        ];
    }
    
    // 기본값 (DB에 없을 경우)
    if (empty($area_requirements)) {
        $area_requirements = [
            'Korean' => ['name' => '국어', 'required' => 10],
            'Math' => ['name' => '수학', 'required' => 10],
            'English' => ['name' => '영어', 'required' => 10],
            'Social' => ['name' => '사회', 'required' => 10],
            'Science' => ['name' => '과학', 'required' => 12],
            'PE' => ['name' => '체육', 'required' => 10],
            'Arts' => ['name' => '예술', 'required' => 10],
            'Technology' => ['name' => '기술가정/제2외국어', 'required' => 16]
        ];
    }
    
    // 4. 학생의 수강 과목 조회 (student_subjects에서)
    $stmt = $db->prepare("
        SELECT 
            subject_name,
            credits,
            is_passed
        FROM student_subjects
        WHERE student_id = :student_id
          AND is_creative = 0
    ");
    $stmt->execute(['student_id' => $student_db_id]);
    $student_subjects = $stmt->fetchAll();
    
    // 5. 각 과목의 area 찾기 (subjects 테이블에서)
    $area_credits = [];
    foreach (array_keys($area_requirements) as $area) {
        $area_credits[$area] = 0;
    }
    
    $total_earned = 0;
    
    foreach ($student_subjects as $ss) {
        $subject_name = $ss['subject_name'];
        $credits = (int)$ss['credits'];
        $is_passed = (int)$ss['is_passed'];
        
        // ✅ 선택한 과목은 모두 계산 (is_passed 무시)
        $total_earned += $credits;
        
        // ✅ 과목명으로 area 추론 (subjects 테이블 매칭 안 됨)
        $area = null;
        
        // 과목명에서 교과군 판별
        if (preg_match('/(국어|문학|화법|작문|독서)/u', $subject_name)) {
            $area = 'Korean';
        } else if (preg_match('/(수학|미적분|기하|확률|통계)/u', $subject_name)) {
            $area = 'Math';
        } else if (preg_match('/(영어|English)/u', $subject_name)) {
            $area = 'English';
        } else if (preg_match('/(사회|역사|지리|도덕|윤리|한국사|세계사|동아시아|경제|정치|법|사회문화)/u', $subject_name)) {
            $area = 'Social';
        } else if (preg_match('/(과학|물리|화학|생명|지구|생물|통합과학)/u', $subject_name)) {
            $area = 'Science';
        } else if (preg_match('/(체육|운동|스포츠)/u', $subject_name)) {
            $area = 'PE';
        } else if (preg_match('/(음악|미술|예술)/u', $subject_name)) {
            $area = 'Arts';
        } else if (preg_match('/(기술|가정|정보|제2외국어|중국어|일본어|프랑스어|독일어|스페인어|한문|교양|철학|논리|심리|교육|보건|진로)/u', $subject_name)) {
            $area = 'Technology';
        }
        
        // area가 있으면 학점 추가
        if ($area && isset($area_credits[$area])) {
            $area_credits[$area] += $credits;
        }
    }
    
    // 6. 졸업 요건 판정
    $total_shortage = max(0, $required_course - $total_earned);
    $total_percentage = $required_course > 0 ? ($total_earned / $required_course * 100) : 0;
    
    $area_results = [];
    $insufficient_count = 0;
    $issues = [];
    
    foreach ($area_requirements as $area => $req) {
        $earned = $area_credits[$area] ?? 0;
        $required = $req['required'];
        $shortage = max(0, $required - $earned);
        
        $status = 'completed';
        if ($shortage > 0) {
            $status = 'insufficient';
            $insufficient_count++;
            $issues[] = "{$req['name']} {$shortage}학점 부족";
        }
        
        $area_results[] = [
            'area' => $area,
            'name' => $req['name'],
            'earned' => $earned,
            'required' => $required,
            'shortage' => $shortage,
            'status' => $status,
            'percentage' => $required > 0 ? round($earned / $required * 100, 1) : 100
        ];
    }
    
    // 전체 상태 판정
    if ($total_shortage == 0 && $insufficient_count == 0) {
        $status = 'ready';
    } else if ($insufficient_count <= 2) {
        $status = 'warning';
    } else {
        $status = 'at_risk';
    }
    
    if ($total_shortage > 0 && empty($issues)) {
        $issues[] = "총 {$total_shortage}학점 부족";
    }
    
    // 7. 응답 데이터 구성
    $response_data = [
        'student' => [
            'id' => $student['student_id'],
            'name' => $student['name'],
            'grade' => (int)$student['grade'],
            'class' => (int)$student['class'],
            'entrance_year' => $entrance_year
        ],
        'total_credits' => [
            'earned' => $total_earned,
            'required' => $required_course,
            'shortage' => $total_shortage,
            'percentage' => round($total_percentage, 1)
        ],
        'area_credits' => $area_results,
        'status' => $status,
        'issues' => $issues
    ];
    
    jsonResponse(true, $response_data, '졸업 요건 체크 완료');
    
} catch (Exception $e) {
    error_log("졸업 요건 체크 오류: " . $e->getMessage());
    jsonResponse(false, null, '졸업 요건 체크 중 오류가 발생했습니다: ' . $e->getMessage(), 500);
}