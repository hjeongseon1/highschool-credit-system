<?php
// api/student/submission_status.php - 학생 제출 상태 조회 API (수정 버전)
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config.php';

// GET 파라미터 확인 (더 관대하게 처리)
$student_id = $_GET['student_id'] ?? '';
$school_id = isset($_GET['school_id']) ? intval($_GET['school_id']) : 0;

// 디버깅 정보 로그
error_log("제출 상태 API 호출: student_id=" . $student_id . ", school_id=" . $school_id);
error_log("전체 GET 파라미터: " . json_encode($_GET));

// school_id가 없으면 기본값 사용 (세션에서 확인)
if ($school_id === 0) {
    // 세션에서 school_id 확인
    if (isset($_SESSION['school_id'])) {
        $school_id = $_SESSION['school_id'];
        error_log("세션에서 school_id 가져옴: " . $school_id);
    } else {
        // 기본값으로 1 사용 (개발/테스트용)
        $school_id = 1;
        error_log("기본 school_id 사용: 1");
    }
}

// student_id는 필수
if (empty($student_id)) {
    http_response_code(400);
    echo json_encode([
        'Success' => false,
        'Data' => null,
        'Message' => '학번(student_id)이 필요합니다.',
        'debug_info' => [
            'received_params' => $_GET,
            'school_id' => $school_id,
            'student_id' => $student_id
        ],
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $db = getDB();
    
    // 학생 정보 조회
    $studentSql = "SELECT id, name, grade FROM hs_students WHERE school_id = ? AND student_id = ?";
    $studentStmt = $db->prepare($studentSql);
    $studentStmt->execute([$school_id, $student_id]);
    $student = $studentStmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$student) {
        // 학생이 없는 경우 더 자세한 정보 제공
        echo json_encode([
            'Success' => false,
            'Data' => null,
            'Message' => '해당 학생을 찾을 수 없습니다.',
            'debug_info' => [
                'school_id' => $school_id,
                'student_id' => $student_id,
                'suggestion' => '학번과 학교를 다시 확인해주세요.'
            ],
            'timestamp' => date('Y-m-d H:i:s')
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    // 활성 교육과정 조회
    $curriculumSql = "SELECT id, name, target_year FROM hs_curriculums WHERE school_id = ? AND is_active = 1";
    $curriculumStmt = $db->prepare($curriculumSql);
    $curriculumStmt->execute([$school_id]);
    $curriculum = $curriculumStmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$curriculum) {
        // 교육과정이 없어도 기본 응답 제공
        echo json_encode([
            'Success' => true,
            'Data' => [
                'student_id' => $student_id,
                'student_name' => $student['name'],
                'grade' => intval($student['grade']),
                'curriculum_name' => '교육과정 설정 필요',
                'curriculum_target_year' => date('Y'),
                'submission_status' => 'not_started',
                'is_submitted' => false,
                'is_finalized' => false,
                'submission_date' => null,
                'selected_subjects_count' => 0,
                'required_groups_count' => 0,
                'deadline_date' => null,
                'is_overdue' => false,
                'selected_subjects' => [],
                'notes' => '교육과정이 설정되지 않았습니다.',
                'can_edit' => false,
                'last_updated' => null
            ],
            'Message' => '학생 정보는 확인되었으나 활성 교육과정이 없습니다.',
            'timestamp' => date('Y-m-d H:i:s')
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    // 학생의 선택 제출 상태 조회
    $selectionSql = "SELECT ss.*, 
                            COUNT(ssd.id) as selected_count,
                            ss.created_at as submission_date,
                            ss.is_finalized
                     FROM hs_student_selections ss 
                     LEFT JOIN hs_student_selection_details ssd ON ss.id = ssd.selection_id 
                     WHERE ss.student_id = ? AND ss.curriculum_id = ?
                     GROUP BY ss.id 
                     ORDER BY ss.created_at DESC 
                     LIMIT 1";
    
    $selectionStmt = $db->prepare($selectionSql);
    $selectionStmt->execute([$student['id'], $curriculum['id']]);
    $selection = $selectionStmt->fetch(PDO::FETCH_ASSOC);
    
    // 필요한 선택 그룹 수 계산
    $requiredGroupsSql = "SELECT COUNT(*) as total_groups 
                          FROM hs_subject_groups 
                          WHERE curriculum_id = ? AND grade <= ? AND is_required = 1";
    $requiredGroupsStmt = $db->prepare($requiredGroupsSql);
    $requiredGroupsStmt->execute([$curriculum['id'], $student['grade']]);
    $requiredGroups = $requiredGroupsStmt->fetch(PDO::FETCH_ASSOC);
    
    // 선택 상세 정보 조회 (제출된 경우)
    $selectedSubjects = [];
    if ($selection) {
        $detailsSql = "SELECT ssd.*, s.name as subject_name, s.credits, sg.group_name
                       FROM hs_student_selection_details ssd
                       JOIN hs_subjects s ON ssd.subject_id = s.id
                       JOIN hs_subject_groups sg ON ssd.group_id = sg.id
                       WHERE ssd.selection_id = ?
                       ORDER BY sg.grade, sg.display_order";
        
        $detailsStmt = $db->prepare($detailsSql);
        $detailsStmt->execute([$selection['id']]);
        $selectedSubjects = $detailsStmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // 제출 마감일 확인 (설정된 경우)
    $deadlineSql = "SELECT deadline_date FROM curriculum_deadlines 
                    WHERE curriculum_id = ? AND student_grade = ? 
                    ORDER BY deadline_date DESC LIMIT 1";
    $deadlineStmt = $db->prepare($deadlineSql);
    $deadlineStmt->execute([$curriculum['id'], $student['grade']]);
    $deadline = $deadlineStmt->fetch(PDO::FETCH_ASSOC);
    
    // 상태 결정
    $status = 'not_started'; // not_started, in_progress, submitted, finalized, overdue
    
    if (!$selection) {
        $status = 'not_started';
    } elseif ($selection['is_finalized']) {
        $status = 'finalized';
    } elseif ($selection['selected_count'] > 0) {
        $status = 'submitted';
    } else {
        $status = 'in_progress';
    }
    
    // 마감일 지났는지 확인
    if ($deadline && strtotime($deadline['deadline_date']) < time() && $status !== 'finalized') {
        $status = 'overdue';
    }
    
    // C# 모델에 맞는 형식으로 반환
    $submissionStatus = [
        'student_id' => $student_id,
        'student_name' => $student['name'],
        'grade' => intval($student['grade']),
        'curriculum_name' => $curriculum['name'],
        'curriculum_target_year' => intval($curriculum['target_year']),
        'submission_status' => $status,
        'is_submitted' => !empty($selection),
        'is_finalized' => $selection ? boolval($selection['is_finalized']) : false,
        'submission_date' => $selection ? $selection['submission_date'] : null,
        'selected_subjects_count' => $selection ? intval($selection['selected_count']) : 0,
        'required_groups_count' => intval($requiredGroups['total_groups']),
        'deadline_date' => $deadline ? $deadline['deadline_date'] : null,
        'is_overdue' => $status === 'overdue',
        'selected_subjects' => array_map(function($subject) {
            return [
                'group_name' => $subject['group_name'],
                'subject_name' => $subject['subject_name'],
                'credits' => intval($subject['credits'])
            ];
        }, $selectedSubjects),
        'notes' => $selection ? $selection['notes'] : '',
        'can_edit' => $status !== 'finalized' && $status !== 'overdue',
        'last_updated' => $selection ? $selection['submission_date'] : null
    ];
    
    echo json_encode([
        'Success' => true,
        'Data' => $submissionStatus,
        'Message' => '제출 상태 조회 완료',
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    error_log("제출 상태 조회 오류: " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'Success' => false,
        'Data' => null,
        'Message' => '제출 상태 조회 중 오류가 발생했습니다.',
        'error_details' => $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_UNESCAPED_UNICODE);
}
?>