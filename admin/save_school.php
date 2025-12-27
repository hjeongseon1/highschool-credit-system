<?php
// ============================================
// api/admin/save_school.php - 학교 신규 등록
// ============================================
header('Content-Type: application/json; charset=utf-8');
if (session_status() == PHP_SESSION_NONE) { session_start(); }
require_once '../config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== '최고관리자') {
    echo json_encode(['success' => false, 'message' => '권한이 없습니다.']);
    exit;
}

$pdo = getDB();

try {
    $official_code = $_POST['official_code'] ?? null;
    $school_name = $_POST['school_name'] ?? null;

    if (!$official_code || !$school_name) {
        throw new Exception('필수 항목이 누락되었습니다.');
    }

    // 고유번호 중복 확인
    $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM hs_schools WHERE official_code = :code");
    $checkStmt->execute([':code' => $official_code]);
    
    if ($checkStmt->fetchColumn() > 0) {
        throw new Exception("학교 고유번호 '{$official_code}'는 이미 사용 중입니다.");
    }

    // 학교 등록 (id는 AUTO_INCREMENT로 자동 생성)
    $stmt = $pdo->prepare("
        INSERT INTO hs_schools (official_code, school_name, created_at, updated_at) 
        VALUES (:code, :name, NOW(), NOW())
    ");
    
    $stmt->execute([
        ':code' => $official_code,
        ':name' => $school_name
    ]);

    echo json_encode([
        'success' => true,
        'message' => '학교가 등록되었습니다.',
        'id' => $pdo->lastInsertId()
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}


// ============================================
// api/admin/update_school.php - 학교 정보 수정
// ============================================
?>
<?php
header('Content-Type: application/json; charset=utf-8');
if (session_status() == PHP_SESSION_NONE) { session_start(); }
require_once '../config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== '최고관리자') {
    echo json_encode(['success' => false, 'message' => '권한이 없습니다.']);
    exit;
}

$pdo = getDB();

try {
    $id = $_POST['id'] ?? null;
    $official_code = $_POST['official_code'] ?? null;
    $school_name = $_POST['school_name'] ?? null;

    if (!$id || !$official_code || !$school_name) {
        throw new Exception('필수 항목이 누락되었습니다.');
    }

    // 고유번호 중복 확인 (자기 자신 제외)
    $checkStmt = $pdo->prepare("
        SELECT COUNT(*) FROM hs_schools 
        WHERE official_code = :code AND id != :id
    ");
    $checkStmt->execute([':code' => $official_code, ':id' => $id]);
    
    if ($checkStmt->fetchColumn() > 0) {
        throw new Exception("학교 고유번호 '{$official_code}'는 이미 사용 중입니다.");
    }

    // 학교 정보 수정 (id는 변경하지 않음)
    $stmt = $pdo->prepare("
        UPDATE hs_schools 
        SET official_code = :code, 
            school_name = :name, 
            updated_at = NOW() 
        WHERE id = :id
    ");
    
    $stmt->execute([
        ':code' => $official_code,
        ':name' => $school_name,
        ':id' => $id
    ]);

    echo json_encode([
        'success' => true,
        'message' => '학교 정보가 수정되었습니다.'
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>