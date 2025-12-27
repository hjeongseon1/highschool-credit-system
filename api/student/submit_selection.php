<?php
// student/subject-selection.php - 실시간 졸업요건 검증 과목 선택 시스템 (DB 연동 버전)
session_start();
require_once '../api/config.php';

// 학생 로그인 확인
if (!isset($_SESSION['student_id'])) {
    header('Location: ../student-login.php');
    exit;
}

$student_id = $_SESSION['student_id'];
$school_id = $_SESSION['school_id'];

// 페이지 타이틀 설정
$page_title = '과목 선택';

// 학생용 헤더 포함 (없으면 새로 만들기)
if (file_exists('../includes/student_header.php')) {
    require_once '../includes/student_header.php';
} else {
    // 학생용 헤더가 없으면 기본 헤더 사용 또는 직접 생성
    ?>
    <!DOCTYPE html>
    <html lang="ko">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?php echo $page_title; ?> - 학생 포털</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    </head>
    <body>
    <!-- 학생용 네비게이션 바 -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="/student/dashboard.php">
                <i class="bi bi-mortarboard-fill"></i> 학생 포털
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="/student/dashboard.php">대시보드</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="/student/subject-selection.php">과목 선택</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/student/my-courses.php">내 수강 현황</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <span class="navbar-text me-3">
                            <i class="bi bi-person-circle"></i> <?php echo $_SESSION['student_name'] ?? '학생'; ?>
                        </span>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/student/logout.php">
                            <i class="bi bi-box-arrow-right"></i> 로그아웃
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    <?php
}
?>

<style>
    .graduation-status-card {
        position: sticky;
        top: 20px;
        z-index: 100;
    }
    
    .credit-progress {
        height: 20px;
        border-radius: 10px;
        position: relative;
        overflow: hidden;
    }
    
    .credit-progress-text {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        font-weight: bold;
        font-size: 0.8rem;
        color: white;
        text-shadow: 1px 1px 2px rgba(0,0,0,0.5);
    }
    
    .subject-card {
        transition: all 0.3s ease;
        cursor: pointer;
        border: 2px solid transparent;
    }
    
    .subject-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    }
    
    .subject-card.selected {
        border-color: #0d6efd;
        background-color: #f8f9ff;
    }
    
    .subject-card.disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }
    
    .subject-card.required-group {
        border-left: 4px solid #dc3545;
    }
    
    .subject-card.optional-group {
        border-left: 4px solid #0d6efd;
    }
    
    .area-progress {
        height: 8px;
        margin-bottom: 5px;
    }
    
    .graduation-alert {
        animation: pulse 2s infinite;
    }
    
    @keyframes pulse {
        0% { transform: scale(1); }
        50% { transform: scale(1.02); }
        100% { transform: scale(1); }
    }
    
    .subject-type-badge {
        font-size: 0.7rem;
        padding: 0.2rem 0.5rem;
    }
    
    .warning-shake {
        animation: shake 0.5s;
    }
    
    @keyframes shake {
        0%, 100% { transform: translateX(0); }
        25% { transform: translateX(-5px); }
        75% { transform: translateX(5px); }
    }
    
    .group-section {
        border: 1px solid #dee2e6;
        border-radius: 8px;
        padding: 1rem;
        margin-bottom: 1.5rem;
    }
    
    .group-section.required {
        background-color: #fff5f5;
        border-left: 4px solid #dc3545;
    }
    
    .group-section.optional {
        background-color: #f8f9ff;
        border-left: 4px solid #0d6efd;
    }
</style>

<div class="container-fluid py-4">
    <div class="row">
        <!-- 졸업요건 실시간 모니터링 (왼쪽) -->
        <div class="col-xl-4 col-lg-5">
            <div class="graduation-status-card">
                <!-- 전체 졸업 상태 -->
                <div class="card mb-3" id="graduationStatusCard">
                    <div class="card-header text-white" id="graduationHeader">
                        <h5 class="mb-0">
                            <i class="bi bi-mortarboard-fill"></i> 
                            <span id="graduationStatusText">졸업요건 분석 중...</span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span>총 교과 학점</span>
                            <span class="fw-bold" id="totalCreditsDisplay">0/0학점</span>
                        </div>
                        <div class="credit-progress bg-light mb-3">
                            <div class="progress-bar" id="totalProgressBar" style="width: 0%"></div>
                            <div class="credit-progress-text" id="totalProgressText">0%</div>
                        </div>
                        
                        <div class="alert" id="graduationMessage" style="display: none;">
                            <!-- 동적 메시지 -->
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button class="btn btn-success" id="saveSelectionBtn" onclick="saveSelection()" disabled>
                                <i class="bi bi-check-circle"></i> 최종 저장
                            </button>
                            <button class="btn btn-warning" onclick="saveTempSelection()">
                                <i class="bi bi-save"></i> 임시 저장
                            </button>
                            <button class="btn btn-outline-secondary" onclick="resetSelection()">
                                <i class="bi bi-arrow-clockwise"></i> 선택 초기화
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- 교과별 상세 현황 -->
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0"><i class="bi bi-list-check"></i> 교과별 이수 현황</h6>
                    </div>
                    <div class="card-body p-2">
                        <div id="areaProgressList">
                            <!-- 동적으로 채워짐 -->
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- 과목 선택 영역 (오른쪽) -->
        <div class="col-xl-8 col-lg-7">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center">
                        <div class="col">
                            <h5 class="mb-0"><i class="bi bi-book"></i> 과목 선택</h5>
                        </div>
                        <div class="col-auto">
                            <div class="btn-group" role="group">
                                <input type="radio" class="btn-check" name="gradeFilter" id="grade1" value="1">
                                <label class="btn btn-outline-primary" for="grade1">1학년 이수과목</label>
                                
                                <input type="radio" class="btn-check" name="gradeFilter" id="grade2" value="2" checked>
                                <label class="btn btn-outline-primary" for="grade2">2학년 과목</label>
                                
                                <input type="radio" class="btn-check" name="gradeFilter" id="grade3" value="3">
                                <label class="btn btn-outline-primary" for="grade3">3학년 과목</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <!-- 그룹별 과목 목록 -->
                    <div id="groupedSubjectsList">
                        <div class="col-12 text-center py-5">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">로딩 중...</span>
                            </div>
                            <p class="mt-2 text-muted">과목 목록을 불러오는 중...</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 경고 모달 -->
