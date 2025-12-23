<?php
// api/curriculum/delete.php
require_once '../config.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(false, null, 'POST 요청만 허용됩니다.', 405);
    }
    
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if (!isset($data['group_id'])) {
        jsonResponse(false, null, '그룹 ID가 필요합니다.', 400);
    }
    
    $group_id = (int)$data['group_id'];
    
    $pdo = getDB();
    $pdo->beginTransaction();
    
    try {
        // 삭제 전에 그룹 정보 조회
        $stmt = $pdo->prepare("SELECT * FROM curriculum_groups WHERE id = ?");
        $stmt->execute([$group_id]);
        $group = $stmt->fetch();
        
        if (!$group) {
            throw new Exception('그룹을 찾을 수 없습니다.');
        }
        
        // 연결된 과목들 조회
        $stmt = $pdo->prepare("SELECT subject_name FROM curriculum_group_subjects WHERE group_id = ?");
        $stmt->execute([$group_id]);
        $subjects = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // 과목 연결 삭제
        $stmt = $pdo->prepare("DELETE FROM curriculum_group_subjects WHERE group_id = ?");
        $stmt->execute([$group_id]);
        $deleted_subjects = $stmt->rowCount();
        
        // 그룹 삭제
        $stmt = $pdo->prepare("DELETE FROM curriculum_groups WHERE id = ?");
        $stmt->execute([$group_id]);
        
        $pdo->commit();
        
        jsonResponse(true, [
            'deleted_group' => [
                'id' => $group_id,
                'group_name' => $group['group_name'],
                'subjects' => $subjects
            ],
            'deleted_subjects_count' => $deleted_subjects
        ], '그룹이 삭제되었습니다.');
        
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
    
} catch (Exception $e) {
    error_log('delete.php 오류: ' . $e->getMessage());
    jsonResponse(false, null, $e->getMessage(), 500);
}
?>