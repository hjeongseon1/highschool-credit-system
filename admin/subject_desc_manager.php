<?php
// admin/subject_desc_manager.php
if (session_status() == PHP_SESSION_NONE) { session_start(); }
require_once '../includes/header.php'; // 관리자 헤더 포함
require_once '../api/config.php';

$pdo = getDB();
// 모든 과목 불러오기
$stmt = $pdo->query("SELECT * FROM hs_subjects ORDER BY area ASC, name ASC");
$subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container-fluid mt-5 px-4" style="max-width: 1400px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold"><i class="bi bi-pencil-square me-2"></i>과목 설명 관리</h3>
            <p class="text-muted small mb-0">학생들에게 보여질 과목별 상세 설명을 직접 작성하고 수정할 수 있습니다.</p>
        </div>
        <div class="alert alert-info py-1 px-3 mb-0 small">
            <i class="bi bi-info-circle me-1"></i> 수정 후 입력창 밖을 클릭하면 <strong>자동 저장</strong>됩니다.
        </div>
    </div>

    <div class="card shadow-sm border-0" style="border-radius: 16px;">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4" style="width: 10%;">영역</th>
                            <th style="width: 15%;">과목명</th>
                            <th style="width: 65%;">상세 설명 (학생들에게 보여질 내용)</th>
                            <th class="text-center" style="width: 10%;">상태</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($subjects as $sub): ?>
                        <tr>
                            <td class="ps-4"><span class="badge bg-secondary bg-opacity-10 text-secondary"><?= $sub['area'] ?></span></td>
                            <td class="fw-bold"><?= $sub['name'] ?></td>
                            <td>
                                <textarea class="form-control border-0 bg-light desc-input" 
                                          data-id="<?= $sub['id'] ?>" 
                                          rows="2" 
                                          placeholder="과목에 대한 설명을 입력하세요..."
                                          style="resize: none; font-size: 0.9rem;"><?= htmlspecialchars($sub['description'] ?? '') ?></textarea>
                            </td>
                            <td class="text-center">
                                <span class="status-indicator text-muted" id="status-<?= $sub['id'] ?>">
                                    <i class="bi bi-dash-lg"></i>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const inputs = document.querySelectorAll('.desc-input');
    
    inputs.forEach(input => {
        // 입력 후 포커스가 빠져나갈 때(blur) 자동 저장
        input.addEventListener('change', async function() {
            const id = this.dataset.id;
            const text = this.value;
            const statusEl = document.getElementById(`status-${id}`);
            
            // 저장 중 표시
            statusEl.innerHTML = '<div class="spinner-border spinner-border-sm text-primary"></div>';
            
            try {
                const res = await fetch('../api/admin/save_subject_desc.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({ id: id, description: text })
                });
                const json = await res.json();
                
                if (json.success) {
                    statusEl.innerHTML = '<i class="bi bi-check-circle-fill text-success"></i>';
                    setTimeout(() => { statusEl.innerHTML = '<i class="bi bi-dash-lg text-muted"></i>'; }, 2000);
                } else {
                    alert('저장 실패');
                    statusEl.innerHTML = '<i class="bi bi-exclamation-circle text-danger"></i>';
                }
            } catch (e) {
                alert('오류 발생');
                statusEl.innerHTML = '<i class="bi bi-exclamation-circle text-danger"></i>';
            }
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>