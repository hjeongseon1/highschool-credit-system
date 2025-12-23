<?php
// api/student/list.php - 학생 목록 조회 API (년도/학기 필터링 추가)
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
$school_year = isset($_GET['school_year']) ? intval($_GET['school_year']) : 2025; // 0 → 2025
$semester = isset($_GET['semester']) ? intval($_GET['semester']) : 1; // 0 → 1
$grade = isset($_GET['grade']) ? intval($_GET['grade']) : 0;
$class = isset($_GET['class']) ? intval($_GET['class']) : 0;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// school_id가 없으면 기본값 사용
if ($school_id === 0) {
    if (isset($_SESSION['school_id'])) {
        $school_id = $_SESSION['school_id'];
    } else {
        $school_id = 1; // 기본값
    }
}

error_log("학생 조회: school_id={$school_id}, school_year={$school_year}, semester={$semester}, grade={$grade}, class={$class}, search={$search}");

try {
    $db = getDB();
    
    if ($db === null) {
        // DB 연결이 안 되면 더미 데이터로 응답
        error_log("DB 연결 실패, 더미 데이터 반환");
        
        $dummyStudents = generateDummyStudents($school_year, $semester, $grade);
        
        $response = [
            'success' => true,
            'data' => [
                'students' => $dummyStudents,
                'total_count' => count($dummyStudents),
                'school_id' => $school_id,
                'filters' => [
                    'school_year' => $school_year,
                    'semester' => $semester,
                    'grade' => $grade
                ],
                'statistics' => [
                    'total_students' => count($dummyStudents),
                    'avg_credits' => 41, // 창체 6학점 포함해서 계산
                    'graduation_ready' => 0,
                    'needs_counseling' => count($dummyStudents)
                ]
            ],
            'message' => 'DB 연결 실패로 더미 데이터 반환 (' . count($dummyStudents) . '명)',
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    // 먼저 students 테이블 구조 확인
    try {
        $columnsSql = "SHOW COLUMNS FROM students";
        $columnsStmt = $db->prepare($columnsSql);
        $columnsStmt->execute();
        $columns = $columnsStmt->fetchAll(PDO::FETCH_ASSOC);
        $availableColumns = array_column($columns, 'Field');
        error_log("students 테이블 컬럼: " . implode(', ', $availableColumns));
    } catch (Exception $e) {
        error_log("students 테이블이 존재하지 않음: " . $e->getMessage());
        throw new Exception("students 테이블이 존재하지 않습니다.");
    }
    
    // 년도/학기 조건이 있으면 student_subjects 테이블과 조인해서 필터링
    if ($school_year > 0 || $semester > 0) {
        // 년도/학기별 필터링을 위한 쿼리 (수정됨)
        $sql = "SELECT s.*, 
                       COUNT(DISTINCT ss.id) as total_subjects,
                       SUM(ss.credits) as total_credits,
                       SUM(CASE WHEN ss.is_creative = 0 THEN ss.credits ELSE 0 END) as subject_credits,
                       SUM(CASE WHEN ss.is_creative = 1 THEN ss.credits ELSE 0 END) as creative_credits
                FROM students s 
                INNER JOIN student_subjects ss ON s.id = ss.student_id 
                WHERE s.school_id = ?";
        
        $params = [$school_id];
        
        // 년도/학기 조건 추가
        if ($school_year > 0) {
            $sql .= " AND ss.school_year = ?";
            $params[] = $school_year;
        }
        
        if ($semester > 0) {
            $sql .= " AND ss.semester = ?";
            $params[] = $semester;
        }
        
        if ($grade > 0) {
            $sql .= " AND ss.grade = ?";
            $params[] = $grade;
        }
        
    } else {
        // 전체 조회 (기존 쿼리)
        $sql = "SELECT s.*, 
                       COUNT(ss.id) as total_subjects,
                       SUM(ss.credits) as total_credits,
                       SUM(CASE WHEN ss.is_creative = 0 THEN ss.credits ELSE 0 END) as subject_credits,
                       SUM(CASE WHEN ss.is_creative = 1 THEN ss.credits ELSE 0 END) as creative_credits
                FROM students s 
                LEFT JOIN student_subjects ss ON s.id = ss.student_id 
                WHERE s.school_id = ?";
        
        $params = [$school_id];
        
        if ($grade > 0) {
            $sql .= " AND s.grade = ?";
            $params[] = $grade;
        }
    }
    
    // 반 필터 조건 추가
    if ($class > 0) {
        $sql .= " AND s.class = ?";
        $params[] = $class;
    }
    
    // 검색 조건 추가
    if (!empty($search)) {
        $sql .= " AND (s.name LIKE ? OR s.student_id LIKE ?)";
        $params[] = "%{$search}%";
        $params[] = "%{$search}%";
    }
    
    $sql .= " GROUP BY s.id ORDER BY s.grade, s.class, s.number";
    
    error_log("실행할 쿼리: " . $sql);
    error_log("파라미터: " . implode(', ', $params));
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    error_log("조회된 학생 수: " . count($students));
    
    // 각 학생의 수강 과목 정보 조회 (년도/학기 조건 추가)
    $studentsWithSubjects = [];
    foreach ($students as $student) {
        // 과목 정보 조회 - 년도/학기 조건 추가
        $subjectSql = "SELECT subject_name, credits, grade, semester, school_year, is_creative 
                       FROM student_subjects 
                       WHERE student_id = ?";
        $subjectParams = [$student['id']];
        
        // 년도/학기 조건이 있으면 과목 조회에도 적용
        if ($school_year > 0) {
            $subjectSql .= " AND school_year = ?";
            $subjectParams[] = $school_year;
        }
        
        if ($semester > 0) {
            $subjectSql .= " AND semester = ?";
            $subjectParams[] = $semester;
        }
        
        if ($grade > 0) {
            $subjectSql .= " AND grade = ?";
            $subjectParams[] = $grade;
        }
        
        $subjectSql .= " ORDER BY subject_name";
        
        $subjectStmt = $db->prepare($subjectSql);
        $subjectStmt->execute($subjectParams);
        $subjects = $subjectStmt->fetchAll(PDO::FETCH_ASSOC);
        
        // 학생 정보에 과목 정보 추가
        $studentData = [
            'id' => $student['id'],
            'student_id' => $student['student_id'],
            'name' => $student['name'],
            'grade' => intval($student['grade']),
            'class' => intval($student['class']),
            'number' => intval($student['number']),
            'department' => $student['department'] ?? '',
            'total_subjects' => intval($student['total_subjects'] ?? 0),
            'total_credits' => intval($student['total_credits'] ?? 0),
            'subject_credits' => intval($student['subject_credits'] ?? 0),
            'creative_credits' => intval($student['creative_credits'] ?? 0),
            'subjects' => $subjects
        ];
        
        $studentsWithSubjects[] = $studentData;
    }
    
    // 통계 계산 (창체 6학점 기본 포함)
    $totalStudents = count($studentsWithSubjects);
    
    if ($totalStudents > 0) {
        // 창체 6학점을 기본으로 포함해서 평균 계산
        $totalCreditsSum = array_sum(array_map(function($s) {
            return $s['total_credits'] + 6; // 창체 6학점 추가
        }, $studentsWithSubjects));
        
        $avgCredits = round($totalCreditsSum / $totalStudents);
        
        $graduationReady = count(array_filter($studentsWithSubjects, function($s) {
            return ($s['total_credits'] + 6) >= 192; // 창체 6학점 포함해서 192학점 체크
        }));
        
        $needsCounseling = count(array_filter($studentsWithSubjects, function($s) {
            return ($s['total_credits'] + 6) < 150; // 창체 6학점 포함해서 150학점 미만
        }));
    } else {
        $avgCredits = 0;
        $graduationReady = 0;
        $needsCounseling = 0;
    }
    
    // 성공 응답
    $response = [
        'success' => true,
        'data' => [
            'students' => $studentsWithSubjects,
            'total_count' => $totalStudents,
            'school_id' => $school_id,
            'filters' => [
                'school_year' => $school_year,
                'semester' => $semester,
                'grade' => $grade,
                'class' => $class,
                'search' => $search
            ],
            'statistics' => [
                'total_students' => $totalStudents,
                'avg_credits' => $avgCredits,
                'graduation_ready' => $graduationReady,
                'needs_counseling' => $needsCounseling
            ]
        ],
        'message' => "학생 목록 조회 성공 ({$totalStudents}명)" . 
                    ($school_year ? " - {$school_year}학년도" : "") .
                    ($semester ? " {$semester}학기" : "") .
                    ($grade ? " {$grade}학년" : ""),
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    error_log("학생 목록 API 호출 성공: {$totalStudents}명 반환");
    
} catch (Exception $e) {
    error_log("학생 목록 API 오류: " . $e->getMessage());
    error_log("오류 위치: " . $e->getFile() . ":" . $e->getLine());
    
    // DB 연결 실패나 테이블 없을 때 더미 데이터 반환
    $dummyStudents = generateDummyStudents($school_year, $semester, $grade);
    
    $response = [
        'success' => true,
        'data' => [
            'students' => $dummyStudents,
            'total_count' => count($dummyStudents),
            'school_id' => $school_id,
            'filters' => [
                'school_year' => $school_year,
                'semester' => $semester,
                'grade' => $grade
            ],
            'statistics' => [
                'total_students' => count($dummyStudents),
                'avg_credits' => 41, // 창체 6학점 포함
                'graduation_ready' => 0,
                'needs_counseling' => count($dummyStudents)
            ]
        ],
        'message' => 'DB 오류로 더미 데이터 반환: ' . $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
}

// 더미 데이터 생성 함수 (년도/학기 필터링 적용)
function generateDummyStudents($school_year = 0, $semester = 0, $target_grade = 0) {
    $names = ['고서원', '권보경', '김나경', '김단아', '김지우', '문라희', '백수빈', '우예림', '김민준', '이서준', 
              '이지안', '박서연', '최민혁', '한소영', '임태윤', '조현우', '신유진', '강도현', '송하은', '윤준서'];
    
    $subjects = [
        ['subject_name' => '공통국어1', 'credits' => 4, 'is_creative' => 0],
        ['subject_name' => '공통수학1', 'credits' => 4, 'is_creative' => 0],
        ['subject_name' => '공통영어1', 'credits' => 3, 'is_creative' => 0],
        ['subject_name' => '통합사회1', 'credits' => 4, 'is_creative' => 0],
        ['subject_name' => '한국사1', 'credits' => 3, 'is_creative' => 0],
        ['subject_name' => '통합과학1', 'credits' => 4, 'is_creative' => 0],
        ['subject_name' => '과학탐구실험1', 'credits' => 1, 'is_creative' => 0],
        ['subject_name' => '체육1', 'credits' => 2, 'is_creative' => 0],
        ['subject_name' => '미술', 'credits' => 2, 'is_creative' => 0],
        ['subject_name' => '음악', 'credits' => 2, 'is_creative' => 0],
        ['subject_name' => '기술·가정', 'credits' => 3, 'is_creative' => 0],
        ['subject_name' => '정보', 'credits' => 3, 'is_creative' => 0]
    ];
    
    $students = [];
    $studentId = 1;
    
    // 년도/학기 필터링이 있으면 해당하는 학생만 생성
    $grades = $target_grade > 0 ? [$target_grade] : [1, 2, 3];
    
    foreach ($grades as $grade) {
        // 2026학년도에는 1학년만 있다고 가정
        if ($school_year == 2026 && $grade > 1) {
            continue;
        }
        
        $classCount = ($grade == 1) ? 11 : 8;
        
        for ($class = 1; $class <= $classCount; $class++) {
            $studentsPerClass = ($grade == 1 && $class <= 5) ? 25 : 24;
            
            for ($number = 1; $number <= $studentsPerClass; $number++) {
                $student_id = sprintf("%d%02d%02d", $grade, $class, $number);
                $name = $names[array_rand($names)];
                
                // 년도/학기별로 다른 과목 제공
                $currentSubjects = $subjects;
                
                // 2026학년도 1학기에는 1학기 과목만
                if ($school_year == 2026 && $semester == 1) {
                    $currentSubjects = array_filter($subjects, function($subject) {
                        return strpos($subject['subject_name'], '1') !== false || 
                               !in_array($subject['subject_name'], ['한국사1', '통합사회1', '통합과학1']);
                    });
                }
                
                $subjectCredits = array_sum(array_filter(array_column($currentSubjects, 'credits'), function($credits, $index) use ($currentSubjects) {
                    return $currentSubjects[$index]['is_creative'] == 0;
                }, ARRAY_FILTER_USE_BOTH));
                
                $creativeCredits = 0; // 더미 데이터에서는 창체 0으로 (실제로는 6학점 자동 추가)
                
                $students[] = [
                    'id' => $studentId++,
                    'student_id' => $student_id,
                    'name' => $name,
                    'grade' => $grade,
                    'class' => $class,
                    'number' => $number,
                    'department' => '',
                    'total_subjects' => count($currentSubjects),
                    'total_credits' => $subjectCredits,
                    'subject_credits' => $subjectCredits,
                    'creative_credits' => $creativeCredits,
                    'subjects' => $currentSubjects
                ];
            }
        }
    }
    
    return array_slice($students, 0, 50); // 처음 50명만 반환
}