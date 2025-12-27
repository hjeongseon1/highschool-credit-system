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

    $id = intval($data['id']);
    $schoolId = intval($data['school_id'] ?? 2);
    // 2. 삭제 실행
    $stmt = $pdo->prepare("DELETE FROM hs_subjects WHERE id = ? AND school_id = ?");
    $stmt->execute([$id, $schoolId]);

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