<div class="modal fade" id="warningModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title">
                    <i class="bi bi-exclamation-triangle-fill"></i> 과목 선택 경고
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="warningContent">
                    <!-- 동적 내용 -->
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">확인</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// 전역 변수
let curriculumGroups = [];
let allSubjects = [];
let selectedSubjects = [];
let firstYearSubjects = []; // 1학년 이수과목 저장
let graduationRequirements = {};
let currentGraduation = {
    areas: {},
    totalCredits: 0,
    firstYearCredits: 0, // 1학년 학점 별도 저장
    requiredCredits: 174, // 기본값, DB에서 가져올 예정
    isGraduationReady: false
};

const studentId = <?= json_encode($student_id) ?>;
const schoolId = <?= json_encode($school_id) ?>;

// 페이지 로드 시 초기화
document.addEventListener('DOMContentLoaded', async function() {
    // 졸업요건 먼저 로드
    await loadGraduationRequirements();
    // 그 다음 1학년 학점 로드
    await loadFirstYearCredits();
    // 임시 저장 데이터 확인
    const hasTempData = await loadTempSelection();
    if (hasTempData) {
        showAlert('임시 저장된 선택 내역이 있습니다.', 'info');
    }
    // 2학년 교육과정 그룹 로드
    loadCurriculumGroups();
    // 기존 선택사항 로드 (임시 저장이 없을 때만)
    if (!hasTempData) {
        loadExistingSelections();
    }
    // 이벤트 리스너 설정
    setupEventListeners();
});

// 이벤트 리스너 설정
function setupEventListeners() {
    // 학년 필터
    document.querySelectorAll('input[name="gradeFilter"]').forEach(radio => {
        radio.addEventListener('change', function() {
            const grade = this.value;
            if (grade === '1') {
                displayFirstYearSubjects();
            } else {
                loadCurriculumGroups();
            }
        });
    });
}

// 1학년 이수과목 표시
function displayFirstYearSubjects() {
    const container = document.getElementById('groupedSubjectsList');
    
    if (firstYearSubjects.length === 0) {
        container.innerHTML = `
            <div class="alert alert-warning">
                <i class="bi bi-exclamation-triangle"></i> 1학년 이수과목 데이터를 불러오는 중...
            </div>
        `;
        loadFirstYearCredits().then(() => displayFirstYearSubjects());
        return;
    }
    
    let html = `
        <div class="alert alert-info mb-3">
            <i class="bi bi-info-circle"></i> <strong>1학년 공통과목 이수 현황</strong><br>
            아래 과목들은 이미 이수 완료한 과목입니다. (수정 불가)
        </div>
        
        <div class="row mb-3">
            <div class="col-md-6">
                <h6 class="text-primary"><i class="bi bi-calendar"></i> 1학기 이수과목</h6>
            </div>
            <div class="col-md-6">
                <h6 class="text-primary"><i class="bi bi-calendar2"></i> 2학기 이수과목</h6>
            </div>
        </div>
        
        <div class="row">
    `;
    
    // 학기별로 분류
    const semester1Subjects = firstYearSubjects.filter(s => s.semester === 1);
    const semester2Subjects = firstYearSubjects.filter(s => s.semester === 2);
    
    // 1학기 과목
    html += '<div class="col-md-6"><div class="row">';
    semester1Subjects.forEach(subject => {
        html += renderFirstYearSubjectCard(subject);
    });
    html += '</div></div>';
    
    // 2학기 과목
    html += '<div class="col-md-6"><div class="row">';
    semester2Subjects.forEach(subject => {
        html += renderFirstYearSubjectCard(subject);
    });
    html += '</div></div>';
    
    html += '</div>';
    
    // 1학년 총 학점 요약
    const totalCredits = firstYearSubjects.reduce((sum, s) => sum + s.credits, 0);
    html += `
        <div class="card bg-light mt-4">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-calculator"></i> 1학년 이수 학점 요약</h5>
                <div class="row">
                    <div class="col-md-6">
                        <ul class="list-unstyled">
    `;
    
    // 교과별 학점 표시
    const areaCredits = {};
    firstYearSubjects.forEach(subject => {
        if (!areaCredits[subject.area]) {
            areaCredits[subject.area] = 0;
        }
        areaCredits[subject.area] += subject.credits;
    });
    
    Object.entries(areaCredits).forEach(([area, credits]) => {
        html += `<li><strong>${area}:</strong> ${credits}학점</li>`;
    });
    
    html += `
                        </ul>
                    </div>
                    <div class="col-md-6 text-end">
                        <h3 class="text-success">총 ${totalCredits}학점 이수 완료</h3>
                        <p class="text-muted">졸업까지 ${currentGraduation.requiredCredits - totalCredits}학점 추가 필요</p>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    container.innerHTML = html;
}

// 1학년 과목 카드 렌더링
function renderFirstYearSubjectCard(subject) {
    const areaColor = {
        '국어': 'danger', '수학': 'primary', '영어': 'success', '사회': 'warning',
        '과학': 'info', '체육': 'dark', '예술': 'secondary', '기타': 'light'
    }[subject.area] || 'secondary';
    
    return `
        <div class="col-12 mb-2">
            <div class="card subject-card h-100 bg-light" style="cursor: default;">
                <div class="card-body p-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="badge bg-${areaColor} me-1">${subject.area}</span>
                            <span class="fw-bold">${subject.name}</span>
                        </div>
                        <div>
                            <span class="badge bg-success">${subject.credits}학점</span>
                            <i class="bi bi-check-circle-fill text-success ms-1"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
}

