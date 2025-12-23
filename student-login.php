<?php
// student-login.php - 학생 로그인
session_start();
require_once 'api/config.php';

// 이미 로그인한 경우
if (isset($_SESSION['student_id'])) {
    header('Location: student/subject-selection.php');
    exit;
}

// DB에서 학교 목록 가져오기
$schools = [];
try {
    $db = getDB();
    if ($db) {
        $stmt = $db->query("SELECT id, school_name FROM schools ORDER BY id");
        $schools = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    $schools = [
        ['id' => 1, 'school_name' => '우성고등학교']
    ];
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>학생 로그인 - 고교학점제 시스템</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f5f7fa;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            background: white;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 400px;
        }
        
        .header {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .header h1 {
            font-size: 24px;
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
        }
        
        .header p {
            color: #666;
            font-size: 14px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-size: 14px;
            font-weight: 500;
        }
        
        input, select {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid #e1e4e8;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.2s;
            background: #fff;
        }
        
        input:focus, select:focus {
            outline: none;
            border-color: #4285f4;
            box-shadow: 0 0 0 3px rgba(66, 133, 244, 0.1);
        }
        
        .password-group {
            display: none;
        }
        
        .password-group.show {
            display: block;
        }
        
        .btn {
            width: 100%;
            padding: 12px;
            background: #4285f4;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            transition: background 0.2s;
        }
        
        .btn:hover {
            background: #3367d6;
        }
        
        .btn:active {
            transform: translateY(1px);
        }
        
        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            display: none;
        }
        
        .alert.show {
            display: block;
        }
        
        .alert-error {
            background: #fee;
            color: #c33;
            border: 1px solid #fcc;
        }
        
        .alert-info {
            background: #e3f2fd;
            color: #1976d2;
            border: 1px solid #bbdefb;
        }
        
        .alert-success {
            background: #e8f5e9;
            color: #2e7d32;
            border: 1px solid #c8e6c9;
        }
        
        .helper-text {
            font-size: 12px;
            color: #666;
            margin-top: 8px;
            text-align: center;
        }
        
        .links {
            text-align: center;
            margin-top: 24px;
            padding-top: 24px;
            border-top: 1px solid #e1e4e8;
        }
        
        .links a {
            color: #4285f4;
            text-decoration: none;
            font-size: 14px;
        }
        
        .links a:hover {
            text-decoration: underline;
        }
        
        .loading {
            display: none;
            text-align: center;
            padding: 40px;
        }
        
        .loading.show {
            display: block;
        }
        
        .spinner {
            border: 3px solid #f3f3f3;
            border-top: 3px solid #4285f4;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 0 auto;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        #loginForm.hide {
            display: none;
        }
        
        /* 비밀번호 설정 모드 */
        .password-setup-mode .password-group {
            display: block;
        }
        
        .password-setup-mode #confirmPasswordGroup {
            display: block;
        }
        
        #confirmPasswordGroup {
            display: none;
        }
        
        .password-setup-info {
            background: #f0f7ff;
            border: 1px solid #d0e3ff;
            border-radius: 8px;
            padding: 12px;
            margin-bottom: 20px;
            font-size: 13px;
            color: #1a73e8;
            display: none;
        }
        
        .password-setup-mode .password-setup-info {
            display: block;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>학생 로그인</h1>
            <p>고교학점제 과목선택 시스템</p>
        </div>
        
        <div id="alertBox" class="alert"></div>
        
        <form id="loginForm">
            <div class="form-group">
                <label for="school_id">학교</label>
                <select id="school_id" name="school_id" required>
                    <option value="">학교를 선택하세요</option>
                    <?php foreach ($schools as $school): ?>
                        <option value="<?php echo $school['id']; ?>">
                            <?php echo htmlspecialchars($school['school_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="student_id">학번</label>
                <input type="text" id="student_id" name="student_id" 
                       placeholder="예: 10101" maxlength="5" required>
            </div>
            
            <div class="form-group" id="nameGroup">
                <label for="student_name">이름</label>
                <input type="text" id="student_name" name="student_name" 
                       placeholder="실명을 입력하세요" required>
            </div>
            
            <div class="password-setup-info" id="passwordSetupInfo">
                새로운 비밀번호를 설정해주세요. (4~8자리)
            </div>
            
            <div class="form-group password-group" id="passwordGroup">
                <label for="password">비밀번호</label>
                <input type="password" id="password" name="password" 
                       placeholder="비밀번호를 입력하세요">
            </div>
            
            <div class="form-group" id="confirmPasswordGroup">
                <label for="confirm_password">비밀번호 확인</label>
                <input type="password" id="confirm_password" name="confirm_password" 
                       placeholder="비밀번호를 다시 입력하세요">
            </div>
            
            <button type="submit" class="btn" id="submitBtn">로그인</button>
            
            <p class="helper-text">
                처음 로그인하는 학생은 학번과 이름을 입력하세요
            </p>
        </form>
        
        <div class="loading" id="loading">
            <div class="spinner"></div>
            <p style="margin-top: 16px; color: #666;">처리 중...</p>
        </div>
        
        <div class="links">
            <a href="admin/">교직원 로그인</a>
        </div>
    </div>

    <script>
        const form = document.getElementById('loginForm');
        const schoolSelect = document.getElementById('school_id');
        const studentIdInput = document.getElementById('student_id');
        const nameGroup = document.getElementById('nameGroup');
        const nameInput = document.getElementById('student_name');
        const passwordGroup = document.getElementById('passwordGroup');
        const passwordInput = document.getElementById('password');
        const confirmPasswordGroup = document.getElementById('confirmPasswordGroup');
        const confirmPasswordInput = document.getElementById('confirm_password');
        const submitBtn = document.getElementById('submitBtn');
        const alertBox = document.getElementById('alertBox');
        const loadingDiv = document.getElementById('loading');
        const passwordSetupInfo = document.getElementById('passwordSetupInfo');
        
        let currentMode = 'initial'; // initial, login, setup
        let studentData = null;
        
        // 학번 입력 시 실시간 체크
        studentIdInput.addEventListener('input', async function() {
            const schoolId = schoolSelect.value;
            const studentId = this.value;
            
            if (!schoolId || studentId.length !== 5) {
                resetToInitialMode();
                return;
            }
            
            try {
                const response = await fetch('api/student/check_exists.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        school_id: parseInt(schoolId),
                        student_id: studentId
                    })
                });
                
                const data = await response.json();
                
                if (data.success && data.data.IsRegistered && data.data.HasPassword) {
                    // 비밀번호가 있는 기존 학생 - 로그인 모드
                    switchToLoginMode(data.data.StudentName);
                } else {
                    // 신규 또는 비밀번호 없는 학생 - 초기 모드 유지
                    resetToInitialMode();
                }
            } catch (error) {
                console.error('Error:', error);
            }
        });
        
        // 학교 변경 시 리셋
        schoolSelect.addEventListener('change', function() {
            studentIdInput.value = '';
            resetToInitialMode();
        });
        
        // 폼 제출
        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            hideAlert();
            
            const schoolId = schoolSelect.value;
            const studentId = studentIdInput.value;
            const studentName = nameInput.value;
            const password = passwordInput.value;
            const confirmPassword = confirmPasswordInput.value;
            
            if (!schoolId || !studentId) {
                showAlert('학교와 학번을 입력해주세요.', 'error');
                return;
            }
            
            showLoading(true);
            
            try {
                if (currentMode === 'login') {
                    // 로그인 처리
                    const response = await fetch('api/student/login.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            school_id: parseInt(schoolId),
                            student_id: studentId,
                            password: password
                        })
                    });
                    
                    const data = await response.json();
                    
                    if (data.success) {
                        showAlert('로그인 성공! 잠시 후 이동합니다.', 'success');
                        setTimeout(() => {
                            window.location.href = 'student/subject-selection.php';
                        }, 1000);
                    } else {
                        showAlert(data.message || '로그인에 실패했습니다.', 'error');
                    }
                    
                } else if (currentMode === 'setup') {
                    // 비밀번호 설정
                    if (password !== confirmPassword) {
                        showAlert('비밀번호가 일치하지 않습니다.', 'error');
                        showLoading(false);
                        return;
                    }
                    
                    if (password.length < 4 || password.length > 8) {
                        showAlert('비밀번호는 4~8자리로 설정해주세요.', 'error');
                        showLoading(false);
                        return;
                    }
                    
                    const response = await fetch('api/student/setup_password.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            school_id: parseInt(schoolId),
                            student_id: studentId,
                            name: studentName,
                            password: password
                        })
                    });
                    
                    const data = await response.json();
                    
                    if (data.success) {
                        // 비밀번호 설정 후 자동 로그인
                        const loginResponse = await fetch('api/student/login.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({
                                school_id: parseInt(schoolId),
                                student_id: studentId,
                                password: password
                            })
                        });
                        
                        const loginData = await loginResponse.json();
                        
                        if (loginData.success) {
                            showAlert('등록 완료! 잠시 후 이동합니다.', 'success');
                            setTimeout(() => {
                                window.location.href = 'student/subject-selection.php';
                            }, 1000);
                        }
                    } else {
                        showAlert(data.message || '비밀번호 설정에 실패했습니다.', 'error');
                    }
                    
                } else {
                    // 초기 모드 - 학생 확인
                    const response = await fetch('api/student/check_exists.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            school_id: parseInt(schoolId),
                            student_id: studentId
                        })
                    });
                    
                    const data = await response.json();
                    
                    if (data.success && data.data.IsRegistered) {
                        // 등록된 학생
                        if (data.data.StudentName !== studentName.trim()) {
                            showAlert('이름이 일치하지 않습니다.', 'error');
                        } else if (!data.data.HasPassword) {
                            // 비밀번호 설정 모드로 전환
                            switchToSetupMode();
                            showAlert('비밀번호를 설정해주세요.', 'info');
                        } else {
                            // 이미 비밀번호가 있음
                            switchToLoginMode(studentName);
                            showAlert('비밀번호를 입력해주세요.', 'info');
                        }
                    } else {
                        // 미등록 학생
                        showAlert('등록되지 않은 학번입니다. 담임선생님께 문의하세요.', 'error');
                    }
                }
            } catch (error) {
                console.error('Error:', error);
                showAlert('서버 연결에 실패했습니다.', 'error');
            } finally {
                showLoading(false);
            }
        });
        
        // 초기 모드로 리셋
        function resetToInitialMode() {
            currentMode = 'initial';
            form.classList.remove('password-setup-mode');
            
            nameGroup.style.display = 'block';
            nameInput.required = true;
            nameInput.value = '';
            nameInput.disabled = false;
            
            passwordGroup.classList.remove('show');
            passwordInput.required = false;
            passwordInput.value = '';
            
            confirmPasswordGroup.style.display = 'none';
            confirmPasswordInput.required = false;
            confirmPasswordInput.value = '';
            
            submitBtn.textContent = '로그인';
        }
        
        // 로그인 모드로 전환
        function switchToLoginMode(studentName) {
            currentMode = 'login';
            form.classList.remove('password-setup-mode');
            
            nameGroup.style.display = 'none';
            nameInput.required = false;
            
            passwordGroup.classList.add('show');
            passwordInput.required = true;
            passwordInput.placeholder = '비밀번호를 입력하세요';
            
            submitBtn.textContent = '로그인';
        }
        
        // 비밀번호 설정 모드로 전환
        function switchToSetupMode() {
            currentMode = 'setup';
            form.classList.add('password-setup-mode');
            
            nameInput.disabled = true;
            
            passwordGroup.classList.add('show');
            passwordInput.required = true;
            passwordInput.placeholder = '새 비밀번호 (4~8자리)';
            
            confirmPasswordGroup.style.display = 'block';
            confirmPasswordInput.required = true;
            
            submitBtn.textContent = '비밀번호 설정';
        }
        
        // 알림 표시
        function showAlert(message, type) {
            alertBox.textContent = message;
            alertBox.className = `alert alert-${type} show`;
        }
        
        // 알림 숨기기
        function hideAlert() {
            alertBox.className = 'alert';
        }
        
        // 로딩 표시
        function showLoading(show) {
            if (show) {
                form.classList.add('hide');
                loadingDiv.classList.add('show');
            } else {
                form.classList.remove('hide');
                loadingDiv.classList.remove('show');
            }
        }
    </script>
</body>
</html>