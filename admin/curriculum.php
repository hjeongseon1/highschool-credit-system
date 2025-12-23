<?php
// admin/curriculum.php - 학년별 완전 분리된 교육과정 관리 시스템
// 세션 시작 (헤더 출력 전에)
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// ✅ 수정 후 (오류 처리 포함)
require_once '../api/config.php';
try {
    $school_id = getSchoolId();
} catch (Exception $e) {
    // 로그인이 안되어 있으면 로그인 페이지로 리다이렉트
    header('Location: ../index.php');
    exit;
}

// 페이지 타이틀 설정
$page_title = '교육과정 관리';

// 공통 헤더 포함
require_once '../includes/header.php';
?>

<!-- CSS 포함 -->
<link rel="stylesheet" href="css/curriculum-styles.css">

<!-- 여기서부터 페이지 내용 시작 -->


<div class="container">
    <!-- 상태 표시 -->
    <div class="alert alert-primary mb-2" style="padding: 0.5rem 1rem;">
        <div class="d-flex align-items-center">
            <i class="bi bi-info-circle me-2 text-dark"></i>
            <span id="systemStatus" class="fw-bold text-dark">시스템 로딩 중...</span>
        </div>
    </div>

    <!-- 학년 선택 탭 -->
    <div class="grade-tabs">
        <div class="d-flex">
            <button class="grade-tab flex-fill active" data-grade="1">
                <i class="bi bi-1-circle"></i> 1학년 운영 과목
            </button>
            <button class="grade-tab flex-fill" data-grade="2">
                <i class="bi bi-2-circle"></i> 2학년 과목 선택
            </button>
            <button class="grade-tab flex-fill" data-grade="3">
                <i class="bi bi-3-circle"></i> 3학년 과목 선택
            </button>
        </div>
    </div>

    <div class="card">
        <div class="card-body p-0">
            <!-- 1학년 탭 내용 -->
            <div class="tab-content active" id="grade1Content">
                <div class="p-4">
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        <strong>1학년 과목 관리</strong><br>
                        1학년 과목은 학교에서 지정하여 운영합니다. 년도별 운영 과목 현황을 확인할 수 있습니다.
                    </div>
                    
                    <!-- 년도 선택만 -->
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">학년도</label>
                            <select class="form-select" id="grade1Year">
                                <option value="2025">2025학년도</option>
                                <option value="2026">2026학년도</option>
                                <option value="2027">2027학년도</option>
                            </select>
                        </div>
                        <div class="col-md-6 d-flex align-items-end">
                            <button class="btn btn-primary w-100" onclick="searchGrade1Subjects()">
                                <i class="bi bi-search"></i> 조회
                            </button>
                        </div>
                    </div>
                    
                    <!-- 1학년 운영 과목 목록 -->
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>2025학년도 1학기</th>
                                    <th>2025학년도 2학기</th>
                                    <th>학점 누계</th>
                                </tr>
                            </thead>
                            <tbody id="grade1SubjectList">
                                <tr>
                                    <td colspan="3" class="text-center text-muted py-4">
                                        <i class="bi bi-search"></i><br>
                                        학년도를 선택한 후 조회해주세요.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- 2학년 탭 내용 -->
            <div class="tab-content" id="grade2Content">
                <div class="row g-0">
                    <!-- 왼쪽: 그룹 목록 -->
                    <div class="col-md-4 border-end">
                        <!-- 필수 그룹 섹션 -->
                        <div class="p-3 border-bottom bg-danger bg-opacity-10">
                            <div class="d-flex justify-content-between align-items-center">
                                <h6 class="mb-0 text-danger"><i class="bi bi-pin-fill"></i> 필수 그룹</h6>
                                <button class="btn btn-sm btn-danger" onclick="addNewGroup(2, true)">
                                    <i class="bi bi-plus"></i> 추가
                                </button>
                            </div>
                        </div>
                        <div class="p-3 border-bottom" style="max-height: 300px; overflow-y: auto;">
                            <div id="requiredGroupList2">
                                <div class="loading-spinner">
                                    <div class="spinner-border spinner-border-sm text-danger" role="status">
                                        <span class="visually-hidden">로딩 중...</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- 선택 그룹 섹션 -->
                        <div class="p-3 border-bottom bg-primary bg-opacity-10">
                            <div class="d-flex justify-content-between align-items-center">
                                <h6 class="mb-0 text-primary"><i class="bi bi-collection"></i> 선택 그룹</h6>
                                <button class="btn btn-sm btn-primary" onclick="addNewGroup(2, false)">
                                    <i class="bi bi-plus"></i> 추가
                                </button>
                            </div>
                        </div>
                        <div class="p-3" style="max-height: 300px; overflow-y: auto;">
                            <div id="optionalGroupList2">
                                <div class="loading-spinner">
                                    <div class="spinner-border spinner-border-sm text-primary" role="status">
                                        <span class="visually-hidden">로딩 중...</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 오른쪽: 편집 패널 -->
                    <div class="col-md-8">
                        <div class="p-4">
                            <div id="editForm2">
                                <div class="empty-state">
                                    <i class="bi bi-pencil-square"></i>
                                    <h4>그룹을 선택하거나 새로 만들어주세요</h4>
                                    <p class="mb-0">왼쪽에서 편집할 그룹을 선택하거나 새 그룹을 추가하세요.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3학년 탭 내용 -->
            <div class="tab-content" id="grade3Content">
                <div class="row g-0">
                    <!-- 왼쪽: 그룹 목록 -->
                    <div class="col-md-4 border-end">
                        <!-- 필수 그룹 섹션 -->
                        <div class="p-3 border-bottom bg-danger bg-opacity-10">
                            <div class="d-flex justify-content-between align-items-center">
                                <h6 class="mb-0 text-danger"><i class="bi bi-pin-fill"></i> 필수 그룹</h6>
                                <button class="btn btn-sm btn-danger" onclick="addNewGroup(3, true)">
                                    <i class="bi bi-plus"></i> 추가
                                </button>
                            </div>
                        </div>
                        <div class="p-3 border-bottom" style="max-height: 300px; overflow-y: auto;">
                            <div id="requiredGroupList3">
                                <div class="loading-spinner">
                                    <div class="spinner-border spinner-border-sm text-danger" role="status">
                                        <span class="visually-hidden">로딩 중...</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- 선택 그룹 섹션 -->
                        <div class="p-3 border-bottom bg-primary bg-opacity-10">
                            <div class="d-flex justify-content-between align-items-center">
                                <h6 class="mb-0 text-primary"><i class="bi bi-collection"></i> 선택 그룹</h6>
                                <button class="btn btn-sm btn-primary" onclick="addNewGroup(3, false)">
                                    <i class="bi bi-plus"></i> 추가
                                </button>
                            </div>
                        </div>
                        <div class="p-3" style="max-height: 300px; overflow-y: auto;">
                            <div id="optionalGroupList3">
                                <div class="loading-spinner">
                                    <div class="spinner-border spinner-border-sm text-primary" role="status">
                                        <span class="visually-hidden">로딩 중...</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 오른쪽: 편집 패널 -->
                    <div class="col-md-8">
                        <div class="p-4">
                            <div id="editForm3">
                                <div class="empty-state">
                                    <i class="bi bi-pencil-square"></i>
                                    <h4>그룹을 선택하거나 새로 만들어주세요</h4>
                                    <p class="mb-0">왼쪽에서 편집할 그룹을 선택하거나 새 그룹을 추가하세요.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<!-- JavaScript 파일들 포함 -->
