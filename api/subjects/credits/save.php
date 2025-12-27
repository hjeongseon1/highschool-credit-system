<?php
// api/subjects/credits/save.php - 과목 학점 수정 저장 API
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../../config.php';

// POST 요청만 허용
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, null, 'POST 요청만 허용됩니다', 405);
}

try {
    // JSON 입력 데이터 받기
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        jsonResponse(false, null, '잘못된 JSON 데이터입니다');
    }
    
    // 필수 필드 검증
    $required_fields = ['school_id', 'subject_name', 'custom_credits', 'original_credits'];
    foreach ($required_fields as $field) {
        if (!isset($input[$field])) {
            jsonResponse(false, null, "필수 필드가 누락되었습니다: {$field}");
        }
    }
    
    $school_id = intval($input['school_id']);
    $subject_name = trim($input['subject_name']);
    $custom_credits = intval($input['custom_credits']);
    $original_credits = intval($input['original_credits']);
    $modified_by = $input['modified_by'] ?? 'admin';
    
    // 유효성 검증
    if ($school_id <= 0) {
        jsonResponse(false, null, '올바른 학교 ID를 입력해주세요');
    }
    
    if (empty($subject_name)) {
        jsonResponse(false, null, '과목명을 입력해주세요');
    }
    
    if ($custom_credits <= 0 || $custom_credits > 10) {
        jsonResponse(false, null, '학점은 1~10 사이의 값이어야 합니다');
    }
    
    $db = getDB();
    if ($db === null) {
        jsonResponse(false, null, '데이터베이스 연결에 실패했습니다');
    }
    
    // 기존 설정이 있는지 확인
    $checkQuery = "SELECT id FROM hs_school_subject_credits WHERE school_id = ? AND subject_name = ?";
    $checkStmt = $db->prepare($checkQuery);
    $checkStmt->execute([$school_id, $subject_name]);
    $existing = $checkStmt->fetch();
    
    if ($existing) {
        // 기존 설정 업데이트
        if ($custom_credits == $original_credits) {
            // 커스텀 학점이 원래 학점과 같으면 설정 삭제 (기본값 사용)
            $deleteQuery = "DELETE FROM hs_school_subject_credits WHERE school_id = ? AND subject_name = ?";
            $deleteStmt = $db->prepare($deleteQuery);
            $success = $deleteStmt->execute([$school_id, $subject_name]);
            
            if ($success) {
                jsonResponse(true, [
                    'action' => 'deleted',
                    'school_id' => $school_id,
                    'subject_name' => $subject_name,
                    'message' => '기본 학점으로 복원되었습니다'
                ], '과목 학점이 기본값으로 복원되었습니다');
            } else {
                jsonResponse(false, null, '학점 설정 삭제에 실패했습니다');
            }
        } else {
            // 커스텀 학점 업데이트
            $updateQuery = "UPDATE hs_school_subject_credits SET 
                            custom_credits = ?, 
                            original_credits = ?, 
                            modified_by = ?, 
                            updated_at = CURRENT_TIMESTAMP 
                            WHERE school_id = ? AND subject_name = ?";
            $updateStmt = $db->prepare($updateQuery);
            $success = $updateStmt->execute([$custom_credits, $original_credits, $modified_by, $school_id, $subject_name]);
            
            if ($success) {
                jsonResponse(true, [
                    'action' => 'updated',
                    'school_id' => $school_id,
                    'subject_name' => $subject_name,
                    'custom_credits' => $custom_credits,
                    'original_credits' => $original_credits
                ], '과목 학점이 수정되었습니다');
            } else {
                jsonResponse(false, null, '학점 수정에 실패했습니다');
            }
        }
    } else {
        // 새로운 커스텀 학점 설정
        if ($custom_credits == $original_credits) {
            // 원래 학점과 같으면 저장할 필요 없음
            jsonResponse(true, [
                'action' => 'no_change',
                'school_id' => $school_id,
                'subject_name' => $subject_name,
                'message' => '기본 학점과 동일하여 변경사항이 없습니다'
            ], '변경사항이 없습니다');
        } else {
            $insertQuery = "INSERT INTO hs_school_subject_credits 
                            (school_id, subject_name, custom_credits, original_credits, modified_by) 
                            VALUES (?, ?, ?, ?, ?)";
            $insertStmt = $db->prepare($insertQuery);
            $success = $insertStmt->execute([$school_id, $subject_name, $custom_credits, $original_credits, $modified_by]);
            
            if ($success) {
                jsonResponse(true, [
                    'action' => 'created',
                    'school_id' => $school_id,
                    'subject_name' => $subject_name,
                    'custom_credits' => $custom_credits,
                    'original_credits' => $original_credits
                ], '새로운 커스텀 학점이 저장되었습니다');
            } else {
                jsonResponse(false, null, '학점 저장에 실패했습니다');
            }
        }
    }
    
} catch (Exception $e) {
    error_log("과목 학점 저장 오류: " . $e->getMessage());
    jsonResponse(false, null, '저장 중 오류가 발생했습니다: ' . $e->getMessage());
}
?>