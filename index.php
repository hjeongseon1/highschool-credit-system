<?php
// index.php - 메인 페이지
session_start();

// 이미 로그인한 경우 리다이렉트
if (isset($_SESSION['admin_id'])) {
    header('Location: admin/dashboard.php');
    exit;
} elseif (isset($_SESSION['student_id'])) {
    header('Location: student/subject-selection.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>고교학점제 시스템</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .container {
            background: white;
            padding: 60px 40px;
            border-radius: 16px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            text-align: center;
            max-width: 500px;
            width: 100%;
            animation: fadeInUp 0.6s ease-out;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .logo {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 20px;
            margin: 0 auto 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 36px;
            color: white;
        }
        
        h1 {
            font-size: 32px;
            color: #333;
            margin-bottom: 12px;
            font-weight: 700;
        }
        
        .subtitle {
            color: #666;
            margin-bottom: 48px;
            font-size: 16px;
        }
        
        .buttons {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }
        
        .btn {
            padding: 18px 32px;
            border-radius: 12px;
            text-decoration: none;
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
            position: relative;
            overflow: hidden;
        }
        
        .btn::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }
        
        .btn:hover::before {
            width: 300px;
            height: 300px;
        }
        
        .btn-student {
            background: #4285f4;
            color: white;
            box-shadow: 0 4px 15px rgba(66, 133, 244, 0.3);
        }
        
        .btn-student:hover {
            background: #3367d6;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(66, 133, 244, 0.4);
        }
        
        .btn-student:active {
            transform: translateY(0);
        }
        
        .btn-admin {
            background: #34a853;
            color: white;
            box-shadow: 0 4px 15px rgba(52, 168, 83, 0.3);
        }
        
        .btn-admin:hover {
            background: #2d8e47;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(52, 168, 83, 0.4);
        }
        
        .btn-admin:active {
            transform: translateY(0);
        }
        
        .btn-icon {
            margin-right: 8px;
            font-size: 18px;
        }
        
        .footer {
            margin-top: 48px;
            padding-top: 24px;
            border-top: 1px solid #e1e4e8;
            color: #999;
            font-size: 14px;
        }
        
        .info-section {
            margin-top: 32px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
            font-size: 14px;
            color: #666;
            text-align: left;
        }
        
        .info-section h3 {
            font-size: 16px;
            color: #333;
            margin-bottom: 12px;
            font-weight: 600;
        }
        
        .info-section ul {
            list-style: none;
            padding: 0;
        }
        
        .info-section li {
            padding: 8px 0;
            border-bottom: 1px solid #e1e4e8;
        }
        
        .info-section li:last-child {
            border-bottom: none;
        }
        
        .info-section li::before {
            content: "✓";
            color: #34a853;
            font-weight: bold;
            margin-right: 8px;
        }
        
        @media (max-width: 480px) {
            .container {
                padding: 40px 24px;
            }
            
            h1 {
                font-size: 26px;
            }
            
            .btn {
                padding: 16px 24px;
                font-size: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">🎓</div>
        <h1>고교학점제 시스템</h1>
        <p class="subtitle">과목선택 및 관리 시스템</p>
        
        <div class="buttons">
            <a href="student-login.php" class="btn btn-student">
                <span class="btn-icon">👨‍🎓</span>
                학생 로그인
            </a>
            <a href="admin-login.php" class="btn btn-admin">
                <span class="btn-icon">👨‍🏫</span>
                교사/관리자 로그인
            </a>
        </div>
        
        <div class="info-section">
            <h3>시스템 주요 기능</h3>
            <ul>
                <li>학생 과목선택 및 제출</li>
                <li>실시간 선택 현황 확인</li>
                <li>교사 승인 및 관리</li>
                <li>통계 및 분석 리포트</li>
            </ul>
        </div>
        
        <div class="footer">
            © 2025 고교학점제 시스템. All rights reserved.
        </div>
    </div>
</body>
</html>