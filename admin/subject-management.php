<?php
// admin/subject-management.php - 완전히 자유로운 과목 관리 시스템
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

<style>
    .page-header {
        background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        color: white;
        padding: 2rem 0;
        margin-bottom: 2rem;
    }
    
    .subject-card {
        transition: all 0.3s ease;
        border: 1px solid #e9ecef;
        border-radius: 8px;
        margin-bottom: 10px;
    }
    
    .subject-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    }
    
    .add-subject-form {
        background: #f8f9fa;
        border-radius: 10px;
        padding: 25px;
        margin-bottom: 30px;
        border: 2px dashed #28a745;
    }
    
    .subject-type-badge {
        font-size: 0.75rem;
        padding: 4px 8px;
        border-radius: 12px;
        font-weight: 500;
    }
    
    .type-general { background: #e3f2fd; color: #1976d2; }
    .type-career { background: #e8f5e8; color: #2e7d32; }
    .type-convergence { background: #e0f2f1; color: #00695c; }
    .type-professional { background: #fff3e0; color: #ef6c00; }
    
    .area-badge {
        font-size: 0.8rem;
        padding: 3px 8px;
        background: #6c757d;
        color: white;
        border-radius: 10px;
    }
    
    .quick-add-section {
        background: white;
        border-radius: 10px;
        padding: 20px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        margin-bottom: 20px;
    }
    
    .existing-subjects-section {
        background: white;
        border-radius: 10px;
        padding: 20px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
</style>

<div class="page-header">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1><i class="bi bi-plus-circle-fill"></i> 과목 관리</h1>
                <p class="mb-0">학교에서 필요한 모든 과목을 자유롭게 추가하고 관리합니다.</p>
            </div>
            <div class="col-md-4 text-end">
                <button class="btn btn-light btn-lg" onclick="refreshAll()">
                    <i class="bi bi-arrow-clockwise"></i> 새로고침
                </button>
            </div>
        </div>
    </div>
</div>

<div class="container">
    <!-- 새 과목 추가 폼 -->
    <div class="quick-add-section">
        <h5 class="mb-4"><i class="bi bi-plus-square-fill text-success"></i> 새 과목 추가</h5>
        
        <form id="addSubjectForm" onsubmit="addNewSubject(event)">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label fw-bold">과목명 *</label>
                    <input type="text" class="form-control" id="subjectName" 
                           placeholder="예: 음악 제작, 체육 실기" required>
                </div>
                
                <div class="col-md-2">
                    <label class="form-label fw-bold">교과 영역 *</label>
                    <select class="form-select" id="subjectArea" required>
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
                    <label class="form-label fw-bold">과목 유형 *</label>
                    <select class="form-select" id="subjectType" required>
                        <option value="">선택</option>
                        <option value="general">일반선택</option>
                        <option value="career">진로선택</option>
                        <option value="convergence">융합선택</option>
                        <option value="professional">전문교과</option>
                    </select>
                </div>
                
                <div class="col-md-1">
                    <label class="form-label fw-bold">학점</label>
                    <input type="number" class="form-control" id="subjectCredits" 
                           value="4" min="1" max="10">
                </div>
                
                <div class="col-md-1">
                    <label class="form-label fw-bold">학년</label>
                    <select class="form-select" id="subjectGrade">
                        <option value="2">2학년</option>
                        <option value="3">3학년</option>
                    </select>
                </div>
                
                <div class="col-md-1">
                    <label class="form-label fw-bold">학기</label>
                    <select class="form-select" id="subjectSemester">
                        <option value="1">1학기</option>
                        <option value="2">2학기</option>
                        <option value="0">연간</option>
                    </select>
                </div>
                
                <div class="col-md-1 d-flex align-items-end">
                    <button type="submit" class="btn btn-success w-100">
                        <i class="bi bi-plus"></i> 추가
                    </button>
                </div>
            </div>
            
            <div class="mt-3">
                <small class="text-muted">
                    <i class="bi bi-info-circle"></i> 
                    모든 필드를 자유롭게 설정할 수 있습니다. 추가된 과목은 바로 교육과정 관리에서 사용할 수 있습니다.
                </small>
            </div>
        </form>
    </div>

    <!-- 현재 추가된 과목들 -->
    <div class="existing-subjects-section">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="mb-0"><i class="bi bi-list-ul"></i> 현재 등록된 과목들</h5>
            <div class="d-flex gap-2">
                <select class="form-select form-select-sm" id="filterArea" onchange="filterSubjects()">
                    <option value="">전체 교과</option>
                    <option value="국어">국어</option>
                    <option value="영어">영어</option>
                    <option value="수학">수학</option>
                    <option value="사회">사회</option>
                    <option value="과학">과학</option>
                    <option value="예술">예술</option>
                    <option value="체육">체육</option>
                    <option value="기타">기타</option>
                </select>
                <select class="form-select form-select-sm" id="filterType" onchange="filterSubjects()">
                    <option value="">전체 유형</option>
                    <option value="general">일반선택</option>
                    <option value="career">진로선택</option>
                    <option value="convergence">융합선택</option>
                    <option value="professional">전문교과</option>
                </select>
            </div>
        </div>
        
        <div id="subjectsList">
            <div class="text-center py-4">
                <div class="spinner-border text-success" role="status">
                    <span class="visually-hidden">로딩 중...</span>
                </div>
                <p class="mt-2 text-muted">등록된 과목을 불러오는 중...</p>
            </div>
        </div>
    </div>
</div>

<script>
    let schoolId = <?php echo $school_id; ?>;
    let allSubjects = [];

    // 페이지 로드 시 초기화
    document.addEventListener('DOMContentLoaded', function() {
        loadSubjects();
    });

    // 새 과목 추가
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

        if (!formData.name || !formData.area || !formData.type) {
            showAlert('필수 항목을 모두 입력해주세요.', 'warning');
            return;
        }

        try {
            showAlert('과목 추가 중...', 'info');

            const response = await fetch('../api/subjects/add.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(formData)
            });

            const result = await response.json();

            if (result.success) {
                showAlert(`"${formData.name}" 과목이 성공적으로 추가되었습니다!`, 'success');
                
                // 폼 초기화
                document.getElementById('addSubjectForm').reset();
                document.getElementById('subjectCredits').value = '4';
                document.getElementById('subjectGrade').value = '2';
                document.getElementById('subjectSemester').value = '1';
                
                // 목록 새로고침
                loadSubjects();
            } else {
                showAlert('과목 추가 실패: ' + (result.message || '알 수 없는 오류'), 'danger');
            }

        } catch (error) {
            console.error('과목 추가 오류:', error);
            showAlert('과목 추가 중 오류가 발생했습니다.', 'danger');
        }
    }

    // 과목 목록 로드
    async function loadSubjects() {
        try {
            const response = await fetch(`../api/subjects/custom/list.php?school_id=${schoolId}`);
            const data = await response.json();
            
            if (data.success) {
                allSubjects = data.data || [];
                displaySubjects(allSubjects);
            } else {
                allSubjects = [];
                displaySubjects([]);
            }
        } catch (error) {
            console.error('과목 로드 오류:', error);
            allSubjects = [];
            displaySubjects([]);
        }
    }

    // 과목 목록 표시
    function displaySubjects(subjects) {
        const container = document.getElementById('subjectsList');
        
        if (subjects.length === 0) {
            container.innerHTML = `
                <div class="text-center py-4 text-muted">
                    <i class="bi bi-inbox" style="font-size: 2rem;"></i>
                    <p class="mt-2">등록된 과목이 없습니다.</p>
                    <small>위의 폼을 사용하여 새 과목을 추가해보세요.</small>
                </div>
            `;
            return;
        }

        const html = subjects.map(subject => `
            <div class="subject-card p-3">
                <div class="d-flex justify-content-between align-items-start">
                    <div class="flex-grow-1">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <h6 class="mb-0">${subject.subject_name || subject.name}</h6>
                            <span class="subject-type-badge type-${subject.subject_type || subject.type}">
                                ${getTypeDisplayName(subject.subject_type || subject.type)}
                            </span>
                            <span class="area-badge">${subject.area}</span>
                        </div>
                        <small class="text-muted">
                            <i class="bi bi-award"></i> ${subject.credits || subject.base_credits}학점 | 
                            <i class="bi bi-calendar"></i> ${subject.grade || subject.recommended_grade}학년 ${subject.semester}학기
                        </small>
                    </div>
                    <button class="btn btn-sm btn-outline-danger" 
                            onclick="removeSubject(${subject.id}, '${subject.subject_name || subject.name}')">
                        <i class="bi bi-trash"></i> 삭제
                    </button>
                </div>
            </div>
        `).join('');

        container.innerHTML = html;
    }

    // 과목 필터링
    function filterSubjects() {
        const areaFilter = document.getElementById('filterArea').value;
        const typeFilter = document.getElementById('filterType').value;

        let filtered = allSubjects.filter(subject => {
            if (areaFilter && subject.area !== areaFilter) return false;
            if (typeFilter && (subject.subject_type || subject.type) !== typeFilter) return false;
            return true;
        });

        displaySubjects(filtered);
    }

    // 과목 삭제
    async function removeSubject(subjectId, subjectName) {
        if (!confirm(`"${subjectName}" 과목을 삭제하시겠습니까?\n교육과정에서 사용 중인 경우 문제가 발생할 수 있습니다.`)) {
            return;
        }

        try {
            const response = await fetch('../api/subjects/delete.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    id: subjectId,
                    school_id: schoolId
                })
            });

            const result = await response.json();

            if (result.success) {
                showAlert(`"${subjectName}" 과목이 삭제되었습니다.`, 'success');
                loadSubjects();
            } else {
                showAlert('과목 삭제에 실패했습니다: ' + (result.message || '알 수 없는 오류'), 'danger');
            }
        } catch (error) {
            console.error('과목 삭제 오류:', error);
            showAlert('과목 삭제 중 오류가 발생했습니다.', 'danger');
        }
    }

    // 전체 새로고침
    function refreshAll() {
        loadSubjects();
        showAlert('데이터가 새로고침되었습니다.', 'success');
    }

    // 유틸리티 함수들
    function getTypeDisplayName(type) {
        const typeNames = {
            'general': '일반선택',
            'career': '진로선택',
            'convergence': '융합선택',
            'professional': '전문교과'
        };
        return typeNames[type] || type;
    }

    // 알림 표시 함수
    function showAlert(message, type = 'info') {
        const alertClass = {
            'success': 'alert-success',
            'danger': 'alert-danger', 
            'warning': 'alert-warning',
            'info': 'alert-info'
        }[type] || 'alert-info';
        
        const alertHtml = `
            <div class="alert ${alertClass} alert-dismissible fade show position-fixed" 
                 style="top: 80px; right: 20px; z-index: 1050; min-width: 300px;">
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
        
        document.body.insertAdjacentHTML('beforeend', alertHtml);
        
        // 3초 후 자동 제거
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            if (alerts.length > 0) {
                alerts[alerts.length - 1].remove();
            }
        }, 3000);
    }
</script>

<?php include '../includes/footer.php'; ?>