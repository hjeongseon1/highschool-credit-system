<?php
// api/curriculum/save.php - 하드코딩 제거된 완전한 버전

// 설정 파일 포함
require_once '../config.php';

try {
    // POST 요청만 허용
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(false, null, 'POST 요청만 허용됩니다.', 405);
    }
    
    // JSON 데이터 읽기
    $input = file_get_contents('php://input');
    if (empty($input)) {
        jsonResponse(false, null, '요청 데이터가 없습니다.', 400);
    }
    
    $data = json_decode($input, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        jsonResponse(false, null, 'JSON 파싱 오류: ' . json_last_error_msg(), 400);
    }
    
    // 필수 데이터 검증
    if (!isset($data['grade']) || !isset($data['group_name']) || !isset($data['subjects'])) {
        jsonResponse(false, null, '필수 필드 누락: grade, group_name, subjects 필요', 400);
    }
    
    // ✅ 하드코딩 제거 - config.php 함수 사용
    $school_id = getSchoolId();
    
    // 데이터 정리 및 검증
    $group_data = [
        'id' => $data['id'] ?? null,
        'grade' => (int)$data['grade'],
        'group_name' => trim($data['group_name']),
        'description' => trim($data['description'] ?? ''),
        'semester' => (int)($data['semester'] ?? 1),
        'target_track' => $data['target_track'] ?? '전체',
        'min_selection' => (int)($data['min_selection'] ?? 1),
        'max_selection' => (int)($data['max_selection'] ?? 1),
        'is_required' => (int)($data['is_required'] ?? 1),
        'subjects' => is_array($data['subjects']) ? array_filter($data['subjects']) : [],
        'school_id' => $school_id // ✅ 동적으로 설정
    ];
    
    // 기본 검증
    if (empty($group_data['group_name'])) {
        jsonResponse(false, null, '그룹명을 입력해주세요.', 400);
    }
    
    if (count($group_data['subjects']) === 0) {
        jsonResponse(false, null, '최소 1개 이상의 과목을 선택해야 합니다.', 400);
    }
    
    if (!in_array($group_data['grade'], [2, 3])) {
        jsonResponse(false, null, '지원하지 않는 학년입니다. (2학년 또는 3학년만 가능)', 400);
    }
    
    if ($group_data['min_selection'] > $group_data['max_selection']) {
        jsonResponse(false, null, '최소 선택 개수가 최대 선택 개수보다 클 수 없습니다.', 400);
    }
    
    // 데이터베이스 연결
    $pdo = getDB();
    if ($pdo === null) {
        jsonResponse(false, null, '데이터베이스 연결 실패', 500);
    }
    
    // 테이블 존재 확인 및 생성
    try {
        // curriculum_groups 테이블 생성
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS curriculum_groups (
                id INT PRIMARY KEY AUTO_INCREMENT,
                grade INT NOT NULL,
                group_name VARCHAR(100) NOT NULL,
                description TEXT,
                semester INT DEFAULT 1,
                min_selection INT DEFAULT 1,
                max_selection INT DEFAULT 1,
                is_required TINYINT DEFAULT 1,
                target_track VARCHAR(50) DEFAULT '전체',
                school_id INT DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_grade (grade),
                INDEX idx_school (school_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        
        // curriculum_group_subjects 테이블 생성
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS curriculum_group_subjects (
                id INT PRIMARY KEY AUTO_INCREMENT,
                group_id INT NOT NULL,
                subject_name VARCHAR(100) NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_group_id (group_id),
                INDEX idx_subject_name (subject_name)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        
    } catch (PDOException $e) {
        error_log("테이블 생성 오류: " . $e->getMessage());
        // 테이블 생성 실패해도 계속 진행 (이미 존재할 수 있음)
    }
    
    // 트랜잭션 시작
    $pdo->beginTransaction();
    
    $subjects_connected = 0;
    $group_id = null;
    $is_new_group = false;
    $deleted_count = 0;
    
    try {
        // 1. 그룹 저장/업데이트 처리
        if (!empty($group_data['id']) && substr($group_data['id'], 0, 5) !== 'temp_') {
            // 기존 그룹 업데이트 시도
            $stmt = $pdo->prepare("
                UPDATE curriculum_groups 
                SET group_name = ?, description = ?, semester = ?, 
                    min_selection = ?, max_selection = ?, is_required = ?,
                    target_track = ?, updated_at = CURRENT_TIMESTAMP
                WHERE id = ? AND grade = ? AND school_id = ?
            ");
            
            $stmt->execute([
                $group_data['group_name'],
                $group_data['description'],
                $group_data['semester'],
                $group_data['min_selection'],
                $group_data['max_selection'],
                $group_data['is_required'],
                $group_data['target_track'],
                $group_data['id'],
                $group_data['grade'],
                $school_id // ✅ 하드코딩 제거
            ]);
            
            if ($stmt->rowCount() > 0) {
                $group_id = $group_data['id'];
            } else {
                $is_new_group = true;
            }
        } else {
            $is_new_group = true;
        }
        
        // 새 그룹 생성
        if ($is_new_group) {
            // ✅ 중복 이름 체크 - 하드코딩 제거
            $stmt = $pdo->prepare("
                SELECT COUNT(*) FROM curriculum_groups 
                WHERE grade = ? AND group_name = ? AND school_id = ?
            ");
            $stmt->execute([$group_data['grade'], $group_data['group_name'], $school_id]);
            $existing_count = $stmt->fetchColumn();
            
            if ($existing_count > 0) {
                $pdo->rollBack();
                jsonResponse(false, null, "같은 이름의 그룹이 이미 존재합니다: {$group_data['group_name']}", 400);
            }
            
            // ✅ INSERT 쿼리 - 하드코딩 제거
            $stmt = $pdo->prepare("
                INSERT INTO curriculum_groups 
                (grade, group_name, description, semester, min_selection, max_selection, 
                 is_required, target_track, school_id, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
            ");
            
            $stmt->execute([
                $group_data['grade'],
                $group_data['group_name'],
                $group_data['description'],
                $group_data['semester'],
                $group_data['min_selection'],
                $group_data['max_selection'],
                $group_data['is_required'],
                $group_data['target_track'],
                $school_id // ✅ 하드코딩 제거
            ]);
            
            $group_id = $pdo->lastInsertId();
            
            if (!$group_id) {
                throw new Exception('새 그룹 생성 실패');
            }
        }
        
        // 2. 기존 과목 연결 삭제
        $stmt = $pdo->prepare("DELETE FROM curriculum_group_subjects WHERE group_id = ?");
        $stmt->execute([$group_id]);
        $deleted_count = $stmt->rowCount();
        
        // 3. 새 과목 연결 추가
        if (!empty($group_data['subjects'])) {
            $stmt = $pdo->prepare("
                INSERT INTO curriculum_group_subjects (group_id, subject_name, created_at)
                VALUES (?, ?, CURRENT_TIMESTAMP)
            ");
            
            foreach ($group_data['subjects'] as $subject_name) {
                $subject_name = trim($subject_name);
                if (!empty($subject_name)) {
                    $stmt->execute([$group_id, $subject_name]);
                    $subjects_connected++;
                }
            }
        }
        
        // 트랜잭션 커밋
        $pdo->commit();
        
        // 성공 로그
        error_log("curriculum/save.php 성공: 그룹 ID {$group_id}, {$subjects_connected}개 과목 연결, school_id {$school_id}");
        
        // 성공 응답 (config.php의 jsonResponse 함수 사용)
        jsonResponse(true, [
            'group_id' => (int)$group_id,
            'group_name' => $group_data['group_name'],
            'grade' => $group_data['grade'],
            'semester' => $group_data['semester'],
            'subjects_connected' => $subjects_connected,
            'subjects_deleted' => $deleted_count,
            'is_new_group' => $is_new_group,
            'total_subjects' => count($group_data['subjects']),
            'min_selection' => $group_data['min_selection'],
            'max_selection' => $group_data['max_selection'],
            'is_required' => $group_data['is_required'],
            'target_track' => $group_data['target_track'],
            'school_id' => $school_id // ✅ 응답에 포함
        ], $is_new_group ? '새 그룹이 생성되었습니다.' : '그룹이 업데이트되었습니다.');
        
    } catch (Exception $e) {
        // 트랜잭션 롤백
        $pdo->rollBack();
        throw $e;
    }
    
} catch (Exception $e) {
    // 에러 로깅
    error_log('curriculum/save.php 오류: ' . $e->getMessage());
    error_log('요청 데이터: ' . ($input ?? 'N/A'));
    
    // 에러 응답 (config.php의 jsonResponse 함수 사용)
    jsonResponse(false, [
        'error_details' => [
            'php_version' => phpversion(),
            'timestamp' => date('Y-m-d H:i:s'),
            'input_received' => !empty($input),
            'school_id' => $school_id ?? 'N/A'
        ]
    ], $e->getMessage(), 500);
}
?>