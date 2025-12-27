<?php
// api/curriculum/save.php - 원본 로직을 모두 포함하면서 에러 방지 처리
require_once '../config.php';

try {
    // 1. 요청 검증 (원본 유지)
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(false, null, 'POST 요청만 허용됩니다.', 405);
    }

    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        jsonResponse(false, null, 'JSON 파싱 오류: ' . json_last_error_msg(), 400);
    }

    // 2. 필수 데이터 체크 (원본 유지)
    if (!isset($data['grade']) || !isset($data['group_name']) || !isset($data['hs_subjects'])) {
        jsonResponse(false, null, '필수 데이터가 부족합니다.', 400);
    }

    $school_id = getSchoolId(); // config.php에서 가져옴
    $pdo = getDB();

    // 3. 트랜잭션 시작 (데이터 안전 보장)
    $pdo->beginTransaction();

    try {
        $group_id = $data['id'] ?? null;
        $is_new = empty($group_id) || substr($group_id, 0, 5) === 'temp_';

        // 4. 그룹 정보 저장/수정 로직
        if ($is_new) {
            // 중복 이름 체크
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM hs_curriculum_groups WHERE grade = ? AND group_name = ? AND school_id = ?");
            $stmt->execute([$data['grade'], $data['group_name'], $school_id]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception("이미 존재하는 그룹명입니다.");
            }

            $stmt = $pdo->prepare("
                INSERT INTO hs_curriculum_groups 
                (grade, group_name, description, semester, min_selection, max_selection, is_required, target_track, school_id)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                (int)$data['grade'], trim($data['group_name']), trim($data['description'] ?? ''),
                (int)($data['semester'] ?? 1), (int)($data['min_selection'] ?? 1),
                (int)($data['max_selection'] ?? 1), (int)($data['is_required'] ?? 1),
                $data['target_track'] ?? '전체', $school_id
            ]);
            $group_id = $pdo->lastInsertId();
        } else {
            $stmt = $pdo->prepare("
                UPDATE hs_curriculum_groups 
                SET group_name = ?, description = ?, semester = ?, min_selection = ?, max_selection = ?, 
                    is_required = ?, target_track = ?, updated_at = CURRENT_TIMESTAMP
                WHERE id = ? AND school_id = ?
            ");
            $stmt->execute([
                trim($data['group_name']), trim($data['description'] ?? ''), (int)($data['semester'] ?? 1),
                (int)($data['min_selection'] ?? 1), (int)($data['max_selection'] ?? 1),
                (int)($data['is_required'] ?? 1), $data['target_track'] ?? '전체',
                $group_id, $school_id
            ]);
        }

        // 5. 과목 연결 데이터 갱신 (핵심 수정: INSERT IGNORE 사용하여 500 에러 방지)
        $stmt = $pdo->prepare("DELETE FROM hs_curriculum_group_subjects WHERE group_id = ?");
        $stmt->execute([$group_id]);

        $connected_count = 0;
        if (is_array($data['hs_subjects'])) {
            foreach ($data['hs_subjects'] as $subject_name) {
                $subject_name = trim($subject_name);
                if (empty($subject_name)) continue;

                // 500 에러의 주범이었던 과목 연결 부분을 INSERT IGNORE로 안전하게 처리
                $stmt = $pdo->prepare("INSERT IGNORE INTO hs_curriculum_group_subjects (group_id, subject_name, created_at) VALUES (?, ?, NOW())");
                $stmt->execute([$group_id, $subject_name]);
                $connected_count++;
            }
        }

        $pdo->commit();
        jsonResponse(true, ['group_id' => (int)$group_id, 'connected' => $connected_count], '성공적으로 저장되었습니다.');

    } catch (Exception $inner_e) {
        $pdo->rollBack();
        throw $inner_e;
    }

} catch (Exception $e) {
    error_log("저장 오류: " . $e->getMessage());
    jsonResponse(false, null, $e->getMessage(), 500); // 여기서 500 에러를 잡아서 메시지를 반환합니다.
}