<?php
// api/simple_check.php - 간단한 학생 정보 확인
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
    
    // 모든 컬럼 조회 (temp_password 제외)
    $sql = "SELECT * FROM hs_students WHERE school_id = ? AND student_id = ?";
    $stmt = $db->prepare($sql);
    $stmt->execute([$school_id, $student_id]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($student) {
        echo json_encode([
            'success' => true,
            'student_data' => $student
        ], JSON_PRETTY_PRINT);
    } else {
        echo json_encode(['error' => '학생을 찾을 수 없습니다']);
    }
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>