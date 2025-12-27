<?php
// api/admin/update_hs_admin.php
require_once '../config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') exit;

try {
    $pdo = getDB();

    $id = $_POST['id'] ?? 0;
    $name = $_POST['name'] ?? '';
    $school_id = $_POST['school_id'] ?? 0;
    $role = $_POST['role'] ?? '관리자';
    $password = $_POST['password'] ?? ''; // 비어있으면 변경 안 함

    if (!$id) {
        echo json_encode(['success' => false, 'message' => '잘못된 접근입니다.']);
        exit;
    }

    if (!empty($password)) {
        // 비밀번호 변경 포함 업데이트
        $hashed_pw = password_hash($password, PASSWORD_DEFAULT);
        $sql = "UPDATE hs_admins SET name = ?, school_id = ?, role = ?, password = ? WHERE id = ?";
        $params = [$name, $school_id, $role, $hashed_pw, $id];
    } else {
        // 비밀번호 제외 업데이트 (기존 유지)
        $sql = "UPDATE hs_admins SET name = ?, school_id = ?, role = ? WHERE id = ?";
        $params = [$name, $school_id, $role, $id];
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    echo json_encode(['success' => true]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => '수정 실패: ' . $e->getMessage()]);
}
?>