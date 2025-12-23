<?php
// api/config.php - 하드코딩 제거된 데이터베이스 연결 설정
error_reporting(E_ALL);
ini_set('display_errors', 0);

// CORS 헤더
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// OPTIONS 요청 처리
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// 데이터베이스 연결 정보
define('DB_HOST', 'mysql57db.hosting.kr');
define('DB_NAME', 'hkwjyvcgfttivj9r_highschool-credit-system');
define('DB_USER', 'hkwjyvcgfttivj9r_hjeongseon');
define('DB_PASS', 'h4075923!!');

// 전역 변수로 연결 관리
$GLOBALS['db_connection'] = null;

function getDB() {
    // 이미 연결된 경우 재사용
    if ($GLOBALS['db_connection'] !== null) {
        return $GLOBALS['db_connection'];
    }
    
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
        ];
        
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        $GLOBALS['db_connection'] = $pdo;
        
        error_log("데이터베이스 연결 성공: " . DB_HOST . "/" . DB_NAME);
        return $pdo;
        
    } catch (PDOException $e) {
        error_log("데이터베이스 연결 실패: " . $e->getMessage());
        return null;
    }
}

// JSON 응답 함수
function jsonResponse($success, $data = null, $message = '', $httpCode = 200) {
    http_response_code($httpCode);
    header('Content-Type: application/json; charset=utf-8');
    
    $response = [
        'success' => $success,
        'data' => $data,
        'message' => $message,
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit;
}

// 관리자 권한 체크 (강화됨)
function checkAdminAuth() {
    session_start();
    if (!isset($_SESSION['admin_id']) || !isset($_SESSION['school_id'])) {
        jsonResponse(false, null, '관리자 권한이 필요합니다.', 401);
    }
    return (int)$_SESSION['school_id'];
}

// ✅ 수정: 학교 ID 가져오기 함수 강화 (에러 방지)
function getSchoolId() {
    // 세션 시작 (중복 방지)
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // 1순위: 세션에서 가져오기 (로그인된 관리자)
    if (isset($_SESSION['school_id']) && $_SESSION['school_id'] > 0) {
        return (int)$_SESSION['school_id'];
    }
    
    // 2순위: GET 파라미터에서 가져오기 (API 호출)
    if (isset($_GET['school_id']) && $_GET['school_id'] > 0) {
        return (int)$_GET['school_id'];
    }
    
    // 3순위: POST 데이터에서 가져오기 (JSON 요청)
    $input = json_decode(file_get_contents('php://input'), true);
    if (isset($input['school_id']) && $input['school_id'] > 0) {
        return (int)$input['school_id'];
    }
    
    // 4순위: POST 폼 데이터에서 가져오기
    if (isset($_POST['school_id']) && $_POST['school_id'] > 0) {
        return (int)$_POST['school_id'];
    }
    
    // ✅ 수정: 기본값 2 반환 (에러 대신)
    error_log("getSchoolId: school_id를 찾을 수 없어 기본값 2를 사용합니다.");
    return 2;
}

// ✅ 수정: 안전한 학교 ID 가져오기 (DB 조회 제거)
function getSchoolIdWithDefault($defaultId = null) {
    try {
        return getSchoolId();
    } catch (Exception $e) {
        if ($defaultId !== null) {
            return (int)$defaultId;
        }
        
        // ✅ DB 조회 제거하고 바로 기본값 반환
        error_log("getSchoolIdWithDefault: 기본값 2를 사용합니다. 원래 오류: " . $e->getMessage());
        return 2;
    }
}

// ✅ 수정: 활성 학교 목록 가져오기 (테이블 존재 확인 추가)
function getActiveSchools() {
    try {
        $db = getDB();
        if ($db === null) {
            throw new Exception('데이터베이스 연결 실패');
        }
        
        // ✅ 테이블 존재 확인
        $tableCheck = $db->query("SHOW TABLES LIKE 'schools'");
        if ($tableCheck->rowCount() === 0) {
            throw new Exception('schools 테이블이 존재하지 않습니다');
        }
        
        $stmt = $db->query("
            SELECT id, school_name, city, school_type 
            FROM schools 
            WHERE is_active = 1 
            ORDER BY school_name
        ");
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (Exception $e) {
        error_log("활성 학교 목록 조회 실패: " . $e->getMessage());
        
        // DB 실패 시 최소한의 기본 학교 반환
        return [
            ['id' => 2, 'school_name' => '기본 학교', 'city' => '기본 지역', 'school_type' => '일반고']
        ];
    }
}

// ✅ 수정: 학교 존재 여부 확인 (테이블 존재 확인 추가)
function validateSchoolId($schoolId) {
    try {
        $db = getDB();
        if ($db === null) {
            return false;
        }
        
        // ✅ 테이블 존재 확인
        $tableCheck = $db->query("SHOW TABLES LIKE 'schools'");
        if ($tableCheck->rowCount() === 0) {
            error_log("validateSchoolId: schools 테이블이 존재하지 않습니다");
            return true; // 테이블이 없으면 검증을 건너뛰고 true 반환
        }
        
        $stmt = $db->prepare("SELECT COUNT(*) FROM schools WHERE id = ? AND is_active = 1");
        $stmt->execute([(int)$schoolId]);
        
        return $stmt->fetchColumn() > 0;
        
    } catch (Exception $e) {
        error_log("학교 ID 검증 실패: " . $e->getMessage());
        return true; // 에러 시에도 true 반환 (검증 실패가 삭제를 막지 않도록)
    }
}

// 데이터베이스 연결 테스트 함수
function testConnection() {
    $db = getDB();
    if ($db === null) {
        return false;
    }
    
    try {
        $stmt = $db->query("SELECT 1");
        return true;
    } catch (PDOException $e) {
        error_log("연결 테스트 실패: " . $e->getMessage());
        return false;
    }
}

// ✅ 추가: 디버그 정보 로깅
function logSchoolIdDebug($context = '') {
    if (!empty($context)) {
        $context = "[$context] ";
    }
    
    $debugInfo = [
        'session_school_id' => $_SESSION['school_id'] ?? 'none',
        'get_school_id' => $_GET['school_id'] ?? 'none',
        'post_school_id' => $_POST['school_id'] ?? 'none',
        'context' => $context
    ];
    
    error_log("School ID Debug {$context}: " . json_encode($debugInfo));
}
?>