// 졸업 요건 데이터 로드
async function loadGraduationRequirements() {
    try {
        const response = await fetch(`../api/graduation/requirements.php?school_id=${schoolId}`);
        const data = await response.json();
        
        if (data.success && data.data) {
            graduationRequirements = data.data;
            currentGraduation.requiredCredits = graduationRequirements.total_credits || 174;
            
            // 교과별 요구 학점 설정
            if (graduationRequirements.areas) {
                Object.keys(graduationRequirements.areas).forEach(area => {
                    currentGraduation.areas[area] = {
                        required: graduationRequirements.areas[area].required || 0,
                        earned: 0,
                        hs_subjects: []
                    };
                });
            }
        } else {
            // 기본값 사용 (DB에 데이터가 없는 경우)
            setDefaultGraduationRequirements();
        }
        
        // 1학년 공통과목 학점 추가
        await loadFirstYearCredits();
        
    } catch (error) {
        console.error('졸업요건 로드 오류:', error);
        setDefaultGraduationRequirements();
    }
}

// 기본 졸업요건 설정
function setDefaultGraduationRequirements() {
    currentGraduation = {
        areas: {
            '국어': { required: 8, earned: 0, firstYearCredits: 0, hs_subjects: [] },
            '수학': { required: 8, earned: 0, firstYearCredits: 0, hs_subjects: [] },
            '영어': { required: 8, earned: 0, firstYearCredits: 0, hs_subjects: [] },
            '사회': { required: 14, earned: 0, firstYearCredits: 0, hs_subjects: [] },
            '과학': { required: 10, earned: 0, firstYearCredits: 0, hs_subjects: [] },
            '체육': { required: 10, earned: 0, firstYearCredits: 0, hs_subjects: [] },
            '예술': { required: 10, earned: 0, firstYearCredits: 0, hs_subjects: [] },
            '기타': { required: 16, earned: 0, firstYearCredits: 0, hs_subjects: [] }
        },
        totalCredits: 0,
        firstYearCredits: 0,
        requiredCredits: 174,
        isGraduationReady: false
    };
}

// 1학년 공통과목 학점 로드 (curriculum.php와 동일한 방식)
async function loadFirstYearCredits() {
    try {
        // 1학년 1학기, 2학기 과목 데이터 가져오기
        const [response1, response2] = await Promise.all([
            fetch(`../api/student/list.php?school_id=${schoolId}&grade=1&semester=1`),
            fetch(`../api/student/list.php?school_id=${schoolId}&grade=1&semester=2`)
        ]);
        
        const [data1, data2] = await Promise.all([
            response1.json(),
            response2.json()
        ]);
        
        // 모든 1학년 과목 수집
        firstYearSubjects = []; // 초기화
        
        if (data1.success && data1.data && data1.data.hs_students && data1.data.hs_students.length > 0) {
            const student = data1.data.hs_students[0]; // 첫 번째 학생의 과목 사용
            if (student.hs_subjects) {
                student.hs_subjects.forEach(subject => {
                    firstYearSubjects.push({
                        name: subject.subject_name,
                        credits: subject.credits || 4,
                        semester: 1,
                        area: getSubjectArea(subject.subject_name)
                    });
                });
            }
        }
        
        if (data2.success && data2.data && data2.data.hs_students && data2.data.hs_students.length > 0) {
            const student = data2.data.hs_students[0]; // 첫 번째 학생의 과목 사용
            if (student.hs_subjects) {
                student.hs_subjects.forEach(subject => {
                    firstYearSubjects.push({
                        name: subject.subject_name,
                        credits: subject.credits || 4,
                        semester: 2,
                        area: getSubjectArea(subject.subject_name)
                    });
                });
            }
        }
        
        // 교과별로 분류하고 학점 계산
        let totalFirstYearCredits = 0;
        const areaCredits = {};
        const areaSubjects = {};
        
        firstYearSubjects.forEach(subject => {
            const area = subject.area;
            
            if (!areaCredits[area]) {
                areaCredits[area] = 0;
                areaSubjects[area] = [];
            }
            
            areaCredits[area] += subject.credits;
            areaSubjects[area].push(subject.name);
            totalFirstYearCredits += subject.credits;
        });
        
        // currentGraduation에 반영
        currentGraduation.firstYearCredits = totalFirstYearCredits;
        currentGraduation.totalCredits = totalFirstYearCredits; // 1학년 학점을 기본값으로
        
        // 각 교과별 1학년 학점 저장
        Object.keys(currentGraduation.areas).forEach(area => {
            currentGraduation.areas[area].firstYearCredits = areaCredits[area] || 0; // 1학년 학점 별도 저장
            currentGraduation.areas[area].earned = areaCredits[area] || 0; // 현재 earned도 설정
            currentGraduation.areas[area].hs_subjects = areaSubjects[area] || []; // 1학년 과목 목록
        });
        
        console.log('1학년 공통과목 로드 완료:', {
            총학점: totalFirstYearCredits,
            교과별: areaCredits,
            과목목록: areaSubjects,
            현재상태: currentGraduation.areas
        });
        
        // 로드 완료 후 졸업요건 상태 업데이트
        updateGraduationStatus();
        
    } catch (error) {
        console.error('1학년 학점 로드 오류:', error);
        // 오류 시 기본값 사용
        setDefault1YearCredits();
    }
}

