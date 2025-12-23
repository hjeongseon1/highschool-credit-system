<?php
// admin/students.php - 학생 비밀번호 관리
session_start();

$page_title = '학생 비밀번호 관리';
include '../includes/header.php';
?>

<style>
    .search-section {
        background: white;
        padding: 20px;
        border-radius: 8px;
        margin-bottom: 20px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }
    
    .student-table {
        background: white;
        border-radius: 8px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }
    
    .student-table table {
        width: 100%;
    }
    
    .student-table th {
        background: #f8f9fa;
        font-weight: 600;
        padding: 12px;
        text-align: left;
        border-bottom: 2px solid #dee2e6;
    }
    
    .student-table td {
        padding: 10px 12px;
        border-bottom: 1px solid #e9ecef;
        vertical-align: middle;
    }
    
    .student-table tr:hover {
        background-color: #f8f9fa;
    }
    
    .empty-state {
        text-align: center;
        padding: 60px 20px;
        color: #6c757d;
    }
</style>

<div class="container-fluid mt-4">
    <!-- 페이지 헤더 -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>학생 비밀번호 관리</h2>
        <button class="btn btn-warning" onclick="resetAllPasswords()">
            <i class="bi bi-key"></i> 전체 비밀번호 초기화
        </button>
    </div>

    <!-- 검색 섹션 -->
    <div class="search-section">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">학생 검색</label>
                <input type="text" class="form-control" id="searchInput" 
                       placeholder="학생명 또는 학번 입력"
                       onkeypress="if(event.key==='Enter') searchStudents()">
            </div>
            <div class="col-md-2">
                <label class="form-label">학년</label>
                <select class="form-select" id="gradeFilter" onchange="searchStudents()">
                    <option value="">전체</option>
                    <option value="1">1학년</option>
                    <option value="2">2학년</option>
                    <option value="3">3학년</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">반</label>
                <select class="form-select" id="classFilter" onchange="searchStudents()">
                    <option value="">전체</option>
                    <option value="1">1반</option>
                    <option value="2">2반</option>
                    <option value="3">3반</option>
                    <option value="4">4반</option>
                    <option value="5">5반</option>
                    <option value="6">6반</option>
                    <option value="7">7반</option>
                    <option value="8">8반</option>
                    <option value="9">9반</option>
                    <option value="10">10반</option>
                    <option value="11">11반</option>
                </select>
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <button class="btn btn-primary me-2" onclick="searchStudents()">
                    <i class="bi bi-search"></i> 검색
                </button>
                <button class="btn btn-outline-secondary" onclick="resetFilters()">
                    <i class="bi bi-arrow-clockwise"></i> 초기화
                </button>
            </div>
        </div>
    </div>

    <!-- 학생 목록 -->
    <div class="student-table">
        <div class="p-3 border-bottom bg-light">
            <div class="d-flex justify-content-between align-items-center">
                <h5 class="mb-0">학생 목록</h5>
                <span class="badge bg-secondary" id="resultCount">0명</span>
            </div>
        </div>
        <div id="studentsTableContent">
            <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">로딩 중...</span>
                </div>
                <p class="mt-2 text-muted">학생 데이터를 불러오는 중...</p>
            </div>
        </div>
    </div>
</div>

