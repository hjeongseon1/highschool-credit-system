<?php
// api/test_verify.php - 비밀번호 검증 테스트
header('Content-Type: application/json; charset=utf-8');

$test_password = $_GET['password'] ?? '1234';
$stored_hash = '$2y$10$yZLQVdyKNcW.ZYH51yacR.9WcMLhIXoA5U4ckG08mMmasJb6BMwsO';

// 여러 가능한 비밀번호 테스트
$possible_passwords = [
    '1234',
    'password',
    '123456',
    'admin',
    'test',
    '권보경',
    '10101',
    'qwerty'
];

$results = [];

// 사용자 입력 비밀번호 테스트
$results['input_test'] = [
    'password' => $test_password,
    'matches' => password_verify($test_password, $stored_hash)
];

// 가능한 비밀번호들 테스트
foreach ($possible_passwords as $pwd) {
    $results['possible_passwords'][] = [
        'password' => $pwd,
        'matches' => password_verify($pwd, $stored_hash)
    ];
}

echo json_encode($results, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
?>