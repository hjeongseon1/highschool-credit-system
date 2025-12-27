<?php
// 파일 위치: api/simulation/verify.php
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', 0);
error_reporting(E_ALL);

require_once '../config.php';

try {
    $db = getDB();
    
    // 1. 입력값 받기
    $input = json_decode(file_get_contents('php://input'), true);
    // GET 요청이면 URL 파라미터, POST 요청이면 Body 파라미터 사용
    $student_id = $_GET['student_id'] ?? $input['student_id'] ?? '';
    $selected_subjects = $input['subjects'] ?? []; 
    $school_id = function_exists('getSchoolId') ? getSchoolId() : 1;

    // ★ [중요] 시뮬레이션 모드(POST)인지 확인
    // POST(저장 전 계산)일 때는 DB에서 2,3학년 데이터를 가져오지 않고 화면 데이터만 믿습니다.
    $is_simulation_mode = ($_SERVER['REQUEST_METHOD'] === 'POST');

    // 2. [설정] 영역 이름 & 졸업 요건 (기존과 동일)
    $area_names = [
        'Korean' => '국어', 'Math' => '수학', 'English' => '영어', 
        'Social' => '사회(역사/도덕)', 'History' => '한국사', 'Science' => '과학', 
        'Physical' => '체육', 'Arts' => '예술', 'Technology' => '기술·가정/교양', 
        'Creative' => '창의적 체험활동', 'Language' => '제2외국어/한문', 'Liberal' => '교양'
    ];
    $basic_areas = ['Korean', 'Math', 'English', 'History'];
    $requirements = [
        'Korean' => 10, 'Math' => 10, 'English' => 10, 'Social' => 10, 
        'Science' => 12, 'Physical' => 10, 'Arts' => 10, 'Technology' => 16, 'Creative' => 18
    ];

    $earned = array_fill_keys(array_keys($requirements), 0);
    $total_credits = 0; 

    // 창의적 체험활동 자동 계산
    $stmt_grade = $db->prepare("SELECT grade FROM hs_students WHERE student_id = ?");
    $stmt_grade->execute([$student_id]);
    $stu_grade = $stmt_grade->fetchColumn() ?: 2; 
    $auto_creative = min($stu_grade * 6, 18);
    $earned['Creative'] = $auto_creative;
    $total_credits += $auto_creative;

    $basic_credits_sum = 0;
    $current_subjects_response = [];
    $processed_subjects = []; 

    // =========================================================
    // 4. [과거] DB 이수 내역 불러오기
    // =========================================================
    try {
        // ★ [핵심 수정] 
        // 시뮬레이션 모드(POST)라면: "1학년 과목"만 DB에서 가져옵니다. (2,3학년은 화면 데이터 사용)
        // 초기 로딩(GET)이라면: "전체 학년"을 DB에서 가져옵니다.
        $grade_condition = $is_simulation_mode ? "AND h.grade = 1" : "";

        $hist_sql = "
            SELECT h.id, h.subject_name, h.credits, h.grade, h.semester, s.area 
            FROM student_hs_subjects h
            LEFT JOIN hs_subjects s ON h.subject_name = s.name AND s.school_id = ?
            WHERE h.student_id = ? $grade_condition
        ";

        $id_stmt = $db->prepare("SELECT id FROM hs_students WHERE student_id = ? OR id = ?");
        $id_stmt->execute([$student_id, $student_id]);
        $real_stu = $id_stmt->fetch(PDO::FETCH_ASSOC);
        $real_db_id = $real_stu ? $real_stu['id'] : 0;

        $stmt = $db->prepare($hist_sql);
        $stmt->execute([$school_id, $real_db_id]);
        $history = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($history as $rec) {
            $credit = (int)$rec['credits'];
            $area = $rec['area'] ?? 'Technology';
            $name = $rec['subject_name'];

            $processed_subjects[] = $name;

            // 초기 로딩(GET)일 때만 상세 내역을 반환 데이터에 포함
            if (!$is_simulation_mode) {
                $current_subjects_response[] = [
                    'subject_name' => $name,
                    'credits' => $credit,
                    'area_name' => $area_names[$area] ?? $area,
                    'grade' => $rec['grade'],         
                    'semester' => $rec['semester']    
                ];
            }

            if (in_array($area, $basic_areas)) $basic_credits_sum += $credit;

            $check_area = $area;
            if ($area == 'Language' || $area == 'Liberal') $check_area = 'Technology';
            if ($area == 'History') $check_area = 'Social';

            if (isset($earned[$check_area])) $earned[$check_area] += $credit;
            else $earned['Technology'] += $credit;
            
            $total_credits += $credit;
        }
    } catch (Exception $e) {}

    // =========================================================
    // 5. [현재] 시뮬레이션 선택 과목 합산 (화면 데이터)
    // =========================================================
    if (!empty($selected_subjects)) {
        $placeholders = implode(',', array_fill(0, count($selected_subjects), '?'));
        $sql = "SELECT name, area, base_credits as credits 
                FROM hs_subjects 
                WHERE school_id = ? AND name IN ($placeholders)";
        
        $params = array_merge([$school_id], $selected_subjects);
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $sim_info = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($sim_info as $sub) {
            $name = $sub['name'];

            // 1학년 과목 등 이미 DB에서 처리된 건 중복 계산 방지
            if (in_array($name, $processed_subjects)) continue; 

            $credit = (int)($sub['credits'] ?? 4);
            $area = $sub['area'] ?? 'Technology';
            
            if (in_array($area, $basic_areas)) $basic_credits_sum += $credit;

            $check_area = $area;
            if ($area == 'Language' || $area == 'Liberal') $check_area = 'Technology';
            if ($area == 'History') $check_area = 'Social';

            if (isset($earned[$check_area])) $earned[$check_area] += $credit;
            else $earned['Technology'] += $credit;

            $total_credits += $credit;
            
            $current_subjects_response[] = [
                'subject_name' => $name,
                'credits' => $credit,
                'area_name' => $area_names[$area] ?? $area
            ];
        }
    }

    // 6. 결과 정리 (기존과 동일)
    $subject_total_credits = $total_credits - ($earned['Creative'] ?? 0);
    $is_basic_exceeded = false;
    $basic_ratio = 0;

    if ($subject_total_credits > 0) {
        $basic_ratio = ($basic_credits_sum / $subject_total_credits) * 100;
        if ($basic_ratio > 50) $is_basic_exceeded = true;
    }

    $area_stats = [];
    $all_satisfied = true;
    foreach ($requirements as $key => $req_score) {
        $my_score = $earned[$key];
        $is_sat = ($my_score >= $req_score);
        if ($key !== 'Creative' && !$is_sat) $all_satisfied = false;

        $area_stats[] = [
            'name' => $area_names[$key] ?? $key, 
            'code' => $key,
            'earned' => $my_score,
            'required' => $req_score,
            'is_satisfied' => $is_sat
        ];
    }

    $is_passed = ($total_credits >= 192) && $all_satisfied && !$is_basic_exceeded;

    echo json_encode([
        'success' => true,
        'data' => [
            'total_credits' => $total_credits,
            'required_credits' => 192,
            'is_passed' => $is_passed,
            'areas' => $area_stats,
            'current_subjects' => $current_subjects_response,
            'basic_check' => [
                'current_ratio' => round($basic_ratio, 1),
                'is_exceeded' => $is_basic_exceeded,
                'message' => $is_basic_exceeded 
                    ? "주의: 기초 교과가 50%를 초과했습니다. ({$basic_ratio}%)" 
                    : "기초 교과 비율 정상"
            ]
        ]
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>