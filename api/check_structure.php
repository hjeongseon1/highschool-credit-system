<?php
// api/check_structure.php - hs_students 테이블 구조 확인
header('Content-Type: application/json; charset=utf-8');
require_once 'config.php';

try {
    $db = getDB();
    
    // 테이블 구조 확인
    $sql = "DESCRIBE hs_students";
    $stmt = $db->prepare($sql);
    $stmt->execute();
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'table_structure' => $columns
    ], JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>