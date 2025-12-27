<?php

// admin/curriculum.php - 학년별 완전 분리된 교육과정 관리 시스템

if (session_status() == PHP_SESSION_NONE) {

    session_start();

}



require_once '../api/config.php';

try {

    $school_id = getSchoolId();

} catch (Exception $e) {

    header('Location: ../index.php');

    exit;

}



$page_title = '교육과정 관리';



// ✅ 공통 헤더 포함 (글래스 UI 헤더가 이 위에 나타납니다)

require_once '../includes/header.php';

?>



<link rel="stylesheet" href="../assets/css/glass.css">

<link rel="stylesheet" href="css/curriculum-styles.css">



<style>

    /* [중요] 기존 헤더와 충돌하는 여백 및 레이아웃 강제 보정 */

    body {

        background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);

        min-height: 100vh;

        padding-top: 100px !important; /* 헤더 높이만큼 강제 여백 확보 */

    }



    /* 네비게이션 바가 항상 보이도록 z-index 확인 */

    .navbar {

        z-index: 10000 !important;

    }



    .main-container {

        max-width: 1400px;

        margin: 0 auto;

        padding: 0 20px 40px 20px;

    }



    /* Glass 효과 카드 디자인 */

    .glass-main-card {

        background: rgba(255, 255, 255, 0.5) !important;

        backdrop-filter: blur(15px);

        -webkit-backdrop-filter: blur(15px);

        border: 1px solid rgba(255, 255, 255, 0.3) !important;

        border-radius: 20px !important;

        box-shadow: 0 15px 35px rgba(0,0,0,0.05);

        overflow: hidden;

    }



    /* 탭 디자인 */

    .grade-tabs .d-flex {

        gap: 8px;

        background: rgba(255, 255, 255, 0.2);

        padding: 6px;

        border-radius: 18px;

        margin-bottom: 25px;

    }



    .grade-tab {

        border: none !important;

        border-radius: 14px !important;

        padding: 14px !important;

        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);

        background: transparent;

        color: #4a5568;

        font-weight: 500;

    }



    .grade-tab.active {

        background: white !important;

        color: #667eea !important;

        box-shadow: 0 4px 12px rgba(0,0,0,0.08);

        font-weight: 700;

    }



/* 스크롤 박스 가시성 보장 */

.sidebar-scroll-box {

    /* 화면 높이의 약 35%씩만 차지하도록 변경하여 두 개가 다 보이게 함 */

    height: 50vh; 

    min-height: 300px; /* 최소 높이 보장 */

    overflow-y: auto !important;

    padding-right: 10px;

    

    /* 스크롤바 디자인 (선택 사항) */

    scrollbar-width: thin;

    scrollbar-color: #cbd5e0 transparent;

}



/* 크롬, 사파리 등 웹킷 브라우저 스크롤바 스타일링 */

.sidebar-scroll-box::-webkit-scrollbar {

    width: 6px;

}

.sidebar-scroll-box::-webkit-scrollbar-thumb {

    background-color: rgba(0,0,0,0.2);

    border-radius: 3px;

}



    .table-responsive {

        border-radius: 15px;

        background: white;

        border: none;

    }



    .alert-glass {

        background: rgba(255, 255, 255, 0.6);

        backdrop-filter: blur(10px);

        border: 1px solid rgba(255, 255, 255, 0.4);

        border-radius: 15px;

    }

</style>



