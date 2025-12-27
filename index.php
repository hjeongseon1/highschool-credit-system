<?php
// index.php - 기존 로직 완벽 이식 + 새 디자인 적용
if (session_status() == PHP_SESSION_NONE) { session_start(); }
require_once 'api/config.php';

// 리다이렉트
if (isset($_SESSION['student_id'])) { header('Location: student/subject-selection.php'); exit; }
elseif (isset($_SESSION['admin_id'])) { header('Location: admin/dashboard.php'); exit; }

// 학교 목록
$schools = [];
try {
    $pdo = getDB();
    $stmt = $pdo->query("SELECT id, school_name FROM hs_schools ORDER BY school_name ASC");
    $schools = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>고교학점제 수강신청 시뮬레이션</title>
    <link href="https://fonts.googleapis.com/css2?family=Pretendard:wght@300;400;500;700&display=swap" rel="stylesheet">
    <style>
        /* [디자인: 밝고 깨끗한 글라스모피즘] */
        :root {
            --glass-bg: rgba(255, 255, 255, 0.85);
            --accent-color: #2563eb; --text-primary: #1a1a1a; --danger-color: #dc2626;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Pretendard', sans-serif; height: 100vh;
            display: flex; align-items: center; justify-content: center;
            background: linear-gradient(rgba(0,0,0,0.3), rgba(0,0,0,0.4)), url('https://images.unsplash.com/photo-1524995997946-a1c2e315a42f?q=80&w=2070&auto=format&fit=crop');
            background-size: cover; background-position: center; overflow: hidden;
        }
        .login-card {
            background: var(--glass-bg); backdrop-filter: blur(20px); width: 100%; max-width: 440px; 
            padding: 3rem; border-radius: 32px; box-shadow: 0 20px 40px rgba(0,0,0,0.15); 
            text-align: center; animation: fadeIn 0.6s ease-out;
        }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }

        h1 { font-size: 1.8rem; font-weight: 800; margin-bottom: 0.5rem; color: var(--text-primary); }
        .subtitle { font-size: 0.9rem; color: var(--danger-color); margin-bottom: 2rem; background: rgba(220, 38, 38, 0.1); display: inline-block; padding: 6px 14px; border-radius: 20px; font-weight: 600; }
        
        .btn { display: flex; align-items: center; justify-content: center; width: 100%; padding: 16px; font-size: 1rem; font-weight: 700; border-radius: 16px; border: none; cursor: pointer; transition: 0.2s; margin-bottom: 12px; }
        .btn-primary { background: var(--accent-color); color: white; } .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(37, 99, 235, 0.3); }
        .btn-outline { background: white; color: var(--accent-color); border: 2px solid #e2e8f0; } .btn-outline:hover { border-color: var(--accent-color); }
        .btn-icon { width: 22px; height: 22px; margin-right: 10px; fill: none; stroke: currentColor; stroke-width: 2; }
        
        /* 모달 스타일 */
        .modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); backdrop-filter: blur(8px); display: none; align-items: center; justify-content: center; z-index: 1000; opacity: 0; transition: opacity 0.2s; }
        .modal-overlay.active { display: flex; opacity: 1; }
        .modal-box { background: #fff; width: 100%; max-width: 400px; padding: 2.5rem; border-radius: 24px; box-shadow: 0 25px 50px rgba(0,0,0,0.2); transform: scale(0.95); transition: 0.2s; pointer-events: auto; user-select: none; }
        .modal-overlay.active .modal-box { transform: scale(1); }
        .close-btn { float: right; background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #aaa; } .close-btn:hover { color: #333; }
        
        .form-group { margin-bottom: 1.2rem; text-align: left; }
        .form-label { font-size: 0.9rem; color: #666; margin-bottom: 0.5rem; display: block; font-weight: 600; }
        .form-control { width: 100%; padding: 14px; background: #f8fafc; border: 2px solid #e2e8f0; border-radius: 12px; font-size: 1rem; }
        .form-control:focus { border-color: var(--accent-color); outline: none; background: #fff; }
        
        .d-none { display: none !important; }
        .error-msg { color: var(--danger-color); font-size: 0.85rem; margin-top: 10px; display: none; text-align: center; font-weight: 600; }
        
        /* 탭 스타일 */
        .tab-container { display: flex; background: #f1f5f9; padding: 5px; border-radius: 14px; margin-bottom: 20px; }
        .tab-btn { flex: 1; padding: 10px; text-align: center; cursor: pointer; color: #666; border-radius: 10px; font-weight: 600; font-size: 0.9rem; }
        .tab-btn.active { background: white; color: var(--accent-color); box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
        .login-form { display: none; } .login-form.active { display: block; }
    </style>
</head>
<body>

    <div class="login-card">
        <svg style="width:50px; height:50px; margin-bottom:1.5rem; stroke:#2563eb; fill:none; stroke-width:1.5;" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
        <h1>고교학점제<br>수강신청 시뮬레이션</h1>
        <div class="subtitle">※ 실제 신청용이 아닌 시뮬레이션입니다</div>
        <div class="btn-group">
            <button onclick="openModal('studentModal')" class="btn btn-primary"><svg class="btn-icon" viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>학생 로그인</button>
            <button onclick="openModal('adminModal')" class="btn btn-outline"><svg class="btn-icon" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>교사 및 관리자</button>
        </div>
        <div style="margin-top: 3rem; font-size: 0.8rem; color: #94a3b8;">&copy; 2025 High School Credit System Simulation.</div>
    </div>

    <div id="studentModal" class="modal-overlay">
        <div class="modal-box">
            <button class="close-btn" onclick="closeModal('studentModal')">&times;</button>
            <h2 style="margin-bottom:1.5rem; font-weight:700;">학생 로그인</h2>
            
            <form id="studentForm" onsubmit="handleStudentSubmit(event)">
                <div class="form-group">
                    <label class="form-label">학교</label>
                    <select id="school_id" name="school_id" class="form-control" onchange="resetMode()" required>
                        <option value="">학교 선택</option>
                        <?php foreach ($schools as $school): ?>
                            <option value="<?= $school['id'] ?>"><?= htmlspecialchars($school['school_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">학번</label>
                    <input type="text" id="student_id" name="student_id" class="form-control" placeholder="학번 (예: 10101)" required maxlength="5">
                </div>

                <div id="nameGroup" class="form-group">
                    <label class="form-label" style="color:var(--accent-color)">이름</label>
                    <input type="text" id="student_name" name="student_name" class="form-control" placeholder="이름 입력" required>
                </div>

                <div id="passwordGroup" class="form-group d-none">
                    <label class="form-label" id="pwLabel">비밀번호</label>
                    <input type="password" id="password" name="password" class="form-control" placeholder="비밀번호">
                </div>

                <div id="confirmGroup" class="form-group d-none">
                    <label class="form-label">비밀번호 확인</label>
                    <input type="password" id="confirm_password" class="form-control" placeholder="비밀번호 재입력">
                </div>

                <button type="submit" class="submit-btn btn btn-primary" id="submitBtn">로그인</button>
                <div class="error-msg" id="stError"></div>
            </form>
        </div>
    </div>

    <div id="adminModal" class="modal-overlay">
        <div class="modal-box">
            <button class="close-btn" onclick="closeModal('adminModal')">&times;</button>
            <h2 style="margin-bottom:1.5rem; font-weight:700;">교직원 로그인</h2>
            <div class="tab-container">
                <div class="tab-btn active" onclick="switchTab('admin')">관리자</div>
                <div class="tab-btn" onclick="switchTab('teacher')">담임교사</div>
            </div>
            <form id="adminForm" class="login-form active" onsubmit="handleAdminLogin(event, 'admin')">
                <div class="form-group"><label class="form-label">ID</label><input type="text" name="username" class="form-control" required></div>
                <div class="form-group"><label class="form-label">비밀번호</label><input type="password" name="password" class="form-control" required></div>
                <button type="submit" class="btn btn-primary">관리자 로그인</button>
            </form>
            <form id="teacherForm" class="login-form" onsubmit="handleAdminLogin(event, 'teacher')">
                <div class="form-group"><label class="form-label">교직원 번호</label><input type="text" name="teacher_id" class="form-control" required></div>
                <div class="form-group"><label class="form-label">비밀번호</label><input type="password" name="password" class="form-control" required></div>
                <button type="submit" class="btn btn-primary" style="background:#64748b;">담임교사 로그인</button>
            </form>
            <div class="error-msg" id="adError"></div>
        </div>
    </div>

    <script>
        let currentMode = 'initial'; // initial, login, setup

        // 모달 열기/닫기
        function openModal(id) { document.getElementById(id).classList.add('active'); }
        function closeModal(id) { 
            document.getElementById(id).classList.remove('active'); 
            if(id === 'studentModal') resetMode(); 
        }
        function switchTab(type) {
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            document.querySelectorAll('.login-form').forEach(f => f.classList.remove('active'));
            if(type==='admin') { document.querySelectorAll('.tab-btn')[0].classList.add('active'); document.getElementById('adminForm').classList.add('active'); }
            else { document.querySelectorAll('.tab-btn')[1].classList.add('active'); document.getElementById('teacherForm').classList.add('active'); }
        }

        // 초기 모드로 리셋
        function resetMode() {
            currentMode = 'initial';
            document.getElementById('nameGroup').classList.remove('d-none'); // 이름 보임
            document.getElementById('passwordGroup').classList.add('d-none'); // 비번 숨김
            document.getElementById('confirmGroup').classList.add('d-none');
            
            document.getElementById('student_id').value = '';
            document.getElementById('student_name').value = '';
            document.getElementById('password').value = '';
            document.getElementById('confirm_password').value = '';
            
            document.getElementById('student_name').required = true;
            document.getElementById('password').required = false;
            
            document.getElementById('submitBtn').innerText = '로그인';
            document.getElementById('stError').style.display = 'none';
        }

        // [기존 코드 로직 이식] 학번 입력 감지
        document.getElementById('student_id').addEventListener('input', async function() {
            const schoolId = document.getElementById('school_id').value;
            const studentId = this.value;

            // 학번 5자리 아니면 리턴 (기존 코드 로직)
            if(!schoolId || studentId.length !== 5) {
                if (currentMode !== 'initial') resetMode();
                return;
            }

            try {
                // 기존 API 호출
                const res = await fetch('api/student/check_exists.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({ school_id: parseInt(schoolId), student_id: studentId })
                });
                const json = await res.json();

                if (json.success && json.data.IsRegistered && json.data.HasPassword) {
                    // [기존 학생] -> 로그인 모드 (이름 숨김, 비번 표시)
                    currentMode = 'login';
                    document.getElementById('nameGroup').classList.add('d-none'); 
                    document.getElementById('passwordGroup').classList.remove('d-none');
                    
                    document.getElementById('pwLabel').innerText = '비밀번호';
                    document.getElementById('submitBtn').innerText = '로그인';
                    
                    document.getElementById('student_name').required = false;
                    document.getElementById('password').required = true;
                    document.getElementById('password').placeholder = '비밀번호를 입력하세요';

                } else {
                    // [신규 학생] -> 초기 모드 유지 (이름 보임)
                    // (이 상태에서 로그인 누르면 로직에 따라 설정 모드로 전환됨)
                    if (currentMode !== 'initial') resetMode();
                }
            } catch(e) { console.error(e); }
        });

        // 학생 폼 제출 핸들러 (기존 로직 그대로)
        async function handleStudentSubmit(e) {
            e.preventDefault();
            const btn = document.getElementById('submitBtn');
            const errorMsg = document.getElementById('stError');
            errorMsg.style.display = 'none';
            btn.disabled = true;

            const schoolId = document.getElementById('school_id').value;
            const studentId = document.getElementById('student_id').value;
            const studentName = document.getElementById('student_name').value;
            const password = document.getElementById('password').value;
            const confirmPw = document.getElementById('confirm_password').value;

            try {
                if (currentMode === 'login') {
                    // [로그인 모드] login.php 호출
                    const res = await fetch('api/student/login.php', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json'},
                        body: JSON.stringify({ school_id: parseInt(schoolId), student_id: studentId, password: password })
                    });
                    const json = await res.json();
                    if (json.success) window.location.href = 'student/subject-selection.php';
                    else throw new Error(json.message || '로그인 실패');

                } else if (currentMode === 'setup') {
                    // [설정 모드] setup_password.php -> login.php 호출
                    if (password !== confirmPw) throw new Error('비밀번호가 일치하지 않습니다.');
                    if (password.length < 4 || password.length > 8) throw new Error('비밀번호는 4~8자리여야 합니다.');

                    const res = await fetch('api/student/setup_password.php', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json'},
                        body: JSON.stringify({ school_id: parseInt(schoolId), student_id: studentId, name: studentName, password: password })
                    });
                    const json = await res.json();
                    if (!json.success) throw new Error(json.message || '설정 실패');

                    // 설정 성공 후 로그인
                    const loginRes = await fetch('api/student/login.php', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json'},
                        body: JSON.stringify({ school_id: parseInt(schoolId), student_id: studentId, password: password })
                    });
                    const loginJson = await loginRes.json();
                    if (loginJson.success) window.location.href = 'student/subject-selection.php';

                } else {
                    // [초기 모드] -> 등록 여부 확인 후 설정 모드로 전환
                    const res = await fetch('api/student/check_exists.php', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json'},
                        body: JSON.stringify({ school_id: parseInt(schoolId), student_id: studentId })
                    });
                    const json = await res.json();

                    if (json.success && json.data.IsRegistered) {
                        // 이름 일치 확인
                        if (json.data.StudentName !== studentName.trim()) {
                            throw new Error('이름이 일치하지 않습니다.');
                        }
                        // 설정 모드로 전환
                        currentMode = 'setup';
                        document.getElementById('student_name').disabled = true;
                        document.getElementById('passwordGroup').classList.remove('d-none');
                        document.getElementById('confirmGroup').classList.remove('d-none');
                        
                        document.getElementById('pwLabel').innerText = '새 비밀번호 (4~8자리)';
                        document.getElementById('submitBtn').innerText = '비밀번호 설정';
                        
                        document.getElementById('password').required = true;
                        document.getElementById('confirm_password').required = true;
                        
                    } else {
                        throw new Error('등록되지 않은 학번입니다.');
                    }
                }

            } catch (err) {
                errorMsg.innerText = err.message; errorMsg.style.display = 'block';
            } finally { btn.disabled = false; }
        }

        // 관리자 로그인 핸들러
        async function handleAdminLogin(e, type) {
            e.preventDefault();
            const form = e.target;
            const btn = form.querySelector('button');
            const errorMsg = document.getElementById('adError');
            const url = type === 'admin' ? 'api/login.php' : 'api/teacher-login.php';
            
            btn.disabled = true; errorMsg.style.display = 'none';
            try {
                const res = await fetch(url, { method: 'POST', body: new FormData(form) });
                const json = await res.json();
                if (json.success) window.location.href = json.data?.redirect || (type === 'admin' ? 'admin/dashboard.php' : 'teacher-curriculum.php');
                else throw new Error(json.message || '로그인 실패');
            } catch (err) {
                errorMsg.innerText = err.message; errorMsg.style.display = 'block';
            } finally { btn.disabled = false; }
        }
    </script>
</body>
</html>