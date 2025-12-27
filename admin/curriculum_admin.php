<?php
// admin/curriculum_admin.php - 교육과정 데이터 관리 도구 (학년별 과목명 노출 버전)
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$page_title = '데이터 관리';
require_once '../includes/header.php';
require_once '../api/config.php';

try {
    $school_id = getSchoolId();
    $pdo = getDB();
} catch (Exception $e) {
    die('학교 정보를 찾을 수 없습니다.');
}

// POST 요청 처리 (기존 삭제 로직 유지)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        $pdo->beginTransaction();
        switch ($action) {
            case 'delete_group':
                $group_id = (int)$_POST['group_id'];
                $pdo->prepare("DELETE FROM hs_curriculum_group_subjects WHERE group_id = ?")->execute([$group_id]);
                $pdo->prepare("DELETE FROM hs_curriculum_groups WHERE id = ? AND school_id = ?")->execute([$group_id, $school_id]);
                break;
            case 'delete_all_grade':
                $grade = (int)$_POST['grade'];
                $stmt = $pdo->prepare("SELECT id FROM hs_curriculum_groups WHERE grade = ? AND school_id = ?");
                $stmt->execute([$grade, $school_id]);
                $ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
                if (!empty($ids)) {
                    $placeholders = str_repeat('?,', count($ids) - 1) . '?';
                    $pdo->prepare("DELETE FROM hs_curriculum_group_subjects WHERE group_id IN ($placeholders)")->execute($ids);
                    $pdo->prepare("DELETE FROM hs_curriculum_groups WHERE grade = ? AND school_id = ?")->execute([$grade, $school_id]);
                }
                break;
            case 'delete_all':
                $stmt = $pdo->prepare("SELECT id FROM hs_curriculum_groups WHERE school_id = ?");
                $stmt->execute([$school_id]);
                $ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
                if (!empty($ids)) {
                    $placeholders = str_repeat('?,', count($ids) - 1) . '?';
                    $pdo->prepare("DELETE FROM hs_curriculum_group_subjects WHERE group_id IN ($placeholders)")->execute($ids);
                }
                $pdo->prepare("DELETE FROM hs_curriculum_groups WHERE school_id = ?")->execute([$school_id]);
                break;
        }
        $pdo->commit();
    } catch (Exception $e) { $pdo->rollBack(); }
}