// 1학년 기본값 설정 (데이터가 없을 경우)
function setDefault1YearCredits() {
    currentGraduation.totalCredits = 48;
    currentGraduation.areas['국어'].earned = 8;
    currentGraduation.areas['국어'].hs_subjects = ['공통국어1', '공통국어2'];
    currentGraduation.areas['수학'].earned = 8;
    currentGraduation.areas['수학'].hs_subjects = ['공통수학1', '공통수학2'];
    currentGraduation.areas['영어'].earned = 8;
    currentGraduation.areas['영어'].hs_subjects = ['공통영어1', '공통영어2'];
    currentGraduation.areas['사회'].earned = 10;
    currentGraduation.areas['사회'].hs_subjects = ['한국사1', '한국사2', '통합사회'];
    currentGraduation.areas['과학'].earned = 8;
    currentGraduation.areas['과학'].hs_subjects = ['통합과학', '과학탐구실험'];
    currentGraduation.areas['체육'].earned = 4;
    currentGraduation.areas['체육'].hs_subjects = ['체육1', '체육2'];
    currentGraduation.areas['예술'].earned = 2;
    currentGraduation.areas['예술'].hs_subjects = ['음악' ,'미술'];
}

// 교육과정 그룹 데이터 로드
async function loadCurriculumGroups() {
    const grade = document.querySelector('input[name="gradeFilter"]:checked').value;
    
    try {
        const response = await fetch(`../api/curriculum/get.php?school_id=${schoolId}&grade=${grade}`);
        const data = await response.json();
        
        if (data.success && data.data && data.data.hs_subject_groups) {
            // get.php의 응답 형식에 맞게 변환
            curriculumGroups = data.data.hs_subject_groups.map(group => ({
                id: group.id,
                group_name: group.group_name,
                is_required: group.is_required || 0,
                min_selection: group.min_selection || 1,
                max_selection: group.max_selection || 2,
                description: group.description || '',
                hs_subjects: [] // 나중에 채워짐
            }));
            
            // 각 그룹의 과목 정보 로드
            await loadGroupSubjectsFromAPI(data.data.hs_subject_groups);
            displayGroupedSubjects();
        } else {
            displayNoGroupsMessage();
        }
    } catch (error) {
        console.error('교육과정 그룹 로드 오류:', error);
        displayErrorMessage('교육과정 데이터를 불러오지 못했습니다.');
    }
}

// 그룹별 과목 데이터 로드 (get.php 응답에서 직접 처리)
async function loadGroupSubjectsFromAPI(apiGroups) {
    try {
        // get.php에서 받은 데이터에서 과목 정보 추출
        apiGroups.forEach((apiGroup, index) => {
            if (apiGroup.hs_subjects && Array.isArray(apiGroup.hs_subjects)) {
                // 과목명 배열을 과목 객체로 변환
                curriculumGroups[index].hs_subjects = apiGroup.hs_subjects.map((subjectName, idx) => ({
                    subject_id: `${apiGroup.id}_${idx}`, // 임시 ID 생성
                    name: subjectName,
                    area: getSubjectArea(subjectName),
                    type: 'general',
                    grade: apiGroup.grade || 2,
                    semester: apiGroup.semester || 1,
                    credits: getDefaultCredits(subjectName),
                    group_id: apiGroup.id
                }));
            }
        });
    } catch (error) {
        console.error('그룹 과목 처리 오류:', error);
    }
}

// 과목명으로 기본 학점 추정
function getDefaultCredits(subjectName) {
    // 과목명에 따른 기본 학점
    if (subjectName.includes('체육') || subjectName.includes('음악') || subjectName.includes('미술')) {
        return 2;
    }
    if (subjectName.includes('실험') || subjectName.includes('실습')) {
        return 1;
    }
    return 3; // 대부분 과목 3학점
}

// 그룹별 과목 표시
function displayGroupedSubjects() {
    const container = document.getElementById('groupedSubjectsList');
    const grade = document.querySelector('input[name="gradeFilter"]:checked').value;
    
    if (curriculumGroups.length === 0) {
        container.innerHTML = `
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i> ${grade}학년 교육과정이 아직 설정되지 않았습니다.
            </div>
        `;
        return;
    }
    
    let html = '';
    
    // 필수 그룹 먼저 표시
    const requiredGroups = curriculumGroups.filter(g => g.is_required == 1);
    const optionalGroups = curriculumGroups.filter(g => g.is_required == 0);
    
    if (requiredGroups.length > 0) {
        html += '<h6 class="text-danger mb-3"><i class="bi bi-pin-fill"></i> 필수 선택 그룹</h6>';
        requiredGroups.forEach(group => {
            html += renderGroup(group, true);
        });
    }
    
    if (optionalGroups.length > 0) {
        html += '<h6 class="text-primary mb-3 mt-4"><i class="bi bi-collection"></i> 선택 그룹</h6>';
        optionalGroups.forEach(group => {
            html += renderGroup(group, false);
        });
    }
    
    container.innerHTML = html;
}

// 그룹 렌더링
function renderGroup(group, isRequired) {
    const selectedInGroup = selectedSubjects.filter(s => 
        group.hs_subjects.some(gs => gs.subject_id === s.subject_id)
    ).length;
    
    let html = `
        <div class="group-section ${isRequired ? 'required' : 'optional'}">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="mb-0">
                    ${group.group_name}
                    ${isRequired ? 
                        '<span class="badge bg-danger ms-2">필수</span>' : 
                        '<span class="badge bg-primary ms-2">선택</span>'
                    }
                </h6>
                <div>
                    ${!isRequired ? `
                        <span class="text-muted small">
                            선택: ${selectedInGroup}/${group.min_selection}~${group.max_selection}개
                        </span>
                    ` : `
                        <span class="text-muted small">
                            모두 선택 필수
                        </span>
                    `}
                </div>
            </div>
            ${group.description ? `<p class="text-muted small">${group.description}</p>` : ''}
            <div class="row">
    `;
    
    if (!group.hs_subjects || group.hs_subjects.length === 0) {
        html += `
            <div class="col-12">
                <div class="alert alert-warning mb-0">
                    <i class="bi bi-exclamation-triangle"></i> 이 그룹에 과목이 설정되지 않았습니다.
                </div>
            </div>
        `;
    } else {
        group.hs_subjects.forEach(subject => {
            const isSelected = selectedSubjects.some(s => s.subject_id === subject.subject_id);
            const canSelect = isRequired || selectedInGroup < group.max_selection;
            const mustSelect = isRequired && !isSelected;
            
            html += renderSubjectCard(subject, isSelected, canSelect, mustSelect, group.id);
        });
    }
    
    html += `
            </div>
        </div>
    `;
    
    return html;
}

