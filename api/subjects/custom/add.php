<?php
// api/subjects/add.php - 새 과목 추가 API
header('Content-Type: application/json; charset=utf-8');

require_once '../config.php';

try {
    // POST 데이터 받기
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception('유효하지 않은 데이터입니다.');
    }
    
    // 필수 필드 검증
    $required_fields = ['school_id', 'name', 'area', 'type'];
    foreach ($required_fields as $field) {
        if (empty($input[$field])) {
            throw new Exception("필수 필드가 누락되었습니다: {$field}");
        }
    }
    
    $db = getDB();
    
    // 중복 과목명 검사
    $checkStmt = $db->prepare("
        SELECT id FROM subjects 
        WHERE school_id = ? AND name = ?
    ");
    $checkStmt->execute([$input['school_id'], $input['name']]);
    
    if ($checkStmt->fetch()) {
        throw new Exception('이미 같은 이름의 과목이 존재합니다.');
    }
    
    // 디버깅을 위한 로그
    error_log("=== 과목 추가 API 디버깅 ===");
    error_log("받은 POST 데이터: " . print_r($input, true));
    error_log("입력된 school_id: " . ($input['school_id'] ?? 'not_provided'));
    error_log("입력된 school_id 타입: " . gettype($input['school_id'] ?? null));
    
    // 새 과목 추가
    $stmt = $db->prepare("
        INSERT INTO subjects (
            school_id, name, type, area, 
            base_credits, recommended_grade, semester, is_required,
            created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    
    $data = [
        intval($input['school_id']),
        trim($input['name']),
        trim($input['type']),
        trim($input['area']),
        intval($input['base_credits'] ?? 4),
        intval($input['recommended_grade'] ?? 2),
        intval($input['semester'] ?? 1),
        intval($input['is_required'] ?? 0)
    ];
    
    error_log("DB에 저장할 데이터: " . print_r($data, true));
    error_log("최종 school_id 값: " . $data[0]);
    
    $result = $stmt->execute($data);
    
    if ($result) {
        $newId = $db->lastInsertId();
        error_log("저장 성공! 새 ID: " . $newId);
    } else {
        error_log("저장 실패!");
    }
    
    if ($result) {
        $newId = $db->lastInsertId();
        
        echo json_encode([
            'success' => true,
            'message' => '과목이 성공적으로 추가되었습니다.',
            'data' => [
                'id' => $newId,
                'name' => $input['name']
            ]
        ], JSON_UNESCAPED_UNICODE);
    } else {
        throw new Exception('과목 추가에 실패했습니다.');
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
?>