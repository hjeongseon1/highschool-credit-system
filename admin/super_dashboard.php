<?php
// admin/super_dashboard.php - 좌우 분할 레이아웃
if (session_status() == PHP_SESSION_NONE) { session_start(); }
require_once '../api/config.php';

// [1] 권한 체크
if (!isset($_SESSION['role']) || $_SESSION['role'] !== '최고관리자') {
    echo "<script>alert('접근 권한이 없습니다.'); location.href='/';</script>";
    exit;
}

$pdo = getDB();

// [2] 학교 목록 가져오기 (official_code 포함)
try {
    $schoolQuery = "
        SELECT S.id, S.official_code, S.school_name, 
               (SELECT COUNT(*) FROM hs_admins WHERE school_id = S.id) as admin_count,
               (SELECT COUNT(*) FROM hs_students WHERE school_id = S.id) as student_count
        FROM hs_schools S 
        ORDER BY S.id ASC
    ";
    $stmt = $pdo->query($schoolQuery);
    $schools = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $schools = []; }

// [3] 관리자 목록 가져오기 (학교별 필터링은 JS에서 처리)
$adminQuery = "
    SELECT A.id, A.username, A.name, A.role, A.created_at, A.school_id, S.school_name 
    FROM hs_admins A
    LEFT JOIN hs_schools S ON A.school_id = S.id
    WHERE A.role != '최고관리자'
    ORDER BY A.created_at DESC