// 과목 카드 렌더링
function renderSubjectCard(subject, isSelected, canSelect, mustSelect, groupId) {
    const area = getSubjectArea(subject.area);
    const typeColor = {
        'general': 'primary',
        'career': 'success', 
        'convergence': 'warning'
    }[subject.type] || 'secondary';
    
    const cardClass = `subject-card h-100 ${isSelected ? 'selected' : ''} ${!canSelect && !isSelected ? 'disabled' : ''} ${mustSelect ? 'border-danger' : ''}`;
    
    return `
        <div class="col-md-6 col-lg-4 mb-3">
            <div class="${cardClass}" 
                 onclick="toggleSubject('${subject.subject_id}', '${subject.name}', '${area}', ${subject.credits}, '${subject.type}', ${groupId}, ${canSelect || isSelected})">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <h6 class="card-title mb-1">${subject.name}</h6>
                        ${isSelected ? '<i class="bi bi-check-circle-fill text-success"></i>' : 
                          (mustSelect ? '<i class="bi bi-exclamation-circle text-danger"></i>' : '<i class="bi bi-circle"></i>')}
                    </div>
                    
                    <div class="mb-2">
                        <span class="badge bg-secondary me-1">${area}</span>
                        <span class="badge bg-${typeColor} subject-type-badge">${getTypeDisplayName(subject.type)}</span>
                    </div>
                    
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-muted">${subject.semester}학기</span>
                        <span class="fw-bold text-primary">${subject.credits}학점</span>
                    </div>
                </div>
            </div>
        </div>
    `;
}

// 과목 영역 매핑
function getSubjectArea(subjectName) {
    // 과목명에서 영역 추출
    if (subjectName.includes('국어') || subjectName.includes('문학') || subjectName.includes('독서')) {
        return '국어';
    } else if (subjectName.includes('수학') || subjectName.includes('기하') || subjectName.includes('확률') || subjectName.includes('미적분')) {
        return '수학';
    } else if (subjectName.includes('영어') || subjectName.includes('English')) {
        return '영어';
    } else if (subjectName.includes('사회') || subjectName.includes('한국사') || subjectName.includes('역사') || subjectName.includes('지리') || subjectName.includes('윤리') || subjectName.includes('정치') || subjectName.includes('경제')) {
        return '사회';
    } else if (subjectName.includes('과학') || subjectName.includes('물리') || subjectName.includes('화학') || subjectName.includes('생명') || subjectName.includes('지구') || subjectName.includes('실험')) {
        return '과학';
    } else if (subjectName.includes('체육') || subjectName.includes('스포츠') || subjectName.includes('운동')) {
        return '체육';
    } else if (subjectName.includes('음악') || subjectName.includes('미술') || subjectName.includes('예술') || subjectName.includes('연극')) {
        return '예술';
    } else if (subjectName.includes('기술') || subjectName.includes('가정') || subjectName.includes('정보') || subjectName.includes('진로') || subjectName.includes('한문') || subjectName.includes('제2외국어')) {
        return '기타';
    } else {
        return '기타';
    }
}

// 과목 유형 표시명
function getTypeDisplayName(type) {
    const typeNames = {
        'general': '일반선택',
        'career': '진로선택', 
        'convergence': '융합선택'
    };
    return typeNames[type] || type;
}

// 과목 선택/해제 토글
function toggleSubject(subjectId, name, area, credits, type, groupId, canToggle) {
    if (!canToggle) {
        showWarningModal(['이 그룹에서 더 이상 과목을 선택할 수 없습니다.']);
        return;
    }
    
    const existingIndex = selectedSubjects.findIndex(s => s.subject_id === subjectId);
    const group = curriculumGroups.find(g => g.id === groupId);
    
    if (existingIndex >= 0) {
        // 선택 해제 체크
        if (group && group.is_required == 1) {
            showWarningModal(['필수 그룹의 과목은 해제할 수 없습니다.']);
            return;
        }
        
        // 선택 해제
        selectedSubjects.splice(existingIndex, 1);
    } else {
        // 선택 추가 체크
        if (group && group.is_required == 0) {
            const selectedInGroup = selectedSubjects.filter(s => 
                group.hs_subjects.some(gs => gs.subject_id === s.subject_id)
            ).length;
            
            if (selectedInGroup >= group.max_selection) {
                showWarningModal([`이 그룹에서는 최대 ${group.max_selection}개까지만 선택할 수 있습니다.`]);
                return;
            }
        }
        
        // 선택 추가
        const newSubject = {
            subject_id: subjectId,
            name: name,
            area: area,
            credits: parseInt(credits),
            type: type,
            group_id: groupId
        };
        
        selectedSubjects.push(newSubject);
    }
    
    // 실시간 졸업요건 검증
    updateGraduationStatus();
    
    // UI 업데이트
    displayGroupedSubjects();
}

// 기존 선택사항 로드
async function loadExistingSelections() {
    try {
        const response = await fetch(`../api/student/selected-hs_subjects.php?student_id=${studentId}&school_id=${schoolId}`);
        const data = await response.json();
        
        if (data.success && data.data) {
            selectedSubjects = data.data.hs_subjects || [];
            updateGraduationStatus();
        }
    } catch (error) {
        console.warn('기존 선택사항 로드 실패:', error);
    }
}