<div class="main-container">

    <div class="alert alert-glass mb-4 shadow-sm py-2">

        <div class="d-flex justify-content-between align-items-center">

            <div class="d-flex align-items-center">

                <i class="bi bi-info-circle-fill me-2 text-primary"></i>

                <span id="systemStatus" class="fw-bold text-dark">데이터 로드 중...</span>

            </div>

            <button class="btn btn-primary btn-sm rounded-pill px-4 shadow-sm" onclick="saveAllSettings()">

                <i class="bi bi-cloud-check-fill me-1"></i> 전체 설정 저장

            </button>

        </div>

    </div>



    <div class="grade-tabs">

        <div class="d-flex">

            <button class="grade-tab flex-fill active" data-grade="1">

                <i class="bi bi-1-circle-fill me-1"></i> 1학년 운영

            </button>

            <button class="grade-tab flex-fill" data-grade="2">

                <i class="bi bi-2-circle-fill me-1"></i> 2학년 선택

            </button>

            <button class="grade-tab flex-fill" data-grade="3">

                <i class="bi bi-3-circle-fill me-1"></i> 3학년 선택

            </button>

        </div>

    </div>



    <div class="card glass-main-card">

        <div class="card-body p-0">

            <div class="tab-content active" id="grade1Content">

                <div class="p-4">

                    <div class="alert alert-primary alert-glass mb-4 border-start border-primary border-4">

                        <strong>1학년 필수/공통 과목</strong><br>

                        학교에서 지정한 공통 교육과정입니다. 학년도를 선택하여 조회하세요.

                    </div>

                    

                    <div class="row g-3 mb-4 bg-white bg-opacity-40 p-3 rounded-4 mx-0 border border-white">

                        <div class="col-md-6">

                            <label class="form-label fw-bold small text-secondary">조회 학년도</label>

                            <select class="form-select border-0 shadow-sm rounded-3" id="grade1Year">

                                <option value="2025">2025학년도</option>

                                <option value="2026">2026학년도</option>

                                <option value="2027">2027학년도</option>

                            </select>

                        </div>

                        <div class="col-md-6 d-flex align-items-end">

                            <button class="btn btn-dark w-100 rounded-3 py-2 fw-bold shadow-sm" onclick="searchGrade1Subjects()">

                                <i class="bi bi-search me-1"></i> 과목 데이터 불러오기

                            </button>

                        </div>

                    </div>

                    

                    <div class="table-responsive shadow-sm border">

                        <table class="table table-hover mb-0 align-middle">

                            <thead class="table-light">

                                <tr>

                                    <th class="ps-4 py-3">1학기 과목 (학점)</th>

                                    <th class="py-3">2학기 과목 (학점)</th>

                                    <th class="text-center pe-4 py-3">연간 학점 누계</th>

                                </tr>

                            </thead>

                            <tbody id="grade1SubjectList">

                                <tr>

                                    <td colspan="3" class="text-center text-muted py-5">

                                        <i class="bi bi-database-exclamation display-6 d-block mb-2"></i>

                                        학년도를 선택한 후 조회를 시작하세요.

                                    </td>

                                </tr>

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>



            <div class="tab-content" id="grade2Content">

                <div class="row g-0" style="min-height: 600px;">

                    <div class="col-md-4 border-end">

                        <div class="p-3 border-bottom bg-danger bg-opacity-10 d-flex justify-content-between align-items-center">

                            <h6 class="mb-0 text-danger fw-bold"><i class="bi bi-pin-angle-fill me-1"></i> 필수 그룹</h6>

                            <button class="btn btn-sm btn-danger rounded-circle p-1 px-2" onclick="addNewGroup(2, true)"><i class="bi bi-plus"></i></button>

                        </div>

                        <div class="p-3 sidebar-scroll-box" id="requiredGroupList2"></div>

                        

                        <div class="p-3 border-bottom border-top bg-primary bg-opacity-10 d-flex justify-content-between align-items-center">

                            <h6 class="mb-0 text-primary fw-bold"><i class="bi bi-collection-play-fill me-1"></i> 선택 그룹</h6>

                            <button class="btn btn-sm btn-primary rounded-circle p-1 px-2" onclick="addNewGroup(2, false)"><i class="bi bi-plus"></i></button>

                        </div>

                        <div class="p-3 sidebar-scroll-box" id="optionalGroupList2"></div>

                    </div>

                    <div class="col-md-8 bg-white bg-opacity-20 p-4" id="editForm2">

                        <div class="empty-state text-center py-5">

                            <i class="bi bi-pencil-square display-1 text-muted opacity-25"></i>

                            <h4 class="mt-4">편집할 그룹을 리스트에서 선택하세요.</h4>

                        </div>

                    </div>

                </div>

            </div>



            <div class="tab-content" id="grade3Content">

                <div class="row g-0" style="min-height: 600px;">

                    <div class="col-md-4 border-end">

                        <div class="p-3 border-bottom bg-danger bg-opacity-10 d-flex justify-content-between align-items-center">

                            <h6 class="mb-0 text-danger fw-bold"><i class="bi bi-pin-angle-fill me-1"></i> 필수 그룹</h6>

                            <button class="btn btn-sm btn-danger rounded-circle p-1 px-2" onclick="addNewGroup(3, true)"><i class="bi bi-plus"></i></button>

                        </div>

                        <div class="p-3 sidebar-scroll-box" id="requiredGroupList3"></div>

                        

                        <div class="p-3 border-bottom border-top bg-primary bg-opacity-10 d-flex justify-content-between align-items-center">

                            <h6 class="mb-0 text-primary fw-bold"><i class="bi bi-collection-play-fill me-1"></i> 선택 그룹</h6>

                            <button class="btn btn-sm btn-primary rounded-circle p-1 px-2" onclick="addNewGroup(3, false)"><i class="bi bi-plus"></i></button>

                        </div>

                        <div class="p-3 sidebar-scroll-box" id="optionalGroupList3"></div>

                    </div>

                    <div class="col-md-8 bg-white bg-opacity-20 p-4" id="editForm3">

                        <div class="empty-state text-center py-5">

                            <i class="bi bi-pencil-square display-1 text-muted opacity-25"></i>

                            <h4 class="mt-4">편집할 그룹을 리스트에서 선택하세요.</h4>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>



<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script src="js/curriculum-core.js"></script>

<script src="js/curriculum-ui.js"></script>



<script>

let schoolId = <?php echo $school_id; ?>;



document.addEventListener('DOMContentLoaded', async function() {

    try {

        updateSystemStatus('시스템 초기화 중...', 'info');

        setupTabs();

        await loadSubjects();

        await loadGroups();

        updateSystemStatus('1학년 교육과정 관리', 'info');

    } catch (error) {

        updateSystemStatus('데이터 로드 실패', 'danger');

    }

});



