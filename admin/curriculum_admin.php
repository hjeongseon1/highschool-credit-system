<?php
// admin/curriculum_admin.php - 교육과정 데이터 관리 도구 (필수/선택 구분)
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$page_title = '교육과정 데이터 관리';
require_once '../includes/header.php';
require_once '../api/config.php';

// 학교 ID 가져오기
try {
    $school_id = getSchoolId();
} catch (Exception $e) {
    die('학교 정보를 찾을 수 없습니다. 다시 로그인해주세요.');
}

// 데이터베이스 연결
$pdo = getDB();
if (!$pdo) {
    die('데이터베이스 연결 실패');
}

// POST 요청 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        $pdo->beginTransaction();
        
        switch ($action) {
            case 'delete_group':
                $group_id = (int)$_POST['group_id'];
                // 해당 학교 그룹인지 확인
                $stmt = $pdo->prepare("SELECT id FROM curriculum_groups WHERE id = ? AND school_id = ?");
                $stmt->execute([$group_id, $school_id]);
                if (!$stmt->fetch()) {
                    throw new Exception('해당 그룹을 찾을 수 없습니다.');
                }
                
                // 과목 연결 먼저 삭제
                $stmt = $pdo->prepare("DELETE FROM curriculum_group_subjects WHERE group_id = ?");
                $stmt->execute([$group_id]);
                // 그룹 삭제
                $stmt = $pdo->prepare("DELETE FROM curriculum_groups WHERE id = ? AND school_id = ?");
                $stmt->execute([$group_id, $school_id]);
                $message = '그룹이 삭제되었습니다.';
                break;
                
            case 'delete_all_grade':
                $grade = (int)$_POST['grade'];
                // 해당 학교, 해당 학년의 모든 그룹 ID 조회
                $stmt = $pdo->prepare("SELECT id FROM curriculum_groups WHERE grade = ? AND school_id = ?");
                $stmt->execute([$grade, $school_id]);
                $group_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
                
                if (!empty($group_ids)) {
                    $placeholders = str_repeat('?,', count($group_ids) - 1) . '?';
                    // 과목 연결 삭제
                    $stmt = $pdo->prepare("DELETE FROM curriculum_group_subjects WHERE group_id IN ($placeholders)");
                    $stmt->execute($group_ids);
                    // 그룹 삭제
                    $stmt = $pdo->prepare("DELETE FROM curriculum_groups WHERE grade = ? AND school_id = ?");
                    $stmt->execute([$grade, $school_id]);
                }
                $message = "{$grade}학년 모든 그룹이 삭제되었습니다.";
                break;
                
            case 'delete_all':
                // 해당 학교의 모든 그룹 ID 조회
                $stmt = $pdo->prepare("SELECT id FROM curriculum_groups WHERE school_id = ?");
                $stmt->execute([$school_id]);
                $group_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
                
                if (!empty($group_ids)) {
                    $placeholders = str_repeat('?,', count($group_ids) - 1) . '?';
                    // 과목 연결 삭제
                    $stmt = $pdo->prepare("DELETE FROM curriculum_group_subjects WHERE group_id IN ($placeholders)");
                    $stmt->execute($group_ids);
                }
                // 그룹 삭제
                $stmt = $pdo->prepare("DELETE FROM curriculum_groups WHERE school_id = ?");
                $stmt->execute([$school_id]);
                $message = '모든 교육과정 데이터가 삭제되었습니다.';
                break;
        }
        
        $pdo->commit();
        $success = true;
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $message = '오류: ' . $e->getMessage();
        $success = false;
    }
}

