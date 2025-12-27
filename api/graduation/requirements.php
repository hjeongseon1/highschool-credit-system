<?php
// api/graduation/requirements.php - 졸업 요건 조회 API (실제 DB 구조 반영)
require_once '../config.php';

// GET 파라미터 확인
$school_id = isset($_GET['school_id']) ? (int)$_GET['school_id'] : 0;
$entrance_year = isset($_GET['entrance_year']) ? (int)$_GET['entrance_year'] : 2025;

try {
    $db = getDB();
    if (!$db) {
        jsonResponse(false, null, 'DB 연결 실패', 500);
    }
    
    // 1. 전체 졸업 학점 요건 조회
    $stmt = $db->prepare("
        SELECT 
            entrance_year,
            total_credits,
            creative_required
        FROM hs_graduation_requirements
        WHERE entrance_year = :entrance_year
        LIMIT 1
    ");
    $stmt->execute(['entrance_year' => $entrance_year]);
    $graduation_req = $stmt->fetch();
    
    // 기본값 설정
    if (!$graduation_req) {
        $graduation_req = [
            'entrance_year' => $entrance_year,
            'total_credits' => 192,
            'creative_required' => 18
        ];
    }
    
    $total = (int)$graduation_req['total_credits'];
    $creative = (int)$graduation_req['creative_required'];
    $course = $total - $creative; // 교과 학점
    
    // 2. 교과군별 최소 학점 조회
    $stmt = $db->prepare("
        SELECT area, min_credits
        FROM hs_area_requirements
        WHERE entrance_year = :entrance_year
    ");
    $stmt->execute(['entrance_year' => $entrance_year]);
    $area_reqs = $stmt->fetchAll();
    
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
    
    // 3. 교과군별 요건을 객체로 변환
    $areas = [];
    
    if (empty($area_reqs)) {
        // 기본값
        $areas = [
            '국어' => ['code' => 'Korean', 'name' => '국어', 'required' => 10],
            '수학' => ['code' => 'Math', 'name' => '수학', 'required' => 10],
            '영어' => ['code' => 'English', 'name' => '영어', 'required' => 10],
            '사회' => ['code' => 'Social', 'name' => '사회', 'required' => 10],
            '과학' => ['code' => 'Science', 'name' => '과학', 'required' => 12],
            '체육' => ['code' => 'PE', 'name' => '체육', 'required' => 10],
            '예술' => ['code' => 'Arts', 'name' => '예술', 'required' => 10],
            '기술가정/제2외국어' => ['code' => 'Technology', 'name' => '기술가정/제2외국어', 'required' => 16]
        ];
    } else {
        foreach ($area_reqs as $area) {
            $area_code = $area['area'];
            $area_name = $area_name_map[$area_code] ?? $area_code;
            
            $areas[$area_name] = [
                'code' => $area_code,
                'name' => $area_name,
                'required' => (int)$area['min_credits']
            ];
        }
    }
    
    // 4. 응답 데이터 구성
    $response_data = [
        'entrance_year' => $entrance_year,
        'total_credits' => $total,
        'course_credits' => $course,
        'creative_credits' => $creative,
        'areas' => $areas
    ];
    
    jsonResponse(true, $response_data, '졸업 요건 조회 성공');
    
} catch (Exception $e) {
    error_log("졸업 요건 조회 오류: " . $e->getMessage());
    jsonResponse(false, null, '졸업 요건 조회 중 오류가 발생했습니다: ' . $e->getMessage(), 500);
}