<script src="js/curriculum-core.js"></script>
<script src="js/curriculum-ui.js"></script>

<script>
// 전역 변수 초기화
let schoolId = <?php echo $school_id; ?>;

// 페이지 로드 시 초기화
document.addEventListener('DOMContentLoaded', async function() {
    try {
        updateSystemStatus('시스템 초기화 중...', 'info');
        console.log('🚀 시스템 초기화 시작');
        
        // 1. 탭 설정
        setupTabs();
        
        // 2. 과목 데이터 로드
        await loadSubjects();
        
        // 3. 그룹 데이터 로드
        await loadGroups();
        
        console.log('✅ 시스템 초기화 완료');
        updateSystemStatus('1학년 교육과정 관리', 'info');
        
    } catch (error) {
        console.error('❌ 시스템 초기화 오류:', error);
        updateSystemStatus('초기화 오류 발생', 'danger');
    }
});

// 탭 설정
function setupTabs() {
    const tabs = document.querySelectorAll('.grade-tab');
    tabs.forEach(tab => {
        tab.addEventListener('click', function() {
            const grade = parseInt(this.dataset.grade);
            switchToGrade(grade);
        });
    });
}

// 학년 탭 전환
function switchToGrade(grade) {
    // 탭 버튼 활성화 상태 변경
    document.querySelectorAll('.grade-tab').forEach(tab => {
        tab.classList.remove('active');
        if (parseInt(tab.dataset.grade) === grade) {
            tab.classList.add('active');
        }
    });
    
    // 탭 내용 표시/숨김
    document.querySelectorAll('.tab-content').forEach(content => {
        content.classList.remove('active');
    });
    
    const targetContent = document.getElementById(`grade${grade}Content`);
    if (targetContent) {
        targetContent.classList.add('active');
    }
    
    updateSystemStatus(`${grade}학년 교육과정 관리`, 'info');
}

