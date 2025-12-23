<?php
// admin/index.php - 관리자/담임 선택 페이지
session_start();

// 이미 로그인한 경우
if (isset($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
} elseif (isset($_SESSION['teacher_id'])) {
    header('Location: teacher-curriculum.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>교직원 로그인 - 고교학점제 시스템</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: #f8f9fa;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-container {
            max-width: 900px;
            width: 100%;
            padding: 20px;
        }
        .header-section {
            text-align: center;
            margin-bottom: 40px;
        }
        .header-section h2 {
            color: #333;
            font-weight: 700;
        }
        .header-section p {
            color: #6c757d;
        }
        .login-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 30px;
        }
        .login-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            padding: 40px 30px;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .login-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }
        .login-card h4 {
            margin-bottom: 25px;
            color: #333;
            font-weight: 600;
        }
        .icon-box {
            width: 80px;
            height: 80px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
            font-size: 2.5rem;
        }
        .admin-icon {
            background: #e3f2fd;
            color: #1976d2;
        }
        .teacher-icon {
            background: #f3e5f5;
            color: #7b1fa2;
        }
        .form-control:focus {
            border-color: #dee2e6;
            box-shadow: 0 0 0 0.2rem rgba(0,123,255,.1);
        }
        .btn-admin {
            background: #1976d2;
            color: white;
            border: none;
            padding: 12px;
            font-weight: 600;
        }
        .btn-admin:hover {
            background: #1565c0;
            color: white;
        }
        .btn-teacher {
            background: #7b1fa2;
            color: white;
            border: none;
            padding: 12px;
            font-weight: 600;
        }
        .btn-teacher:hover {
            background: #6a1b9a;
            color: white;
        }
        .back-link {
            text-align: center;
            margin-top: 30px;
        }
        .back-link a {
            color: #6c757d;
            text-decoration: none;
        }
        .back-link a:hover {
            color: #495057;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="header-section">
            <h2>교직원 로그인</h2>
            <p>관리자 또는 담임교사로 로그인하세요</p>
        </div>
        
        <div class="login-cards">
            <!-- 관리자 로그인 -->
            <div class="login-card">
                <div class="icon-box admin-icon">
                    <i class="bi bi-person-gear"></i>
                </div>
                <h4 class="text-center">교육과정 관리자</h4>
                
                <form action="../admin-login.php" method="POST">
                    <input type="hidden" name="login_type" value="admin">
                    
                    <div class="mb-3">
                        <label class="form-label">관리자 ID</label>
                        <input type="text" class="form-control" name="username" required>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label">비밀번호</label>
                        <input type="password" class="form-control" name="password" required>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" class="btn btn-admin">
                            <i class="bi bi-box-arrow-in-right"></i> 관리자 로그인
                        </button>
                    </div>
                </form>
                
                <div class="text-center mt-3 text-muted">
                    <small>교육과정 설정, 과목 관리</small>
                </div>
            </div>
            
            <!-- 담임교사 로그인 -->
            <div class="login-card">
                <div class="icon-box teacher-icon">
                    <i class="bi bi-person-check"></i>
                </div>
                <h4 class="text-center">담임교사</h4>
                
                <form action="teacher-login.php" method="POST">
                    <input type="hidden" name="login_type" value="teacher">
                    
                    <div class="mb-3">
                        <label class="form-label">교직원 번호</label>
                        <input type="text" class="form-control" name="teacher_id" required>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label">비밀번호</label>
                        <input type="password" class="form-control" name="password" required>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" class="btn btn-teacher">
                            <i class="bi bi-box-arrow-in-right"></i> 담임 로그인
                        </button>
                    </div>
                </form>
                
                <div class="text-center mt-3 text-muted">
                    <small>학급 학생 과목선택 확인</small>
                </div>
            </div>
        </div>
        
        <div class="back-link">
            <a href="../">
                <i class="bi bi-arrow-left"></i> 학생 로그인으로 돌아가기
            </a>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>