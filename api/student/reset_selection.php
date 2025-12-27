<?php
// api/student/reset_selection.php
header('Content-Type: application/json; charset=utf-8');
require_once '../config.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('POST 요청만 허용됩니다.');
    }

    $input = json_decode(file_get_contents('php://input'), true);
    $student_id = $input['student_id'] ?? null;

    if (!$student_id) {
        throw new Exception('학번 정보가 필요합니다.');
    }

    $pdo = getDB();

    // 학생 조회 (안전장치: 학번 or ID)
    $stmt = $pdo->prepare("SELECT id FROM hs_students WHERE student_id = ? OR id = ?");
    $stmt->execute([$student_id, $student_id]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$student) {
        throw new Exception('학생을 찾을 수 없습니다.');
    }

    $db_id = $student['id'];

    // 2학년 이상 과목만 삭제 (1학년 과목은 보존)
    $stmt = $pdo->prepare("
        DELETE FROM student_hs_subjects 
        WHERE student_id = ? AND grade >= 2
    ");
    $stmt->execute([$db_id]);

    echo json_encode(['success' => true, 'message' => '초기화되었습니다.']);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>