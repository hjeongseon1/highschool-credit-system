<?php
// api/admin/update_school.php
header('Content-Type: application/json; charset=utf-8');
if (session_status() == PHP_SESSION_NONE) { session_start(); }
require_once '../config.php';

// 권한 체크
if (!isset($_SESSION['role']) || $_SESSION['role'] !== '최고관리자') {
    echo json_encode(['success' => false, 'message' => '권한이 없습니다.']);
    exit;
}

$pdo = getDB();

try {
    // POST 데이터 받기
    $id = isset($_POST['id']) ? trim($_POST['id']) : null;
    $official_code = isset($_POST['official_code']) ? trim($_POST['official_code']) : null;
    $school_name = isset($_POST['school_name']) ? trim($_POST['school_name']) : null;

    // 디버깅용 (문제 확인 후 삭제 가능)
    error_log("Received - id: $id, official_code: $official_code, school_name: $school_name");

    // 필수 값 체크
    if (empty($id)) {
        throw new Exception('학교 ID가 누락되었습니다.');
    }
    
    if (empty($official_code)) {
        throw new Exception('학교 고유번호가 누락되었습니다.');
    }
    
    if (empty($school_name)) {
        throw new Exception('학교명이 누락되었습니다.');
    }

    // 학교 존재 확인
    $checkSchool = $pdo->prepare("SELECT COUNT(*) FROM hs_schools WHERE id = :id");
    $checkSchool->execute([':id' => $id]);
    
    if ($checkSchool->fetchColumn() == 0) {
        throw new Exception('해당 학교를 찾을 수 없습니다.');
    }

    // 고유번호 중복 확인 (자기 자신 제외)
    $checkCode = $pdo->prepare("
        SELECT COUNT(*) FROM hs_schools 
        WHERE official_code = :code AND id != :id
    ");
    $checkCode->execute([':code' => $official_code, ':id' => $id]);
    
    if ($checkCode->fetchColumn() > 0) {
        throw new Exception("학교 고유번호 '{$official_code}'는 이미 사용 중입니다.");
    }

    // 학교 정보 업데이트
    $stmt = $pdo->prepare("
        UPDATE hs_schools 
        SET official_code = :code, 
            school_name = :name, 
            updated_at = NOW() 
        WHERE id = :id
    ");
    
    $result = $stmt->execute([
        ':code' => $official_code,
        ':name' => $school_name,
        ':id' => $id
    ]);

    if ($result) {
        echo json_encode([
            'success' => true,
            'message' => '학교 정보가 수정되었습니다.'
        ]);
    } else {
        throw new Exception('데이터베이스 업데이트에 실패했습니다.');
    }

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>