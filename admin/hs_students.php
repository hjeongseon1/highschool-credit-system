<?php
// admin/hs_students.php - 학생 비밀번호 관리 (학교 정보 포함 버전)
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$page_title = '학생 비밀번호 관리';
require_once '../includes/header.php';
require_once '../api/config.php';

try {
    $school_id = getSchoolId();
    $school_name = $_SESSION['school_name'] ?? '지정된 학교 없음';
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

    .main-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 20px 50px 20px;
        position: relative;
        z-index: 1;
    }

    .glass-card {
        background: rgba(255, 255, 255, 0.45) !important;
        backdrop-filter: blur(15px);
        border: 1px solid rgba(255, 255, 255, 0.3) !important;
        border-radius: 20px !important;
        box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        padding: 25px;
        margin-bottom: 25px;
    }

    .table-responsive {
        border-radius: 15px;
        overflow: hidden;
        background: white;
        border: none;
    }

    .table thead th {
        background-color: #f1f5f9;
        color: #475569;
        font-weight: 700;
        font-size: 0.85rem;
        padding: 15px;
        text-align: center;
    }

    .table tbody td {
        padding: 15px;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
        text-align: center;
    }

    /* 학교명 강조 스타일 */
    .school-label {
        font-weight: 600;
        color: #4a5568;
        font-size: 0.9rem;
    }

    .student-id-text {
        font-family: 'Courier New', monospace;
        color: #64748b;
        font-weight: 600;
    }

    .student-name-text {
        font-size: 1rem;
        font-weight: 700;
        color: #1e293b;
    }

    .btn-reset-pw {
        background: #fffbeb;
        color: #b45309;
        border: 1px solid #fef3c7;
        font-weight: 700;
        font-size: 0.85rem;
        border-radius: 10px;
        padding: 8px 20px;
        transition: 0.2s;
    }
    .btn-reset-pw:hover { background: #fef3c7; color: #92400e; }

    .form-control { border-radius: 12px; padding: 12px 15px; }
</style>

<div class="main-container">
    <div class="d-flex justify-content-between align-items-end mb-4 px-2">
        <div>
            <h2 class="fw-bold text-dark mb-1">학생 비밀번호 관리</h2>
            <p class="text-secondary mb-0">학생 계정의 보안 설정을 관리하고 초기화합니다.</p>
        </div>
        <button class="btn btn-warning shadow-sm rounded-pill px-4 fw-bold" onclick="resetAllPasswords()">
            <i class="bi bi-shield-lock-fill me-1"></i> 전체 비밀번호 초기화
        </button>
    </div>

    <div class="glass-card">
        <div class="row g-3">
            <div class="col-md-9">
                <input type="text" class="form-control border-0 shadow-sm" id="searchInput" 
                       placeholder="학번 또는 이름을 입력하여 학생을 검색하세요..." 
                       onkeypress="if(event.key==='Enter') searchStudents()">
            </div>
            <div class="col-md-3">
                <button class="btn btn-primary w-100 rounded-pill fw-bold shadow-sm" onclick="searchStudents()">
                    <i class="bi bi-search me-1"></i> 검색하기
                </button>
            </div>
        </div>
    </div>

    <div class="glass-card p-0 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th width="25%">학교명</th>
                        <th width="20%">학번</th>
                        <th width="25%">이름</th>
                        <th width="30%">비밀번호 관리</th>
                    </tr>
                </thead>
                <tbody id="studentsTableContent">
                    </tbody>
            </table>
        </div>
        <div class="p-3 bg-light text-end border-top">
            <span class="text-muted small me-2">검색 결과:</span>
            <span class="fw-bold text-primary" id="resultCount">0명</span>
        </div>
    </div>
</div>

<script>
    let allStudents = [];
    const schoolId = <?= $school_id ?>;
    const schoolName = "<?= htmlspecialchars($school_name) ?>";

    document.addEventListener('DOMContentLoaded', loadAllStudents);

    async function loadAllStudents() {
        try {
            const res = await fetch(`../api/student/list.php?school_id=${schoolId}`);
            const data = await res.json();
            if (data.success) {
                allStudents = data.data.hs_students || data.data || [];
                displayStudents(allStudents);
            }
        } catch (e) { console.error('로드 실패'); }
    }

    function displayStudents(students) {
        const container = document.getElementById('studentsTableContent');
        if (students.length === 0) {
            container.innerHTML = `<tr><td colspan="4" class="py-5 text-muted">등록된 학생 데이터가 없습니다.</td></tr>`;
            document.getElementById('resultCount').textContent = '0명';
            return;
        }

        container.innerHTML = students.map(s => `
            <tr>
                <td><span class="school-label">${schoolName}</span></td>
                <td><span class="student-id-text">${s.student_id}</span></td>
                <td><span class="student-name-text">${s.name}</span></td>
                <td>
                    <button class="btn btn-reset-pw shadow-sm" onclick="resetStudentPassword('${s.student_id}', '${s.name}')">
                        비밀번호 초기화
                    </button>
                </td>
            </tr>
        `).join('');

        document.getElementById('resultCount').textContent = `${students.length}명`;
    }

    function searchStudents() {
        const term = document.getElementById('searchInput').value.toLowerCase().trim();
        const filtered = allStudents.filter(s => 
            term === '' || s.name.toLowerCase().includes(term) || s.student_id.toLowerCase().includes(term)
        );
        displayStudents(filtered);
    }

    async function resetStudentPassword(id, name) {
        if (!confirm(`[${name}] 학생의 비밀번호를 학번(${id})으로 초기화할까요?`)) return;
        try {
            const res = await fetch('../api/student/reset_password.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ school_id: schoolId, student_id: id })
            });
            const result = await res.json();
            if (result.success) alert('✅ 초기화 완료');
        } catch (e) { alert('❌ 오류 발생'); }
    }

    async function resetAllPasswords() {
        if (!confirm('⚠️ 모든 학생의 비밀번호를 일괄 초기화하시겠습니까?')) return;
        try {
            const res = await fetch('../api/student/reset_all_passwords.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ school_id: schoolId })
            });
            const result = await res.json();
            if (result.success) alert(`✅ ${result.data.reset_count}명 완료`);
        } catch (e) { alert('❌ 오류 발생'); }
    }
</script>

<?php include '../includes/footer.php'; ?>