// 실시간 졸업요건 업데이트
function updateGraduationStatus() {
    // 1학년 학점을 기반으로 시작 (초기화하지 않고 유지)
    let tempCredits = currentGraduation.firstYearCredits || 0;
    
    // 교과별 학점 - 1학년 학점을 먼저 복사
    const tempAreas = {};
    Object.keys(currentGraduation.areas).forEach(area => {
        tempAreas[area] = {
            required: currentGraduation.areas[area].required,
            earned: currentGraduation.areas[area].firstYearCredits || 0, // 1학년 학점부터 시작
            hs_subjects: [...(currentGraduation.areas[area].hs_subjects || [])] // 1학년 과목 복사
        };
    });
    
    // 선택한 2,3학년 과목들 추가
    selectedSubjects.forEach(subject => {
        const area = subject.area;
        if (tempAreas[area]) {
            tempAreas[area].earned += subject.credits;
            tempAreas[area].hs_subjects.push(subject.name);
            tempCredits += subject.credits;
        }
    });
    
    // 남은 학점 계산
    const remainingCredits = currentGraduation.requiredCredits - tempCredits;
    
    // 졸업 가능 여부 판단
    const isReady = tempCredits >= currentGraduation.requiredCredits && 
        Object.keys(tempAreas).every(area => 
            tempAreas[area].earned >= tempAreas[area].required
        );
    
    // 필수 그룹 체크
    const requiredGroups = curriculumGroups.filter(g => g.is_required == 1);
    let allRequiredSelected = true;
    requiredGroups.forEach(group => {
        if (group.hs_subjects) {
            group.hs_subjects.forEach(subject => {
                if (!selectedSubjects.some(s => s.subject_id === subject.subject_id)) {
                    allRequiredSelected = false;
                }
            });
        }
    });
    
    currentGraduation.isGraduationReady = isReady && allRequiredSelected;
    
    // UI 업데이트 (남은 학점 정보 포함)
    updateGraduationUI(tempCredits, tempAreas, remainingCredits);
}

// 졸업요건 UI 업데이트
function updateGraduationUI(totalCredits, areas, remainingCredits) {
    const percentage = Math.min(100, (totalCredits / currentGraduation.requiredCredits) * 100);
    const isReady = currentGraduation.isGraduationReady;
    
    // 헤더 색상 및 텍스트
    const header = document.getElementById('graduationHeader');
    const statusText = document.getElementById('graduationStatusText');
    const card = document.getElementById('graduationStatusCard');
    
    if (isReady) {
        header.className = 'card-header bg-success text-white';
        statusText.textContent = '졸업 요건 충족 완료!';
        card.classList.add('graduation-alert');
    } else if (totalCredits >= currentGraduation.requiredCredits * 0.85) {
        header.className = 'card-header bg-warning text-dark';
        statusText.textContent = `졸업 요건 검토 필요 (${remainingCredits}학점 부족)`;
        card.classList.remove('graduation-alert');
    } else {
        header.className = 'card-header bg-danger text-white';
        statusText.textContent = `졸업 요건 미충족 (${remainingCredits}학점 부족)`;
        card.classList.remove('graduation-alert');
    }
    
    // 총 학점 진행률 (1학년 포함 표시)
    document.getElementById('totalCreditsDisplay').innerHTML = `
        ${totalCredits}/${currentGraduation.requiredCredits}학점<br>
        <small class="text-muted">(1학년: ${currentGraduation.firstYearCredits}학점 포함)</small>
    `;
    document.getElementById('totalProgressBar').style.width = `${percentage}%`;
    document.getElementById('totalProgressText').textContent = `${Math.round(percentage)}%`;
    
    const progressBar = document.getElementById('totalProgressBar');
    if (isReady) {
        progressBar.className = 'progress-bar bg-success';
    } else if (totalCredits >= currentGraduation.requiredCredits * 0.85) {
        progressBar.className = 'progress-bar bg-warning';
    } else {
        progressBar.className = 'progress-bar bg-danger';
    }
    
    // 저장 버튼 활성화 (최종 저장은 졸업요건 충족 시만)
    document.getElementById('saveSelectionBtn').disabled = !isReady;
    
    // 교과별 상세 현황
    updateAreaProgress(areas);
    
    // 메시지 업데이트
    updateGraduationMessage(totalCredits, areas, remainingCredits);
}

