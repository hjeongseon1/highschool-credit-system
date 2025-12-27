<?php
// admin/student-subject-search.php - 학생 과목 선택 현황 검색
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$page_title = '학생 과목 현황 검색';
require_once '../includes/header.php';
require_once '../api/config.php';

// 학교 ID 가져오기
try {
    $school_id = getSchoolId();
} catch (Exception $e) {
    die('학교 정보를 찾을 수 없습니다. 다시 로그인해주세요.');
}
?>

<style>
    .search-section {
        background: #f8f9fa;
        border-radius: 10px;
        padding: 20px;
        margin-bottom: 25px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.08);
    }
    
    .student-card {
        border: none;
        box-shadow: 0 2px 15px rgba(0,0,0,0.1);
        border-radius: 10px;
        margin-bottom: 20px;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    
    .student-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 5px 25px rgba(0,0,0,0.15);
    }
    
    .student-header {
        background: #0d6efd;
        color: white;
        border-radius: 10px 10px 0 0;
        padding: 15px 20px;
    }
    
    .subject-table {
        margin: 20px;
    }
    
    .subject-table table {
        width: 100%;
        border-collapse: collapse;
    }
    
    .subject-table th {
        background-color: #f8f9fa;
        color: #495057;
        font-weight: 600;
        padding: 12px;
        text-align: left;
        border: 1px solid #dee2e6;
    }
    
    .subject-table td {
        padding: 10px;
        border: 1px solid #dee2e6;
        vertical-align: middle;
    }
    
    .subject-table tr:hover {
        background-color: #f8f9fa;
    }
    
    .subject-table .semester-total {
        background-color: #e9ecef;
        font-weight: bold;
    }
    
    .credit-badge {
        background: #28a745;
        color: white;
        padding: 4px 8px;
        border-radius: 12px;
        font-size: 0.8rem;
        font-weight: bold;
    }
    
    .area-badge {
        background: #6c757d;
        color: white;
        padding: 2px 6px;
        border-radius: 10px;
        font-size: 0.75rem;
    }
    
    .summary-card {
        background: linear-gradient(135deg, #e3f2fd, #bbdefb);
        border: none;
        border-radius: 10px;
        margin-bottom: 20px;
    }
    
    .loading-spinner {
        display: flex;
        justify-content: center;
        align-items: center;
        height: 200px;
    }
    
    .empty-state {
        text-align: center;
        padding: 60px 20px;
        color: #6c757d;
    }
    
    .empty-state i {
        font-size: 4rem;
        color: #dee2e6;
        margin-bottom: 20px;
    }
    
    .quick-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 15px;
        margin-bottom: 20px;
    }
    
    .stat-card {
        background: white;
        border: 1px solid #e9ecef;
        border-radius: 8px;
        padding: 15px;
        text-align: center;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }
    
    .stat-number {
        font-size: 2rem;
        font-weight: bold;
        color: #0d6efd;
        margin-bottom: 5px;
    }
    
    .stat-label {
        font-size: 0.85rem;
        color: #6c757d;
    }
    
    .filter-badge {
        background: #0d6efd;
        color: white;
        padding: 5px 10px;
        border-radius: 15px;
        font-size: 0.8rem;
        margin: 2px;
        display: inline-block;
    }
    
    .class-list {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
        gap: 15px;
        margin-top: 20px;
    }
    
    .class-card {
        background: white;
        border: 2px solid #e9ecef;
        border-radius: 8px;
        padding: 15px;
        text-align: center;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    .class-card:hover {
        border-color: #0d6efd;
        background: #f8f9ff;
    }
    
    .class-number {
        font-size: 1.2rem;
        font-weight: bold;
        color: #0d6efd;
    }
    
    .class-student-count {
        font-size: 0.9rem;
        color: #666;
        margin-top: 5px;
    }

    .graduation-status {
        padding: 8px 12px;
        border-radius: 20px;
        font-weight: bold;
        font-size: 0.85rem;
        margin-left: 10px;
    }

    .graduation-complete {
        background: #d4edda;
        color: #155724;
    }

    .graduation-progress {
        background: #fff3cd;
        color: #856404;
    }

    .graduation-warning {
        background: #f8d7da;
        color: #721c24;
    }
    
    .creative-subject {
        background-color: #e3f2fd !important;
    }
    
    .term-filter {
        background: #e3f2fd;
        border: 1px solid #2196f3;
        border-radius: 10px;
        padding: 15px;
        margin-bottom: 20px;
    }
</style>

<div class="container-fluid mt-4">
    <!-- 페이지 헤더 -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2><i class="bi bi-search"></i> 학생 과목 선택 현황</h2>
            <small class="text-muted">반별 또는 개별 학생의 과목 선택 현황을 확인할 수 있습니다.</small>
        </div>
        <div>
            <button class="btn btn-success" onclick="exportResults()">
                <i class="bi bi-download"></i> 결과 내보내기
            </button>
        </div>
    </div>



    <!-- 검색 섹션 -->
    <div class="search-section">
        <h5 class="mb-3"><i class="bi bi-funnel"></i> 검색 조건</h5>
        
        <div class="row g-3">
            <div class="col-md-2">
                <label class="form-label fw-bold">검색 방식</label>
                <select class="form-select" id="searchType" onchange="toggleSearchMode()">
                    <option value="class">반별 검색</option>
                    <option value="student">개별 학생</option>
                </select>
            </div>
            
            <div class="col-md-2">
                <label class="form-label fw-bold">학년</label>
                <select class="form-select" id="gradeFilter" onchange="updateClassOptions()">
                    <option value="">전체 학년</option>
                    <option value="1">1학년</option>
                    <option value="2">2학년</option>
                    <option value="3">3학년</option>
                </select>
            </div>
            
            <div class="col-md-2" id="classFilterDiv">
                <label class="form-label fw-bold">반</label>
                <select class="form-select" id="classFilter">
                    <option value="">전체 반</option>
                </select>
            </div>
            
            <div class="col-md-3" id="studentSearchDiv" style="display: none;">
                <label class="form-label fw-bold">학생 검색</label>
                <input type="text" class="form-control" id="studentSearch" 
                       placeholder="학생명 또는 학번 입력" 
                       onkeypress="if(event.key==='Enter') searchStudents()">
            </div>
            
            <div class="col-md-2">
                <label class="form-label fw-bold">졸업 상태</label>
                <select class="form-select" id="graduationFilter">
                    <option value="">전체</option>
                    <option value="complete">졸업 가능 (192학점+)</option>
                    <option value="progress">진행 중 (150-191학점)</option>
                    <option value="warning">상담 필요 (150학점-)</option>
                </select>
            </div>
            
            <div class="col-md-1 d-flex align-items-end">
                <button class="btn btn-primary w-100" onclick="searchStudents()">
                    <i class="bi bi-search"></i> 검색
                </button>
            </div>
        </div>
        
        <!-- 현재 적용된 필터 표시 -->
        <div class="mt-3" id="activeFilters" style="display: none;">
            <small class="text-muted">적용된 필터:</small>
            <div id="filterBadges"></div>
        </div>
    </div>



    <!-- 검색 결과 요약 통계 -->
    <div id="searchSummary" style="display: none;">
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-number" id="statTotalStudents">0</div>
                    <div class="stat-label">학생 수</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-number" id="statAvgCredits">0</div>
                    <div class="stat-label">평균 학점</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card text-success">
                    <div class="stat-number" id="statGraduationReady">0</div>
                    <div class="stat-label">졸업 가능</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card text-warning">
                    <div class="stat-number" id="statNeedsCounseling">0</div>
                    <div class="stat-label">상담 필요</div>
                </div>
            </div>
        </div>
    </div>

    <!-- 검색 결과 -->
    <div id="searchResults">
        <div class="empty-state">
            <i class="bi bi-search"></i>
            <h4>학생 과목 선택 현황 검색</h4>
            <p class="mb-0">위에서 조건을 선택하고 검색해주세요.</p>
        </div>
    </div>
</div>

<script>
    let allStudents = [];
    let currentResults = [];
    let schoolId = <?php echo $school_id; ?>;
    let studentDataByTerm = {}; // 학기별 데이터 저장

    // 페이지 로드 시 초기화
    document.addEventListener('DOMContentLoaded', function() {
        loadAllTermsData(); // 항상 전체 학기 데이터 로드
    });



    // 전체 학기 데이터 로드
    async function loadAllTermsData() {
        console.log('전체 학기 데이터 로드 시작...');
        
        // 모든 가능한 학년도와 학기 조합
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
                            const hs_students = data.data.hs_students || data.data || [];
                            studentDataByTerm[termKey] = hs_students;
                        }
                    }
                } catch (error) {
                    console.error(`${termKey} 학기 데이터 로드 실패:`, error);
                }
            }
        }
        
        // 모든 학기 데이터 통합
        const integratedStudents = integrateAllTermsData();
        allStudents = integratedStudents;
        
        updateClassOptions();
        showAlert(`전체 학기 통합 데이터 로드 성공: ${integratedStudents.length}명`, 'success');
    }



    // 모든 학기 데이터 통합
    function integrateAllTermsData() {
        const studentMap = new Map();
        
        // 모든 학기의 데이터를 순회하며 통합
        Object.entries(studentDataByTerm).forEach(([termKey, hs_students]) => {
            hs_students.forEach(student => {
                const studentId = student.student_id;
                
                if (!studentMap.has(studentId)) {
                    // 새 학생인 경우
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
                if (student.hs_subjects && student.hs_subjects.length > 0) {
                    integratedStudent.subjects_by_term[termKey] = student.hs_subjects;
                    integratedStudent.all_subjects = integratedStudent.all_subjects.concat(
                        student.hs_subjects.map(s => ({...s, term: termKey}))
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
            // 중복 과목 제거하고 학점 합산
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
            
            // hs_subjects 배열은 고유 과목으로 설정
            student.hs_subjects = student.unique_subjects;
        });
        
        return Array.from(studentMap.values());
    }

    // 검색 모드 전환
    function toggleSearchMode() {
        const searchType = document.getElementById('searchType').value;
        const classFilterDiv = document.getElementById('classFilterDiv');
        const studentSearchDiv = document.getElementById('studentSearchDiv');
        
        if (searchType === 'student') {
            classFilterDiv.style.display = 'none';
            studentSearchDiv.style.display = 'block';
        } else {
            classFilterDiv.style.display = 'block';
            studentSearchDiv.style.display = 'none';
        }
    }

    // 반 옵션 업데이트
    function updateClassOptions() {
        const gradeFilter = document.getElementById('gradeFilter').value;
        const classFilter = document.getElementById('classFilter');
        
        // 기존 옵션 제거
        while (classFilter.children.length > 1) {
            classFilter.removeChild(classFilter.lastChild);
        }
        
        // 학년에 따른 반 목록 생성
        const classes = new Set();
        allStudents.forEach(student => {
            if (!gradeFilter || student.grade.toString() === gradeFilter) {
                classes.add(student.class);
            }
        });
        
        Array.from(classes).sort((a, b) => a - b).forEach(cls => {
            const option = document.createElement('option');
            option.value = cls;
            option.textContent = `${cls}반`;
            classFilter.appendChild(option);
        });
    }



    // 학생 검색
    function searchStudents() {
        const searchType = document.getElementById('searchType').value;
        const gradeFilter = document.getElementById('gradeFilter').value;
        const classFilter = document.getElementById('classFilter').value;
        const studentSearch = document.getElementById('studentSearch').value.trim();
        const graduationFilter = document.getElementById('graduationFilter').value;
        
        // 필터링
        let filteredStudents = allStudents.filter(student => {
            // 학년 필터
            if (gradeFilter && student.grade.toString() !== gradeFilter) return false;
            
            // 반 필터
            if (classFilter && student.class.toString() !== classFilter) return false;
            
            // 개별 학생 검색
            if (searchType === 'student' && studentSearch) {
                const searchLower = studentSearch.toLowerCase();
                const nameMatch = student.name && student.name.toLowerCase().includes(searchLower);
                
                // 학번 검색 - student_id 필드 사용
                const studentId = student.student_id || '';
                const numberMatch = studentId && studentId.toString().toLowerCase().includes(searchLower);
                
                if (!nameMatch && !numberMatch) return false;
            }
            
            // 졸업 상태 필터
            if (graduationFilter) {
                const totalCredits = (parseInt(student.total_credits) || 0) + 6; // 창체 6학점 포함
                
                if (graduationFilter === 'complete' && totalCredits < 192) return false;
                if (graduationFilter === 'progress' && (totalCredits < 150 || totalCredits >= 192)) return false;
                if (graduationFilter === 'warning' && totalCredits >= 150) return false;
            }
            
            return true;
        });
        
        currentResults = filteredStudents;
        
        // 결과 표시
        displaySearchResults(filteredStudents, {
            searchType,
            grade: gradeFilter,
            class: classFilter,
            student: studentSearch,
            graduation: graduationFilter
        });
        
        // 활성 필터 표시
        displayActiveFilters({
            searchType,
            grade: gradeFilter,
            class: classFilter,
            student: studentSearch,
            graduation: graduationFilter
        });
    }

    // 검색 결과 표시
    function displaySearchResults(hs_students, filters) {
        const resultsContainer = document.getElementById('searchResults');
        const summaryDiv = document.getElementById('searchSummary');
        
        if (hs_students.length === 0) {
            summaryDiv.style.display = 'none';
            resultsContainer.innerHTML = `
                <div class="empty-state">
                    <i class="bi bi-inbox"></i>
                    <h4>검색 결과가 없습니다</h4>
                    <p class="mb-0">검색 조건을 변경해보세요.</p>
                </div>
            `;
            return;
        }
        
        // 요약 정보 업데이트
        updateSearchSummary(hs_students, filters);
        summaryDiv.style.display = 'block';
        
        // 학생별 카드 생성
        let html = '';
        hs_students.forEach(student => {
            const totalCredits = (parseInt(student.total_credits) || 0) + 6;
            const graduationStatus = getGraduationStatus(totalCredits);
            const totalSubjects = parseInt(student.total_subjects) || 0;
            
            html += `
                <div class="student-card">
                    <div class="student-header">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h5 class="mb-1">${student.name}</h5>
                                <small>${student.grade}학년 ${student.class}반 (${student.student_id || '학번없음'})</small>
                            </div>
                            <div class="text-end">
                                <div class="credit-badge">${totalCredits}학점</div>
                                <div class="graduation-status ${graduationStatus.class}">${graduationStatus.text}</div>
                            </div>
                        </div>
                    </div>
                    <div class="subject-table">
                        <h6><i class="bi bi-book"></i> 이수 과목 (${totalSubjects}개)</h6>
                        ${generateSubjectTable(student)}
                        <div class="mt-3">
                            <small class="text-muted">
                                <i class="bi bi-info-circle"></i> 
                                창체활동 6학점이 기본으로 포함되어 계산됩니다.
                            </small>
                        </div>
                    </div>
                </div>
            `;
        });
        
        resultsContainer.innerHTML = html;
    }

    // 졸업 상태 확인
    function getGraduationStatus(totalCredits) {
        if (totalCredits >= 192) {
            return { class: 'graduation-complete', text: '졸업 가능' };
        } else if (totalCredits >= 150) {
            return { class: 'graduation-progress', text: '진행 중' };
        } else {
            return { class: 'graduation-warning', text: '상담 필요' };
        }
    }

    // 과목 테이블 생성
    function generateSubjectTable(student) {
        if (student.subjects_by_term) {
            // 전체 학기 데이터가 있는 경우
            const sortedTerms = Object.keys(student.subjects_by_term).sort();
            
            if (sortedTerms.length === 0) {
                return '<div class="text-center text-muted py-4">수강 과목이 없습니다.</div>';
            }
            
            // 모든 학기의 과목을 수집하여 매칭
            const allSubjects = {};
            
            sortedTerms.forEach(termKey => {
                const hs_subjects = student.subjects_by_term[termKey];
                hs_subjects.forEach(subject => {
                    // 과목명에서 숫자 제거하여 기본 과목명 추출
                    const baseSubjectName = subject.subject_name.replace(/[12]$/, '');
                    
                    if (!allSubjects[baseSubjectName]) {
                        allSubjects[baseSubjectName] = {};
                    }
                    
                    allSubjects[baseSubjectName][termKey] = subject;
                });
            });
            
            // 표 생성
            let html = `
                <div class="table-responsive">
                    <table class="table table-sm table-bordered">
                        <thead>
                            <tr class="table-light">
            `;
            
            // 테이블 헤더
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
                        const bgClass = subject.is_creative ? 'creative-subject' : '';
                        html += `<td class="${bgClass}">${subject.subject_name} (${credits}학점)</td>`;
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
                const hs_subjects = student.subjects_by_term[termKey];
                const termTotal = hs_subjects.reduce((sum, s) => sum + (parseInt(s.credits) || 0), 0);
                grandTotal += termTotal;
                const [year, semester] = termKey.split('-');
                html += `<td><strong>${semester}학기 합계: ${termTotal}학점</strong></td>`;
            });
            
            html += `<td><strong>교과 총 ${grandTotal}학점</strong></td></tr>`;
            html += '</tbody></table></div>';
            
            return html;
        } else if (student.hs_subjects && student.hs_subjects.length > 0) {
            // 단일 학기 데이터인 경우
            let html = `
                <div class="table-responsive">
                    <table class="table table-sm table-bordered">
                        <thead>
                            <tr class="table-light">
                                <th>과목명</th>
                                <th>학점</th>
                                <th>영역</th>
                            </tr>
                        </thead>
                        <tbody>
            `;
            
            let totalCredits = 0;
            student.hs_subjects.forEach(subject => {
                const credits = parseInt(subject.credits) || 0;
                totalCredits += credits;
                const area = getSubjectArea(subject.subject_name);
                const bgClass = subject.is_creative ? 'creative-subject' : '';
                
                html += `
                    <tr class="${bgClass}">
                        <td>${subject.subject_name}</td>
                        <td class="text-center">${credits}학점</td>
                        <td><span class="area-badge">${area}</span></td>
                    </tr>
                `;
            });
            
            html += `
                <tr class="semester-total">
                    <td colspan="2"><strong>합계</strong></td>
                    <td class="text-center"><strong>${totalCredits}학점</strong></td>
                </tr>
            `;
            
            html += '</tbody></table></div>';
            return html;
        } else {
            return '<div class="text-center text-muted py-4">수강 과목이 없습니다.</div>';
        }
    }

    // 과목 영역 분류
    function getSubjectArea(subjectName) {
        const name = subjectName.toLowerCase();
        if (name.includes('국어') || name.includes('화법') || name.includes('독서')) return '국어';
        if (name.includes('수학')) return '수학';
        if (name.includes('영어')) return '영어';
        if (name.includes('사회') || name.includes('역사') || name.includes('지리')) return '사회';
        if (name.includes('과학') || name.includes('물리') || name.includes('화학') || name.includes('생명')) return '과학';
        if (name.includes('체육')) return '체육';
        if (name.includes('음악') || name.includes('미술') || name.includes('예술')) return '예술';
        if (name.includes('기술') || name.includes('가정') || name.includes('정보')) return '기술가정';
        return '기타';
    }

    // 검색 요약 업데이트
    function updateSearchSummary(hs_students) {
        // 통계 계산
        const totalCredits = hs_students.reduce((sum, s) => sum + ((parseInt(s.total_credits) || 0) + 6), 0);
        const avgCredits = hs_students.length > 0 ? Math.round(totalCredits / hs_students.length) : 0;
        const graduationReady = hs_students.filter(s => ((parseInt(s.total_credits) || 0) + 6) >= 192).length;
        const needsCounseling = hs_students.filter(s => ((parseInt(s.total_credits) || 0) + 6) < 150).length;
        
        // 통계 업데이트
        document.getElementById('statTotalStudents').textContent = hs_students.length;
        document.getElementById('statAvgCredits').textContent = avgCredits;
        document.getElementById('statGraduationReady').textContent = graduationReady;
        document.getElementById('statNeedsCounseling').textContent = needsCounseling;
    }

    // 활성 필터 표시
    function displayActiveFilters(filters) {
        const activeFiltersDiv = document.getElementById('activeFilters');
        const filterBadgesDiv = document.getElementById('filterBadges');
        
        let badges = [];
        
        if (filters.searchType === 'class') badges.push('반별 검색');
        else if (filters.searchType === 'student') badges.push('개별 학생');
        else if (filters.searchType === 'all') badges.push('전체 현황');
        
        if (filters.grade) badges.push(`${filters.grade}학년`);
        if (filters.class) badges.push(`${filters.class}반`);
        if (filters.student) badges.push(`"${filters.student}"`);
        if (filters.graduation) {
            const gradLabels = {
                'complete': '졸업 가능',
                'progress': '진행 중',
                'warning': '상담 필요'
            };
            badges.push(gradLabels[filters.graduation]);
        }
        
        if (badges.length > 0) {
            filterBadgesDiv.innerHTML = badges.map(badge => 
                `<span class="filter-badge">${badge}</span>`
            ).join('');
            activeFiltersDiv.style.display = 'block';
        } else {
            activeFiltersDiv.style.display = 'none';
        }
    }

    // 결과 내보내기
    function exportResults() {
        if (currentResults.length === 0) {
            showAlert('내보낼 검색 결과가 없습니다.', 'warning');
            return;
        }
        
        // CSV 데이터 생성
        let csvContent = '\uFEFF'; // BOM 추가 (한글 깨짐 방지)
        csvContent += '학번,이름,학년,반,총학점,졸업상태,수강과목수\n';
        
        currentResults.forEach(student => {
            const totalCredits = (parseInt(student.total_credits) || 0) + 6;
            const graduationStatus = getGraduationStatus(totalCredits);
            const subjectCount = student.total_subjects || (student.hs_subjects ? student.hs_subjects.length : 0);
            const studentId = student.student_id || '학번없음';
            
            csvContent += `${studentId},${student.name},${student.grade},${student.class},${totalCredits},${graduationStatus.text},${subjectCount}\n`;
        });
        
        // 파일 다운로드
        const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        const url = URL.createObjectURL(blob);
        
        link.setAttribute('href', url);
        link.setAttribute('download', `학생과목선택현황_${new Date().toISOString().slice(0, 10)}.csv`);
        link.style.visibility = 'hidden';
        
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        
        showAlert(`${currentResults.length}명의 데이터를 CSV로 내보냈습니다.`, 'success');
    }

    // 알림 표시 함수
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

    // 오류 표시
    function showError(message) {
        showAlert(message, 'danger');
    }


</script>

</body>
</html>