// [수정] 학년별 요약에서 중복 제거된 과목 리스트를 가져옴
$grade_stats = $pdo->prepare("
    SELECT 
        cg.grade, 
        cg.is_required, 
        COUNT(DISTINCT cg.id) as group_count,
        GROUP_CONCAT(DISTINCT cgs.subject_name ORDER BY cgs.subject_name SEPARATOR ', ') as grade_subjects
    FROM hs_curriculum_groups cg
    LEFT JOIN hs_curriculum_group_subjects cgs ON cg.id = cgs.group_id
    WHERE cg.school_id = ?
    GROUP BY cg.grade, cg.is_required
    ORDER BY cg.grade, cg.is_required DESC
");
$grade_stats->execute([$school_id]);
$grade_stats = $grade_stats->fetchAll();

// 개별 그룹 상세 리스트
$all_groups = $pdo->prepare("
    SELECT 
        cg.*, 
        GROUP_CONCAT(cgs.subject_name ORDER BY cgs.id SEPARATOR ', ') as subjects_list
    FROM hs_curriculum_groups cg 
    LEFT JOIN hs_curriculum_group_subjects cgs ON cg.id = cgs.group_id 
    WHERE cg.school_id = ? 
    GROUP BY cg.id 
    ORDER BY cg.grade, cg.is_required DESC, cg.created_at DESC
");
$all_groups->execute([$school_id]);
$all_groups = $all_groups->fetchAll();
?>

<style>
    body { background-color: #f8f9fa; padding-top: 80px; }
    .admin-wrapper { position: relative; z-index: 1; max-width: 1000px; margin: 0 auto; padding: 20px; }
    .glass-section { background: rgba(255, 255, 255, 0.6); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); border: 1px solid rgba(255, 255, 255, 0.4); border-radius: 16px; padding: 25px; margin-bottom: 25px; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.03); }
    .list-item { background: white; border-radius: 12px; padding: 16px 20px; margin-bottom: 10px; border: 1px solid #eee; display: flex; justify-content: space-between; align-items: flex-start; }
    .type-badge { font-size: 0.7rem; font-weight: 700; padding: 2px 6px; border-radius: 4px; margin-right: 6px; vertical-align: middle; }
    .badge-req { background: #fee2e2; color: #dc2626; }
    .badge-opt { background: #e0f2fe; color: #0284c7; }
    .subjects-text { color: #64748b; font-size: 0.85rem; margin-top: 5px; display: block; line-height: 1.5; }
    .btn-del { background: none; border: none; color: #94a3b8; font-size: 0.8rem; font-weight: 500; }
    .btn-del:hover { color: #ef4444; text-decoration: underline; }
    .danger-text { color: #ef4444; font-size: 0.8rem; text-decoration: none; }
    
    /* 학년별 요약 전용 스타일 */
    .grade-summary-row { border-bottom: 1px solid #edf2f7; padding: 15px 0; }
    .grade-summary-row:last-child { border-bottom: none; }
</style>

<div class="admin-wrapper">
    <div class="mb-4">
        <h4 class="fw-bold mb-1">기초 데이터 관리</h4>
        <p class="text-muted small">학년별 등록 과목과 세부 그룹 설정을 관리합니다.</p>
    </div>

    <div class="glass-section">
        <h6 class="fw-bold mb-3 small text-uppercase" style="letter-spacing: 1px;">학년별 과목 요약</h6>
        <?php foreach ($grade_stats as $stat): ?>
            <div class="grade-summary-row d-flex justify-content-between align-items-start">
                <div style="flex: 1; padding-right: 20px;">
                    <div class="mb-1">
                        <strong class="me-2"><?= $stat['grade'] ?>학년</strong>
                        <?= $stat['is_required'] ? '<span class="type-badge badge-req">필수</span>' : '<span class="type-badge badge-opt">선택</span>' ?>
                        <span class="small text-muted">(그룹 <?= $stat['group_count'] ?>개)</span>
                    </div>
                    <div class="small text-secondary">
                        <span class="fw-bold text-dark">등록 과목:</span> 
                        <?= $stat['grade_subjects'] ? htmlspecialchars($stat['grade_subjects']) : '<span class="text-warning">없음</span>' ?>
                    </div>
                </div>
                <form method="post" onsubmit="return confirm('<?= $stat['grade'] ?>학년 모든 데이터를 삭제하시겠습니까?')">
                    <input type="hidden" name="action" value="delete_all_grade">
                    <input type="hidden" name="grade" value="<?= $stat['grade'] ?>">
                    <button type="submit" class="btn-del">전체 삭제</button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="glass-section">
        <h6 class="fw-bold mb-3 small text-uppercase" style="letter-spacing: 1px;">전체 그룹 및 과목 상세</h6>
        <?php foreach ($all_groups as $group): ?>
            <div class="list-item">
                <div style="flex: 1; padding-right: 20px;">
                    <div>
                        <?= $group['is_required'] ? '<span class="type-badge badge-req">필수</span>' : '<span class="type-badge badge-opt">선택</span>' ?>
                        <span class="fw-bold text-dark"><?= htmlspecialchars($group['group_name']) ?></span>
                        <small class="text-muted ms-2">(<?= $group['grade'] ?>학년)</small>
                    </div>
                    <span class="subjects-text">
                        <strong>포함 과목:</strong> <?= $group['subjects_list'] ? htmlspecialchars($group['subjects_list']) : '<span class="text-warning">연결된 과목 없음</span>' ?>
                    </span>
                </div>
                <form method="post" onsubmit="return confirm('이 그룹을 삭제하시겠습니까?')">
                    <input type="hidden" name="action" value="delete_group">
                    <input type="hidden" name="group_id" value="<?= $group['id'] ?>">
                    <button type="submit" class="btn-del">삭제</button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="text-center mt-5 mb-5">
        <form method="post" onsubmit="return confirm('모든 데이터를 초기화하시겠습니까?')">
            <input type="hidden" name="action" value="delete_all">
            <button type="submit" class="btn btn-link danger-text">전체 데이터 초기화</button>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>