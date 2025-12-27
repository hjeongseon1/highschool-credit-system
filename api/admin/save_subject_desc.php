<?php
// api/admin/save_subject_desc.php
header('Content-Type: application/json; charset=utf-8');
require_once '../config.php';

// 세션 체크 (관리자 권한 확인)
session_start();
// if (!isset($_SESSION['admin_id'])) { ... } // 실제 운영시 주석 해제하여 보안 강화

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('잘못된 요청입니다.');
    }

    $data = json_decode(file_get_contents('php://input'), true);
    $subject_id = $data['id'] ?? null;
    $description = $data['description'] ?? '';

    if (!$subject_id) {
        throw new Exception('과목 ID가 없습니다.');
    }

    $db = getDB();
    // hs_subjects 테이블의 description 컬럼 업데이트
    $stmt = $db->prepare("UPDATE hs_subjects SET description = ? WHERE id = ?");
    $result = $stmt->execute([$description, $subject_id]);

    if ($result) {
        echo json_encode(['success' => true]);
    } else {
        throw new Exception('DB 업데이트 실패');
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>