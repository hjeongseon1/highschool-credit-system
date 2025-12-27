<?php
// ============================================
// api/admin/save_school.php - 학교 신규 등록
// ============================================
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
    $official_code = isset($_POST['official_code']) ? trim($_POST['official_code']) : '';
    $school_name = isset($_POST['school_name']) ? trim($_POST['school_name']) : '';

    // 디버깅 로그
    error_log("save_school - official_code: $official_code, school_name: $school_name");

    // 필수 값 체크
    if (empty($official_code)) {
        throw new Exception('학교 고유번호를 입력해주세요.');
    }
    
    if (empty($school_name)) {
        throw new Exception('학교명을 입력해주세요.');
    }

    // 고유번호 중복 확인
    $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM hs_schools WHERE official_code = :code");
    $checkStmt->execute([':code' => $official_code]);
    
    if ($checkStmt->fetchColumn() > 0) {
        throw new Exception("학교 고유번호 '{$official_code}'는 이미 사용 중입니다.");
    }

    // 학교 등록 (id는 AUTO_INCREMENT로 자동 생성)
    // school_code는 official_code와 동일하게 설정하거나 NULL
    $stmt = $pdo->prepare("
        INSERT INTO hs_schools (school_code, official_code, school_name, created_at, updated_at) 
        VALUES (:school_code, :code, :name, NOW(), NOW())
    ");
    
    $result = $stmt->execute([
        ':school_code' => $official_code, // school_code에도 같은 값 입력
        ':code' => $official_code,
        ':name' => $school_name
    ]);

    if ($result) {
        echo json_encode([
            'success' => true,
            'message' => '학교가 등록되었습니다.',
            'id' => $pdo->lastInsertId()
        ]);
    } else {
        throw new Exception('데이터베이스 저장에 실패했습니다.');
    }

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>