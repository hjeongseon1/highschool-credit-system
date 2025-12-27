<?php
// api/student/save_selection.php
header('Content-Type: application/json; charset=utf-8');
require_once '../config.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('POST 요청만 허용됩니다');
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    $student_id = $input['student_id'] ?? null;
    $selections = $input['selections'] ?? []; 
    
    // [디버깅용] 실제로 뭐가 들어오는지 궁금하면 아래 주석 풀고 log.txt 확인해보세요
    // file_put_contents('log.txt', print_r($selections, true));

    if (empty($student_id)) throw new Exception('student_id가 필요합니다');
    
    $pdo = getDB();
    
    // 학생 찾기
    $stmt = $pdo->prepare("SELECT id, school_id FROM hs_students WHERE student_id = ? OR id = ?");
    $stmt->execute([$student_id, $student_id]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$student) throw new Exception('학생을 찾을 수 없습니다');
    
    $db_id = $student['id'];
    $school_id = $student['school_id'];

    $pdo->beginTransaction();
    
    try {
        // 1. [기존 삭제] 2, 3학년 과목만 삭제 (1학년은 절대 건드리지 않음)
        $delStmt = $pdo->prepare("DELETE FROM student_hs_subjects WHERE student_id = ? AND (grade >= 2 OR grade = 0)");
        $delStmt->execute([$db_id]);
        
        // 2. [신규 저장]
        if (!empty($selections)) {
            $insStmt = $pdo->prepare("
                INSERT INTO student_hs_subjects 
                (student_id, subject_name, credits, grade, semester, school_year)
                SELECT 
                    ?,              /* 학생 ID */
                    hs.name,        /* 과목명 */
                    hs.base_credits,/* 학점 */
                    ?,              /* 학년 */
                    ?,              /* 학기 */
                    2025
                FROM hs_subjects hs
                WHERE hs.name = ? AND hs.school_id = ?
            ");
            
            foreach ($selections as $item) {
                $name = $item['name'];
                $grade = $item['grade'];       
                $semester = $item['semester']; 
                
                // 🔥🔥🔥 [핵심] 여기가 문지기입니다! 🔥🔥🔥
                // 프론트엔드가 실수로 1학년 데이터를 보내도, 여기서 막아버립니다.
                // 이 코드가 있으면 절대 중복 저장되지 않습니다.
                if ($grade == 1) {
                    continue; 
                }
                
                // 2, 3학년만 통과
                $insStmt->execute([$db_id, $grade, $semester, $name, $school_id]);
            }
        }
        
        $pdo->commit();
        echo json_encode(['success' => true, 'count' => count($selections)]);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>