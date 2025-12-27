<?php
// api/get_login.php - GET 방식 로그인 (임시 해결책)
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

$school_id = $_GET['school_id'] ?? 0;
$student_id = $_GET['student_id'] ?? '';
$password = $_GET['password'] ?? '';

if (empty($school_id) || empty($student_id) || empty($password)) {
    echo json_encode([
        'Success' => false,
        'Message' => '필수 필드가 누락되었습니다.',
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    exit();
}

try {
    require_once 'config.php';
    
    $db = getDB();
    
    if ($db === null) {
        echo json_encode([
            'Success' => false,
            'Message' => '데이터베이스 연결 실패',
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        exit();
    }
    
    // 학생 정보 조회
    $sql = "SELECT * FROM hs_students WHERE school_id = ? AND student_id = ?";
    $stmt = $db->prepare($sql);
    $stmt->execute([$school_id, $student_id]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$student) {
        echo json_encode([
            'Success' => false,
            'Message' => '등록되지 않은 학번입니다.',
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        exit();
    }
    
    // 비밀번호 확인
    $stored_password = $student['password'];
    
    if (password_verify($password, $stored_password) || $password === $stored_password) {
        // 로그인 성공
        echo json_encode([
            'Success' => true,
            'Data' => [
                'Id' => $student['id'],
                'SchoolId' => $student['school_id'],
                'StudentId' => $student['student_id'],
                'Name' => $student['name'],
                'Grade' => $student['grade'],
                'Class' => $student['class'],
                'Number' => $student['number']
            ],
            'Message' => '로그인 성공',
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    } else {
        echo json_encode([
            'Success' => false,
            'Message' => '비밀번호가 일치하지 않습니다.',
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'Success' => false,
        'Message' => '로그인 처리 중 오류: ' . $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}
?>