";
try {
    $stmt = $pdo->query($adminQuery);
    $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $admins = []; }
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>슈퍼관리자 대시보드</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; font-family: 'Pretendard', sans-serif; margin: 0; }
        .top-nav { background: #2c3e50; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .dashboard-container { display: flex; height: calc(100vh - 60px); gap: 20px; padding: 20px; }
        
        /* 왼쪽 패널 - 학교 목록 */
        .left-panel { 
            width: 35%; 
            background: white; 
            border-radius: 16px; 
            box-shadow: 0 4px 20px rgba(0,0,0,0.05); 
            display: flex; 
            flex-direction: column;
            overflow: hidden;
        }
        
        /* 오른쪽 패널 - 관리자 목록 */
        .right-panel { 
            width: 65%; 
            background: white; 
            border-radius: 16px; 
            box-shadow: 0 4px 20px rgba(0,0,0,0.05); 
            display: flex; 
            flex-direction: column;
            overflow: hidden;
        }
        
        .panel-header {
            padding: 20px;
            border-bottom: 2px solid #e9ecef;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .panel-title {
            font-size: 18px;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .panel-body {
            flex: 1;
            overflow-y: auto;
            padding: 15px;
        }
        
        /* 학교 카드 */
        .school-card {
            border: 2px solid #e9ecef;
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 12px;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .school-card:hover {
            border-color: #2c3e50;
            background: #f8f9fa;
        }
        
        .school-card.active {
            border-color: #2c3e50;
            background: #e3f2fd;
            box-shadow: 0 2px 8px rgba(44,62,80,0.2);
        }
        
        .school-name {
            font-weight: bold;
            font-size: 16px;
            color: #2c3e50;
            margin-bottom: 8px;
        }
        
        .school-code {
            color: #0d6efd;
            font-size: 14px;
            margin-bottom: 8px;
        }
        
        .school-stats {
            display: flex;
            gap: 15px;
            font-size: 13px;
            color: #6c757d;
        }
        
        .school-actions {
            display: flex;
            gap: 8px;
            margin-top: 10px;
        }
        
        /* 관리자 테이블 */
        .table th { 
            background-color: #f8f9fa; 
            font-weight: 600; 
            font-size: 0.85rem; 
            color: #6c757d; 
            border-top: none;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
        }
        
        .empty-state i {
            font-size: 48px;
            margin-bottom: 16px;
            opacity: 0.3;
        }
        
        .school-info-box {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .school-info-box h5 {
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 15px;
            color: #2c3e50;
        }
        
        .school-info-item {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #dee2e6;
        }
        
        .school-info-item:last-child {
            border-bottom: none;
        }
    </style>
</head>
<body>

    <div class="top-nav">
        <div class="fw-bold fs-5"><i class="bi bi-gear-wide-connected me-2"></i>CRAFTBOX 시스템 관리</div>
        <div>
            <span class="me-3 small opacity-75">안녕하세요, 최고관리자님</span>
            <a href="#" onclick="handleLogout(event)" class="btn btn-sm btn-outline-light">로그아웃</a>
        </div>
    </div>

    <div class="dashboard-container">
        
        <!-- 왼쪽: 학교 목록 -->
        <div class="left-panel">
            <div class="panel-header">
                <div class="panel-title">
                    <i class="bi bi-building me-2"></i>학교 목록
                </div>
                <button class="btn btn-success btn-sm" onclick="openSchoolModal()">
                    <i class="bi bi-plus-circle me-1"></i>학교 추가
                </button>
            </div>
            <div class="panel-body">
                <?php if (empty($schools)): ?>
                    <div class="empty-state">
                        <i class="bi bi-inbox"></i>
                        <p>등록된 학교가 없습니다.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($schools as $index => $school): ?>
                        <div class="school-card <?= $index === 0 ? 'active' : '' ?>" 
                             onclick="selectSchool(<?= $school['id'] ?>)" 
                             id="school-card-<?= $school['id'] ?>">
                            <div class="school-name"><?= htmlspecialchars($school['school_name']) ?></div>
                            <div class="school-code">
                                <?php if ($school['official_code']): ?>
                                    <i class="bi bi-hash"></i> <?= htmlspecialchars($school['official_code']) ?>
                                <?php else: ?>
                                    <span class="text-danger small">고유번호 미설정</span>
                                <?php endif; ?>
                            </div>
                            <div class="school-stats">
                                <span><i class="bi bi-people-fill"></i> 관리자 <?= $school['admin_count'] ?>명</span>
                                <span><i class="bi bi-mortarboard-fill"></i> 학생 <?= $school['student_count'] ?>명</span>
                            </div>
                            <div class="school-actions">
                                <button class="btn btn-sm btn-outline-secondary" onclick="event.stopPropagation(); editSchool(<?= htmlspecialchars(json_encode($school)) ?>)">
                                    <i class="bi bi-pencil"></i> 수정
                                </button>
                                <button class="btn btn-sm btn-outline-danger" onclick="event.stopPropagation(); deleteSchool(<?= $school['id'] ?>)">
                                    <i class="bi bi-trash"></i> 삭제
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- 오른쪽: 선택한 학교의 관리자 -->
        <div class="right-panel">
            <div class="panel-header">
                <div class="panel-title" id="selected-school-title">
                    <i class="bi bi-people-fill me-2"></i>
                    <span id="school-title-text"><?= !empty($schools) ? htmlspecialchars($schools[0]['school_name']) : '학교를 선택하세요' ?></span>의 관리자
                </div>
                <button class="btn btn-primary btn-sm" onclick="openAdminModal()" id="add-admin-btn">
                    <i class="bi bi-person-plus-fill me-1"></i>관리자 추가
                </button>
            </div>
            <div class="panel-body">
                <!-- 학교 정보 박스 -->
                <div class="school-info-box" id="school-info-box">
                    <h5><i class="bi bi-info-circle me-2"></i>학교 정보</h5>
                    <div id="school-info-content">
                        <!-- JS로 동적 생성 -->
                    </div>
                </div>

                <!-- 관리자 목록 테이블 -->
                <div id="admin-list-container">
                    <!-- JS로 동적 생성 -->
                </div>
            </div>
        </div>

    </div>

    <!-- 관리자 모달 -->
    <div class="modal fade" id="adminModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="adminModalTitle">관리자 설정</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="adminForm">
                        <input type="hidden" name="id" id="adminId">
                        <input type="hidden" name="mode" id="adminMode">
                        <input type="hidden" name="school_id" id="adminSchoolId">
                        <div class="mb-3">
                            <label class="form-label">아이디</label>
                            <input type="text" name="username" id="adminUsername" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">이름</label>
                            <input type="text" name="name" id="adminName" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" id="adminPwLabel">비밀번호</label>
                            <input type="password" name="password" id="adminPassword" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">담당 학교</label>
                            <input type="text" id="adminSchoolName" class="form-control" readonly style="background:#f8f9fa;">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">직책</label>
                            <select name="role" id="adminRole" class="form-select">
                                <option value="관리자">관리자</option>
                                <option value="교무부장">교무부장</option>
                                <option value="교육과정부장">교육과정부장</option>
                            </select>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">취소</button>
                    <button type="button" class="btn btn-primary" onclick="saveAdmin()">저장</button>
                </div>
            </div>
        </div>
    </div>

    <!-- 학교 모달 -->
    <div class="modal fade" id="schoolModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="schoolModalTitle">학교 정보 설정</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="schoolForm">
                        <input type="hidden" name="mode" id="schoolMode">
                        <input type="hidden" name="id" id="schoolId">
                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                학교 고유번호 (NEIS 코드) 
                                <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="official_code" id="schoolOfficialCode" 
                                   class="form-control" required placeholder="예: 7530001">
                            <div class="form-text">
                                <i class="bi bi-info-circle me-1"></i>
                                교육청에서 발급한 학교 고유번호를 입력하세요 (7자리)
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">학교명 <span class="text-danger">*</span></label>
                            <input type="text" name="school_name" id="schoolName" 
                                   class="form-control" required placeholder="예: 우성고등학교">
                        </div>
                        <div id="systemIdInfo" class="alert alert-light border" style="display:none;">
                            <small class="text-muted">
                                <i class="bi bi-database me-1"></i>
                                <strong>시스템 내부 ID:</strong> <span id="displaySystemId"></span>
                                <br><span class="small">(자동 생성되며 변경할 수 없습니다)</span>
                            </small>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">취소</button>
                    <button type="button" class="btn btn-success" onclick="saveSchool()">저장</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const adminModal = new bootstrap.Modal(document.getElementById('adminModal'));
        const schoolModal = new bootstrap.Modal(document.getElementById('schoolModal'));

        // 전체 데이터
        const schools = <?= json_encode($schools) ?>;
        const allAdmins = <?= json_encode($admins) ?>;
        let selectedSchoolId = <?= !empty($schools) ? $schools[0]['id'] : 'null' ?>;

        // 페이지 로드 시 첫 번째 학교 선택
        document.addEventListener('DOMContentLoaded', function() {
            if (selectedSchoolId) {
                selectSchool(selectedSchoolId);
            }
        });

        // 로그아웃
        async function handleLogout(e) {
            e.preventDefault(); 
            if (!confirm('로그아웃 하시겠습니까?')) return;
            try { 
                await fetch('../api/logout.php'); 
            } catch(e) {
                console.error('로그아웃 오류:', e);
            } finally { 
                // 명확한 경로로 리디렉션
                window.location.href = '/index.php';
            }
        }

        // 학교 선택
        function selectSchool(schoolId) {
            selectedSchoolId = schoolId;
            
            // 모든 카드에서 active 제거
            document.querySelectorAll('.school-card').forEach(card => {
                card.classList.remove('active');
            });
            
            // 선택한 카드에 active 추가
            const selectedCard = document.getElementById('school-card-' + schoolId);
            if (selectedCard) {
                selectedCard.classList.add('active');
            }
            
            // 학교 정보 찾기
            const school = schools.find(s => s.id === schoolId);
            if (!school) return;
            
            // 오른쪽 타이틀 변경
            document.getElementById('school-title-text').textContent = school.school_name;
            
            // 학교 정보 박스 업데이트
            updateSchoolInfo(school);
            
            // 해당 학교의 관리자만 필터링
            const schoolAdmins = allAdmins.filter(admin => admin.school_id === schoolId);
            updateAdminList(schoolAdmins);
        }

        // 학교 정보 업데이트
        function updateSchoolInfo(school) {
            const infoHtml = `
                <div class="school-info-item">
                    <span><i class="bi bi-hash me-2"></i>학교 고유번호</span>
                    <strong>${school.official_code || '<span class="text-danger">미설정</span>'}</strong>
                </div>
                <div class="school-info-item">
                    <span><i class="bi bi-building me-2"></i>학교명</span>
                    <strong>${school.school_name}</strong>
                </div>
                <div class="school-info-item">
                    <span><i class="bi bi-people-fill me-2"></i>등록된 관리자</span>
                    <strong>${school.admin_count}명</strong>
                </div>
                <div class="school-info-item">
                    <span><i class="bi bi-mortarboard-fill me-2"></i>등록된 학생</span>
                    <strong>${school.student_count}명</strong>
                </div>
            `;
            document.getElementById('school-info-content').innerHTML = infoHtml;
        }

        // 관리자 목록 업데이트
        function updateAdminList(admins) {
            const container = document.getElementById('admin-list-container');
            
            if (admins.length === 0) {
                container.innerHTML = `
                    <div class="empty-state">
                        <i class="bi bi-person-x"></i>
                        <p>등록된 관리자가 없습니다.</p>
                        <button class="btn btn-primary btn-sm mt-2" onclick="openAdminModal()">
                            <i class="bi bi-person-plus-fill me-1"></i>관리자 추가
                        </button>
                    </div>
                `;
                return;
            }
            
            let tableHtml = `
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>이름</th>
                            <th>아이디</th>
                            <th>권한</th>
                            <th>생성일</th>
                            <th class="text-center">관리</th>
                        </tr>
                    </thead>
                    <tbody>
            `;
            
            admins.forEach(admin => {
                tableHtml += `
                    <tr>
                        <td class="fw-bold">${admin.name}</td>
                        <td>${admin.username}</td>
                        <td><span class="badge bg-light text-dark border">${admin.role}</span></td>
                        <td class="small text-muted">${admin.created_at.substring(0, 10)}</td>
                        <td class="text-center">
                            <button class="btn btn-sm btn-outline-secondary me-1" onclick='editAdmin(${JSON.stringify(admin)})'>수정</button>
                            <button class="btn btn-sm btn-outline-danger" onclick="deleteAdmin(${admin.id})">삭제</button>
                        </td>
                    </tr>
                `;
            });
            
            tableHtml += `
                    </tbody>
                </table>
            `;
            
            container.innerHTML = tableHtml;
        }

        // ========================== 관리자 관련 함수 ==========================
        function openAdminModal() {
            if (!selectedSchoolId) {
                alert('먼저 학교를 선택해주세요.');
                return;
            }
            
            const school = schools.find(s => s.id === selectedSchoolId);
            
            document.getElementById('adminModalTitle').innerText = '관리자 등록';
            document.getElementById('adminMode').value = 'create';
            document.getElementById('adminId').value = '';
            document.getElementById('adminForm').reset();
            document.getElementById('adminUsername').readOnly = false;
            document.getElementById('adminPwLabel').innerHTML = '비밀번호 <span class="text-danger">*</span>';
            document.getElementById('adminSchoolId').value = selectedSchoolId;
            document.getElementById('adminSchoolName').value = school ? school.school_name : '';
            adminModal.show();
        }
        
        function editAdmin(data) {
            const school = schools.find(s => s.id === data.school_id);
            
            document.getElementById('adminModalTitle').innerText = '관리자 수정';
            document.getElementById('adminMode').value = 'update';
            document.getElementById('adminId').value = data.id;
            document.getElementById('adminUsername').value = data.username;
            document.getElementById('adminUsername').readOnly = true;
            document.getElementById('adminName').value = data.name;
            document.getElementById('adminSchoolId').value = data.school_id;
            document.getElementById('adminSchoolName').value = school ? school.school_name : '';
            document.getElementById('adminRole').value = data.role;
            document.getElementById('adminPassword').value = '';
            document.getElementById('adminPwLabel').innerText = '비밀번호 변경 (선택)';
            adminModal.show();
        }
        
        async function saveAdmin() {
            const form = document.getElementById('adminForm');
            if (!form.checkValidity()) { form.reportValidity(); return; }
            const formData = new FormData(form);
            const url = formData.get('mode') === 'create' ? '../api/admin/save_hs_admin.php' : '../api/admin/update_hs_admin.php';
            try {
                const res = await fetch(url, { method: 'POST', body: formData });
                const json = await res.json();
                if(json.success) { location.reload(); } else { alert(json.message); }
            } catch(e) { alert('오류 발생'); }
        }
        
        async function deleteAdmin(id) {
            if(!confirm('삭제하시겠습니까?')) return;
            try {
                const res = await fetch('../api/admin/delete_hs_admin.php', {
                    method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({id:id})
                });
                const json = await res.json();
                if(json.success) location.reload(); else alert(json.message);
            } catch(e) {}
        }

        // ========================== 학교 관련 함수 ==========================
        function openSchoolModal() {
            document.getElementById('schoolModalTitle').innerText = '학교 추가';
            document.getElementById('schoolMode').value = 'create';
            document.getElementById('schoolForm').reset();
            document.getElementById('schoolId').value = '';
            document.getElementById('systemIdInfo').style.display = 'none';
            schoolModal.show();
        }

        function editSchool(data) {
            document.getElementById('schoolModalTitle').innerText = '학교 정보 수정';
            document.getElementById('schoolMode').value = 'update';
            document.getElementById('schoolId').value = data.id;
            document.getElementById('schoolOfficialCode').value = data.official_code || '';
            document.getElementById('schoolName').value = data.school_name;
            document.getElementById('displaySystemId').innerText = data.id;
            document.getElementById('systemIdInfo').style.display = 'block';
            schoolModal.show();
        }

        async function saveSchool() {
            const form = document.getElementById('schoolForm');
            if (!form.checkValidity()) { 
                form.reportValidity(); 
                return; 
            }
            
            const formData = new FormData(form);
            const mode = formData.get('mode');
            const url = mode === 'create' ? '../api/admin/save_school.php' : '../api/admin/update_school.php';
            
            try {
                const res = await fetch(url, { method: 'POST', body: formData });
                const json = await res.json();
                
                if(json.success) { 
                    alert(mode === 'create' ? '학교가 등록되었습니다.' : '학교 정보가 수정되었습니다.');
                    location.reload(); 
                } else { 
                    alert(json.message || '오류가 발생했습니다.'); 
                }
            } catch(e) { 
                console.error(e);
                alert('서버 통신 오류'); 
            }
        }

        async function deleteSchool(id) {
            if(!confirm('정말 이 학교를 삭제하시겠습니까?\n\n※ 주의: 해당 학교에 소속된 관리자와 학생이 있다면 삭제할 수 없습니다.')) return;
            
            try {
                const res = await fetch('../api/admin/delete_school.php', {
                    method: 'POST', 
                    headers: {'Content-Type': 'application/json'}, 
                    body: JSON.stringify({id: id})
                });
                const json = await res.json();
                
                if(json.success) {
                    alert('삭제되었습니다.');
                    location.reload(); 
                } else {
                    alert(json.message || '삭제 실패');
                }
            } catch(e) { 
                alert('오류 발생'); 
            }
        }
    </script>
</body>
</html>