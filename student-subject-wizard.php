<?php
/* 
 * ========================================
 * 파일 위치: /highschool-credit-system/student-subject-wizard.php
 * 
 * 설명: 학생용 간단한 과목 선택 (깔끔한 디자인)
 * ========================================
 */

// 오류 표시
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

// config.php 경로
if (file_exists('api/config.php')) {
    require_once 'api/config.php';
} else {
    die('설정 파일을 찾을 수 없습니다.');
}

// 학생 로그인 확인
if (!isset($_SESSION['student_id'])) {
    header('Location: student-login.php');
    exit;
}

$student_db_id = $_SESSION['student_id']; // DB의 숫자 ID
$school_id = $_SESSION['school_id'];
$student_name = $_SESSION['student_name'] ?? '학생';

// DB에서 실제 학번 조회
$db = getDB();
$stmt = $db->prepare("SELECT student_id FROM hs_students WHERE id = ? LIMIT 1");
$stmt->execute([$student_db_id]);
$student = $stmt->fetch();

if (!$student) {
    die('학생 정보를 찾을 수 없습니다.');
}

$student_id = $student['student_id']; // 실제 학번 (문자열 "10101")
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>과목 선택 - 고교학점제</title>
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Apple SD Gothic Neo', sans-serif;
            background: #f5f5f5;
            color: #333;
            line-height: 1.6;
        }
        
        .container {
            max-width: 900px;
            margin: 0 auto;
            padding: 20px;
        }
        
        /* 상단 경고 */
        .warning-banner {
            background: #fff;
            border-left: 4px solid #ff9800;
            padding: 15px 20px;
            margin-bottom: 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        .warning-banner strong {
            color: #ff9800;
        }
        
        /* 헤더 */
        .header {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            text-align: center;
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
        
        /* 카드 */
        .card {
            background: white;
            border-radius: 8px;
            padding: 30px;
            margin-bottom: 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        /* 단계 표시 */
        .steps {
            display: flex;
            justify-content: space-between;
            margin-bottom: 40px;
            position: relative;
        }
        
        .steps::before {
            content: '';
            position: absolute;
            top: 20px;
            left: 40px;
            right: 40px;
            height: 2px;
            background: #e0e0e0;
            z-index: 0;
        }
        
        .step {
            position: relative;
            text-align: center;
            flex: 1;
            z-index: 1;
        }
        
        .step-circle {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: white;
            border: 2px solid #e0e0e0;
            color: #999;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 8px;
            font-weight: 600;
            font-size: 16px;
        }
        
        .step.active .step-circle {
            background: #333;
            border-color: #333;
            color: white;
        }
        
        .step.completed .step-circle {
            background: #4caf50;
            border-color: #4caf50;
            color: white;
        }
        
        .step-label {
            font-size: 12px;
            color: #999;
        }
        
        .step.active .step-label {
            color: #333;
            font-weight: 600;
        }
        
        /* 진행률 */
        .progress-section {
            margin-bottom: 30px;
        }
        
        .progress-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }
        
        .progress-header h3 {
            font-size: 16px;
            font-weight: 600;
        }
        
        .progress-header span {
            font-size: 14px;
            color: #666;
        }
        
        .progress-bar-container {
            height: 30px;
            background: #f0f0f0;
            border-radius: 15px;
            overflow: hidden;
        }
        
        .progress-bar {
            height: 100%;
            background: #333;
            transition: width 0.5s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 13px;
            font-weight: 600;
        }
        
        /* 통계 박스 */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .stat-box {
            background: #f8f8f8;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
        }
        
        .stat-value {
            font-size: 32px;
            font-weight: 700;
            color: #333;
            margin-bottom: 5px;
        }
        
        .stat-label {
            font-size: 13px;
            color: #666;
        }
        
        /* 메시지 박스 */
        .message-box {
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
        }
        
        .message-box.success {
            background: #e8f5e9;
            border: 1px solid #4caf50;
        }
        
        .message-box.warning {
            background: #fff3e0;
            border: 1px solid #ff9800;
        }
        
        .message-box.error {
            background: #ffebee;
            border: 1px solid #f44336;
        }
        
        .message-box h4 {
            font-size: 16px;
            margin-bottom: 10px;
            font-weight: 600;
        }
        
        .message-box ul {
            margin-left: 20px;
            margin-top: 10px;
        }
        
        .message-box li {
            margin-bottom: 5px;
        }
        
        /* 버튼 */
        .button-group {
            display: flex;
            gap: 10px;
            justify-content: center;
        }
        
        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-primary {
            background: #333;
            color: white;
        }
        
        .btn-primary:hover {
            background: #555;
        }
        
        .btn-secondary {
            background: white;
            color: #333;
            border: 1px solid #ddd;
        }
        
        .btn-secondary:hover {
            background: #f5f5f5;
        }
        
        .btn-success {
            background: #4caf50;
            color: white;
        }
        
        .btn-success:hover {
            background: #45a049;
        }
        
        /* 과목 선택 */
        .subject-list {
            margin-bottom: 20px;
        }
        
        .subject-item {
            background: #f8f8f8;
            padding: 15px;
            margin-bottom: 10px;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.2s;
            border: 2px solid transparent;
        }
        
        .subject-item:hover {
            background: #f0f0f0;
        }
        
        .subject-item.selected {
            background: #f5f5f5;
            border-color: #333;
        }
        
        /* 하단 링크 */
        .footer-links {
            text-align: center;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #e0e0e0;
        }
        
        .footer-links a {
            color: #666;
            text-decoration: none;
            margin: 0 15px;
            font-size: 14px;
        }
        
        .footer-links a:hover {
            color: #333;
        }
        
        /* 로딩 */
        .loading {
            text-align: center;
            padding: 40px;
            color: #999;
        }
        
        .spinner {
            border: 3px solid #f3f3f3;
            border-top: 3px solid #333;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 0 auto 15px;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        /* 숨김 */
        .hidden {
            display: none;
        }
    </style>
</head>
<body>
    <!-- 상단 경고 -->
    <div class="warning-banner">
        ⚠️ <strong>참고용 정보</strong> - 이 화면의 졸업 요건 정보는 참고용입니다. 최종 확인은 반드시 교무부에서 받으세요.
    </div>

    <div class="container">
        <!-- 헤더 -->
        <div class="header">
            <h1>📚 과목 선택</h1>
            <p><?php echo htmlspecialchars($student_name); ?>님의 졸업 준비 현황</p>
        </div>

        <!-- 메인 카드 -->
        <div class="card">
            <!-- 단계 표시 -->
            <div class="steps">
                <div class="step active" id="step1">
                    <div class="step-circle">1</div>
                    <div class="step-label">현황 확인</div>
                </div>
                <div class="step" id="step2">
                    <div class="step-circle">2</div>
                    <div class="step-label">과목 선택</div>
                </div>
                <div class="step" id="step3">
                    <div class="step-circle">3</div>
                    <div class="step-label">최종 확인</div>
                </div>
            </div>

            <!-- STEP 1: 현황 확인 -->
            <div id="stepContent1" class="step-content">
                <div class="progress-section">
                    <div class="progress-header">
                        <h3>졸업 진행률</h3>
                        <span id="progressText">확인 중...</span>
                    </div>
                    <div class="progress-bar-container">
                        <div class="progress-bar" id="progressBar" style="width: 0%">0%</div>
                    </div>
                </div>

                <div class="stats-grid">
                    <div class="stat-box">
                        <div class="stat-value" id="earnedCredits">-</div>
                        <div class="stat-label">완료한 학점</div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-value" id="remainingCredits">-</div>
                        <div class="stat-label">남은 학점</div>
                    </div>
                </div>

                <div id="statusMessage">
                    <div class="loading">
                        <div class="spinner"></div>
                        <p>졸업 현황을 확인하고 있습니다...</p>
                    </div>
                </div>

                <div class="button-group hidden" id="step1Buttons">
                    <button class="btn btn-primary" onclick="goToStep(2)">다음 단계 →</button>
                </div>
            </div>

            <!-- STEP 2: 과목 선택 -->
            <div id="stepContent2" class="step-content hidden">
                <h3 style="margin-bottom: 20px;">부족한 과목 선택</h3>
                
                <div id="insufficientAreas"></div>
                <div id="subjectSelection"></div>

                <div class="button-group">
                    <button class="btn btn-secondary" onclick="goToStep(1)">← 이전</button>
                    <button class="btn btn-primary" onclick="goToStep(3)">다음 단계 →</button>
                </div>
            </div>

            <!-- STEP 3: 최종 확인 -->
            <div id="stepContent3" class="step-content hidden">
                <h3 style="margin-bottom: 20px;">선택 내용 확인</h3>
                
                <div id="selectedSummary"></div>

                <div class="message-box warning" style="margin-top: 20px;">
                    <p><strong>안내:</strong> 저장 후에도 담당 선생님 승인 전까지 수정할 수 있습니다.</p>
                </div>

                <div class="button-group">
                    <button class="btn btn-secondary" onclick="goToStep(2)">← 이전</button>
                    <button class="btn btn-success" onclick="saveSelection()">💾 저장하기</button>
                </div>
            </div>
        </div>

        <!-- 하단 링크 -->
        <div class="footer-links">
            <a href="index.php">홈으로</a>
            <a href="student-login.php?logout=1">로그아웃</a>
        </div>
    </div>

    <script>
        // 전역 변수
        const studentId = <?php echo json_encode($student_id); ?>;
        const schoolId = <?php echo json_encode($school_id); ?>;
        let graduationData = null;
        let selectedSubjects = [];

        // 페이지 로드
        document.addEventListener('DOMContentLoaded', function() {
            loadGraduationStatus();
        });

        // 졸업 현황 로드
        async function loadGraduationStatus() {
            try {
                // ✅ 간단한 상대 경로 사용
                const apiUrl = './api/graduation/check.php';
                const fullUrl = `${apiUrl}?student_id=${studentId}&school_id=${schoolId}`;
                
                console.log('API 호출:', fullUrl);
                console.log('studentId:', studentId);
                console.log('schoolId:', schoolId);
                
                const response = await fetch(fullUrl);
                
                if (!response.ok) {
                    throw new Error(`HTTP 오류: ${response.status}`);
                }
                
                const data = await response.json();

                if (data.success) {
                    graduationData = data.data;
                    updateStep1UI();
                } else {
                    showError('졸업 현황을 불러오는데 실패했습니다: ' + (data.message || '알 수 없는 오류'));
                }
            } catch (error) {
                console.error('졸업 현황 로드 오류:', error);
                showError('서버 연결에 실패했습니다. 잠시 후 다시 시도해주세요.');
            }
        }

        // STEP 1 UI 업데이트
        function updateStep1UI() {
            const earned = graduationData.total_credits.earned;
            const required = graduationData.total_credits.required;
            const remaining = graduationData.total_credits.shortage;
            const percentage = graduationData.total_credits.percentage;

            // 진행률
            document.getElementById('progressBar').style.width = percentage + '%';
            document.getElementById('progressBar').textContent = Math.round(percentage) + '%';
            document.getElementById('progressText').textContent = `${earned} / ${required} 학점`;
            
            document.getElementById('earnedCredits').textContent = earned;
            document.getElementById('remainingCredits').textContent = remaining;

            // 상태 메시지
            const statusDiv = document.getElementById('statusMessage');
            let messageClass = 'error';
            let messageTitle = '과목 선택 필요';
            let messageText = '';

            if (graduationData.status === 'ready') {
                messageClass = 'success';
                messageTitle = '✅ 축하합니다!';
                messageText = '<p>졸업 요건을 모두 충족했습니다!</p>';
            } else if (graduationData.status === 'warning') {
                messageClass = 'warning';
                messageTitle = '⚠️ 조금만 더!';
                messageText = '<p>거의 다 왔습니다. 아래 과목을 더 선택해주세요:</p><ul>';
                graduationData.issues.forEach(issue => {
                    messageText += `<li>${issue}</li>`;
                });
                messageText += '</ul>';
            } else {
                messageClass = 'error';
                messageTitle = '❌ 과목 선택이 필요합니다';
                messageText = '<p>졸업을 위해 아래 과목을 선택해주세요:</p><ul>';
                graduationData.issues.forEach(issue => {
                    messageText += `<li>${issue}</li>`;
                });
                messageText += '</ul>';
            }

            statusDiv.innerHTML = `<div class="message-box ${messageClass}"><h4>${messageTitle}</h4>${messageText}</div>`;
            
            // 버튼 표시
            document.getElementById('step1Buttons').classList.remove('hidden');
        }

        // 단계 이동
        function goToStep(step) {
            // 모든 단계 숨기기
            for (let i = 1; i <= 3; i++) {
                document.getElementById(`stepContent${i}`).classList.add('hidden');
                const stepEl = document.getElementById(`step${i}`);
                stepEl.classList.remove('active', 'completed');
                
                if (i < step) {
                    stepEl.classList.add('completed');
                } else if (i === step) {
                    stepEl.classList.add('active');
                }
            }

            // 해당 단계 표시
            document.getElementById(`stepContent${step}`).classList.remove('hidden');
            window.scrollTo({ top: 0, behavior: 'smooth' });

            // STEP 2 로드
            if (step === 2) {
                loadSubjectSelection();
            }

            // STEP 3 로드
            if (step === 3) {
                showSummary();
            }
        }

        // 과목 선택 로드
        function loadSubjectSelection() {
            const insufficientDiv = document.getElementById('insufficientAreas');
            
            if (!graduationData || !graduationData.area_credits) {
                insufficientDiv.innerHTML = '<div class="message-box error"><p>데이터를 불러올 수 없습니다.</p></div>';
                return;
            }

            const insufficient = graduationData.area_credits.filter(area => area.status === 'insufficient');
            
            if (insufficient.length === 0) {
                insufficientDiv.innerHTML = '<div class="message-box success"><p>✅ 모든 교과군의 학점을 충족했습니다!</p></div>';
                return;
            }

            let html = '<div class="message-box warning">';
            html += '<h4>📌 선택해야 할 과목</h4><ul>';
            insufficient.forEach(area => {
                html += `<li><strong>${area.name}</strong>: ${area.shortage}학점 부족</li>`;
            });
            html += '</ul></div>';

            insufficientDiv.innerHTML = html;

            // TODO: 실제 과목 목록
            document.getElementById('subjectSelection').innerHTML = `
                <p style="text-align: center; color: #999; padding: 40px;">
                    과목 목록 기능은 곧 추가됩니다.
                </p>
            `;
        }

        // 최종 요약
        function showSummary() {
            const summaryDiv = document.getElementById('selectedSummary');
            
            if (selectedSubjects.length === 0) {
                summaryDiv.innerHTML = '<div class="message-box warning"><p>⚠️ 선택한 과목이 없습니다.</p></div>';
                return;
            }

            // TODO: 선택한 과목 표시
            summaryDiv.innerHTML = '<div class="message-box success"><p>선택한 과목이 표시됩니다.</p></div>';
        }

        // 저장
        function saveSelection() {
            alert('저장 기능은 곧 추가됩니다.');
        }

        // 오류 표시
        function showError(message) {
            document.getElementById('statusMessage').innerHTML = `
                <div class="message-box error">
                    <h4>❌ 오류 발생</h4>
                    <p>${message}</p>
                    <button class="btn btn-primary" onclick="location.reload()" style="margin-top: 15px;">
                        🔄 다시 시도
                    </button>
                </div>
            `;
            document.getElementById('step1Buttons').classList.remove('hidden');
        }
    </script>
</body>
</html>