<?php
// api/working_password.php - 단순화된 비밀번호 설정 API
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['Success' => false, 'Message' => 'POST 요청만 허용']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);

// 필수 필드 확인
$required = ['school_id', 'student_id', 'name', 'password'];
foreach ($required as $field) {
    if (!isset($input[$field]) || trim($input[$field]) === '') {
        echo json_encode([
            'Success' => false,
            'Message' => "필수 필드 누락: $field"
        ]);
        exit();
    }
}

try {
    // 데이터베이스 연결
    $pdo = new PDO(
        "mysql:host=mysql57db.hosting.kr;dbname=hkwjyvcgfttivj9r_highschool-credit-system;charset=utf8mb4",
        "hkwjyvcgfttivj9r_hjeongseon",
        "h4075923!!"
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $school_id = intval($input['school_id']);
    $student_id = trim($input['student_id']);
    $name = trim($input['name']);
    $password = trim($input['password']);
    
    // 학생 확인
    $stmt = $pdo->prepare("SELECT id, name, password FROM hs_students WHERE school_id = ? AND student_id = ?");
    $stmt->execute([$school_id, $student_id]);
    $student = $stmt->fetch();
    
    if ($student) {
        // 기존 학생
        if ($student['name'] !== $name) {
            echo json_encode([
                'Success' => false,
                'Message' => "이름 불일치. 등록된 이름: {$student['name']}"
            ]);
            exit();
        }
        
        if (!empty($student['password'])) {
            echo json_encode([
                'Success' => false,
                'Message' => '이미 비밀번호가 설정된 학생입니다'
            ]);
            exit();
        }
        
        // 비밀번호 설정
        $stmt = $pdo->prepare("UPDATE hs_students SET password = ? WHERE id = ?");
        $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $student['id']]);
        
        echo json_encode([
            'Success' => true,
            'Message' => '비밀번호가 설정되었습니다'
        ]);
    } else {
        // 신규 학생
        $stmt = $pdo->prepare("INSERT INTO hs_students (school_id, student_id, name, grade, class, number, password, created_at) VALUES (?, ?, ?, 1, 1, 1, ?, NOW())");
        $stmt->execute([$school_id, $student_id, $name, password_hash($password, PASSWORD_DEFAULT)]);
        
        echo json_encode([
            'Success' => true,
            'Message' => '신규 학생으로 등록되었습니다'
        ]);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'Success' => false,
        'Message' => '오류: ' . $e->getMessage()
    ]);
}
?>