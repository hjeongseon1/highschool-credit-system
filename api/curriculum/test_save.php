<?php
// api/curriculum/test_save.php - 디버깅용 테스트 파일

header('Content-Type: application/json; charset=utf-8');
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo json_encode([
    'php_version' => phpversion(),
    'server_info' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
    'request_method' => $_SERVER['REQUEST_METHOD'],
    'current_path' => __DIR__,
    'files_exist' => [
        'config1' => file_exists('../../config/database.php') ? 'YES' : 'NO',
        'config2' => file_exists('../config/database.php') ? 'YES' : 'NO',
        'config3' => file_exists('../../includes/config.php') ? 'YES' : 'NO',
        'config4' => file_exists('../includes/config.php') ? 'YES' : 'NO'
    ],
    'extensions' => [
        'pdo' => extension_loaded('pdo') ? 'YES' : 'NO',
        'pdo_mysql' => extension_loaded('pdo_mysql') ? 'YES' : 'NO',
        'json' => extension_loaded('json') ? 'YES' : 'NO'
    ],
    'timestamp' => date('Y-m-d H:i:s')
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
?>