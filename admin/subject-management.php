<?php
// admin/subject-management.php - 과목 관리 글래스 UI 버전
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once '../api/config.php';
try {
    $school_id = getSchoolId();
} catch (Exception $e) {
    die('학교 정보를 찾을 수 없습니다. 다시 로그인해주세요.');
}
$page_title = '과목 관리';
require_once '../includes/header.php';
?>

<link rel="stylesheet" href="../assets/css/glass.css">

<style>
    /* 전체 배경 및 레이아웃 */
    body {
        background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
        min-height: 100vh;
        padding-top: 100px !important; /* 헤더 여백 확보 */
    }

    .main-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 20px 50px 20px;
        position: relative;
        z-index: 1; /* 헤더 클릭 방해 방지 */
    }

    /* 글래스 카드 스타일 */
    .glass-card {
        background: rgba(255, 255, 255, 0.4) !important;
        backdrop-filter: blur(15px);
        -webkit-backdrop-filter: blur(15px);
        border: 1px solid rgba(255, 255, 255, 0.3) !important;
        border-radius: 20px !important;
        box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        padding: 30px;
        margin-bottom: 30px;
    }

    /* 과목 개별 카드 스타일 */
    .subject-item-card {
        background: white;
        border-radius: 15px;
        padding: 18px 22px;
        margin-bottom: 12px;
        border: 1px solid #edf2f7;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .subject-item-card:hover {
        transform: translateX(5px);
        box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        border-color: #cbd5e0;
    }

    /* 배지 및 텍스트 스타일 */
    .badge-custom {
        font-size: 0.75rem;
        padding: 4px 10px;
        border-radius: 8px;
        font-weight: 700;
        margin-right: 5px;
    }
    .type-general { background: #ebf8ff; color: #2b6cb0; border: 1px solid #bee3f8; }
    .type-career { background: #f0fff4; color: #2f855a; border: 1px solid #c6f6d5; }
    .type-convergence { background: #e6fffa; color: #2c7a7b; border: 1px solid #b2f5ea; }
    .type-professional { background: #fffaf0; color: #9c4221; border: 1px solid #feebc8; }
    
    .area-tag {
        background: #f7fafc;
        color: #4a5568;
        padding: 3px 8px;
        border-radius: 6px;
        font-size: 0.8rem;
        border: 1px solid #e2e8f0;
    }

    /* 폼 입력 요소 정밀 조정 */
    .form-control, .form-select {
        border-radius: 10px;
        border: 1px solid rgba(0,0,0,0.1);
        padding: 10px 15px;
        background: rgba(255,255,255,0.8);
    }

    .form-control:focus, .form-select:focus {
        background: white;
        box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.25);
        border-color: #667eea;
    }

    .btn-delete-link {
        color: #e53e3e;
        font-size: 0.85rem;
        font-weight: 600;
        text-decoration: none;
        padding: 5px 10px;
        border-radius: 6px;
        transition: 0.2s;
    }
    .btn-delete-link:hover {
        background: #fff5f5;
        text-decoration: underline;
    }
</style>

<div class="main-container">
    <div class="mb-4 px-2 d-flex justify-content-between align-items-end">
        <div>
            <h2 class="fw-bold text-dark mb-1">과목 마스터 관리</h2>
            <p class="text-secondary mb-0">교육과정 구성에 필요한 과목 정보를 정의합니다.</p>
        </div>
        <button class="btn btn-white shadow-sm rounded-pill px-4" onclick="refreshAll()">
            <i class="bi bi-arrow-clockwise me-1"></i> 데이터 새로고침
        </button>
    </div>

    <div class="glass-card">
        <h5 class="fw-bold mb-4 text-dark"><i class="bi bi-plus-circle-fill text-primary me-2"></i>새 과목 등록</h5>
        <form id="addSubjectForm" onsubmit="addNewSubject(event)">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label small fw-bold text-secondary">과목 이름</label>
                    <input type="text" class="form-control shadow-sm" id="subjectName" placeholder="예: 인공지능 기초" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold text-secondary">교과 영역</label>
                    <select class="form-select shadow-sm" id="subjectArea" required>
                        <option value="">선택</option>
                        <option value="국어">국어</option>
                        <option value="영어">영어</option>
                        <option value="수학">수학</option>
                        <option value="사회">사회</option>
                        <option value="과학">과학</option>
                        <option value="예술">예술</option>
                        <option value="체육">체육</option>
                        <option value="기타">기타</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold text-secondary">과목 유형</label>
                    <select class="form-select shadow-sm" id="subjectType" required>
                        <option value="">선택</option>
                        <option value="general">일반선택</option>
                        <option value="career">진로선택</option>
                        <option value="convergence">융합선택</option>
                        <option value="professional">전문교과</option>
                    </select>
                </div>
                <div class="col-md-1">
                    <label class="form-label small fw-bold text-secondary">학점</label>
                    <input type="number" class="form-control shadow-sm" id="subjectCredits" value="4" min="1" max="10">
                </div>
                <div class="col-md-1">
                    <label class="form-label small fw-bold text-secondary">추천학년</label>
                    <select class="form-select shadow-sm" id="subjectGrade">
                        <option value="2">2학년</option>
                        <option value="3">3학년</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100 py-2 fw-bold rounded-3 shadow-sm">
                        <i class="bi bi-plus-lg me-1"></i> 과목 추가
                    </button>
                </div>
            </div>
            <input type="hidden" id="subjectSemester" value="0">
        </form>
    </div>

    <div class="glass-card">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="fw-bold mb-0 text-dark">등록된 과목 리스트</h5>
            <div class="d-flex gap-2">
                <select class="form-select form-select-sm border-0 shadow-sm" id="filterArea" onchange="filterSubjects()" style="width: 120px;">
                    <option value="">전체 영역</option>
                    <option value="국어">국어</option>
                    <option value="영어">영어</option>
                    <option value="수학">수학</option>
                    <option value="사회">사회</option>
                    <option value="과학">과학</option>
                    <option value="예술">예술</option>
                    <option value="체육">체육</option>
                    <option value="기타">기타</option>
                </select>
                <select class="form-select form-select-sm border-0 shadow-sm" id="filterType" onchange="filterSubjects()" style="width: 120px;">
                    <option value="">전체 유형</option>
                    <option value="general">일반선택</option>
                    <option value="career">진로선택</option>
                    <option value="convergence">융합선택</option>
                    <option value="professional">전문교과</option>
                </select>
            </div>
        </div>

        <div id="subjectsList">
            <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status"></div>
                <p class="mt-3 text-muted">과목 데이터를 불러오는 중...</p>
            </div>
        </div>
    </div>
</div>

<script>
    let schoolId = <?php echo $school_id; ?>;
    let allSubjects = [];

    document.addEventListener('DOMContentLoaded', () => loadSubjects());

    // 1. 과목 로드
    async function loadSubjects() {
        try {
            const res = await fetch(`../api/subjects/custom/list.php?school_id=${schoolId}`);
            const data = await res.json();
            allSubjects = data.success ? (data.data || []) : [];
            displaySubjects(allSubjects);
        } catch (e) {
            console.error(e);
            displaySubjects([]);
        }
    }

    // 2. 과목 표시 (글래스 아이템형)
    function displaySubjects(subjects) {
        const container = document.getElementById('subjectsList');
        if (subjects.length === 0) {
            container.innerHTML = `<div class="text-center py-5 text-muted small"><i class="bi bi-inbox display-4 d-block mb-2 opacity-25"></i>등록된 과목이 없습니다.</div>`;
            return;
        }

        container.innerHTML = subjects.map(s => `
            <div class="subject-item-card">
                <div class="d-flex align-items-center flex-grow-1">
                    <div style="min-width: 250px;">
                        <span class="badge-custom type-${s.subject_type || s.type}">${getTypeDisplayName(s.subject_type || s.type)}</span>
                        <strong class="text-dark fs-6">${s.subject_name || s.name}</strong>
                    </div>
                    <div class="ms-4">
                        <span class="area-tag me-2">${s.area}</span>
                        <small class="text-muted">
                            <i class="bi bi-award me-1"></i>${s.credits || s.base_credits}학점 | 
                            <i class="bi bi-calendar3 me-1"></i>${s.recommended_grade || s.grade}학년
                        </small>
                    </div>
                </div>
                <div class="text-end">
                    <a href="javascript:void(0)" class="btn-delete-link" onclick="removeSubject(${s.id}, '${s.subject_name || s.name}')">
                        <i class="bi bi-trash3 me-1"></i> 삭제
                    </a>
                </div>
            </div>
        `).join('');
    }

    // 3. 과목 추가 (원본 로직 유지)
    async function addNewSubject(event) {
        event.preventDefault();
        const formData = {
            school_id: schoolId,
            name: document.getElementById('subjectName').value.trim(),
            area: document.getElementById('subjectArea').value,
            type: document.getElementById('subjectType').value,
            base_credits: parseInt(document.getElementById('subjectCredits').value),
            recommended_grade: parseInt(document.getElementById('subjectGrade').value),
            semester: parseInt(document.getElementById('subjectSemester').value),
            is_required: 0
        };

        try {
            const res = await fetch('../api/subjects/add.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(formData)
            });
            const result = await res.json();
            if (result.success) {
                showAlert('성공적으로 등록되었습니다.', 'success');
                document.getElementById('addSubjectForm').reset();
                loadSubjects();
            } else {
                showAlert(result.message, 'danger');
            }
        } catch (e) { showAlert('등록 중 오류 발생', 'danger'); }
    }

    // 4. 과목 삭제 (원본 로직 유지)
    async function removeSubject(id, name) {
        if (!confirm(`"${name}" 과목을 삭제하시겠습니까?`)) return;
        try {
            const res = await fetch('../api/subjects/delete.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id, school_id: schoolId })
            });
            const result = await res.json();
            if (result.success) {
                showAlert('삭제되었습니다.', 'success');
                loadSubjects();
            } else {
                showAlert(result.message, 'danger');
            }
        } catch (e) { showAlert('삭제 오류', 'danger'); }
    }

    // 5. 유틸리티
    function filterSubjects() {
        const area = document.getElementById('filterArea').value;
        const type = document.getElementById('filterType').value;
        const filtered = allSubjects.filter(s => {
            if (area && s.area !== area) return false;
            if (type && (s.subject_type || s.type) !== type) return false;
            return true;
        });
        displaySubjects(filtered);
    }

    function refreshAll() { loadSubjects(); showAlert('새로고침 완료', 'success'); }

    function getTypeDisplayName(type) {
        const names = { 'general': '일반선택', 'career': '진로선택', 'convergence': '융합선택', 'professional': '전문교과' };
        return names[type] || type;
    }

    function showAlert(msg, type) {
        const d = document.createElement('div');
        d.className = `alert alert-${type} shadow-lg position-fixed fade show`;
        d.style.cssText = 'top: 100px; right: 25px; z-index: 99999; border-radius: 12px; border:none;';
        d.innerHTML = msg + '<button type="button" class="btn-close ms-2" data-bs-dismiss="alert"></button>';
        document.body.appendChild(d);
        setTimeout(() => d.remove(), 3000);
    }
</script>

<?php include '../includes/footer.php'; ?>