<?php
// admin/reports.php - 간소화된 통계 페이지
session_start();

$page_title = '통계 및 현황 분석';
include '../includes/header.php';

// config.php에서 동적 school_id 가져오기
require_once '../api/config.php';
$school_id = getSchoolId();
?>

<style>
    body {
        background-color: #f8f9fa;
    }
    
    .summary-table {
        background: white;
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }
    
    .summary-table table {
        width: 100%;
    }
    
    .summary-table td {
        padding: 10px;
        border-right: 1px solid #dee2e6;
    }
    
    .summary-table td:last-child {
        border-right: none;
    }
    
    .stat-value {
        font-size: 1.5rem;
        font-weight: bold;
        color: #0d6efd;
    }
    
    .stat-label {
        font-size: 0.9rem;
        color: #6c757d;
        margin-top: 5px;
    }
    
    .section-card {
        background: white;
        border-radius: 8px;
        margin-bottom: 20px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }
    
    .section-header {
        background: #f8f9fa;
        padding: 15px 20px;
        border-bottom: 1px solid #dee2e6;
        border-radius: 8px 8px 0 0;
        font-weight: 600;
    }
    
    .section-body {
        padding: 20px;
    }
    
    .table-clean {
        width: 100%;
    }
    
    .table-clean th {
        background: #f8f9fa;
        font-weight: 600;
        padding: 12px;
        text-align: left;
        border-bottom: 2px solid #dee2e6;
    }
    
    .table-clean td {
        padding: 10px 12px;
        border-bottom: 1px solid #e9ecef;
    }
    
    .table-clean tr:last-child td {
        border-bottom: none;
    }
    
    .table-clean tr:hover {
        background: #f8f9fa;
    }
    
    .badge-simple {
        padding: 4px 8px;
        border-radius: 4px;
        font-size: 0.85rem;
        font-weight: normal;
    }
    
    .text-success-light {
        color: #28a745;
    }
    
    .text-warning-light {
        color: #ffc107;
    }
    
    .text-danger-light {
        color: #dc3545;
    }
    
    .empty-state {
        text-align: center;
        padding: 40px;
        color: #6c757d;
    }
    
    .filter-section {
        background: white;
        padding: 15px;
        border-radius: 8px;
        margin-bottom: 20px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }
    
    .progress-simple {
        height: 8px;
        background: #e9ecef;
        border-radius: 4px;
        overflow: hidden;
    }
    
    .progress-bar-simple {
        height: 100%;
        background: #0d6efd;
    }
</style>

<div class="container-fluid mt-4">
    <!-- 페이지 헤더 -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>통계 및 현황 분석</h2>
        <button class="btn btn-primary" onclick="refreshAllData()">
            <i class="bi bi-arrow-clockwise"></i> 새로고침
        </button>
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
                    <option value="complete">졸업 가능 (192학점+)</option>
                    <option value="progress">진행 중 (150-191학점)</option>
                    <option value="warning">상담 필요 (150학점-)</option>
                </select>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button class="btn btn-outline-secondary w-100" onclick="resetFilters()">
                    초기화
                </button>
            </div>
        </div>
    </div>

    <!-- 전체 요약 -->
    <div class="summary-table">
        <table>
            <tr>
                <td class="text-center">
                    <div class="stat-value" id="totalStudents">-</div>
                    <div class="stat-label">전체 학생</div>
                </td>
                <td class="text-center">
                    <div class="stat-value" id="avgCredits">-</div>
                    <div class="stat-label">평균 학점</div>
                </td>
                <td class="text-center">
                    <div class="stat-value text-success-light" id="graduationReady">-</div>
                    <div class="stat-label">졸업 가능</div>
                </td>
                <td class="text-center">
                    <div class="stat-value text-warning-light" id="needsCounseling">-</div>
                    <div class="stat-label">상담 필요</div>
                </td>
            </tr>
        </table>
    </div>

    <!-- 학년별 현황 -->
    <div class="section-card">
        <div class="section-header">
            학년별 누적 현황
        </div>
        <div class="section-body">
            <table class="table-clean" id="gradeTable">
                <thead>
                    <tr>
                        <th>학년</th>
                        <th>학생 수</th>
                        <th>평균 학점</th>
                        <th>졸업 가능</th>
                        <th>진행률</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td colspan="5" class="text-center text-muted">데이터 로딩 중...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- 미이수 위험 학생 명단 -->
    <div class="section-card">
        <div class="section-header">
            미이수 위험 학생 (150학점 미만)
        </div>
        <div class="section-body">
            <table class="table-clean" id="riskStudentTable">
                <thead>
                    <tr>
                        <th>학번</th>
                        <th>이름</th>
                        <th>학년/반/번호</th>
                        <th>현재 학점</th>
                        <th>부족 학점</th>
                        <th>상태</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td colspan="6" class="text-center text-muted">데이터 로딩 중...</t
