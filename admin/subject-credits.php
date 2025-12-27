<?php
// admin/subject-credits.php - 과목 학점 관리 (DB 연동 및 영역 분류 최적화)
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$page_title = '과목 학점 설정';
require_once '../includes/header.php';
require_once '../api/config.php';

try {
    $school_id = getSchoolId();
} catch (Exception $e) {
    die('학교 정보를 찾을 수 없습니다.');
}
?>

<link rel="stylesheet" href="../assets/css/glass.css">

<style>
    body {
        background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
        min-height: 100vh;
        padding-top: 100px !important;
    }
    .navbar { z-index: 10000 !important; }
    .main-container { max-width: 1500px; margin: 0 auto; padding: 0 25px 50px 25px; position: relative; z-index: 1; }
    
    .glass-card {
        background: rgba(255, 255, 255, 0.45) !important;
        backdrop-filter: blur(15px);
        -webkit-backdrop-filter: blur(15px);
        border: 1px solid rgba(255, 255, 255, 0.3) !important;
        border-radius: 20px !important;
        box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        padding: 25px;
        margin-bottom: 25px;
    }

    .table-responsive { border-radius: 15px; overflow: hidden; background: white; border: none; }
    .table thead th { background-color: #f1f5f9; color: #475569; font-weight: 700; font-size: 0.8rem; padding: 15px 10px; border: none; text-align: center; }
    .table tbody td { padding: 12px 10px; vertical-align: middle; border-bottom: 1px solid #f1f5f9; font-size: 0.9rem; }

    .credit-input {
        width: 70px; text-align: center; border: 1px solid #e2e8f0; border-radius: 8px; padding: 5px; font-weight: 700; transition: all 0.2s;
    }
    .credit-input.modified { background-color: #fffbeb; border-color: #fbbf24; color: #b45309; box-shadow: 0 0 0 3px rgba(251, 191, 36, 0.2); }

    .loading-overlay {
        display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%;
        background: rgba(0, 0, 0, 0.4); backdrop-filter: blur(5px); z-index: 99999;
        justify-content: center; align-items: center;
    }
</style>

<div class="loading-overlay" id="loadingOverlay">
    <div class="text-center text-white">
        <div class="spinner-border mb-3" role="status"></div>
        <h5 class="fw-bold">변경사항을 저장 중입니다...</h5>
    </div>
</div>

<div class="main-container">
    <div class="d-flex justify-content-between align-items-end mb-4 px-2">
        <div>
            <h2 class="fw-bold text-dark mb-1">과목 학점 설정</h2>
            <p class="text-secondary mb-0">DB에 등록된 과목 리스트입니다. 수정이 필요한 과목의 학점만 변경하세요.</p>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-white shadow-sm rounded-pill px-4" onclick="resetAllCredits()">전체 취소</button>
            <button class="btn btn-primary shadow-sm rounded-pill px-4 fw-bold" onclick="saveAllChanges()">
                <i class="bi bi-check-lg"></i> 선택 수정 저장
            </button>
        </div>
    </div>

    <div class="glass-card mb-4">
        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label small fw-bold text-secondary">교과 영역 필터</label>
                <select class="form-select border-0 shadow-sm" id="areaFilter" onchange="applyFilters()">
                    <option value="all">전체 영역</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold text-secondary">학년 필터</label>
                <select class="form-select border-0 shadow-sm" id="gradeFilter" onchange="applyFilters()">
                    <option value="all">전체 학년</option>
                    <option value="1">1학년</option>
                    <option value="2">2학년</option>
                    <option value="3">3학년</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold text-secondary">표시 옵션</label>
                <select class="form-select border-0 shadow-sm" id="displayFilter" onchange="applyFilters()">
                    <option value="all">모든 과목 보기</option>
                    <option value="customized">수정 중인 과목만 보기</option>
                </select>
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <button class="btn btn-outline-secondary w-100 rounded-pill" onclick="resetFilters()">필터 초기화</button>
            </div>
        </div>
    </div>

    <div class="glass-card p-0 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th class="ps-4" style="text-align: left;">과목명</th>
                        <th>영역</th>
                        <th>유형</th>
                        <th>학년</th>
                        <th>학기</th>
                        <th>기본 학점</th>
                        <th>설정 학점</th>
                        <th>상태</th>
                        <th class="pe-4">작업</th>
                    </tr>
                </thead>
                <tbody id="subjectTableBody">
                    <tr><td colspan="9" class="text-center py-5">데이터 로딩 중...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    let allSubjects = [];
    let modifiedSubjects = new Map();
    const schoolId = <?php echo $school_id; ?>;

    document.addEventListener('DOMContentLoaded', loadData);

    async function loadData() {
        try {
            const res = await fetch(`../api/curriculum/get.php?school_id=${schoolId}`);
            const data = await res.json();
            
            if (data.success && data.data.hs_subject_groups) {
                allSubjects = [];
                const names = new Set();

                data.data.hs_subject_groups.forEach(g => {
                    if (g.hs_subjects) {
                        g.hs_subjects.forEach(name => {
                            if (!names.has(name)) {
                                allSubjects.push({
                                    name: name,
                                    area: getSubjectArea(name), // 보강된 로직 사용
                                    type: name.includes('진로') ? '진로' : (name.includes('융합') ? '융합' : '일반'),
                                    grade: g.grade,
                                    semester: '1,2',
                                    base_credits: 4,
                                    credits: 4,
                                    is_customized: false
                                });
                                names.add(name);
                            }
                        });
                    }
                });
                updateAreaFilter();
                renderTable();
            }
        } catch (e) { showAlert('데이터 로드 실패', 'danger'); }
    }

    // [중요] 영역 분류 로직 보강
    function getSubjectArea(name) {
        const n = name.toLowerCase();
        if (n.includes('국어') || n.includes('문학') || n.includes('독서') || n.includes('언어') || n.includes('매체') || n.includes('화법')) return '국어';
        if (n.includes('수학') || n.includes('미적') || n.includes('기하') || n.includes('확률') || n.includes('통계')) return '수학';
        if (n.includes('영어') || n.includes('회화') || n.includes('독해') || n.includes('작문')) return '영어';
        if (n.includes('사회') || n.includes('역사') || n.includes('지리') || n.includes('윤리') || n.includes('경제') || n.includes('정치') || n.includes('법')) return '사회';
        if (n.includes('과학') || n.includes('물리') || n.includes('화학') || n.includes('생명') || n.includes('지구') || n.includes('실험')) return '과학';
        if (n.includes('체육') || n.includes('운동') || n.includes('스포츠') || n.includes('건강')) return '체육';
        if (n.includes('음악') || n.includes('미술') || n.includes('예술') || n.includes('연극')) return '예술';
        if (n.includes('기술') || n.includes('가정') || n.includes('정보') || n.includes('인공지능') || n.includes('코딩') || n.includes('공학')) return '기술가정';
        if (n.includes('일본어') || n.includes('중국어') || n.includes('한문') || n.includes('외국어')) return '외국어/한문';
        return '기타(교양)';
    }

    function renderTable() {
        const tbody = document.getElementById('subjectTableBody');
        const fArea = document.getElementById('areaFilter').value;
        const fGrade = document.getElementById('gradeFilter').value;
        const fCust = document.getElementById('displayFilter').value;

        const filtered = allSubjects.filter(s => {
            if (fArea !== 'all' && s.area !== fArea) return false;
            if (fGrade !== 'all' && s.grade.toString() !== fGrade) return false;
            if (fCust === 'customized' && !modifiedSubjects.has(s.name)) return false;
            return true;
        });

        tbody.innerHTML = filtered.map(s => {
            const isMod = modifiedSubjects.has(s.name);
            const val = isMod ? modifiedSubjects.get(s.name) : s.credits;
            return `
                <tr>
                    <td class="ps-4 fw-bold text-dark">${s.name}</td>
                    <td class="text-center"><span class="badge bg-light text-secondary border">${s.area}</span></td>
                    <td class="text-center text-muted">${s.type}</td>
                    <td class="text-center">${s.grade}학년</td>
                    <td class="text-center text-secondary">${s.semester}</td>
                    <td class="text-center text-muted">${s.base_credits}</td>
                    <td class="text-center">
                        <input type="number" class="credit-input ${isMod ? 'modified' : ''}" 
                               value="${val}" min="1" max="10" 
                               onchange="onCreditChange('${s.name}', ${s.base_credits}, this)">
                    </td>
                    <td class="text-center">
                        <span class="small ${isMod ? 'text-warning fw-bold' : 'text-muted'}">${isMod ? '수정 중' : '기존'}</span>
                    </td>
                    <td class="text-center pe-4">
                        ${isMod ? `<button class="btn btn-sm btn-link text-danger p-0" onclick="resetOne('${s.name}')">취소</button>` : ''}
                    </td>
                </tr>
            `;
        }).join('');
    }

    function onCreditChange(name, original, input) {
        const val = parseInt(input.value);
        if (val === original) modifiedSubjects.delete(name);
        else modifiedSubjects.set(name, val);
        renderTable();
    }

    function resetOne(name) { modifiedSubjects.delete(name); renderTable(); }
    function resetAllCredits() { modifiedSubjects.clear(); renderTable(); }
    function applyFilters() { renderTable(); }
    function resetFilters() { document.querySelectorAll('select').forEach(s => s.value = 'all'); renderTable(); }

    function updateAreaFilter() {
        const filter = document.getElementById('areaFilter');
        const areas = [...new Set(allSubjects.map(s => s.area))].sort();
        areas.forEach(a => {
            const opt = document.createElement('option');
            opt.value = a; opt.textContent = a;
            filter.appendChild(opt);
        });
    }

    async function saveAllChanges() {
        if (modifiedSubjects.size === 0) return showAlert('수정된 내용이 없습니다.', 'info');
        if (!confirm(`${modifiedSubjects.size}개 과목의 학점을 저장하시겠습니까?`)) return;

        document.getElementById('loadingOverlay').style.display = 'flex';
        try {
            for (const [name, val] of modifiedSubjects) {
                await fetch('../api/subjects/credits/save.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ school_id: schoolId, subject_name: name, custom_credits: val })
                });
                const s = allSubjects.find(x => x.name === name);
                if(s) { s.credits = val; s.is_customized = true; }
            }
            modifiedSubjects.clear();
            renderTable();
            showAlert('성공적으로 저장되었습니다.', 'success');
        } catch (e) { showAlert('저장 실패', 'danger'); }
        finally { document.getElementById('loadingOverlay').style.display = 'none'; }
    }

    function showAlert(msg, type) {
        const d = document.createElement('div');
        d.className = `alert alert-${type} shadow-lg position-fixed fade show`;
        d.style.cssText = 'top: 100px; right: 25px; z-index: 99999; border-radius: 15px; border:none;';
        d.innerHTML = msg + '<button type="button" class="btn-close ms-2" data-bs-dismiss="alert"></button>';
        document.body.appendChild(d);
        setTimeout(() => d.remove(), 3000);
    }
</script>
</body>
</html>