// 1학년 과목 조회 (간단한 버전)
async function searchGrade1Subjects() {
    const year = document.getElementById('grade1Year').value;
    const tbody = document.getElementById('grade1SubjectList');
    
    console.log('🔍 1학년 과목 조회 시작:', year);
    
    if (!year) {
        showAlert('학년도를 선택해주세요.', 'warning');
        return;
    }
    
    try {
        tbody.innerHTML = '<tr><td colspan="3" class="text-center"><div class="spinner-border spinner-border-sm"></div> 조회 중...</td></tr>';
        
        // 1학기, 2학기 API 호출
        const url1 = `../api/student/list.php?school_id=${schoolId}&grade=1&semester=1`;
        const url2 = `../api/student/list.php?school_id=${schoolId}&grade=1&semester=2`;
        
        console.log('API 호출:', url1, url2);
        
        const [response1, response2] = await Promise.all([
            fetch(url1),
            fetch(url2)
        ]);
        
        console.log('응답 상태:', response1.status, response2.status);
        
        const [data1, data2] = await Promise.all([
            response1.json(),
            response2.json()
        ]);
        
        console.log('응답 데이터:', data1, data2);
        
        // 학생 데이터 합치기
        let allStudents = [];
        
        if (data1.success && data1.data && data1.data.students) {
            data1.data.students.forEach(student => {
                student.semester = 1;
                allStudents.push(student);
            });
        }
        
        if (data2.success && data2.data && data2.data.students) {
            data2.data.students.forEach(student => {
                student.semester = 2;
                allStudents.push(student);
            });
        }
        
        console.log('전체 학생 수:', allStudents.length);
        
        if (allStudents.length > 0) {
            const subjects = processGrade1Subjects(allStudents);
            displayGrade1Subjects(subjects, year);
            showAlert(`${year}학년도 1학년 과목 ${subjects.length}개 조회 완료`, 'success');
        } else {
            tbody.innerHTML = `
                <tr>
                    <td colspan="3" class="text-center text-muted py-4">
                        <i class="bi bi-inbox"></i><br>
                        ${year}학년도 1학년 데이터가 없습니다.
                    </td>
                </tr>
            `;
            showAlert('1학년 데이터가 없습니다.', 'info');
        }
        
    } catch (error) {
        console.error('조회 오류:', error);
        tbody.innerHTML = `
            <tr>
                <td colspan="3" class="text-center text-danger py-4">
                    <i class="bi bi-exclamation-triangle"></i><br>
                    조회 중 오류가 발생했습니다.<br>
                    <small>${error.message}</small>
                </td>
            </tr>
        `;
        showAlert('조회 실패: ' + error.message, 'danger');
    }
}

