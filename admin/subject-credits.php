<?php
// admin/subject-credits.php - 과목 학점 관리 페이지 (실제 개설 과목만)
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$page_title = '과목 학점 설정';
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
    .credit-input {
        width: 80px;
        text-align: center;
        border: 1px solid #ced4da;
        border-radius: 4px;
        padding: 4px 8px;
    }
    
    .credit-input:focus {
        border-color: #0d6efd;
        box-shadow: 0 0 0 2px rgba(13, 110, 253, 0.25);
        outline: none;
    }
    
    .credit-input.modified {
        background-color: #fff3cd;
        border-color: #ffc107;
    }
    
    .filter-section {
        background-color: #f8f9fa;
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 20px;
    }
    
    .loading-overlay {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.5);
        z-index: 9999;
        justify-content: center;
        align-items: center;
    }
    
    .loading-overlay.show {
        display: flex;
    }

    .table th {
        background-color: #f8f9fa;
        border: 1px solid #dee2e6;
        font-weight: 600;
        text-align: center;
        vertical-align: middle;
    }

    .table td {
        border: 1px solid #dee2e6;
        vertical-align: middle;
    }

    .table tbody tr:hover {
        background-color: #f8f9fa;
    }

    .table .type-common { background-color: #f0f0f0 !important; }
    .table .type-general { background-color: #e3f2fd !important; }
    .table .type-career { background-color: #e8f5e8 !important; }
    .table .type-convergence { background-color: #e0f7fa !important; }
    .table .type-creative { background-color: #fff8e1 !important; }

    .table .source-database { background-color: #e8f5e8 !important; }
    .table .source-curriculum { background-color: #e3f2fd !important; }

    .table .semester-1 { background-color: #ffeaa7 !important; }
    .table .semester-2 { background-color: #fab1a0 !important; }
    .table .semester-both { background-color: #fd79a8 !important; }

    .table td, .table th {
        padding: 0.25rem 0.5rem;
        font-size: 0.85rem;
        line-height: 1.2;
    }
</style>

<div class="container-fluid mt-4">
    <!-- 로딩 오버레이 -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="text-center text-white">
            <div class="spinner-border mb-3" role="status">
                <span class="visually-hidden">처리 중...</span>
            </div>
            <h5>저장 중입니다...</h5>
        </div>
    </div>

    <!-- 페이지 헤더 -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2><i class="bi bi-calculator"></i> 과목 학점 설정</h2>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-outline-secondary" onclick="resetAllCredits()">
                <i class="bi bi-arrow-clockwise"></i> 전체 초기화
            </button>
            <button class="btn btn-success" onclick="saveAllChanges()">
                <i class="bi bi-floppy"></i> 변경사항 저장
            </button>
        </div>
    </div>

    <!-- 필터 섹션 -->
    <div class="filter-section">
        <div class="row align-items-center">
            <div class="col-md-2">
                <label class="form-label">교과 영역</label>
                <select class="form-select" id="areaFilter" onchange="applyFilters()">
                    <option value="all">전체 영역</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">과목 유형</label>
                <select class="form-select" id="typeFilter" onchange="applyFilters()">
                    <option value="all">전체 유형</option>
                    <option value="common">공통과목</option>
                    <option value="general">일반선택</option>
                    <option value="career">진로선택</option>
                    <option value="convergence">융합선택</option>
                    <option value="creative">창체</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">학년</label>
                <select class="form-select" id="gradeFilter" onchange="applyFilters()">
                    <option value="all">전체 학년</option>
                    <option value="1">1학년</option>
                    <option value="2">2학년</option>
                    <option value="3">3학년</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">출처</label>
                <select class="form-select" id="sourceFilter" onchange="applyFilters()">
                    <option value="all">전체 출처</option>
                    <option value="database">실제 운영 (1학년)</option>
                    <option value="curriculum">교육과정 설정 (2-3학년)</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">표시 옵션</label>
                <select class="form-select" id="displayFilter" onchange="applyFilters()">
                    <option value="all">전체 과목</option>
                    <option value="customized">커스텀 학점만</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">&nbsp;</label>
                <button class="btn btn-outline-secondary w-100" onclick="resetFilters()">
                    <i class="bi bi-arrow-counterclockwise"></i> 초기화
                </button>
            </div>
        </div>
    </div>

    <!-- 과목 테이블 -->
    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>과목명</th>
                            <th>교과 영역</th>
                            <th>과목 유형</th>
                            <th>학년</th>
                            <th>학기</th>
                            <th>기본 학점</th>
                            <th>설정 학점</th>
                            <th>상태</th>
                            <th>출처</th>
                            <th>관리</th>
                        </tr>
                    </thead>
                    <tbody id="subjectTableBody">
                        <tr>
                            <td colspan="10" class="text-center py-5">
                                <div class="spinner-border" role="status">
                                    <span class="visually-hidden">로딩 중...</span>
                                </div>
                                <br><br>통합 과목 데이터를 분석하는 중입니다...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    let allSubjects = [];
    let modifiedSubjects = new Map(); // 변경된 과목들 추적
    let schoolId = <?php echo $school_id; ?>; // 동적 학교 ID

    // 페이지 로드 시 초기화
    document.addEventListener('DOMContentLoaded', function() {
        loadActualSubjects();
    });

    // 교육과정 기준 과목 데이터 로드 (curriculum_admin.php 방식)
    async function loadActualSubjects() {
        try {
            console.log('교육과정 기준 과목 데이터 로딩 시작...');
            
            // curriculum_admin.php와 동일한 방식으로 직접 DB에서 가져오기
            const response = await fetch(`../api/curriculum-subjects/list.php?school_id=${schoolId}`);
            
            if (!response.ok) {
                throw new Error(`교육과정 과목 API 오류! 상태: ${response.status}`);
            }
            
            const data = await response.json();
            
            if (!data.success) {
                throw new Error(data.message || '교육과정 과목 데이터 로드 실패');
            }
            
            // curriculum_group_subjects에서 직접 가져온 과목들 처리
            const curriculumSubjects = data.data.subjects || [];
            
            allSubjects = curriculumSubjects.map(subject => ({
                name: subject.subject_name,
                area: getSubjectArea(subject.subject_name),
                type: getSubjectType(subject.subject_name),
                grade: subject.grade,
                semester: subject.semester || '1',
                credits: subject.credits || getDefaultCredits(subject.subject_name),
                base_credits: subject.credits || getDefaultCredits(subject.subject_name),
                is_customized: false,
                source: 'curriculum'
            }));
            
            console.log(`✅ 교육과정 기준 완료: 총 ${allSubjects.length}개 과목`);
            
            // UI 업데이트
            updateAreaFilter();
            renderSubjectTable();
            
        } catch (error) {
            console.error('교육과정 과목 로드 오류:', error);
            
            // API가 없을 경우 대안 방법 사용
            console.log('대안 방법으로 교육과정 데이터 직접 조회...');
            await loadSubjectsDirectly();
        }
    }

    // 대안 방법: 교육과정 데이터를 직접 조회
    async function loadSubjectsDirectly() {
        try {
            // curriculum.php와 동일한 방식
            const curriculumResponse = await fetch(`../api/curriculum/get.php?school_id=${schoolId}`);
            
            if (!curriculumResponse.ok) {
                throw new Error(`교육과정 API 오류! 상태: ${curriculumResponse.status}`);
            }
            
            const curriculumData = await curriculumResponse.json();
            console.log('교육과정 API 응답:', curriculumData);
            
            allSubjects = [];
            
            if (curriculumData.success && curriculumData.data.subject_groups) {
                curriculumData.data.subject_groups.forEach(group => {
                    if (group.subjects && Array.isArray(group.subjects)) {
                        group.subjects.forEach(subjectName => {
                            allSubjects.push({
                                name: subjectName,  // 그대로 사용
                                area: '미분류',      // 고정값
                                type: 'common',     // 고정값  
                                grade: group.grade,
                                semester: '1',      // 고정값
                                credits: 4,         // 고정값
                                base_credits: 4,    // 고정값
                                is_customized: false,
                                source: 'curriculum'
                            });
                        });
                    }
                });
            }
            
            console.log(`✅ 대안 방법 완료: 총 ${allSubjects.length}개 과목`);
            
            // UI 업데이트
            updateAreaFilter();
            renderSubjectTable();
            
        } catch (error) {
            console.error('교육과정 과목 로드 오류:', error);
            
            const tbody = document.getElementById('subjectTableBody');
            tbody.innerHTML = `
                <tr>
                    <td colspan="10" class="text-center py-5 text-danger">
                        <i class="bi bi-exclamation-triangle" style="font-size: 2rem;"></i><br><br>
                        <strong>교육과정 데이터 로드 실패</strong><br>
                        ${error.message}<br><br>
                        <small>교육과정 설정을 확인해주세요.</small>
                    </td>
                </tr>
            `;
            
            showAlert('교육과정 과목 데이터를 불러오는데 실패했습니다: ' + error.message, 'danger');
        }
    }

    // 과목명에서 학기 추출
    function getSemesterFromName(subjectName) {
        if (subjectName.includes('1') || subjectName.includes('Ⅰ')) {
            return '1';
        } else if (subjectName.includes('2') || subjectName.includes('Ⅱ')) {
            return '2';
        }
        return '1'; // 기본값
    }

    // 과목 유형 추출
    function getSubjectType(subjectName) {
        if (subjectName.includes('창체') || subjectName.includes('창의')) return 'creative';
        if (subjectName.includes('진로')) return 'career';
        if (subjectName.includes('융합')) return 'convergence';
        return 'common'; // 기본값
    }

    // 기본 학점 추출
    function getDefaultCredits(subjectName) {
        // 과목명 기반 기본 학점 설정
        if (subjectName.includes('창체')) return 6;
        if (subjectName.includes('체육')) return 2;
        if (subjectName.includes('음악') || subjectName.includes('미술')) return 2;
        return 4; // 기본값
    }

    // 과목 영역 분류 함수 추가 (curriculum.php와 동일)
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
    
    // 영역 필터 업데이트
    function updateAreaFilter() {
        const areaFilter = document.getElementById('areaFilter');
        
        // 기존 옵션 제거 (첫 번째 "전체 영역" 옵션 제외)
        while (areaFilter.children.length > 1) {
            areaFilter.removeChild(areaFilter.lastChild);
        }
        
        // 실제 개설 과목에서 영역 추출
        const areaCount = {};
        allSubjects.forEach(subject => {
            const area = subject.area;
            if (area) {
                areaCount[area] = (areaCount[area] || 0) + 1;
            }
        });
        
        // 영역별 옵션 추가
        Object.keys(areaCount).sort().forEach(area => {
            const option = document.createElement('option');
            option.value = area;
            option.textContent = `${area} (${areaCount[area]}개)`;
            areaFilter.appendChild(option);
        });
    }

    // 과목 테이블 렌더링 - 엑셀 스타일로 단순화
    function renderSubjectTable() {
        const tbody = document.getElementById('subjectTableBody');
        const areaFilter = document.getElementById('areaFilter').value;
        const typeFilter = document.getElementById('typeFilter').value;
        const gradeFilter = document.getElementById('gradeFilter').value;
        const sourceFilter = document.getElementById('sourceFilter').value;
        const displayFilter = document.getElementById('displayFilter').value;
        
        // 필터링
        let filteredSubjects = allSubjects.filter(subject => {
            if (areaFilter !== 'all' && subject.area !== areaFilter) return false;
            if (typeFilter !== 'all' && subject.type !== typeFilter) return false;
            if (gradeFilter !== 'all' && subject.grade.toString() !== gradeFilter) return false;
            if (sourceFilter !== 'all' && subject.source !== sourceFilter) return false;
            if (displayFilter === 'customized' && !subject.is_customized) return false;
            return true;
        });
        
        if (filteredSubjects.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="10" class="text-center py-4 text-muted">
                        조건에 맞는 과목이 없습니다.
                    </td>
                </tr>
            `;
            return;
        }
        
        tbody.innerHTML = '';
        
        filteredSubjects.forEach((subject, index) => {
            const row = document.createElement('tr');
            
            const isModified = modifiedSubjects.has(subject.name);
            const currentCredits = isModified ? modifiedSubjects.get(subject.name) : subject.credits;
            
            row.innerHTML = `
                <td>${subject.name}</td>
                <td class="text-center">${subject.area}</td>
                <td class="text-center type-${subject.type}">${getTypeDisplayName(subject.type)}</td>
                <td class="text-center">${subject.grade}학년</td>
                <td class="text-center semester-${getSemesterClass(subject)}">${getSemesterDisplay(subject)}</td>
                <td class="text-center">${subject.credits || subject.base_credits || 0}학점</td>
                <td class="text-center">
                    <input type="number" 
                           class="credit-input ${isModified ? 'modified' : ''}" 
                           value="${currentCredits}" 
                           min="1" max="10"
                           data-subject-name="${subject.name}"
                           data-original-credits="${subject.credits || subject.base_credits || 0}"
                           onchange="onCreditChange(this)"
                           onclick="this.select()">
                </td>
                <td class="text-center">${subject.is_customized ? '커스텀' : '기본'}</td>
                <td class="text-center source-curriculum">${getSourceText(subject)}</td>
                <td class="text-center">
                    <button class="btn btn-sm btn-outline-primary" 
                            onclick="resetSubjectCredits('${subject.name}')"
                            title="기본값으로 복원">
                        초기화
                    </button>
                </td>
            `;
            
            tbody.appendChild(row);
        });
    }

    // 출처 텍스트 (교육과정 통일)
    function getSourceText(subject) {
        return '교육과정 설정';
    }

    // 학기 클래스 결정
    function getSemesterClass(subject) {
        if (subject.real_semesters && subject.real_semesters.length > 0) {
            if (subject.real_semesters.length === 2) {
                return 'both';
            } else if (subject.real_semesters.includes(1)) {
                return '1';
            } else if (subject.real_semesters.includes(2)) {
                return '2';
            }
        } else {
            // 기본 학기 표시
            const semesterStr = String(subject.semester);
            if (semesterStr.includes(',')) {
                return 'both';
            } else if (semesterStr === '1') {
                return '1';
            } else if (semesterStr === '2') {
                return '2';
            }
        }
        return '1'; // 기본값
    }

    // 학기 표시 개선
    function getSemesterDisplay(subject) {
        if (subject.real_semesters && subject.real_semesters.length > 0) {
            // 실제 운영 학기 표시
            if (subject.real_semesters.length === 2) {
                return '1,2학기';
            } else {
                return subject.real_semesters.join(',') + '학기';
            }
        } else {
            // 기본 학기 표시
            return subject.semester + '학기';
        }
    }

    // 학점 변경 이벤트
    function onCreditChange(input) {
        const subjectName = input.dataset.subjectName;
        const originalCredits = parseInt(input.dataset.originalCredits);
        const newCredits = parseInt(input.value);
        
        if (isNaN(newCredits) || newCredits < 1 || newCredits > 10) {
            showAlert('학점은 1~10 사이의 값이어야 합니다.', 'warning');
            input.focus();
            return;
        }
        
        if (newCredits === originalCredits) {
            // 원래 값과 같으면 변경 목록에서 제거
            modifiedSubjects.delete(subjectName);
            input.classList.remove('modified');
        } else {
            // 변경된 값을 저장
            modifiedSubjects.set(subjectName, newCredits);
            input.classList.add('modified');
        }
    }

    // 과목 학점 초기화
    function resetSubjectCredits(subjectName) {
        const subject = allSubjects.find(s => s.name === subjectName);
        if (!subject) return;
        
        const originalCredits = subject.credits || subject.base_credits || 0;
        const input = document.querySelector(`input[data-subject-name="${subjectName}"]`);
        if (input) {
            input.value = originalCredits;
            input.classList.remove('modified');
        }
        
        modifiedSubjects.delete(subjectName);
    }

    // 전체 학점 초기화
    function resetAllCredits() {
        if (!confirm('모든 과목의 학점을 기본값으로 초기화하시겠습니까?')) {
            return;
        }
        
        modifiedSubjects.clear();
        renderSubjectTable();
        showAlert('모든 변경사항이 초기화되었습니다.', 'info');
    }

    // 필터 적용
    function applyFilters() {
        renderSubjectTable();
    }

    // 필터 초기화
    function resetFilters() {
        document.getElementById('areaFilter').value = 'all';
        document.getElementById('typeFilter').value = 'all';
        document.getElementById('gradeFilter').value = 'all';
        document.getElementById('sourceFilter').value = 'all';
        document.getElementById('displayFilter').value = 'all';
        
        renderSubjectTable();
        showAlert('필터가 초기화되었습니다.', 'info');
    }

    // 모든 변경사항 저장
    async function saveAllChanges() {
        if (modifiedSubjects.size === 0) {
            showAlert('저장할 변경사항이 없습니다.', 'info');
            return;
        }
        
        if (!confirm(`${modifiedSubjects.size}개 과목의 학점 변경사항을 저장하시겠습니까?`)) {
            return;
        }
        
        document.getElementById('loadingOverlay').classList.add('show');
        
        try {
            let successCount = 0;
            let errorCount = 0;
            
            for (const [subjectName, newCredits] of modifiedSubjects) {
                const subject = allSubjects.find(s => s.name === subjectName);
                if (!subject) continue;
                
                const requestData = {
                    school_id: schoolId,
                    subject_name: subjectName,
                    custom_credits: newCredits,
                    original_credits: subject.credits || subject.base_credits || 0,
                    modified_by: 'admin'
                };
                
                try {
                    const response = await fetch('../api/subjects/credits/save.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify(requestData)
                    });
                    
                    const result = await response.json();
                    
                    if (result.success) {
                        successCount++;
                        
                        // 로컬 데이터 업데이트
                        subject.credits = newCredits;
                        subject.is_customized = (newCredits !== (subject.credits || subject.base_credits || 0));
                    } else {
                        console.error(`${subjectName} 저장 실패:`, result.message);
                        errorCount++;
                    }
                } catch (error) {
                    console.error(`${subjectName} 저장 오류:`, error);
                    errorCount++;
                }
            }
            
            // 결과 처리
            if (successCount > 0) {
                modifiedSubjects.clear();
                renderSubjectTable();
                
                if (errorCount === 0) {
                    showAlert(`${successCount}개 과목의 학점이 성공적으로 저장되었습니다.`, 'success');
                } else {
                    showAlert(`${successCount}개 과목 저장 성공, ${errorCount}개 과목 저장 실패`, 'warning');
                }
            } else {
                showAlert('저장에 실패했습니다. 다시 시도해주세요.', 'danger');
            }
            
        } catch (error) {
            console.error('저장 오류:', error);
            showAlert('저장 중 오류가 발생했습니다: ' + error.message, 'danger');
        } finally {
            document.getElementById('loadingOverlay').classList.remove('show');
        }
    }

    // 유틸리티 함수들
    function getTypeDisplayName(type) {
        const names = {
            'common': '공통',
            'general': '일반',
            'career': '진로',
            'convergence': '융합',
            'creative': '창체'
        };
        return names[type] || type;
    }

    // 알림 표시 함수
    function showAlert(message, type = 'info') {
        const alertDiv = document.createElement('div');
        alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
        alertDiv.innerHTML = `
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        
        // 페이지 상단에 알림 추가
        const container = document.querySelector('.container-fluid');
        container.insertBefore(alertDiv, container.firstChild);
        
        // 3초 후 자동 제거
        setTimeout(() => {
            if (alertDiv.parentNode) {
                alertDiv.remove();
            }
        }, 3000);
    }
</script>

</body>
</html>