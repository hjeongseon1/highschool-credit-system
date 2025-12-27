<?php
// includes/header.php - 정리된 공통 헤더
if (!isset($_SESSION)) {
    session_start();
}

// 세션에서 값 가져오기 (하드코딩 제거)
$school_name = $_SESSION['school_name'] ?? '';
$username = $_SESSION['username'] ?? '';

// 학교명이나 사용자명이 없으면 에러 처리
if (empty($school_name) || empty($username)) {
    // 로그인 페이지로 리디렉션 또는 에러 표시
    header('Location: ../index.php?error=session_expired');
    exit();
}

$current_page = basename($_SERVER['PHP_SELF']);

// 현재 페이지에 따른 활성 상태 설정
function isActive($page) {
    global $current_page;
    return $current_page === $page ? 'active' : '';
}

// 드롭다운 활성 상태 체크
function isDropdownActive($pages) {
    global $current_page;
    return in_array($current_page, $pages) ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?? '고교학점제 과목선택 시스템' ?> - <?= htmlspecialchars($school_name) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .navbar-brand {
            font-weight: bold;
            font-size: 2.1rem;
            background: linear-gradient(45deg, #fff, #f8f9fa);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-right: 3rem;
        }
        
        .navbar-nav .nav-link {
            font-weight: 500;
            padding: 1.5rem 1.25rem !important;
            border-radius: 8px;
            margin: 0 4px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .navbar-nav .nav-link::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }
        
        .navbar-nav .nav-link:hover::before {
            left: 100%;
        }
        
        .navbar-nav .nav-link:hover {
            background-color: rgba(255,255,255,0.15);
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .navbar-nav .nav-link.active {
            background: linear-gradient(135deg, rgba(255,255,255,0.2), rgba(255,255,255,0.1));
            font-weight: 600;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .navbar-nav .nav-link i {
            margin-right: 8px;
            font-size: 1.1rem;
        }
        
        /* 드롭다운 스타일 */
        .dropdown-menu {
            border: none;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            border-radius: 12px;
            padding: 15px 0;
            margin-top: 8px;
            background: rgba(255,255,255,0.95);
            backdrop-filter: blur(10px);
            z-index: 9999 !important;
            min-width: 220px;
        }
        
        .dropdown-item {
            padding: 12px 25px;
            font-weight: 500;
            border-radius: 0;
            margin: 0;
            transition: all 0.2s ease;
            font-size: 1.05rem;
            line-height: 1.4;
        }
        
        .dropdown-item:hover {
            background: linear-gradient(135deg, #007bff, #0056b3);
            color: white;
        }
        
        .dropdown-toggle::after {
            margin-left: 8px;
            transition: transform 0.3s ease;
        }
        
        .dropdown.show .dropdown-toggle::after {
            transform: rotate(180deg);
        }
        
        .user-info {
            background: linear-gradient(135deg, rgba(255,255,255,0.15), rgba(255,255,255,0.05));
            border-radius: 25px;
            padding: 20px 18px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.1);
        }
        
        .alert-container {
            position: fixed;
            top: 130px;
            right: 20px;
            z-index: 9999;
            max-width: 400px;
        }
        
        body {
            padding-top: 120px;
        }
        
        /* 네비게이션 바 배경 */
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 20px rgba(0,0,0,0.1);
            z-index: 999999 !important;
            position: fixed !important;
        }
        
        /* 강제 z-index 설정 */
        .navbar .dropdown {
            position: relative !important;
            z-index: 999999 !important;
        }
        
        .navbar .dropdown-menu {
            position: absolute !important;
            z-index: 1000000 !important;
            display: none;
        }
        
        /* 페이지별 CSS 충돌 방지 */
        .navbar * {
            z-index: inherit !important;
        }
        
        .navbar .dropdown-menu.show {
            display: block !important;
            z-index: 1000000 !important;
            visibility: visible !important;
            opacity: 1 !important;
            transform: none !important;
        }
        
        /* curriculum.php, curriculum_admin.php 페이지 전용 강제 설정 */
        body.curriculum-page .navbar,
        body.curriculum-page .navbar .dropdown,
        body.curriculum-page .navbar .dropdown-menu {
            z-index: 1000000 !important;
        }
        
        body.curriculum-page .navbar .dropdown-menu.show {
            display: block !important;
            position: absolute !important;
        }
        
        /* 모바일 반응형 */
        @media (max-width: 991px) {
            .navbar-nav .nav-link {
                margin: 2px 0;
            }
            
            .dropdown-menu {
                box-shadow: none;
                background: rgba(255,255,255,0.1);
                backdrop-filter: none;
                z-index: 10000 !important;
            }
            
            .dropdown-item {
                color: rgba(255,255,255,0.9);
                margin: 1px 4px;
                padding: 20px 20px;
            }
            
            .dropdown-item:hover {
                background: rgba(255,255,255,0.2);
                color: white;
            }
        }
        
        /* 애니메이션 */
        @keyframes slideInDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .dropdown-menu.show {
            animation: slideInDown 0.3s ease;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top">
        <div class="container-fluid">
            <a class="navbar-brand" href="index.php">
                <i class="bi bi-mortarboard-fill"></i>
                <?= htmlspecialchars($school_name) ?>
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
<li class="nav-item dropdown">
    <a class="nav-link dropdown-toggle <?= isDropdownActive(['upload.php', 'hs_students.php', 'reports.php', 'student-subject-search.php']) ?>" 
       href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
        <i class="bi bi-database-fill"></i>데이터 관리
    </a>
    <ul class="dropdown-menu">
        <li>
            <a class="dropdown-item <?= isActive('upload.php') ?>" href="upload.php">
                데이터 업로드
            </a>
        </li>
        <li>
            <a class="dropdown-item <?= isActive('hs_students.php') ?>" href="hs_students.php">
                학생 관리
            </a>
        </li>
  
        <li><hr class="dropdown-divider"></li>
        
        <li>
            <a class="dropdown-item <?= isActive('graduation-check.php') ?>" href="graduation-check.php">
                <i class="bi bi-award-fill"></i> 졸업요건 검증
            </a>
        </li>
        <li>
            <a class="dropdown-item <?= isActive('graduation-monitor.php') ?>" href="graduation-monitor.php">
                <i class="bi bi-speedometer2"></i> 실시간 모니터링
            </a>
        </li>
    </ul>
                    
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle <?= isDropdownActive(['curriculum.php', 'subject-management.php', 'subject-credits.php', 'subject_desc_manager.php']) ?>" 
                           href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-book-fill"></i>교육과정 설정
                        </a>
                        <ul class="dropdown-menu">
                            <li>
                                <a class="dropdown-item <?= isActive('curriculum.php') ?>" href="curriculum.php">
                                    교육과정 설정
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item <?= isActive('subject-management.php') ?>" href="subject-management.php">
                                    과목 개설 관리
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item <?= isActive('subject-credits.php') ?>" href="subject-credits.php">
                                    과목 학점 관리
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item <?= isActive('subject_desc_manager.php') ?>" href="subject_desc_manager.php">
                                    과목 설명 관리
                                </a>
                            </li>
                        </ul>
                    </li>
                    
                    <li class="nav-item">
                        <a class="nav-link <?= isActive('curriculum_admin.php') ?>" href="curriculum_admin.php">
                            <i class="bi bi-gear-fill"></i>교육과정 데이터 관리
                        </a>
                    </li>
                </ul>
                
                <div class="navbar-nav">
                    <div class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle user-info" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle"></i>
                            <?= htmlspecialchars($username) ?>님
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <a class="dropdown-item text-danger" href="#" onclick="logout()">
                                    로그아웃
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </nav>
    
    <div id="alertContainer" class="alert-container"></div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // 로그아웃 함수
        function logout() {
            if (confirm('정말 로그아웃하시겠습니까?')) {
                fetch('logout.php')
                    .then(() => {
                        window.location.href = '../index.php';
                    })
                    .catch(() => {
                        window.location.href = '../index.php';
                    });
            }
        }
        
        // 알림 메시지 표시 함수 (모든 페이지에서 공통 사용)
        function showAlert(message, type = 'info', duration = 5000) {
            const alertTypes = {
                'success': 'alert-success',
                'warning': 'alert-warning', 
                'danger': 'alert-danger',
                'info': 'alert-info'
            };
            
            const alertClass = alertTypes[type] || 'alert-info';
            const icons = {
                'success': 'bi-check-circle-fill',
                'warning': 'bi-exclamation-triangle-fill',
                'danger': 'bi-x-circle-fill',
                'info': 'bi-info-circle-fill'
            };
            
            const icon = icons[type] || 'bi-info-circle-fill';
            
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert ${alertClass} alert-dismissible fade show`;
            alertDiv.innerHTML = `
                <i class="bi ${icon} me-2"></i>
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            
            const container = document.getElementById('alertContainer');
            container.appendChild(alertDiv);
            
            // 자동 제거
            setTimeout(() => {
                if (alertDiv && alertDiv.parentElement) {
                    const alert = new bootstrap.Alert(alertDiv);
                    alert.close();
                }
            }, duration);
        }
        
        // 페이지 로드 시 드롭다운 활성화 처리
        document.addEventListener('DOMContentLoaded', function() {
            // curriculum.php 또는 curriculum_admin.php 페이지인지 확인
            const isCurriculumPage = window.location.pathname.includes('curriculum.php') || 
                                   window.location.pathname.includes('curriculum_admin.php') ||
                                   window.location.pathname.includes('subject_desc_manager.php'); // 관리 페이지도 포함
            if (isCurriculumPage) {
                document.body.classList.add('curriculum-page');
                console.log('Curriculum 관련 페이지 감지됨 - 특별 드롭다운 처리 활성화');
            }
            
            // 현재 페이지에 해당하는 드롭다운 메뉴 활성화
            const currentPath = window.location.pathname;
            const currentFile = currentPath.split('/').pop();
            
            // 드롭다운 내 활성 아이템이 있으면 드롭다운도 활성화
            document.querySelectorAll('.dropdown-menu .dropdown-item').forEach(item => {
                const href = item.getAttribute('href');
                // href가 경로를 포함할 수 있으므로 파일명만 비교하거나 포함 여부 확인
                if (href && (href === currentFile || href.endsWith('/' + currentFile))) {
                    const dropdown = item.closest('.dropdown');
                    if (dropdown) {
                        dropdown.querySelector('.dropdown-toggle').classList.add('active');
                    }
                }
            });
            
            // 드롭다운 애니메이션 효과
            document.querySelectorAll('.dropdown').forEach(dropdown => {
                dropdown.addEventListener('show.bs.dropdown', function() {
                    this.querySelector('.dropdown-toggle').style.transform = 'translateY(-1px)';
                });
                
                dropdown.addEventListener('hide.bs.dropdown', function() {
                    this.querySelector('.dropdown-toggle').style.transform = 'translateY(0)';
                });
            });
            
            // 강제로 드롭다운 z-index 설정
            document.querySelectorAll('.dropdown-menu').forEach(menu => {
                menu.style.zIndex = '1000000';
                menu.style.position = 'absolute';
            });
            
            // curriculum.php 또는 curriculum_admin.php 페이지에서만 수동 드롭다운 제어
            if (isCurriculumPage) {
                console.log('Curriculum 관련 페이지 - 수동 드롭다운 이벤트 추가');
                
                // Bootstrap 드롭다운 이벤트 리스너 추가 (실패할 경우 수동 제어)
                document.querySelectorAll('.dropdown-toggle').forEach(toggle => {
                    toggle.addEventListener('click', function(e) {
                        // Bootstrap이 정상 작동하지 않을 때만 수동 처리
                        setTimeout(() => {
                            const menu = this.nextElementSibling;
                            if (menu && menu.classList.contains('dropdown-menu')) {
                                if (!menu.classList.contains('show')) {
                                    console.log('Bootstrap 실패 감지 - 수동으로 드롭다운 열기');
                                    e.preventDefault();
                                    e.stopPropagation();
                                    
                                    // 다른 드롭다운 닫기
                                    document.querySelectorAll('.dropdown-menu.show').forEach(otherMenu => {
                                        if (otherMenu !== menu) {
                                            otherMenu.classList.remove('show');
                                            otherMenu.style.display = 'none';
                                        }
                                    });
                                    
                                    // 현재 드롭다운 열기
                                    menu.classList.add('show');
                                    menu.style.display = 'block';
                                    menu.style.zIndex = '1000000';
                                }
                            }
                        }, 100);
                    });
                });
                
                // 외부 클릭 시 드롭다운 닫기 (curriculum 관련 페이지만)
                document.addEventListener('click', function(e) {
                    if (!e.target.closest('.dropdown')) {
                        document.querySelectorAll('.dropdown-menu.show').forEach(menu => {
                            menu.classList.remove('show');
                            menu.style.display = 'none';
                        });
                    }
                });
            }
        });
    </script>
</body>
</html>