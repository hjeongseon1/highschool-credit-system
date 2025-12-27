<?php
// admin/fix_subjects.php - 누락된 과목 데이터 복구 도구
include '../api/config.php';
// 관리자 권한 체크 등은 생략하거나 필요시 추가
// if (!isAdmin()) die('권한이 없습니다.');
echo "<h1>교육과정 과목 데이터 복구 도구</h1>";
echo "<p>hs_curriculum_group_subjects에는 있지만 hs_subjects에 없는 과목을 찾아 복구합니다.</p>";
echo "<hr>";
try {
    $pdo = getDB();
    $school_id = getSchoolId(); // 현재 로그인한 학교 ID
    // 1. 누락된 과목 찾기
    // hs_curriculum_group_subjects에 있는 subject_name 중 hs_subjects에 없는 것 조회
    $sql = "
        SELECT DISTINCT cgs.subject_name 
        FROM hs_curriculum_group_subjects cgs
        LEFT JOIN hs_subjects s ON cgs.subject_name = s.name AND s.school_id = :school_id
        WHERE s.id IS NULL
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':school_id' => $school_id]);
    $missing_subjects = $stmt->fetchAll(PDO::FETCH_COLUMN);
    if (empty($missing_subjects)) {
        echo "<h3 style='color: green;'>✅ 누락된 과목이 없습니다. 모든 데이터가 정상입니다.</h3>";
        exit;
    }
    echo "<h3>⚠️ 총 " . count($missing_subjects) . "개의 누락된 과목을 발견했습니다:</h3>";
    echo "<ul>";
    foreach ($missing_subjects as $name) {
        echo "<li>" . htmlspecialchars($name) . "</li>";
    }
    echo "</ul>";
    // 2. 복구 실행 버튼
    if (!isset($_POST['execute'])) {
        echo "
        <form method='post'>
            <input type='hidden' name='execute' value='1'>
            <button type='submit' style='padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer;'>
                🚀 지금 복구하기
            </button>
        </form>";
    } else {
        // 3. 실제 복구 로직
        echo "<hr><h3>🔄 복구 작업 시작...</h3>";
        // 외래 키 체크 비활성화 (학교 ID 문제 우회)
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
        $success_count = 0;
        $fail_count = 0;
        $insert_stmt = $pdo->prepare("
            INSERT INTO hs_subjects (school_id, name, type, area, base_credits, created_at)
            VALUES (:school_id, :name, 'general', '기타', 4, NOW())
        ");
        foreach ($missing_subjects as $name) {
            try {
                $insert_stmt->execute([
                    ':school_id' => $school_id,
                    ':name' => $name
                ]);
                echo "<div style='color: green;'>✔ '{$name}' 복구 완료 (일반선택/기타/4학점)</div>";
                $success_count++;
            } catch (Exception $e) {
                echo "<div style='color: red;'>❌ '{$name}' 복구 실패: " . $e->getMessage() . "</div>";
                $fail_count++;
            }
        }
        // 외래 키 체크 다시 활성화
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
        echo "<hr>";
        echo "<h3>결과 요약</h3>";
        echo "<p>성공: {$success_count}개</p>";
        echo "<p>실패: {$fail_count}개</p>";
        echo "<br><a href='curriculum.php'>교육과정 관리로 돌아가기</a>";
    }
} catch (Exception $e) {
    echo "<h2 style='color: red;'>오류 발생: " . $e->getMessage() . "</h2>";
}
?>