<?php
// api/admin/delete_hs_admin.php
require_once '../config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') exit;

// JSON 데이터 받기
$input = json_decode(file_get_contents('php://input'), true);
$id = $input['id'] ?? 0;

if (!$id) {
    echo json_encode(['success' => false, 'message' => '삭제할 대상이 없습니다.']);
    exit;
}

try {
    $pdo = getDB();
    
    // 삭제 실행
    $stmt = $pdo->prepare("DELETE FROM hs_admins WHERE id = ?");
    $stmt->execute([$id]);

    echo json_encode(['success' => true]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => '삭제 실패']);
}
?>