<?php
// api/subjects/delete.php - config.php 없이 완전 독립적인 삭제 API
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// OPTIONS 요청 처리
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

try {
    // POST 데이터 받기
    $json = file_get_contents('php://input');
    $data = json_decode($json, true);
    
    error_log("과목 삭제 요청 데이터: " . json_encode($data));
    
    // 데이터 검증
    if (!$data || !isset($data['id'])) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => '삭제할 과목 ID가 필요합니다.',
            'timestamp' => date('Y-m-d H:i:s')
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    $subject_id = intval($data['id']);
    if ($subject_id <= 0) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => '유효하지 않은 과목 ID입니다.',
            'timestamp' => date('Y-m-d H:i:s')
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    $school_id = isset($data['school_id']) ? intval($data['school_id']) : 2;
    
    // 데이터베이스 연결
    $pdo = new PDO(
        "mysql:host=mysql57db.hosting.kr;dbname=hkwjyvcgfttivj9r_highschool-credit-system;charset=utf8mb4",
        "hkwjyvcgfttivj9r_hjeongseon",
        "h4075923!!",
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
    
    // 트랜잭션 시작
    $pdo->beginTransaction();
    
    try {
        // 삭제할 과목 정보 조회
        $selectStmt = $pdo->prepare("SELECT id, name FROM subjects WHERE id = ? AND school_id = ?");
        $selectStmt->execute([$subject_id, $school_id]);
        $subject = $selectStmt->fetch();
        
        if (!$subject) {
            $pdo->rollBack();
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => '삭제할 과목을 찾을 수 없습니다.',
                'debug' => ['subject_id' => $subject_id, 'school_id' => $school_id],
                'timestamp' => date('Y-m-d H:i:s')
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
        
        // 관련 테이블에서 참조 데이터 정리 (존재하는 테이블만)
        $relatedTables = [
            'curriculum_group_subjects' => 'subject_id',
            'group_subjects' => 'subject_id',
            'student_subjects' => 'subject_id',
            'school_subject_credits' => 'subject_id'
        ];
        
        foreach ($relatedTables as $table => $column) {
            try {
                // 테이블 존재 확인
                $tableCheck = $pdo->prepare("SHOW TABLES LIKE ?");
                $tableCheck->execute([$table]);
                
                if ($tableCheck->rowCount() > 0) {
                    // 테이블이 존재하면 관련 데이터 삭제
                    $deleteRelated = $pdo->prepare("DELETE FROM `$table` WHERE `$column` = ?");
                    $deletedRows = $deleteRelated->execute([$subject_id]);
                    error_log("테이블 $table 에서 $column = $subject_id 관련 데이터 삭제됨");
                }
            } catch (Exception $relatedError) {
                error_log("관련 테이블 $table 정리 중 오류 (무시됨): " . $relatedError->getMessage());
                // 관련 테이블 오류는 무시하고 계속 진행
            }
        }
        
        // 메인 subjects 테이블에서 삭제
        $deleteStmt = $pdo->prepare("DELETE FROM subjects WHERE id = ? AND school_id = ?");
        $deleteResult = $deleteStmt->execute([$subject_id, $school_id]);
        
        if (!$deleteResult || $deleteStmt->rowCount() === 0) {
            $pdo->rollBack();
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => '과목 삭제에 실패했습니다.',
                'timestamp' => date('Y-m-d H:i:s')
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
        
        // 트랜잭션 커밋
        $pdo->commit();
        
        // 성공 응답
        echo json_encode([
            'success' => true,
            'data' => [
                'deleted_subject' => $subject['name'],
                'subject_id' => $subject_id,
                'school_id' => $school_id,
                'affected_rows' => $deleteStmt->rowCount()
            ],
            'message' => $subject['name'] . ' 과목이 성공적으로 삭제되었습니다.',
            'timestamp' => date('Y-m-d H:i:s')
        ], JSON_UNESCAPED_UNICODE);
        
    } catch (Exception $transactionError) {
        $pdo->rollBack();
        throw $transactionError;
    }
    
} catch (PDOException $e) {
    error_log("과목 삭제 DB 오류: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => '데이터베이스 오류가 발생했습니다: ' . $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    error_log("과목 삭제 일반 오류: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => '서버 오류가 발생했습니다: ' . $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_UNESCAPED_UNICODE);
}
?>