<script>
    let allStudents = [];
    let currentStudents = [];
    
    const schoolId = <?php 
        require_once '../api/config.php';
        echo getSchoolId(); 
    ?>;
    
    // 페이지 로드 시 초기화
    document.addEventListener('DOMContentLoaded', function() {
        console.log(`학교 ID: ${schoolId}`);
        loadAllStudents();
    });
    
    // 전체 학생 데이터 로드
    async function loadAllStudents() {
        try {
            const response = await fetch(`../api/student/list.php?school_id=${schoolId}`, {
                method: 'GET',
                credentials: 'same-origin'
            });
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            const data = await response.json();
            
            if (data.success) {
                let students = [];
                if (data.data && data.data.students) {
                    students = data.data.students;
                } else if (Array.isArray(data.data)) {
                    students = data.data;
                }
                
                allStudents = students;
                currentStudents = students;
                displayStudents(students);
                
                console.log(`${students.length}명의 학생 데이터 로드 완료`);
            } else {
                throw new Error(data.message || '학생 데이터 로드 실패');
            }
            
        } catch (error) {
            console.error('학생 데이터 로드 오류:', error);
            showError('학생 데이터를 불러오는데 실패했습니다.');
        }
    }
    
    // 학생 목록 표시
    function displayStudents(students) {
        const container = document.getElementById('studentsTableContent');
        
        if (students.length === 0) {
            container.innerHTML = `
                <div class="empty-state">
                    <i class="bi bi-people" style="font-size: 3rem;"></i>
                    <h5 class="mt-3">검색 결과가 없습니다</h5>
                    <p class="text-muted">검색 조건을 변경해보세요.</p>
                </div>
            `;
            document.getElementById('resultCount').textContent = '0명';
            return;
        }
        
        let html = `
            <table>
                <thead>
                    <tr>
                        <th width="20%">학번</th>
                        <th width="20%">이름</th>
                        <th width="30%">학년/반/번호</th>
                        <th width="30%">비밀번호 관리</th>
                    </tr>
                </thead>
                <tbody>
        `;
        
        students.forEach(student => {
            html += `
                <tr>
                    <td><code>${student.student_id}</code></td>
                    <td><strong>${student.name}</strong></td>
                    <td>
                        <span class="badge bg-primary">${student.grade}학년</span>
                        <span class="badge bg-secondary">${student.class}반</span>
                        <span class="badge bg-info">${student.number || '?'}번</span>
                    </td>
                    <td>
                        <button class="btn btn-warning btn-sm" 
                                onclick="resetStudentPassword('${student.student_id}', '${student.name}')">
                            <i class="bi bi-key"></i> 비밀번호 초기화
                        </button>
                    </td>
                </tr>
            `;
        });
        
        html += '</tbody></table>';
        container.innerHTML = html;
        
        document.getElementById('resultCount').textContent = `${students.length}명`;
    }
    
    // 학생 검색
    function searchStudents() {
        const searchTerm = document.getElementById('searchInput').value.toLowerCase().trim();
        const gradeFilter = document.getElementById('gradeFilter').value;
        const classFilter = document.getElementById('classFilter').value;
        
        let filtered = allStudents.filter(student => {
            // 검색어 필터 (이름 또는 학번)
            const matchesSearch = searchTerm === '' || 
                student.name.toLowerCase().includes(searchTerm) ||
                student.student_id.toLowerCase().includes(searchTerm);
            
            // 학년 필터
            const matchesGrade = gradeFilter === '' || student.grade == gradeFilter;
            
            // 반 필터
            const matchesClass = classFilter === '' || student.class == classFilter;
            
            return matchesSearch && matchesGrade && matchesClass;
        });
        
        currentStudents = filtered;
        displayStudents(filtered);
    }
    
    // 필터 초기화
    function resetFilters() {
        document.getElementById('searchInput').value = '';
        document.getElementById('gradeFilter').value = '';
        document.getElementById('classFilter').value = '';
        
        currentStudents = allStudents;
        displayStudents(allStudents);
    }
    
    // 개별 학생 비밀번호 초기화
    async function resetStudentPassword(studentId, studentName) {
        if (!confirm(`${studentName}(${studentId}) 학생의 비밀번호를 초기화하시겠습니까?\n\n초기화 후 학생은 학번으로 다시 로그인할 수 있습니다.`)) {
            return;
        }
        
        try {
            const response = await fetch('../api/student/reset_password.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    school_id: schoolId,
                    student_id: studentId
                })
            });
            
            const result = await response.json();
            
            if (result.success) {
                alert(`✅ ${studentName} 학생의 비밀번호가 초기화되었습니다.\n\n아이디: ${studentId}\n임시 비밀번호: ${studentId}`);
            } else {
                alert('❌ 초기화 실패: ' + result.message);
            }
            
        } catch (error) {
            console.error('비밀번호 초기화 오류:', error);
            alert('❌ 초기화 중 오류가 발생했습니다.');
        }
    }
    
    // 전체 비밀번호 초기화
    async function resetAllPasswords() {
        if (!confirm('⚠️ 모든 학생의 비밀번호를 초기화하시겠습니까?\n\n이 작업은 되돌릴 수 없으며, 모든 학생의 비밀번호가 학번으로 초기화됩니다.')) {
            return;
        }
        
        if (!confirm('정말로 전체 초기화를 진행하시겠습니까?')) {
            return;
        }
        
        try {
            const response = await fetch('../api/student/reset_all_passwords.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    school_id: schoolId
                })
            });
            
            const result = await response.json();
            
            if (result.success) {
                alert(`✅ ${result.data.reset_count}명 학생의 비밀번호가 초기화되었습니다.\n\n모든 학생은 학번으로 로그인할 수 있습니다.`);
            } else {
                alert('❌ 전체 초기화 실패: ' + result.message);
            }
            
        } catch (error) {
            console.error('전체 비밀번호 초기화 오류:', error);
            alert('❌ 전체 초기화 중 오류가 발생했습니다.');
        }
    }
    
    // 오류 표시
    function showError(message) {
        const container = document.getElementById('studentsTableContent');
        container.innerHTML = `
            <div class="text-center py-5 text-danger">
                <i class="bi bi-exclamation-triangle" style="font-size: 3rem;"></i>
                <h5 class="mt-3">오류 발생</h5>
                <p>${message}</p>
                <button class="btn btn-primary" onclick="loadAllStudents()">
                    <i class="bi bi-arrow-clockwise"></i> 다시 시도
                </button>
            </div>
        `;
    }
</script>

</body>
</html>