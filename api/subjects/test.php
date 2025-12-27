<?php
header('Content-Type: application/json');

// 직접 DB 연결해서 확인
$pdo = new PDO(
    "mysql:host=mysql57db.hosting.kr;dbname=hkwjyvcgfttivj9r_highschool-credit-system;charset=utf8mb4",
    "hkwjyvcgfttivj9r_hjeongseon",
    "h4075923!!"
);

$stmt = $pdo->prepare("SELECT * FROM hs_subjects WHERE school_id = 4");
$stmt->execute();
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    'success' => true,
    'count' => count($results),
    'hs_subjects' => $results
]);
?>