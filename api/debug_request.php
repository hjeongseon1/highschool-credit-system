<?php
// api/debug_request.php - 요청 분석
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];
$headers = getallheaders();
$input = file_get_contents('php://input');
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';

echo json_encode([
    'method' => $method,
    'content_type' => $contentType,
    'headers' => $headers,
    'raw_input' => $input,
    'input_length' => strlen($input),
    'parsed_input' => json_decode($input, true),
    'server_info' => [
        'REQUEST_METHOD' => $_SERVER['REQUEST_METHOD'],
        'HTTP_HOST' => $_SERVER['HTTP_HOST'],
        'REQUEST_URI' => $_SERVER['REQUEST_URI'],
        'USER_AGENT' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
    ]
], JSON_UNESCAPED_UNICODE);
?>