// 현재 데이터 조회
try {
    // 학년별 통계 (필수/선택 구분)
    $stmt = $pdo->prepare("
        SELECT 
            grade,
            is_required,
            COUNT(*) as group_count,
            MIN(created_at) as first_created,
            MAX(created_at) as last_created
        FROM curriculum_groups 
        WHERE school_id = ?
        GROUP BY grade, is_required
        ORDER BY grade, is_required DESC
    ");
    $stmt->execute([$school_id]);
    $grade_stats = $stmt->fetchAll();
    
    // 전체 그룹 목록 (필수/선택 구분)
    $stmt = $pdo->prepare("
        SELECT 
            cg.*,
            COUNT(cgs.id) as subject_count
        FROM curriculum_groups cg
        LEFT JOIN curriculum_group_subjects cgs ON cg.id = cgs.group_id
        WHERE cg.school_id = ?
        GROUP BY cg.id
        ORDER BY cg.grade, cg.is_required DESC, cg.created_at DESC
    ");
    $stmt->execute([$school_id]);
    $all_groups = $stmt->fetchAll();
    
    // 전체 통계
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM curriculum_groups WHERE school_id = ?");
    $stmt->execute([$school_id]);
    $total_groups = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM curriculum_groups WHERE school_id = ? AND is_required = 1");
    $stmt->execute([$school_id]);
    $total_required = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM curriculum_groups WHERE school_id = ? AND is_required = 0");
    $stmt->execute([$school_id]);
    $total_optional = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM curriculum_group_subjects cgs
        JOIN curriculum_groups cg ON cgs.group_id = cg.id
        WHERE cg.school_id = ?
    ");
    $stmt->execute([$school_id]);
    $total_subjects = $stmt->fetchColumn();
    
} catch (Exception $e) {
    $error_message = '데이터 조회 오류: ' . $e->getMessage();
}
?>

<style>
.admin-header {
    background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
    color: white;
    padding: 2rem 0;
    margin-bottom: 2rem;
}

.stats-card {
    background: white;
    border-radius: 10px;
    padding: 1.5rem;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    margin-bottom: 1rem;
    text-align: center;
}

.stats-card h3 {
    font-size: 2.5rem;
    font-weight: bold;
    margin-bottom: 0.5rem;
}

.danger-zone {
    background: #fff5f5;
    border: 2px solid #fed7d7;
    border-radius: 10px;
    padding: 1.5rem;
    margin: 2rem 0;
}

.group-item {
    background: white;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    padding: 1rem;
    margin-bottom: 0.5rem;
    transition: all 0.2s ease;
}

.group-item:hover {
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    transform: translateY(-1px);
}

.group-item.required {
    border-left: 4px solid #dc3545;
    background: #fff5f5;
}

.group-item.optional {
    border-left: 4px solid #0d6efd;
    background: #f8f9ff;
}

.empty-state {
    text-align: center;
    padding: 3rem;
    color: #6c757d;
}

.empty-state i {
    font-size: 3rem;
    margin-bottom: 1rem;
    opacity: 0.5;
}

.section-header {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border-radius: 8px;
    padding: 1rem;
    margin: 1.5rem 0 1rem 0;
    border-left: 4px solid;
}

.section-header.required {
    border-left-color: #dc3545;
}

.section-header.optional {
    border-left-color: #0d6efd;
}
</style>

<div class="admin-header">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1><i class="bi bi-tools"></i> 교육과정 데이터 관리</h1>
                <p class="mb-0">잘못된 데이터나 테스트 데이터를 정리할 수 있습니다.</p>
            </div>
            <div class="col-md-4 text-end">
                <a href="curriculum.php" class="btn btn-light btn-lg">
                    <i class="bi bi-arrow-left"></i> 교육과정 관리로 돌아가기
                </a>
            </div>
        </div>
    </div>
</div>

<div class="container">
    <?php if (isset($success)): ?>
        <div class="alert alert-<?= $success ? 'success' : 'danger' ?> alert-dismissible fade show">
            <?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if (isset($error_message)): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($error_message) ?>
        </div>
    <?php endif; ?>

    <!-- 통계 요약 -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="stats-card">
                <h3 class="text-primary"><?= $total_groups ?? 0 ?></h3>
                <p class="mb-0">총 그룹 수</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stats-card">
                <h3 class="text-danger"><?= $total_required ?? 0 ?></h3>
                <p class="mb-0">필수 그룹</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stats-card">
                <h3 class="text-primary"><?= $total_optional ?? 0 ?></h3>
                <p class="mb-0">선택 그룹</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stats-card">
                <h3 class="text-success"><?= $total_subjects ?? 0 ?></h3>
                <p class="mb-0">총 과목 연결</p>
            </div>
        </div>
    </div>

    <?php if (empty($all_groups)): ?>
        <!-- 데이터 없음 상태 -->
        <div class="card">
            <div class="card-body">
                <div class="empty-state">
                    <i class="bi bi-inbox"></i>
                    <h4>교육과정 데이터가 없습니다</h4>
                    <p>아직 생성된 그룹이 없습니다. 교육과정 관리에서 새 그룹을 만들어보세요.</p>
                    <a href="curriculum.php" class="btn btn-primary">
                        <i class="bi bi-plus"></i> 교육과정 관리로 이동
                    </a>
                </div>
            </div>
        </div>
    <?php else: ?>
        <!-- 학년별 통계 -->
        <?php if (!empty($grade_stats)): ?>
        <div class="card mb-4">
            <div class="card-header">
                <h5><i class="bi bi-bar-chart"></i> 학년별 상세 통계</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>학년</th>
                                <th>그룹 유형</th>
                                <th>그룹 수</th>
                                <th>최초 생성일</th>
                                <th>최근 생성일</th>
                                <th>관리</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($grade_stats as $stat): ?>
                            <tr>
                                <td><strong><?= $stat['grade'] ?>학년</strong></td>
                                <td>
                                    <?php if ($stat['is_required'] == 1): ?>
                                        <span class="badge bg-danger"><i class="bi bi-pin-fill"></i> 필수 그룹</span>
                                    <?php else: ?>
                                        <span class="badge bg-primary"><i class="bi bi-collection"></i> 선택 그룹</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= $stat['group_count'] ?>개</td>
                                <td><?= date('Y-m-d H:i', strtotime($stat['first_created'])) ?></td>
                                <td><?= date('Y-m-d H:i', strtotime($stat['last_created'])) ?></td>
                                <td>
                                    <form method="post" style="display: inline;" onsubmit="return confirm('<?= $stat['grade'] ?>학년의 모든 그룹(<?= $stat['group_count'] ?>개)을 삭제하시겠습니까?')">
                                        <input type="hidden" name="action" value="delete_all_grade">
                                        <input type="hidden" name="grade" value="<?= $stat['grade'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            <i class="bi bi-trash"></i> <?= $stat['grade'] ?>학년 전체 삭제
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- 전체 그룹 목록 (필수/선택 구분) -->
        <div class="card mb-4">
            <div class="card-header">
                <h5><i class="bi bi-list"></i> 전체 그룹 목록 (<?= count($all_groups) ?>개)</h5>
            </div>
            <div class="card-body">
                <?php 
                $current_grade = null;
                $current_type = null;
                foreach ($all_groups as $group): 
                    // 학년이 바뀌거나 필수/선택 타입이 바뀔 때 섹션 헤더 표시
                    if ($current_grade !== $group['grade'] || $current_type !== $group['is_required']):
                        $current_grade = $group['grade'];
                        $current_type = $group['is_required'];
                        $type_text = $group['is_required'] == 1 ? '필수 그룹' : '선택 그룹';
                        $type_class = $group['is_required'] == 1 ? 'required' : 'optional';
                        $type_icon = $group['is_required'] == 1 ? 'bi-pin-fill' : 'bi-collection';
                ?>
                <div class="section-header <?= $type_class ?>">
                    <h6 class="mb-0">
                        <i class="bi <?= $type_icon ?>"></i>
                        <?= $group['grade'] ?>학년 <?= $type_text ?>
                    </h6>
                </div>
                <?php endif; ?>

                <div class="group-item <?= $group['is_required'] == 1 ? 'required' : 'optional' ?>">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h6 class="mb-1">
                                <span class="badge bg-<?= $group['grade'] == 2 ? 'primary' : 'success' ?>">
                                    <?= $group['grade'] ?>학년
                                </span>
                                <?php if ($group['is_required'] == 1): ?>
                                    <span class="badge bg-danger"><i class="bi bi-pin-fill"></i> 필수</span>
                                <?php else: ?>
                                    <span class="badge bg-primary"><i class="bi bi-collection"></i> 선택</span>
                                <?php endif; ?>
                                <?= htmlspecialchars($group['group_name']) ?>
                            </h6>
                            <small class="text-muted">
                                <i class="bi bi-hash"></i> ID: <?= $group['id'] ?> |
                                <i class="bi bi-book"></i> 과목: <?= $group['subject_count'] ?>개 |
                                <?php if ($group['is_required'] == 0): ?>
                                    <i class="bi bi-check-square"></i> 선택: <?= $group['min_selection'] ?>~<?= $group['max_selection'] ?>개 |
                                <?php endif; ?>
                                <i class="bi bi-calendar"></i> 생성: <?= date('Y-m-d H:i', strtotime($group['created_at'])) ?>
                                <?php if ($group['description']): ?>
                                <br><i class="bi bi-info-circle"></i> <?= htmlspecialchars($group['description']) ?>
                                <?php endif; ?>
                            </small>
                        </div>
                        <div class="col-md-4 text-end">
                            <form method="post" style="display: inline;" onsubmit="return confirm('그룹 \"<?= htmlspecialchars($group['group_name']) ?>\"과(와) 연결된 <?= $group['subject_count'] ?>개 과목을 모두 삭제하시겠습니까?')">
                                <input type="hidden" name="action" value="delete_group">
                                <input type="hidden" name="group_id" value="<?= $group['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                    <i class="bi bi-trash"></i> 삭제
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- 위험 구역 -->
        <div class="danger-zone">
            <h4 class="text-danger"><i class="bi bi-exclamation-triangle-fill"></i> 위험 구역</h4>
            <p class="text-muted">다음 작업은 되돌릴 수 없습니다. 신중하게 선택하세요.</p>
            
            <div class="text-center">
                <form method="post" style="display: inline;" onsubmit="return confirm('정말로 모든 교육과정 데이터(<?= $total_groups ?>개 그룹, <?= $total_subjects ?>개 과목 연결)를 삭제하시겠습니까?\\n\\n이 작업은 되돌릴 수 없습니다!')">
                    <input type="hidden" name="action" value="delete_all">
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-trash3-fill"></i> 모든 교육과정 데이터 삭제
                    </button>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<?php include '../includes/footer.php'; ?>