<?php
// api/admin/delete_school.php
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
    // JSON 데이터 받기
    $input = json_decode(file_get_contents('php://input'), true);
    $id = isset($input['id']) ? intval($input['id']) : null;

    if (!$id) {
        throw new Exception('학교 ID가 누락되었습니다.');
    }

    // 학교 존재 확인
    $checkSchool = $pdo->prepare("SELECT school_name FROM hs_schools WHERE id = :id");
    $checkSchool->execute([':id' => $id]);
    $school = $checkSchool->fetch(PDO::FETCH_ASSOC);
    
    if (!$school) {
        throw new Exception('해당 학교를 찾을 수 없습니다.');
    }

    // 연결된 데이터 확인
    $checkAdmins = $pdo->prepare("SELECT COUNT(*) FROM hs_admins WHERE school_id = :id");
    $checkAdmins->execute([':id' => $id]);
    $adminCount = $checkAdmins->fetchColumn();

    $checkStudents = $pdo->prepare("SELECT COUNT(*) FROM hs_students WHERE school_id = :id");
    $checkStudents->execute([':id' => $id]);
    $studentCount = $checkStudents->fetchColumn();

    // 옵션 1: 연결된 데이터가 있으면 삭제 금지 (안전)
    if ($adminCount > 0 || $studentCount > 0) {
        throw new Exception(
            "해당 학교에 소속된 데이터가 있어 삭제할 수 없습니다.\n" .
            "관리자: {$adminCount}명, 학생: {$studentCount}명\n\n" .
            "먼저 소속 데이터를 삭제하거나 다른 학교로 이동시켜주세요."
        );
    }

    // 옵션 2: 연결된 데이터도 함께 삭제 (위험)
    // 이 옵션을 사용하려면 아래 주석을 해제하고 위의 if문을 주석처리
    /*
    $pdo->beginTransaction();
    try {
        // 관리자 삭제
        $deleteAdmins = $pdo->prepare("DELETE FROM hs_admins WHERE school_id = :id");
        $deleteAdmins->execute([':id' => $id]);
        
        // 학생 삭제
        $deleteStudents = $pdo->prepare("DELETE FROM hs_students WHERE school_id = :id");
        $deleteStudents->execute([':id' => $id]);
        
        // 학교 삭제
        $deleteSchool = $pdo->prepare("DELETE FROM hs_schools WHERE id = :id");
        $deleteSchool->execute([':id' => $id]);
        
        $pdo->commit();
        
        echo json_encode([
            'success' => true,
            'message' => "{$school['school_name']}이(가) 삭제되었습니다.\n관리자 {$adminCount}명, 학생 {$studentCount}명도 함께 삭제되었습니다."
        ]);
        exit;
        
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
    */

    // 학교 삭제 (연결된 데이터 없음)
    $stmt = $pdo->prepare("DELETE FROM hs_schools WHERE id = :id");
    $result = $stmt->execute([':id' => $id]);

    if ($result) {
        echo json_encode([
            'success' => true,
            'message' => "{$school['school_name']}이(가) 삭제되었습니다."
        ]);
    } else {
        throw new Exception('삭제에 실패했습니다.');
    }

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>