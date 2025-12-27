<?php
// api/check_password.php - 학생의 실제 비밀번호 확인 (디버그용)
header('Content-Type: application/json; charset=utf-8');
require_once 'config.php';

$student_id = $_GET['student_id'] ?? '';
$school_id = $_GET['school_id'] ?? 2;

if (empty($student_id)) {
    echo json_encode(['error' => '학번이 필요합니다']);
    exit;
}

try {
    $db = getDB();
    
    $sql = "SELECT student_id, name, password, temp_password FROM hs_students WHERE school_id = ? AND student_id = ?";
    $stmt = $db->prepare($sql);
    $stmt->execute([$school_id, $student_id]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($student) {
        echo json_encode([
            'student_id' => $student['student_id'],
            'name' => $student['name'],
            'password' => $student['password'],
            'temp_password' => $student['temp_password'],
            'actual_password' => !empty($student['password']) ? $student['password'] : $student['temp_password']
        ]);
    } else {
        echo json_encode(['error' => '학생을 찾을 수 없습니다']);
    }
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>