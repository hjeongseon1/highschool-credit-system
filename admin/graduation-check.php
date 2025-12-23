<?php
// admin/graduation-check.php - 졸업요건 자동 검증 시스템 (전체 학기 통합)
session_start();

require_once '../includes/header.php';
require_once '../api/config.php';

$school_id = getSchoolId();
$page_title = '졸업요건 검증';
?>

<style>
    .requirements-card {
        background: white;
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }
    
    .requirements-list {
        list-style: none;
        padding-left: 0;
    }
    
    .requirements-list li {
        padding: 0.5rem 0;
        border-bottom: 1px solid #eee;
    }
    
    .requirements-list li:last-child {
        border-bottom: none;
    }
    
    .summary-stats {
        background: white;
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }
    
    .stat-item {
        text-align: center;
        padding: 15px;
    }
    
    .stat-value {
        font-size: 2rem;
        font-weight: bold;
    }
    
    .stat-label {
        font-size: 0.9rem;
        color: #6c757d;
        margin-top: 5px;
    }
    
    .filter-section {
        background: white;
        padding: 15px;
        border-radius: 8px;
        margin-bottom: 20px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }
    
    .results-table {
        background: white;
        border-radius: 8px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }
    
    .results-table table {
        width: 100%;
    }
    
    .results-table th {
        background: #f8f9fa;
        font-weight: 600;
        padding: 12px;
        text-align: left;
        border-bottom: 2px solid #dee2e6;
    }
    
    .results-table td {
        padding: 10px 12px;
        border-bottom: 1px solid #e9ecef;
        vertical-align: middle;
    }
    
    .student-row {
        cursor: pointer;
        transition: background-color 0.2s;
    }
    
    .student-row:hover {
        background-color: #f8f9fa;
    }
    
    .details-section {
        background-color: #f8f9fa;
        border-left: 4px solid #0d6efd;
    }
    
    .semester-table {
        margin: 20px;
    }
    
    .semester-table table {
        width: 100%;
        border-collapse: collapse;
    }
    
    .semester-table th {
        background-color: #f8f9fa;
        color: #495057;
        font-weight: 600;
        padding: 10px;
        text-align: left;
        border: 1px solid #dee2e6;
    }
    
    .semester-table td {
        padding: 8px 10px;
        border: 1px solid #dee2e6;
    }
    
    .semester-table .semester-total {
        background-color: #e9ecef;
        font-weight: bold;
    }
    
    .badge-simple {
        padding: 4px 8px;
        border-radius: 4px;
        font-size: 0.85rem;
        font-weight: normal;
    }
    
    .text-ready { color: #28a745; }
    .text-warning { color: #ffc107; }
    .text-danger { color: #dc3545; }
    
    .bg-ready { background-color: #d4edda; color: #155724; }
    .bg-warning { background-color: #fff3cd; color: #856404; }
    .bg-danger { background-color: #f8d7da; color: #721c24; }
    
    .subject-analysis {
        margin: 15px 0;
    }
    
    .subject-area-item {
        padding: 8px;
        margin-bottom: 5px;
        background: white;
        border-radius: 4px;
        border: 1px solid #dee2e6;
    }
    
    .progress-simple {
        height: 8px;
        background: #e9ecef;
        border-radius: 4px;
        overflow: hidden;
    }
    
    .progress-bar-simple {
        height: 100%;
        transition: width 0.3s;
    }
</style>

<div class="container-fluid mt-4">
    <!-- 페이지 헤더 -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>졸업요건 검증</h2>
        <button class="btn btn-primary" onclick="checkAllStudents()">
            <i class="bi bi-arrow-clockwise"></i> 전체 검증
        </button>
    </div>

    <!-- 졸업요건 기준 표시 -->
    <div class="requirements-card">
        <h5 class="mb-3"><strong>2022 개정교육과정 졸업요건</strong></h5>
        <div class="row">
            <div class="col-md-6">
                <h6 class="text-primary">교과 학점 (174학점)</h6>
                <ul class="requirements-list">
                    <li><strong>국어:</strong> 최소 8학점</li>
                    <li><strong>수학:</strong> 최소 8학점</li>
                    <li><strong>영어:</strong> 최소 8학점</li>
                    <li><strong>사회:</strong> 최소 14학점 (한국사 6 + 통합사회 8)</li>
                    <li><strong>과학:</strong> 최소 10학점 (통합과학 8 + 탐구실험 2)</li>
                    <li><strong>체육:</strong> 최소 10학점</li>
                    <li><strong>예술:</strong> 최소 10학점</li>
                    <li><strong>기타:</strong> 최소 16학점</li>
                    <li><strong>자율이수:</strong> 90학점</li>
                </ul>
            </div>
            <div class="col-md-6">
                <h6 class="text-success">창의적 체험활동 (18학점)</h6>
                <ul class="requirements-list">
                    <li>자율·자치활동</li>
                    <li>동아리활동</li>
                    <li>봉사활동</li>
                    <li>진로활동</li>
                </ul>
                <div class="alert alert-info mt-3">
                    <small><i class="bi bi-info-circle"></i> 창체는 별도 관리되므로 교과 174학점을 중심으로 검증합니다.</small>
                </div>
            </div>
        </div>
    </div>

    <!-- 검증 결과 요약 -->
    <div class="summary-stats">
        <div class="row">
            <div class="col-md-3">
                <div class="stat-item">
                    <div class="stat-value text-success" id="graduationReady">-</div>
                    <div class="stat-label">졸업 가능</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-item">
                    <div class="stat-value text-warning" id="needsAttention">-</div>
                    <div class="stat-label">주의 필요</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-item">
                    <div class="stat-value text-danger" id="atRisk">-</div>
                    <div class="stat-label">졸업 위험</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-item">
                    <div class="stat-value text-primary" id="totalStudents">-</div>
                    <div class="stat-label">전체 학생</div>
                </div>
            </div>
        </div>
    </div>

    <!-- 필터 섹션 -->
    <div class="filter-section">
        <div class="row g-3">
            <div class="col-md-2">
                <label class="form-label">학년</label>
                <select class="form-select" id="gradeFilter" onchange="applyFilters()">
                    <option value="">전체</option>
                    <option value="1">1학년</option>
                    <option value="2">2학년</option>
                    <option value="3">3학년</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">반</label>
                <select class="form-select" id="classFilter" onchange="applyFilters()">
                    <option value="">전체</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">졸업 상태</label>
                <select class="form-select" id="statusFilter" onchange="applyFilters()">
                    <option value="">전체</option>
                    <option value="ready">졸업 가능</option>
                    <option value="warning">주의 필요</option>
                    <option value="danger">졸업 위험</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">학생 검색</label>
                <input type="text" class="form-control" id="studentSearch" 
                       placeholder="학생명 또는 학번" 
                       onkeyup="applyFilters()">
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button class="btn btn-success w-100" onclick="exportReport()">
                    <i class="bi bi-download"></i> 리포트 출력
                </button>
            </div>
        </div>
    </div>

    <!-- 검증 결과 테이블 -->
    <div class="results-table">
        <div class="p-3 border-bottom">
            <div class="d-flex justify-content-between align-items-center">
                <h5 class="mb-0">학생별 졸업요건 검증 결과</h5>
                <span class="badge bg-secondary" id="resultCount">0명</span>
            </div>
        </div>
        <div id="graduationCheckTable">
            <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">로딩 중...</span>
                </div>
                <p class="mt-2 text-muted">졸업요건 검증 중...</p>
            </div>
        </div>
    </div>
</div>

<script>
let allStudentsData = [];
let studentDataByTerm = {};
let currentData = [];
let filteredData = [];
const schoolId = <?= $school_id ?>;

// 페이지 로드 시 초기화
document.addEventListener('DOMContentLoaded', function() {
    console.log('졸업요건 검증 페이지 초기화');
    checkAllStudents();
});

// 전체 학생 졸업요건 검증
async function checkAllStudents() {
    try {
        showLoading();
        
        // 전체 학기 데이터 로드
        await loadAllTermsData();
        
        // 졸업요건 검증
        currentData = allStudentsData.map(student => checkStudentGraduation(student));
        filteredData = [...currentData];
        
        updateDashboard();
        updateClassFilter();
        displayResults(filteredData);
        
    } catch (error) {
        console.error('졸업요건 검증 오류:', error);
        showError('졸업요건 검증 중 오류가 발생했습니다: ' + error.message);
    }
}

// 전체 학기 데이터 로드
async function loadAllTermsData() {
    console.log('전체 학기 데이터 로드 시작...');
    
    const years = ['2025', '2026', '2027'];
    const semesters = ['1', '2'];
    studentDataByTerm = {};
    
    // 각 학기별로 데이터 로드
    for (const year of years) {
        for (const sem of semesters) {
            const termKey = `${year}-${sem}`;
            try {
                const apiUrl = `../api/student/list.php?school_id=${schoolId}&school_year=${year}&semester=${sem}`;
                
                const response = await fetch(apiUrl, {
                    method: 'GET',
                    credentials: 'same-origin'
                });
                
                if (response.ok) {
                    const data = await response.json();
                    if (data.success && data.data) {
                        const students = data.data.students || data.data || [];
                        if (students.length > 0) {
                            studentDataByTerm[termKey] = students;
                            console.log(`${termKey}: ${students.length}명 로드`);
                        }
                    }
                }
            } catch (error) {
                console.error(`${termKey} 학기 데이터 로드 실패:`, error);
            }
        }
    }
    
    // 모든 학기 데이터 통합
    allStudentsData = integrateAllTermsData();
    console.log(`전체 통합 완료: ${allStudentsData.length}명`);
}

// 모든 학기 데이터 통합
function integrateAllTermsData() {
    const studentMap = new Map();
    
    Object.entries(studentDataByTerm).forEach(([termKey, students]) => {
        students.forEach(student => {
            const studentId = student.student_id;
            
            if (!studentMap.has(studentId)) {
                studentMap.set(studentId, {
                    ...student,
                    subjects_by_term: {},
                    total_credits: 0,
                    total_subjects: 0,
                    all_subjects: []
                });
            }
            
            const integratedStudent = studentMap.get(studentId);
            
            // 학기별 과목 저장
            if (student.subjects && student.subjects.length > 0) {
                integratedStudent.subjects_by_term[termKey] = student.subjects;
                integratedStudent.all_subjects = integratedStudent.all_subjects.concat(
                    student.subjects.map(s => ({...s, term: termKey}))
                );
            }
            
            // 최신 학년 정보로 업데이트
            if (!integratedStudent.grade || student.grade > integratedStudent.grade) {
                integratedStudent.grade = student.grade;
                integratedStudent.class = student.class;
                integratedStudent.number = student.number;
            }
        });
    });
    
    // 총 학점 계산
    studentMap.forEach(student => {
        const uniqueSubjects = new Map();
        
        student.all_subjects.forEach(subject => {
            const key = subject.subject_name;
            if (!uniqueSubjects.has(key) || 
                subject.credits > uniqueSubjects.get(key).credits) {
                uniqueSubjects.set(key, subject);
            }
        });
        
        student.unique_subjects = Array.from(uniqueSubjects.values());
        student.total_credits = student.unique_subjects.reduce((sum, s) => 
            sum + (parseInt(s.credits) || 0), 0);
        student.total_subjects = student.unique_subjects.length;
        student.subjects = student.unique_subjects;
    });
    
    return Array.from(studentMap.values());
}

// 개별 학생 졸업요건 검증
function checkStudentGraduation(student) {
    const result = {
        ...student,
        status: 'ready',
        issues: [],
        subject_analysis: {},
        graduation_ready: false,
        total_with_creative: (parseInt(student.total_credits) || 0) + 6 // 창체 6학점 포함
    };
    
    // 교과별 이수 학점 분석
    const subjectAreas = {
        '국어': { required: 8, earned: 0, subjects: [] },
        '수학': { required: 8, earned: 0, subjects: [] },
        '영어': { required: 8, earned: 0, subjects: [] },
        '사회': { required: 14, earned: 0, subjects: [] },
        '과학': { required: 10, earned: 0, subjects: [] },
        '체육': { required: 10, earned: 0, subjects: [] },
        '예술': { required: 10, earned: 0, subjects: [] },
        '기타': { required: 16, earned: 0, subjects: [] }
    };
    
    // 과목별 영역 분류 및 학점 계산
    if (student.subjects && Array.isArray(student.subjects)) {
        student.subjects.forEach(subject => {
            const area = getSubjectArea(subject.subject_name);
            const credits = parseInt(subject.credits) || 0;
            
            if (subjectAreas[area]) {
                subjectAreas[area].earned += credits;
                subjectAreas[area].subjects.push({
                    name: subject.subject_name,
                    credits: credits
                });
            }
        });
    }
    
    result.subject_analysis = subjectAreas;
    
    // 교과별 최소 요건 체크
    Object.keys(subjectAreas).forEach(area => {
        const analysis = subjectAreas[area];
        if (analysis.earned < analysis.required) {
            result.issues.push(`${area} ${analysis.required - analysis.earned}학점 부족`);
        }
    });
    
    // 총 학점 체크 (174학점 필요)
    if (result.total_credits < 174) {
        result.issues.push(`총 ${174 - result.total_credits}학점 부족`);
    }
    
    // 상태 결정
    if (result.issues.length === 0 && result.total_credits >= 174) {
        result.status = 'ready';
        result.graduation_ready = true;
    } else if (result.total_credits >= 150) {
        result.status = 'warning';
    } else {
        result.status = 'danger';
    }
    
    return result;
}

// 과목 영역 분류
function getSubjectArea(subjectName) {
    const name = subjectName.toLowerCase();
    if (name.includes('국어')) return '국어';
    if (name.includes('수학')) return '수학';
    if (name.includes('영어')) return '영어';
    if (name.includes('사회') || name.includes('역사') || name.includes('한국사')) return '사회';
    if (name.includes('과학') || name.includes('물리') || name.includes('화학') || name.includes('생명') || name.includes('탐구')) return '과학';
    if (name.includes('체육') || name.includes('스포츠')) return '체육';
    if (name.includes('음악') || name.includes('미술')) return '예술';
    if (name.includes('기술') || name.includes('가정') || name.includes('정보')) return '기타';
    return '기타';
}

// 대시보드 업데이트
function updateDashboard() {
    const ready = currentData.filter(s => s.status === 'ready').length;
    const warning = currentData.filter(s => s.status === 'warning').length;
    const danger = currentData.filter(s => s.status === 'danger').length;
    const total = currentData.length;
    
    document.getElementById('graduationReady').textContent = ready;
    document.getElementById('needsAttention').textContent = warning;
    document.getElementById('atRisk').textContent = danger;
    document.getElementById('totalStudents').textContent = total;
}

// 반 필터 업데이트
function updateClassFilter() {
    const classFilter = document.getElementById('classFilter');
    const classes = [...new Set(currentData.map(s => s.class))].sort((a, b) => a - b);
    
    while (classFilter.children.length > 1) {
        classFilter.removeChild(classFilter.lastChild);
    }
    
    classes.forEach(cls => {
        const option = document.createElement('option');
        option.value = cls;
        option.textContent = `${cls}반`;
        classFilter.appendChild(option);
    });
}

// 결과 표시
function displayResults(data) {
    const container = document.getElementById('graduationCheckTable');
    
    if (data.length === 0) {
        container.innerHTML = `
            <div class="text-center py-5 text-muted">
                <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                <div class="mt-2">검증할 학생 데이터가 없습니다.</div>
            </div>
        `;
        document.getElementById('resultCount').textContent = '0명';
        return;
    }
    
    let html = `
        <table>
            <thead>
                <tr>
                    <th>학번</th>
                    <th>이름</th>
                    <th>학년/반</th>
                    <th>교과 학점</th>
                    <th>총 학점</th>
                    <th>졸업 상태</th>
                    <th>주요 이슈</th>
                    <th>관리</th>
                </tr>
            </thead>
            <tbody>
    `;
    
    data.forEach(student => {
        const statusClass = {
            'ready': 'ready',
            'warning': 'warning',
            'danger': 'danger'
        }[student.status];
        
        const statusText = {
            'ready': '졸업 가능',
            'warning': '주의 필요',
            'danger': '졸업 위험'
        }[student.status];
        
        const issueText = student.issues.length > 0 ? 
            student.issues.slice(0, 2).join(', ') :
            '문제 없음';
        
        html += `
            <tr class="student-row">
                <td>${student.student_id}</td>
                <td><strong>${student.name}</strong></td>
                <td>
                    <span class="badge bg-primary badge-simple">${student.grade}학년</span>
                    <span class="badge bg-secondary badge-simple">${student.class}반</span>
                </td>
                <td>
                    <strong>${student.total_credits}</strong>/174
                </td>
                <td>
                    <strong>${student.total_with_creative}</strong>/192
                    <small class="text-muted">(창체포함)</small>
                </td>
                <td>
                    <span class="badge bg-${statusClass} badge-simple">${statusText}</span>
                </td>
                <td>
                    <small class="text-muted">${issueText}</small>
                </td>
                <td>
                    <button class="btn btn-sm btn-outline-primary" onclick="toggleDetails('${student.student_id}')">
                        <i class="bi bi-chevron-down"></i> 상세
                    </button>
                </td>
            </tr>
            <tr id="details-${student.student_id}" style="display: none;">
                <td colspan="8" class="details-section p-3">
                    ${generateStudentDetails(student)}
                </td>
            </tr>
        `;
    });
    
    html += '</tbody></table>';
    container.innerHTML = html;
    
    document.getElementById('resultCount').textContent = `${data.length}명`;
}

// 학생 상세 정보 생성
function generateStudentDetails(student) {
    let html = `
        <div class="row">
            <div class="col-md-4">
                <h6><strong>교과별 이수 현황</strong></h6>
                <div class="subject-analysis">
    `;
    
    // 교과별 분석 표시
    if (student.subject_analysis) {
        Object.keys(student.subject_analysis).forEach(area => {
            const analysis = student.subject_analysis[area];
            const percentage = Math.min(100, (analysis.earned / analysis.required) * 100);
            const statusClass = analysis.earned >= analysis.required ? '#28a745' : '#dc3545';
            
            html += `
                <div class="subject-area-item">
                    <div class="d-flex justify-content-between mb-1">
                        <span>${area}</span>
                        <span><strong>${analysis.earned}</strong>/${analysis.required}학점</span>
                    </div>
                    <div class="progress-simple">
                        <div class="progress-bar-simple" style="width: ${percentage}%; background: ${statusClass};"></div>
                    </div>
                </div>
            `;
        });
    }
    
    html += `
                </div>
                <div class="mt-3">
                    <h6><strong>주요 이슈</strong></h6>
                    ${student.issues.length > 0 ? 
                        '<ul class="mb-0">' + student.issues.map(issue => `<li class="text-danger">${issue}</li>`).join('') + '</ul>' :
                        '<span class="text-success">졸업요건 충족</span>'
                    }
                </div>
            </div>
            <div class="col-md-8">
                <h6><strong>학기별 이수 과목</strong></h6>
                ${generateSubjectTable(student)}
            </div>
        </div>
    `;
    
    return html;
}

// 학기별 과목 표 생성
function generateSubjectTable(student) {
    if (!student.subjects_by_term || Object.keys(student.subjects_by_term).length === 0) {
        return '<div class="text-muted">이수 과목이 없습니다.</div>';
    }
    
    const sortedTerms = Object.keys(student.subjects_by_term).sort();
    
    // 모든 과목 매칭
    const allSubjects = {};
    
    sortedTerms.forEach(termKey => {
        const subjects = student.subjects_by_term[termKey];
        subjects.forEach(subject => {
            const baseSubjectName = subject.subject_name.replace(/[12]$/, '');
            
            if (!allSubjects[baseSubjectName]) {
                allSubjects[baseSubjectName] = {};
            }
            
            allSubjects[baseSubjectName][termKey] = subject;
        });
    });
    
    // 표 생성
    let html = `
        <div class="semester-table">
            <table>
                <thead>
                    <tr>
    `;
    
    sortedTerms.forEach(termKey => {
        const [year, semester] = termKey.split('-');
        html += `<th>${year}학년도 ${semester}학기</th>`;
    });
    html += `<th>학점 누계</th></tr></thead><tbody>`;
    
    // 과목 행 생성
    Object.keys(allSubjects).sort().forEach(baseSubject => {
        html += '<tr>';
        let totalCredits = 0;
        
        sortedTerms.forEach(termKey => {
            const subject = allSubjects[baseSubject][termKey];
            if (subject) {
                const credits = parseInt(subject.credits) || 0;
                totalCredits += credits;
                html += `<td>${subject.subject_name} (${credits}학점)</td>`;
            } else {
                html += '<td></td>';
            }
        });
        
        html += `<td class="text-center"><strong>${totalCredits}학점</strong></td>`;
        html += '</tr>';
    });
    
    // 학기별 합계
    html += '<tr class="semester-total">';
    
    let grandTotal = 0;
    sortedTerms.forEach(termKey => {
        const subjects = student.subjects_by_term[termKey];
        const termTotal = subjects.reduce((sum, s) => sum + (parseInt(s.credits) || 0), 0);
        grandTotal += termTotal;
        html += `<td><strong>${termTotal}학점</strong></td>`;
    });
    
    html += `<td><strong>교과 총 ${grandTotal}학점</strong></td></tr>`;
    html += '</tbody></table></div>';
    
    return html;
}

// 상세보기 토글
function toggleDetails(studentId) {
    const detailsRow = document.getElementById(`details-${studentId}`);
    const button = event.target.closest('button');
    const icon = button.querySelector('i');
    
    if (detailsRow.style.display === 'table-row') {
        detailsRow.style.display = 'none';
        icon.className = 'bi bi-chevron-down';
    } else {
        detailsRow.style.display = 'table-row';
        icon.className = 'bi bi-chevron-up';
    }
}

// 필터 적용
function applyFilters() {
    const grade = document.getElementById('gradeFilter').value;
    const cls = document.getElementById('classFilter').value;
    const status = document.getElementById('statusFilter').value;
    const search = document.getElementById('studentSearch').value.toLowerCase();
    
    filteredData = currentData.filter(student => {
        if (grade && student.grade != grade) return false;
        if (cls && student.class != cls) return false;
        if (status && student.status !== status) return false;
        if (search && !student.name.toLowerCase().includes(search) && 
            !student.student_id.toLowerCase().includes(search)) return false;
        return true;
    });
    
    displayResults(filteredData);
}

// 리포트 출력
function exportReport() {
    alert('졸업요건 검증 리포트 다운로드 기능을 준비 중입니다.');
}

// 로딩 표시
function showLoading() {
    document.getElementById('graduationCheckTable').innerHTML = `
        <div class="text-center py-5">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">로딩 중...</span>
            </div>
            <p class="mt-2 text-muted">졸업요건 검증 중...</p>
        </div>
    `;
}

// 에러 표시
function showError(message) {
    document.getElementById('graduationCheckTable').innerHTML = `
        <div class="text-center py-5 text-danger">
            <i class="bi bi-exclamation-triangle" style="font-size: 3rem;"></i>
            <div class="mt-2">${message}</div>
        </div>
    `;
}
</script>

</body>
</html>