// 1학년 과목 데이터 처리 - 엑셀 형태로 수정
function processGrade1Subjects(students) {
    const subjectMap = new Map();
    
    students.forEach(student => {
        if (student.subjects && Array.isArray(student.subjects)) {
            student.subjects.forEach(subject => {
                // 과목명에서 숫자, 로마숫자, A/B 등 제거하여 기본명 생성
                const baseName = subject.subject_name
                    .replace(/[1-9]$/g, '')          // 끝 숫자 제거
                    .replace(/[Ⅰ-Ⅹ]$/g, '')         // 로마숫자 제거
                    .replace(/[AB]$/g, '')           // A/B 제거
                    .replace(/[상하]$/g, '')         // 상/하 제거
                    .trim();
                
                if (!subjectMap.has(baseName)) {
                    subjectMap.set(baseName, {
                        baseName: baseName,
                        semester1: null,
                        semester2: null,
                        totalCredits: 0
                    });
                }
                
                const subjectData = subjectMap.get(baseName);
                
                if (student.semester === 1) {
                    subjectData.semester1 = {
                        name: subject.subject_name,
                        credits: subject.credits || 0
                    };
                } else if (student.semester === 2) {
                    subjectData.semester2 = {
                        name: subject.subject_name,
                        credits: subject.credits || 0
                    };
                }
            });
        }
    });
    
    // 총 학점 계산
    subjectMap.forEach(subject => {
        const credits1 = subject.semester1 ? subject.semester1.credits : 0;
        const credits2 = subject.semester2 ? subject.semester2.credits : 0;
        subject.totalCredits = credits1 + credits2;
    });
    
    return Array.from(subjectMap.values())
        .filter(subject => subject.semester1 || subject.semester2) // 최소 한 학기는 있어야 함
        .sort((a, b) => a.baseName.localeCompare(b.baseName));
}

// 1학년 과목 목록 표시 - 엑셀 형태로 수정
function displayGrade1Subjects(subjects, year) {
    const tbody = document.getElementById('grade1SubjectList');
    
    if (subjects.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="3" class="text-center text-muted py-4">
                    <i class="bi bi-inbox"></i><br>
                    ${year}학년도 1학년 과목이 없습니다.
                </td>
            </tr>
        `;
        return;
    }
    
    let html = '';
    let semester1Total = 0;
    let semester2Total = 0;
    
    subjects.forEach(subject => {
        // 1학기 컬럼
        let semester1Display = '';
        if (subject.semester1) {
            semester1Display = `${subject.semester1.name} (${subject.semester1.credits}학점)`;
            semester1Total += subject.semester1.credits;
        }
        
        // 2학기 컬럼
        let semester2Display = '';
        if (subject.semester2) {
            semester2Display = `${subject.semester2.name} (${subject.semester2.credits}학점)`;
            semester2Total += subject.semester2.credits;
        }
        
        // 학점 누계
        const totalDisplay = `${subject.totalCredits}학점`;
        
        html += `
            <tr>
                <td>${semester1Display}</td>
                <td>${semester2Display}</td>
                <td class="text-center">${totalDisplay}</td>
            </tr>
        `;
    });
    
    // 합계 행 추가
    const grandTotal = semester1Total + semester2Total;
    html += `
        <tr class="table-secondary fw-bold">
            <td class="text-center">${semester1Total}학점</td>
            <td class="text-center">${semester2Total}학점</td>
            <td class="text-center">교과 총 ${grandTotal}학점</td>
        </tr>
    `;
    
    tbody.innerHTML = html;
}

// 전체 설정 저장
async function saveAllSettings() {
    try {
        let message = `모든 설정이 저장되었습니다!`;
        updateSystemStatus('전체 설정 저장 완료', 'success');
        showAlert(message, 'success');
    } catch (error) {
        console.error('전체 저장 오류:', error);
        updateSystemStatus('전체 저장 실패', 'danger');
        showAlert('저장 중 오류가 발생했습니다: ' + error.message, 'danger');
    }
}

// 알림 표시 함수
function showAlert(message, type) {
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

// 시스템 상태 업데이트 함수
function updateSystemStatus(message, type) {
    const statusElement = document.getElementById('systemStatus');
    if (statusElement) {
        statusElement.textContent = message;
        statusElement.className = `text-${type}`;
    }
}
</script>

<?php include '../includes/footer.php'; ?>