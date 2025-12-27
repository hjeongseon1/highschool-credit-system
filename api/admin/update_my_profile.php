<?php
session_start();
require_once '../config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) exit;

try {
    $pdo = getDB();
    $id = $_SESSION['user_id'];
    $name = $_POST['name'];
    $current_pw = $_POST['current_password'];
    $new_pw = $_POST['new_password'];

    // 1. 현재 비밀번호 확인 (이름만 바꾸더라도 보안상 확인 권장, 혹은 비번 변경시에만 확인)
    $stmt = $pdo->prepare("SELECT password FROM hs_admins WHERE id = ?");
    $stmt->execute([$id]);
    $real_pw = $stmt->fetchColumn();

    // 입력한 현재 비번이 틀리면 거부 (단, 이름만 바꿀 땐 현재비번 입력을 필수로 할지 선택)
    // 여기서는 간단하게: 비번 바꿀 때만 현재 비번 체크
    
    if (!empty($new_pw)) {
        if ($current_pw !== $real_pw) { // 암호화 안 쓰는 경우
            echo json_encode(['success' => false, 'message' => '현재 비밀번호가 일치하지 않습니다.']);
            exit;
        }
        $sql = "UPDATE hs_admins SET name = ?, password = ? WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$name, $new_pw, $id]);
    } else {
        // 이름만 변경
        $sql = "UPDATE hs_admins SET name = ? WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$name, $id]);
    }

    echo json_encode(['success' => true]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => '오류 발생']);
}
?>