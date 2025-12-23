<?php
header('Content-Type: application/json; charset=utf-8');

try {
    $json = file_get_contents('php://input');
    $data = json_decode($json, true);
    
    error_log("받은 데이터: " . json_encode($data));
    
    if (!$data || !isset($data['id'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID가 필요합니다']);
        exit;
    }
    
    $pdo = new PDO(
        "mysql:host=mysql57db.hosting.kr;dbname=hkwjyvcgfttivj9r_highschool-credit-system;charset=utf8mb4",
        "hkwjyvcgfttivj9r_hjeongseon",
        "h4075923!!",
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    
    $subject_id = intval($data['id']);
    $school_id = intval($data['school_id'] ?? 2);
    
    $stmt = $pdo->prepare("DELETE FROM subjects WHERE id = ? AND school_id = ?");
    $result = $stmt->execute([$subject_id, $school_id]);
    
    echo json_encode([
        'success' => true, 
        'message' => '삭제 완료',
        'affected_rows' => $stmt->rowCount()
    ]);
    
} catch (Exception $e) {
    error_log("삭제 에러: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>