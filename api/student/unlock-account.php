<?php
header('Content-Type: application/json');
include '../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'POST 메소드만 허용됩니다.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$student_id = $input['student_id'] ?? null;

if (!$student_id) {
    echo json_encode(['success' => false, 'message' => '학생 ID가 필요합니다.']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        UPDATE students SET 
            account_locked = FALSE,
            login_attempts = 0,
            locked_until = NULL
        WHERE id = ?
    ");
    $stmt->execute([$student_id]);
    
    // 활동 로그 기록
    $stmt = $pdo->prepare("SELECT name, student_id FROM students WHERE id = ?");
    $stmt->execute([$student_id]);
    $student = $stmt->fetch();
    
    $stmt = $pdo->prepare("
        INSERT INTO activity_logs 
        (user_id, activity_type, description) 
        VALUES (?, 'account_unlock', ?)
    ");
    $stmt->execute([
        $_SESSION['admin_id'] ?? 1,
        "계정 잠금 해제: {$student['name']}({$student['student_id']})"
    ]);
    
    echo json_encode(['success' => true, 'message' => '계정 잠금이 해제되었습니다.']);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>