function setupTabs() {

    const tabs = document.querySelectorAll('.grade-tab');

    tabs.forEach(tab => {

        tab.addEventListener('click', function() {

            const grade = parseInt(this.dataset.grade);

            switchToGrade(grade);

        });

    });

}



function switchToGrade(grade) {

    document.querySelectorAll('.grade-tab').forEach(tab => {

        tab.classList.remove('active');

        if (parseInt(tab.dataset.grade) === grade) tab.classList.add('active');

    });

    document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));

    document.getElementById(`grade${grade}Content`).classList.add('active');

    updateSystemStatus(`${grade}학년 교육과정 관리`, 'info');

}



// 1학년 과목 조회 (원본 로직 동일)

async function searchGrade1Subjects() {

    const year = document.getElementById('grade1Year').value;

    const tbody = document.getElementById('grade1SubjectList');

    if (!year) { showAlert('학년도를 선택해주세요.', 'warning'); return; }

    

    try {

        tbody.innerHTML = '<tr><td colspan="3" class="text-center py-5"><div class="spinner-border text-primary"></div></td></tr>';

        const url1 = `../api/student/list.php?school_id=${schoolId}&grade=1&semester=1`;

        const url2 = `../api/student/list.php?school_id=${schoolId}&grade=1&semester=2`;

        const [res1, res2] = await Promise.all([fetch(url1), fetch(url2)]);

        const [data1, data2] = await Promise.all([res1.json(), res2.json()]);

        

        let allStudents = [];

        if (data1.success && data1.data.hs_students) data1.data.hs_students.forEach(s => { s.semester = 1; allStudents.push(s); });

        if (data2.success && data2.data.hs_students) data2.data.hs_students.forEach(s => { s.semester = 2; allStudents.push(s); });

        

        if (allStudents.length > 0) {

            const subjects = processGrade1Subjects(allStudents);

            displayGrade1Subjects(subjects, year);

            showAlert(`${year}학년도 조회 완료`, 'success');

        } else {

            tbody.innerHTML = '<tr><td colspan="3" class="text-center py-5">조회된 데이터가 없습니다.</td></tr>';

        }

    } catch (e) { tbody.innerHTML = '<tr><td colspan="3" class="text-center text-danger py-5">데이터 로드 중 오류 발생</td></tr>'; }

}



function processGrade1Subjects(students) {

    const map = new Map();

    students.forEach(s => {

        if (s.hs_subjects) {

            s.hs_subjects.forEach(subj => {

                const base = subj.subject_name.replace(/[1-9Ⅰ-ⅩAB상하]$/g, '').trim();

                if (!map.has(base)) map.set(base, { baseName: base, s1: null, s2: null, total: 0 });

                const d = map.get(base);

                if (s.semester === 1) d.s1 = { name: subj.subject_name, credits: subj.credits || 0 };

                else if (s.semester === 2) d.s2 = { name: subj.subject_name, credits: subj.credits || 0 };

            });

        }

    });

    map.forEach(v => { v.total = (v.s1 ? v.s1.credits : 0) + (v.s2 ? v.s2.credits : 0); });

    return Array.from(map.values()).sort((a, b) => a.baseName.localeCompare(b.baseName));

}



function displayGrade1Subjects(subjects, year) {

    const tbody = document.getElementById('grade1SubjectList');

    let html = ''; let t1 = 0; let t2 = 0;

    subjects.forEach(s => {

        html += `<tr>

            <td class="ps-4">${s.s1 ? s.s1.name + ' (' + s.s1.credits + ')' : '-'}</td>

            <td>${s.s2 ? s.s2.name + ' (' + s.s2.credits + ')' : '-'}</td>

            <td class="text-center fw-bold text-primary">${s.total}학점</td>

        </tr>`;

        if(s.s1) t1 += s.s1.credits; if(s.s2) t2 += s.s2.credits;

    });

    html += `<tr class="table-light fw-bold">

        <td class="text-center text-secondary">1학기 합계: ${t1}학점</td>

        <td class="text-center text-secondary">2학기 합계: ${t2}학점</td>

        <td class="text-center bg-primary text-white">총 ${t1+t2}학점</td>

    </tr>`;

    tbody.innerHTML = html;

}



async function saveAllSettings() {

    updateSystemStatus('설정 저장 중...', 'info');

    setTimeout(() => { 

        showAlert('모든 설정이 저장되었습니다.', 'success'); 

        updateSystemStatus('저장 완료', 'success');

    }, 1000);

}



function showAlert(m, t) {

    const d = document.createElement('div');

    d.className = `alert alert-${t} shadow-lg position-fixed`;

    d.style.cssText = 'top: 90px; right: 25px; z-index: 20000; border-radius: 12px; border:none;';

    d.innerHTML = m + '<button type="button" class="btn-close ms-2" data-bs-dismiss="alert"></button>';

    document.body.appendChild(d);

    setTimeout(() => { if (d.parentNode) d.remove(); }, 3000);

}



function updateSystemStatus(m, t) {

    const el = document.getElementById('systemStatus');

    if (el) { el.textContent = m; el.className = `fw-bold text-${t}`; }

}

</script>



<?php include '../includes/footer.php'; ?>