// 교과별 진행률 업데이트 - 더 직관적으로 개선
function updateAreaProgress(areas) {
    const container = document.getElementById('areaProgressList');
    let html = '';
    
    Object.keys(areas).forEach(area => {
        const areaData = areas[area];
        const firstYearCredits = currentGraduation.areas[area].firstYearCredits || 0;
        const selectedCredits = areaData.earned - firstYearCredits; // 2,3학년 선택 학점
        const remainingCredits = Math.max(0, areaData.required - areaData.earned);
        const percentage = areaData.required > 0 ? Math.min(100, (areaData.earned / areaData.required) * 100) : 100;
        const isSatisfied = areaData.earned >= areaData.required;
        
        // 상태에 따른 색상 결정
        let statusColor = '';
        let statusIcon = '';
        let statusText = '';
        
        if (isSatisfied) {
            statusColor = 'success';
            statusIcon = '<i class="bi bi-check-circle-fill"></i>';
            statusText = '충족';
        } else if (percentage >= 70) {
            statusColor = 'warning';
            statusIcon = '<i class="bi bi-exclamation-circle-fill"></i>';
            statusText = `${remainingCredits}학점 부족`;
        } else {
            statusColor = 'danger';
            statusIcon = '<i class="bi bi-x-circle-fill"></i>';
            statusText = `${remainingCredits}학점 부족`;
        }
        
        html += `
            <div class="mb-3 p-2 border rounded">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div>
                        <strong>${area}</strong>
                        <span class="badge bg-${statusColor} ms-2">
                            ${statusIcon} ${statusText}
                        </span>
                    </div>
                    <div class="text-end">
                        <div class="fw-bold text-${statusColor}">
                            ${areaData.earned} / ${areaData.required}학점
                        </div>
                        <small class="text-muted">
                            ${Math.round(percentage)}% 완료
                        </small>
                    </div>
                </div>
                
                <div class="progress mb-2" style="height: 25px;">
                    <div class="progress-bar bg-${statusColor}" 
                         style="width: ${percentage}%"
                         role="progressbar">
                    </div>
                </div>
                
                <div class="small text-muted">
                    <span class="me-3">
                        <i class="bi bi-mortarboard"></i> 1학년: ${firstYearCredits}학점
                    </span>
                    <span class="me-3">
                        <i class="bi bi-plus-circle"></i> 선택: ${selectedCredits}학점
                    </span>
                    ${!isSatisfied ? `
                        <span class="text-${statusColor}">
                            <i class="bi bi-arrow-right"></i> 
                            <strong>추가 필요: ${remainingCredits}학점</strong>
                        </span>
                    ` : ''}
                </div>
            </div>
        `;
    });
    
    // 전체 요약 추가
    const totalRequired = Object.values(areas).reduce((sum, area) => sum + area.required, 0);
    const totalEarned = Object.values(areas).reduce((sum, area) => sum + area.earned, 0);
    const totalFirstYear = Object.values(currentGraduation.areas).reduce((sum, area) => sum + (area.firstYearCredits || 0), 0);
    const totalSelected = totalEarned - totalFirstYear;
    
    html = `
        <div class="alert alert-info mb-3">
            <h6 class="mb-2"><i class="bi bi-info-circle"></i> 교과별 이수 요약</h6>
            <div class="row small">
                <div class="col-6">
                    <div>1학년 이수: <strong>${totalFirstYear}학점</strong></div>
                    <div>2,3학년 선택: <strong>${totalSelected}학점</strong></div>
                </div>
                <div class="col-6">
                    <div>현재 총계: <strong>${totalEarned}학점</strong></div>
                    <div>필요 총계: <strong>${totalRequired}학점</strong></div>
                </div>
            </div>
        </div>
    ` + html;
    
    container.innerHTML = html;
}

// 졸업 메시지 업데이트
function updateGraduationMessage(totalCredits, areas, remainingCredits) {
    const messageDiv = document.getElementById('graduationMessage');
    const isReady = currentGraduation.isGraduationReady;
    
    let message = '';
    let alertClass = '';
    
    if (isReady) {
        message = '<i class="bi bi-check-circle-fill"></i> 축하합니다! 졸업요건을 모두 충족했습니다.';
        alertClass = 'alert-success';
    } else {
        const missingAreas = Object.keys(areas).filter(area => 
            areas[area].earned < areas[area].required
        );
        
        if (missingAreas.length > 0) {
            message = `<i class="bi bi-exclamation-triangle-fill"></i> <strong>부족한 영역:</strong> ${missingAreas.join(', ')}<br>`;
        }
        
        if (remainingCredits > 0) {
            message += `<strong>추가 필요 학점:</strong> ${remainingCredits}학점<br>`;
            message += `<small class="text-muted">※ 1학년 ${currentGraduation.firstYearCredits}학점 이수 완료</small>`;
        }
        
        // 필수 그룹 체크
        const requiredGroups = curriculumGroups.filter(g => g.is_required == 1);
        const missingRequired = [];
        requiredGroups.forEach(group => {
            if (group.hs_subjects) {
                group.hs_subjects.forEach(subject => {
                    if (!selectedSubjects.some(s => s.subject_id === subject.subject_id)) {
                        missingRequired.push(subject.name);
                    }
                });
            }
        });
        
        if (missingRequired.length > 0) {
            message += `<br><strong>필수 과목 미선택:</strong> ${missingRequired.join(', ')}`;
        }
        
        alertClass = totalCredits >= currentGraduation.requiredCredits * 0.85 ? 'alert-warning' : 'alert-danger';
    }
    
    if (message) {
        messageDiv.innerHTML = message;
        messageDiv.className = `alert ${alertClass}`;
        messageDiv.style.display = 'block';
    } else {
        messageDiv.style.display = 'none';
    }
}

// 경고 모달 표시
function showWarningModal(issues) {
    const content = document.getElementById('warningContent');
    let html = '<ul class="mb-0">';
    
    issues.forEach(issue => {
        html += `<li>${issue}</li>`;
    });
    
    html += '</ul>';
    
    content.innerHTML = html;
    new bootstrap.Modal(document.getElementById('warningModal')).show();
}

// 임시 저장
async function saveTempSelection() {
    try {
        // 1학년 과목 + 선택한 2,3학년 과목 모두 포함
        const allSelectedSubjects = [];
        
        // 1학년 과목 추가
        firstYearSubjects.forEach((subject, idx) => {
            allSelectedSubjects.push({
                subject_id: `grade1_${idx}`,
                name: subject.name,
                area: subject.area,
                credits: subject.credits,
                type: 'common',
                grade: 1,
                semester: subject.semester,
                is_temporary: false // 1학년은 확정
            });
        });
        
        // 2,3학년 선택 과목 추가
        selectedSubjects.forEach(subject => {
            allSelectedSubjects.push({
                ...subject,
                is_temporary: true // 임시 선택
            });
        });
        
        // 현재 상태 계산
        let totalCredits = currentGraduation.firstYearCredits;
        selectedSubjects.forEach(s => totalCredits += s.credits);
        
        const requestData = {
            student_id: studentId,
            school_id: schoolId,
            hs_subjects: allSelectedSubjects,
            graduation_status: {
                ...currentGraduation,
                totalCredits: totalCredits,
                is_temporary: true // 임시 저장 표시
            },
            save_type: 'temporary' // 임시 저장 구분
        };
        
        const response = await fetch('../api/student/save-temp-selection.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(requestData)
        });
        
        const data = await response.json();
        
        if (data.success) {
            showAlert(`임시 저장 완료! (총 ${allSelectedSubjects.length}개 과목, ${totalCredits}학점)`, 'success');
            
            // 로컬 스토리지에도 백업 저장
            localStorage.setItem('tempSubjectSelection', JSON.stringify({
                studentId: studentId,
                selectedSubjects: selectedSubjects,
                firstYearSubjects: firstYearSubjects,
                savedAt: new Date().toISOString()
            }));
        } else {
            throw new Error(data.message || '임시 저장 실패');
        }
        
    } catch (error) {
        console.error('임시 저장 오류:', error);
        
        // API 실패 시 로컬 스토리지에만 저장
        try {
            localStorage.setItem('tempSubjectSelection', JSON.stringify({
                studentId: studentId,
                selectedSubjects: selectedSubjects,
                firstYearSubjects: firstYearSubjects,
                savedAt: new Date().toISOString()
            }));
            showAlert('서버 저장 실패. 브라우저에 임시 저장되었습니다.', 'warning');
        } catch (localError) {
            showAlert('임시 저장 중 오류가 발생했습니다: ' + error.message, 'danger');
        }
    }
}

