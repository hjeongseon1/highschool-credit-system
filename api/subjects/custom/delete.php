<?php
// api/subjects/delete.php - 디버깅 버전
error_log("=== 삭제 API 시작 ===");

try {
    error_log("1. require_once config.php 시작");
    require_once '../config.php';
    error_log("2. config.php 로드 완료");
    
    error_log("3. POST 데이터 받기 시작");
    $json = file_get_contents('php://input');
    $data = json_decode($json, true);
    error_log("4. 데이터: " . json_encode($data));
    
    // ... 여기서 어느 부분에서 에러가 나는지 확인
    
} catch (Exception $e) {
    error_log("에러 발생: " . $e->getMessage());
    error_log("스택 트레이스: " . $e->getTraceAsString());
    jsonResponse(false, null, '서버 오류: ' . $e->getMessage(), 500);
    
    
// api/subjects/delete.php - config.php에 맞춘 과목 삭제 API
require_once '../config.php';

try {
    // POST 데이터 받기
    $json = file_get_contents('php://input');
    $data = json_decode($json, true);
    
    if (!$data || !isset($data['id'])) {
        jsonResponse(false, null, '삭제할 과목 ID가 필요합니다.', 400);
    }
    
    $subject_id = intval($data['id']);
    if ($subject_id <= 0) {
        jsonResponse(false, null, '유효하지 않은 과목 ID입니다.', 400);
    }
    
    // 학교 ID 가져오기 (여러 방법 시도)
    try {
        $school_id = getSchoolId();
    } catch (Exception $e) {
        // getSchoolId() 실패 시 데이터에서 직접 가져오기
        if (isset($data['school_id']) && $data['school_id'] > 0) {
            $school_id = intval($data['school_id']);
        } else {
            jsonResponse(false, null, '학교 ID를 확인할 수 없습니다: ' . $e->getMessage(), 400);
        }
    }
    
    // 데이터베이스 연결
    $db = getDB();
    if ($db === null) {
        jsonResponse(false, null, '데이터베이스 연결에 실패했습니다.', 500);
    }
    
    // 1. Check existence
    $stmt = $db->prepare("SELECT name FROM hs_subjects WHERE id = ? AND school_id = ?");
    $stmt->execute([$subject_id, $school_id]);
    $subject = $stmt->fetch();
    
    if (!$subject) {
        jsonResponse(false, null, '삭제할 과목을 찾을 수 없습니다. (ID: ' . $subject_id . ', School: ' . $school_id . ')', 404);
    }
    
    // 2. Delete
    $deleteStmt = $db->prepare("DELETE FROM hs_subjects WHERE id = ? AND school_id = ?");
    $result = $deleteStmt->execute([$subject_id, $school_id]);
    
    if (!$result || $deleteStmt->rowCount() === 0) {
        jsonResponse(false, null, '과목 삭제에 실패했습니다.', 500);
    }
    
    // 성공 응답
    jsonResponse(true, [
        'deleted_subject' => $subject['name'],
        'subject_id' => $subject_id,
        'school_id' => $school_id
    ], $subject['name'] . ' 과목이 성공적으로 삭제되었습니다.');
    
} catch (Exception $e) {
    error_log("과목 삭제 API 오류: " . $e->getMessage());
    jsonResponse(false, null, '서버 오류가 발생했습니다: ' . $e->getMessage(), 500);
}
?>