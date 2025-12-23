<?php
// api/student/save_selection.php
require_once '../config.php';

// POST 데이터 받기
$input = json_decode(file_get_contents('php://input'), true);

// 필수 파라미터 체크
if (!isset($input['student_id']) || !isset($input['curriculum_id']) || 
    !isset($input['target_grade']) || !isset($input['selections'])) {
    jsonResponse(false, '필수 파라미터가 누락되었습니다.');
}

try {
    $db = getDB();
    $db->beginTransaction();
    
    // 기존 선택 확인
    $checkSql = "SELECT id FROM student_selections 
                 WHERE student_id = ? AND curriculum_id = ? AND target_grade = ?";
    $checkStmt = $db->prepare($checkSql);
    $checkStmt->execute([
        $input['student_id'],
        $input['curriculum_id'],
        $input['target_grade']
    ]);
    
    $existingSelection = $checkStmt->fetch();
    
    if ($existingSelection) {
        // 기존 선택 업데이트
        $selectionId = $existingSelection['id'];
        
        // 기존 상세 내역 삭제
        $deleteSql = "DELETE FROM student_selection_details WHERE selection_id = ?";
        $deleteStmt = $db->prepare($deleteSql);
        $deleteStmt->execute([$selectionId]);
        
        // 선택 정보 업데이트
        $updateSql = "UPDATE student_selections 
                      SET is_finalized = ?, counselor_teacher_id = ?, notes = ?,
                          updated_at = CURRENT_TIMESTAMP
                      WHERE id = ?";
        $updateStmt = $db->prepare($updateSql);
        $updateStmt->execute([
            $input['is_finalized'] ?? false,
            $input['teacher_id'] ?? null,
            $input['notes'] ?? null,
            $selectionId
        ]);
    } else {
        // 새 선택 추가
        $insertSql = "INSERT INTO student_selections 
                      (student_id, curriculum_id, target_grade, is_finalized, 
                       counselor_teacher_id, notes)
                      VALUES (?, ?, ?, ?, ?, ?)";
        $insertStmt = $db->prepare($insertSql);
        $insertStmt->execute([
            $input['student_id'],
            $input['curriculum_id'],
            $input['target_grade'],
            $input['is_finalized'] ?? false,
            $input['teacher_id'] ?? null,
            $input['notes'] ?? null
        ]);
        
        $selectionId = $db->lastInsertId();
    }
    
    // 선택 상세 저장
    $detailSql = "INSERT INTO student_selection_details 
                  (selection_id, group_id, subject_id, credits)
                  VALUES (?, ?, ?, ?)";
    $detailStmt = $db->prepare($detailSql);
    
    foreach ($input['selections'] as $selection) {
        $detailStmt->execute([
            $selectionId,
            $selection['group_id'],
            $selection['subject_id'],
            $selection['credits']
        ]);
    }
    
    // 상담 기록 저장
    if (isset($input['counseling_record'])) {
        $counselingSql = "INSERT INTO counseling_records 
                          (student_id, teacher_id, selection_id, question, 
                           recommendation, warnings, selected_subjects, notes)
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $counselingStmt = $db->prepare($counselingSql);
        $counselingStmt->execute([
            $input['student_id'],
            $input['teacher_id'] ?? null,
            $selectionId,
            $input['counseling_record']['question'] ?? null,
            $input['counseling_record']['recommendation'] ?? null,
            json_encode($input['counseling_record']['warnings'] ?? []),
            json_encode($input['counseling_record']['selected_subjects'] ?? []),
            $input['counseling_record']['notes'] ?? null
        ]);
    }
    
    $db->commit();
    
    jsonResponse(true, '과목 선택이 저장되었습니다.', ['selection_id' => $selectionId]);
    
} catch (Exception $e) {
    $db->rollBack();
    jsonResponse(false, '저장 실패: ' . $e->getMessage());
}