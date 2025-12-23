<?php
// api/school/list.php - 학교 목록 조회 API
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');
require_once '../config.php';

try {
    $db = getDB();
    
    // ✅ 수정: 테스트 고등학교 제외하고 학교 목록 조회
    $sql = "SELECT id, school_name, city, school_type 
            FROM schools 
            WHERE school_name NOT LIKE '%테스트%' 
              AND school_name NOT LIKE '%test%'
              AND school_name NOT LIKE '%Test%'
              AND school_name NOT LIKE '%TEST%'
            ORDER BY 
                CASE 
                    WHEN school_name LIKE '%우성%' THEN 1
                    WHEN school_name LIKE '%모락%' THEN 2  
                    WHEN school_name LIKE '%백운%' THEN 3
                    WHEN school_name LIKE '%의왕고%' THEN 4
                    ELSE 5
                END, 
                school_name";
    
    $stmt = $db->prepare($sql);
    $stmt->execute();
    
    $schools = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // C# 모델에 맞게 데이터 변환
    $schoolList = [];
    foreach ($schools as $school) {
        $schoolList[] = [
            'Id' => (int)$school['id'],
            'SchoolName' => $school['school_name'],
            'Region' => $school['city'] ?? '',
            'DisplayName' => $school['school_name'] . ' (' . ($school['city'] ?? '지역미상') . ')'
        ];
    }
    
    // 성공 응답
    echo json_encode([
        'Success' => true,
        'Data' => $schoolList,
        'Message' => '학교 목록 조회 성공',
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_UNESCAPED_UNICODE);
    
    error_log("학교 목록 API 호출 성공: " . count($schoolList) . "개 학교 (테스트 고등학교 제외)");
    
} catch (Exception $e) {
    error_log("학교 목록 API 오류: " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'Success' => false,
        'Data' => null,
        'Message' => '학교 목록 조회 중 오류가 발생했습니다.',
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_UNESCAPED_UNICODE);
}
?>