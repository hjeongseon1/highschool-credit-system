<?php
// api/student/lookup_student.php - 학생 데이터 확인
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

// 직접 데이터베이스 연결
define('DB_HOST', 'mysql57db.hosting.kr');
define('DB_NAME', 'hkwjyvcgfttivj9r_highschool-credit-system');
define('DB_USER', 'hkwjyvcgfttivj9r_hjeongseon');
define('DB_PASS', 'h4075923!!');

try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $pdo = new PDO($dsn, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $results = [];
    
    // 1. 모든 학교 확인
    $stmt = $pdo->query("SELECT id, school_name FROM schools ORDER BY id");
    $results['schools'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 2. 학교별 학생 수 확인
    $stmt = $pdo->query("SELECT school_id, COUNT(*) as count FROM students GROUP BY school_id ORDER BY school_id");
    $results['students_by_school'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 3. 권보경 학생 찾기 (이름으로)
    $stmt = $pdo->prepare("SELECT * FROM students WHERE name LIKE '%권보경%' OR name LIKE '%보경%'");
    $stmt->execute();
    $results['search_by_name'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 4. student_id가 20240002인 학생 찾기 (모든 학교에서)
    $stmt = $pdo->prepare("SELECT * FROM students WHERE student_id = '20240002'");
    $stmt->execute();
    $results['search_by_student_id'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 5. school_id = 1인 학생들 몇 명 확인
    $stmt = $pdo->prepare("SELECT * FROM students WHERE school_id = 1 LIMIT 5");
    $stmt->execute();
    $results['school_1_students'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 6. school_id = 2인 학생들 몇 명 확인  
    $stmt = $pdo->prepare("SELECT * FROM students WHERE school_id = 2 LIMIT 5");
    $stmt->execute();
    $results['school_2_students'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'message' => '학생 데이터 조회 완료',
        'data' => $results,
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => '데이터베이스 오류: ' . $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_UNESCAPED_UNICODE);
}
?>