// 임시 저장 데이터 불러오기
async function loadTempSelection() {
    try {
        // 먼저 서버에서 로드 시도
        const response = await fetch(`../api/student/get-temp-selection.php?student_id=${studentId}&school_id=${schoolId}`);
        const data = await response.json();
        
        if (data.success && data.data && data.data.hs_subjects) {
            // 서버에서 임시 저장 데이터 로드
            const tempSubjects = data.data.hs_subjects.filter(s => s.grade > 1 && s.is_temporary);
            selectedSubjects = tempSubjects;
            
            showAlert('임시 저장된 데이터를 불러왔습니다.', 'info');
            updateGraduationStatus();
            displayGroupedSubjects();
            return true;
        }
    } catch (error) {
        console.warn('서버에서 임시 저장 데이터 로드 실패:', error);
    }
    
    // 서버 실패 시 로컬 스토리지에서 로드
    try {
        const tempData = localStorage.getItem('tempSubjectSelection');
        if (tempData) {
            const parsed = JSON.parse(tempData);
            if (parsed.studentId === studentId) {
                selectedSubjects = parsed.selectedSubjects || [];
                
                const savedDate = new Date(parsed.savedAt);
                const timeDiff = Math.floor((new Date() - savedDate) / (1000 * 60));
                
                showAlert(`${timeDiff}분 전 임시 저장된 데이터를 불러왔습니다.`, 'info');
                updateGraduationStatus();
                displayGroupedSubjects();
                return true;
            }
        }
    } catch (localError) {
        console.warn('로컬 임시 저장 데이터 로드 실패:', localError);
    }
    
    return false;
}

// 최종 저장 (기존 saveSelection 함수 수정)
async function saveSelection() {
    if (!currentGraduation.isGraduationReady) {
        showAlert('졸업요건을 충족한 후 최종 저장할 수 있습니다.', 'warning');
        return;
    }
    
    try {
        // 1학년 과목 + 선택한 2,3학년 과목 모두 포함
        const allSelectedSubjects = [];
        
        // 1학년 과목 추가
        firstYearSubjects.forEach((subject, idx) => {
            allSelectedSubjects.push({
                subject_id: `grade1_${idx}`,
                name: subject.name,
                area: subject.area,
                credits: subject.credits,
                type: 'common',
                grade: 1,
                semester: subject.semester,
                is_temporary: false
            });
        });
        
        // 2,3학년 선택 과목 추가
        selectedSubjects.forEach(subject => {
            allSelectedSubjects.push({
                ...subject,
                is_temporary: false // 최종 저장
            });
        });
        
        const response = await fetch('../api/student/submit_selection.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                student_id: studentId,
                school_id: schoolId,
                hs_subjects: allSelectedSubjects,
                graduation_status: currentGraduation,
                save_type: 'final' // 최종 저장 구분
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showAlert('과목 선택이 최종 저장되었습니다!', 'success');
            
            // 임시 저장 데이터 삭제
            localStorage.removeItem('tempSubjectSelection');
            
            // 저장 버튼 비활성화
            document.getElementById('saveSelectionBtn').disabled = true;
        } else {
            throw new Error(data.message || '저장 실패');
        }
        
    } catch (error) {
        console.error('저장 오류:', error);
        showAlert('저장 중 오류가 발생했습니다: ' + error.message, 'danger');
    }
}

// 선택 초기화
function resetSelection() {
    if (confirm('모든 선택을 초기화하시겠습니까?')) {
        selectedSubjects = [];
        updateGraduationStatus();
        displayGroupedSubjects();
    }
}

// 알림 표시
function showAlert(message, type = 'info') {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
    alertDiv.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
    alertDiv.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    document.body.appendChild(alertDiv);
    
    setTimeout(() => {
        if (alertDiv.parentNode) {
            alertDiv.parentNode.removeChild(alertDiv);
        }
    }, 5000);
}

// 메시지 표시 함수들
function displayNoGroupsMessage() {
    const container = document.getElementById('groupedSubjectsList');
    const grade = document.querySelector('input[name="gradeFilter"]:checked').value;
    container.innerHTML = `
        <div class="alert alert-info">
            <i class="bi bi-info-circle"></i> ${grade}학년 교육과정이 아직 설정되지 않았습니다.
            <br>관리자에게 문의하세요.
        </div>
    `;
}

function displayErrorMessage(message) {
    const container = document.getElementById('groupedSubjectsList');
    container.innerHTML = `
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-triangle"></i> ${message}
        </div>
    `;
}
</script>

<?php
// 학생용 푸터 포함
if (file_exists('../includes/student_footer.php')) {
    require_once '../includes/student_footer.php';
} else if (file_exists('../includes/footer.php')) {
    require_once '../includes/footer.php';
} else {
    echo '</body></html>';
}
?>