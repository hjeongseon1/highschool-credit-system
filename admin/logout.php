<?php
// admin/logout.php
session_start();

// 세션 정보 저장 (로그아웃 전)
$school_name = $_SESSION['school_name'] ?? '학교';
$username = $_SESSION['username'] ?? '관리자';

// 세션 파괴
session_destroy();
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>로그아웃 - 고교학점제 시스템</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Malgun Gothic', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .logout-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            padding: 40px;
            max-width: 500px;
            width: 90%;
            text-align: center;
        }
        
        .logout-icon {
            font-size: 64px;
            margin-bottom: 20px;
            color: #667eea;
        }
        
        .logout-title {
            font-size: 24px;
            color: #333;
            margin-bottom: 10px;
        }
        
        .logout-message {
            color: #666;
            margin-bottom: 20px;
            line-height: 1.6;
        }
        
        .user-info {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
            border-left: 4px solid #667eea;
        }
        
        .user-info h3 {
            color: #333;
            margin-bottom: 5px;
        }
        
        .user-info p {
            color: #666;
            font-size: 14px;
        }
        
        .btn-group {
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
            text-decoration: none;
            transition: all 0.3s;
            display: inline-block;
        }
        
        .btn-primary {
            background: #667eea;
            color: white;
        }
        
        .btn-primary:hover {
            background: #5a6fd8;
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }
        
        .countdown {
            margin-top: 30px;
            padding: 15px;
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 8px;
            color: #856404;
        }
        
        .countdown-number {
            font-size: 20px;
            font-weight: bold;
            color: #667eea;
        }
        
        .footer {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #eee;
            color: #999;
            font-size: 14px;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .logout-container {
            animation: fadeIn 0.6s ease;
        }
    </style>
</head>
<body>
    <div class="logout-container">
        <div class="logout-icon">👋</div>
        <h1 class="logout-title">로그아웃 완료</h1>
        <p class="logout-message">
            고교학점제 시스템에서 안전하게 로그아웃되었습니다.<br>
            이용해주셔서 감사합니다.
        </p>
        
        <div class="user-info">
            <h3><?php echo htmlspecialchars($school_name); ?></h3>
            <p><?php echo htmlspecialchars($username); ?> 님이 로그아웃하셨습니다.</p>
            <p><small>로그아웃 시간: <?php echo date('Y-m-d H:i:s'); ?></small></p>
        </div>
        
        <div class="btn-group">
            <a href="login.php" class="btn btn-primary">🔐 다시 로그인</a>
            <a href="../index.php" class="btn btn-secondary">🏠 메인으로</a>
        </div>
        
        <div class="countdown">
            <div>
                <span class="countdown-number" id="countdown">10</span>초 후 자동으로 메인 페이지로 이동합니다.
            </div>
            <div style="margin-top: 10px;">
                <button onclick="cancelRedirect()" style="background: none; border: none; color: #667eea; cursor: pointer; text-decoration: underline;">
                    자동 이동 취소
                </button>
            </div>
        </div>
        
        <div class="footer">
            <p>보안을 위해 브라우저를 완전히 종료하는 것을 권장합니다.</p>
            <p><small>&copy; 2024 고교학점제 과목선택 시스템</small></p>
        </div>
    </div>
    
    <script>
        let countdown = 10;
        let redirectTimer = null;
        
        // 페이지 로드 시 카운트다운 시작
        window.onload = function() {
            startCountdown();
        };
        
        // 카운트다운 시작
        function startCountdown() {
            redirectTimer = setInterval(() => {
                countdown--;
                document.getElementById('countdown').textContent = countdown;
                
                if (countdown <= 0) {
                    clearInterval(redirectTimer);
                    window.location.href = '../index.php';
                }
            }, 1000);
        }
        
        // 자동 이동 취소
        function cancelRedirect() {
            if (redirectTimer) {
                clearInterval(redirectTimer);
                redirectTimer = null;
                
                const countdownDiv = document.querySelector('.countdown');
                countdownDiv.innerHTML = `
                    <div style="color: #28a745;">
                        ✅ 자동 이동이 취소되었습니다.
                    </div>
                `;
            }
        }
        
        // 브라우저 뒤로가기 방지
        window.history.pushState(null, null, window.location.href);
        window.onpopstate = function () {
            window.history.pushState(null, null, window.location.href);
        };
        
        // 페이지를 떠날 때 확인 (선택사항)
        window.onbeforeunload = function(e) {
            // 특별한 경우가 아니면 주석 처리
            // return '정말로 페이지를 떠나시겠습니까?';
        };
    </script>
</body>
</html>