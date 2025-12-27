<?php
// api/get_password.php - GET 방식으로 비밀번호 설정
ob_start();
error_reporting(0);
ini_set('display_errors', 0);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

try {
    // GET 파라미터 받기
    $school_id = isset($_GET['school_id']) ? (int)$_GET['school_id'] : 0;
    $student_id = isset($_GET['student_id']) ? trim($_GET['student_id']) : '';
    $name = isset($_GET['name']) ? trim($_GET['name']) : '';
    $password = isset($_GET['password']) ? trim($_GET['password']) : '';
    
    // 필수 필드 체크
    if ($school_id <= 0 || empty($student_id) || empty($name) || empty($password)) {
        ob_clean();
        echo json_encode([
            'Success' => false,
            'Message' => '필수 필드 누락',
            'Received' => [
                'school_id' => $school_id,
                'student_id' => $student_id,
                'name' => $name,
                'password_length' => strlen($password)
            ]
        ]);
        exit;
    }
    
    // 데이터베이스 연결
    $dsn = "mysql:host=mysql57db.hosting.kr;dbname=hkwjyvcgfttivj9r_highschool-credit-system;charset=utf8mb4";
    $pdo = new PDO($dsn, "hkwjyvcgfttivj9r_hjeongseon", "h4075923!!");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // 학생 확인
    $stmt = $pdo->prepare("SELECT id, name, password FROM hs_students WHERE school_id = ? AND student_id = ?");
    $stmt->execute([$school_id, $student_id]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($student) {
        // 기존 학생
        if ($student['name'] !== $name) {
            ob_clean();
            echo json_encode([
                'Success' => false,
                'Message' => "이름 불일치. 등록된 이름: {$student['name']}"
            ]);
            exit;
        }
        
        if (!empty($student['password'])) {
            ob_clean();
            echo json_encode([
                'Success' => false,
                'Message' => '이미 비밀번호가 설정되어 있습니다'
            ]);
            exit;
        }
        
        // 비밀번호 설정
        $stmt = $pdo->prepare("UPDATE hs_students SET password = ?, password_set_at = NOW() WHERE id = ?");
        $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $student['id']]);
        
        ob_clean();
        echo json_encode([
            'Success' => true,
            'Message' => '비밀번호가 설정되었습니다',
            'Action' => 'password_updated'
        ]);
        exit;
        
    } else {
        // 신규 학생 등록
        $stmt = $pdo->prepare("INSERT INTO hs_students (school_id, student_id, name, grade, class, number, password, password_set_at, created_at) VALUES (?, ?, ?, 1, 1, 1, ?, NOW(), NOW())");
        $stmt->execute([$school_id, $student_id, $name, password_hash($password, PASSWORD_DEFAULT)]);
        
        ob_clean();
        echo json_encode([
            'Success' => true,
            'Message' => '신규 학생으로 등록되었습니다',
            'Action' => 'student_created'
        ]);
        exit;
    }
    
} catch (Exception $e) {
    ob_clean();
    echo json_encode([
        'Success' => false,
        'Message' => 'DB 오류: ' . $e->getMessage()
    ]);
}
?>