</div>

<script>
    let allStudentsData = [];
    let studentDataByTerm = {};
    const schoolId = <?php echo $school_id; ?>;
    
    // 페이지 로드 시 초기화
    document.addEventListener('DOMContentLoaded', function() {
        console.log(`통계 페이지 초기화 - 학교 ID: ${schoolId}`);
        loadAllTermsData();
    });
    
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
                            const hs_students = data.data.hs_students || data.data || [];
                            if (hs_students.length > 0) {
                                studentDataByTerm[termKey] = hs_students;
                                console.log(`${termKey}: ${hs_students.length}명 로드`);
                            }
                        }
                    }
                } catch (error) {
                    console.error(`${termKey} 학기 데이터 로드 실패:`, error);
                }
            }
        }
        
        // 모든 학기 데이터 통합
        const integratedStudents = integrateAllTermsData();
        allStudentsData = integratedStudents;
        
        // 통계 업데이트
        updateAllStatistics(integratedStudents);
        
        // 업로드 이력 로드
        loadUploadHistory();
        
        console.log(`전체 통합 완료: ${integratedStudents.length}명`);
    }
    
    // 모든 학기 데이터 통합
    function integrateAllTermsData() {
        const studentMap = new Map();
        
        Object.entries(studentDataByTerm).forEach(([termKey, hs_students]) => {
            hs_students.forEach(student => {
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
            student.hs_subjects = student.unique_subjects;
        });
        
        return Array.from(studentMap.values());
    }
    
    // 모든 통계 업데이트
    function updateAllStatistics(hs_students) {
        updateSummaryStats(hs_students);
        updateGradeStats(hs_students);
        updateSubjectStats(hs_students);
        updateClassFilter(hs_students);
    }
    
    // 요약 통계 업데이트
    function updateSummaryStats(hs_students) {
        const totalCount = hs_students.length;
        
        if (totalCount === 0) {
            document.getElementById('totalStudents').textContent = '0명';
            document.getElementById('avgCredits').textContent = '0학점';
            document.getElementById('graduationReady').textContent = '0명';
            document.getElementById('needsCounseling').textContent = '0명';
            return;
        }
        
        // 창체 6학점 포함하여 계산
        const totalCreditsSum = hs_students.reduce((sum, s) => {
            return sum + (parseInt(s.total_credits) || 0) + 6;
        }, 0);
        
        const avgCredits = Math.round(totalCreditsSum / totalCount);
        
        const graduationReady = hs_students.filter(s => {
            const totalWithCreative = (parseInt(s.total_credits) || 0) + 6;
            return totalWithCreative >= 192;
        }).length;
        
        const needsCounseling = hs_students.filter(s => {
            const totalWithCreative = (parseInt(s.total_credits) || 0) + 6;
            return totalWithCreative < 150;
        }).length;
        
        document.getElementById('totalStudents').textContent = `${totalCount}명`;
        document.getElementById('avgCredits').textContent = `${avgCredits}학점`;
        document.getElementById('graduationReady').textContent = `${graduationReady}명`;
        document.getElementById('needsCounseling').textContent = `${needsCounseling}명`;
    }
    
    // 학년별 통계 업데이트
    function updateGradeStats(hs_students) {
        const gradeStats = [];
        
        for (let grade = 1; grade <= 3; grade++) {
            const gradeStudents = hs_students.filter(s => s.grade === grade);
            
            if (gradeStudents.length === 0) continue;
            
            const totalCreditsSum = gradeStudents.reduce((sum, s) => {
                return sum + (parseInt(s.total_credits) || 0) + 6;
            }, 0);
            
            const avgCredits = Math.round(totalCreditsSum / gradeStudents.length);
            
            const graduationReady = gradeStudents.filter(s => {
                const totalWithCreative = (parseInt(s.total_credits) || 0) + 6;
                return totalWithCreative >= 192;
            }).length;
            
            const progressRate = Math.round((avgCredits / 192) * 100);
            
            gradeStats.push({
                grade: grade,
                hs_students: gradeStudents.length,
                avg_credits: avgCredits,
                graduation_ready: graduationReady,
                progress_rate: progressRate
            });
        }
        
        displayGradeStats(gradeStats);
    }
    
    // 학년별 통계 표시
    function displayGradeStats(stats) {
        const tbody = document.querySelector('#gradeTable tbody');
        
        if (stats.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted">데이터가 없습니다</td></tr>';
            return;
        }
        
        let html = '';
        stats.forEach(stat => {
            const progressColor = stat.progress_rate >= 80 ? '#28a745' : 
                                stat.progress_rate >= 60 ? '#ffc107' : '#dc3545';
            
            html += `
                <tr>
                    <td><strong>${stat.grade}학년</strong></td>
                    <td>${stat.hs_students}명</td>
                    <td>${stat.avg_credits}학점</td>
                    <td>${stat.graduation_ready}명</td>
                    <td>
                        <div class="d-flex align-items-center">
                            <div class="progress-simple flex-grow-1 me-2" style="width: 100px;">
                                <div class="progress-bar-simple" style="width: ${stat.progress_rate}%; background: ${progressColor};"></div>
                            </div>
                            <small>${stat.progress_rate}%</small>
                        </div>
                    </td>
                </tr>
            `;
        });
        
        tbody.innerHTML = html;
    }
    
    // 과목별 통계 업데이트
    function updateSubjectStats(hs_students) {
        const subjectMap = {};
        
        hs_students.forEach(student => {
            if (student.hs_subjects && Array.isArray(student.hs_subjects)) {
                student.hs_subjects.forEach(subject => {
                    if (!subjectMap[subject.subject_name]) {
                        subjectMap[subject.subject_name] = {
                            name: subject.subject_name,
                            area: getSubjectArea(subject.subject_name),
                            count: 0,
                            totalCredits: 0
                        };
                    }
                    
                    subjectMap[subject.subject_name].count++;
                    subjectMap[subject.subject_name].totalCredits += parseInt(subject.credits) || 0;
                });
            }
        });
        
        const subjectArray = Object.values(subjectMap)
            .map(s => ({
                ...s,
                avgCredits: s.count > 0 ? (s.totalCredits / s.count).toFixed(1) : 0
            }))
            .sort((a, b) => b.count - a.count)
            .slice(0, 10); // 상위 10개만
        
        displaySubjectStats(subjectArray);
    }
    
    // 과목별 통계 표시
    function displaySubjectStats(stats) {
        const tbody = document.querySelector('#subjectTable tbody');
        
        if (stats.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted">데이터가 없습니다</td></tr>';
            return;
        }
        
        let html = '';
        stats.forEach((stat, index) => {
            html += `
                <tr>
                    <td>${index + 1}</td>
                    <td><strong>${stat.name}</strong></td>
                    <td><span class="badge bg-secondary badge-simple">${stat.area}</span></td>
                    <td>${stat.count}명</td>
                    <td>${stat.avgCredits}학점</td>
                </tr>
            `;
        });
        
        tbody.innerHTML = html;
    }
    
    // 과목 영역 분류
    function getSubjectArea(subjectName) {
        const name = subjectName.toLowerCase();
        if (name.includes('국어')) return '국어';
        if (name.includes('수학')) return '수학';
        if (name.includes('영어')) return '영어';
        if (name.includes('사회') || name.includes('역사')) return '사회';
        if (name.includes('과학') || name.includes('물리') || name.includes('화학') || name.includes('생명')) return '과학';
        if (name.includes('체육') || name.includes('스포츠')) return '체육';
        if (name.includes('음악') || name.includes('미술')) return '예술';
        if (name.includes('기술') || name.includes('가정') || name.includes('정보')) return '기술가정';
        return '기타';
    }
    
    // 업로드 이력 로드
    async function loadUploadHistory() {
        try {
            const response = await fetch(`../api/admin/upload_history.php?school_id=${schoolId}`, {
                method: 'GET',
                credentials: 'same-origin'
            });
            
            if (response.ok) {
                const data = await response.json();
                if (data.success && data.data) {
                    displayUploadHistory(data.data.slice(0, 10)); // 최근 10개만
                }
            }
        } catch (error) {
            console.error('업로드 이력 로드 실패:', error);
            displayUploadHistory([]);
        }
    }
    
    // 업로드 이력 표시
    function displayUploadHistory(uploads) {
        const tbody = document.querySelector('#uploadTable tbody');
        
        if (uploads.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted">업로드 이력이 없습니다</td></tr>';
            return;
        }
        
        let html = '';
        uploads.forEach(upload => {
            const uploadDate = new Date(upload.upload_date).toLocaleDateString('ko-KR');
            
            html += `
                <tr>
                    <td>${upload.school_year}학년도</td>
                    <td>${upload.semester}학기</td>
                    <td>${upload.grade}학년</td>
                    <td>${upload.student_count}명</td>
                    <td>${uploadDate}</td>
                </tr>
            `;
        });
        
        tbody.innerHTML = html;
    }
    
    // 반 필터 업데이트
    function updateClassFilter(hs_students) {
        const classFilter = document.getElementById('classFilter');
        const classes = [...new Set(hs_students.map(s => s.class))].sort((a, b) => a - b);
        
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
    
    // 필터 적용
    function applyFilters() {
        const grade = document.getElementById('gradeFilter').value;
        const cls = document.getElementById('classFilter').value;
        const status = document.getElementById('statusFilter').value;
        
        let filteredStudents = [...allStudentsData];
        
        if (grade) {
            filteredStudents = filteredStudents.filter(s => s.grade == grade);
        }
        
        if (cls) {
            filteredStudents = filteredStudents.filter(s => s.class == cls);
        }
        
        if (status) {
            const totalWithCreative = s => (parseInt(s.total_credits) || 0) + 6;
            
            if (status === 'complete') {
                filteredStudents = filteredStudents.filter(s => totalWithCreative(s) >= 192);
            } else if (status === 'progress') {
                filteredStudents = filteredStudents.filter(s => {
                    const total = totalWithCreative(s);
                    return total >= 150 && total < 192;
                });
            } else if (status === 'warning') {
                filteredStudents = filteredStudents.filter(s => totalWithCreative(s) < 150);
            }
        }
        
        updateAllStatistics(filteredStudents);
    }
    
    // 필터 초기화
    function resetFilters() {
        document.getElementById('gradeFilter').value = '';
        document.getElementById('classFilter').value = '';
        document.getElementById('statusFilter').value = '';
        
        updateAllStatistics(allStudentsData);
    }
    
    // 전체 데이터 새로고침
    function refreshAllData() {
        loadAllTermsData();
    }
</script>

</body>
</html>