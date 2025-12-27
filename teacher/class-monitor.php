<?php
// teacher/class-monitor.php - 학급 담임용 모니터링 대시보드
session_start();
require_once '../api/config.php';

// 교사(관리자) 로그인 확인 (role_id에 따른 구분 필요 가능)
if (!isset($_SESSION['admin_id'])) {
    header('Location: ../admin-login.php');
    exit;
}

$admin_id = $_SESSION['admin_id'];
$school_id = $_SESSION['school_id'];

// 담임 배정 정보 조회
$db = getDB();
$stmt = $db->prepare("SELECT grade, class FROM hs_teacher_assignments WHERE admin_id = ? AND school_id = ? LIMIT 1");
$stmt->execute([$admin_id, $school_id]);
$assignment = $stmt->fetch();

if (!$assignment) {
    // 배정되지 않은 경우 (부장님 등) 전체 조회 권한이 있거나 안내 메시지
    $is_master = true;
    $title = "전체 학생 모니터링 (교육과정부)";
} else {
    $is_master = false;
    $grade = $assignment['grade'];
    $class = $assignment['class'];
    $title = "내 학급 관리 ({$grade}학년 {$class}반)";
}
?>
<!DOCTYPE html>
<html lang="ko">

<head>
    <meta charset="UTF-8">
    <title><?= $title ?> | Road to March</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/glass.css">
    <style>
        .student-card {
            transition: all 0.3s ease;
        }

        .student-card:hover {
            transform: scale(1.01);
            z-index: 10;
        }

        .risk-high {
            border-left: 5px solid #e74c3c !important;
        }

        .risk-mid {
            border-left: 5px solid #f39c12 !important;
        }

        .risk-low {
            border-left: 5px solid #2ecc71 !important;
        }
    </style>
</head>

<body class="bg-light">
    <nav class="glass-nav py-3">
        <div class="container-fluid px-5 d-flex justify-content-between align-items-center">
            <h4 class="mb-0 text-gradient"><?= $title ?></h4>
            <div class="d-flex align-items-center gap-3">
                <span class="badge badge-glass-success">교사 연동 모드</span>
                <a href="../logout.php" class="btn btn-sm btn-outline-secondary rounded-pill">로그아웃</a>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <div class="row g-4" id="studentListContainer">
            <!-- JS로 로드 -->
        </div>
    </div>

    <!-- 상세 모달 -->
    <div class="modal fade" id="studentDetailModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="glass-card modal-content border-0">
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold" id="modalTitle">학생 상세 분석</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="modalBody">
                    <!-- 상세 내용 -->
                </div>
            </div>
        </div>
    </div>

    <script>
        const SCHOOL_ID = <?= $school_id ?>;
        const ASSIGNMENT = <?= json_encode($assignment) ?>;

        document.addEventListener('DOMContentLoaded', loadClassData);

        async function loadClassData() {
            const container = document.getElementById('studentListContainer');
            container.innerHTML = '<div class="text-center p-5"><div class="spinner-border text-primary"></div></div>';

            try {
                // 부장님이면 전체, 담임이면 해당 반만 호출
                let url = `../api/graduation/batch-check.php?school_id=${SCHOOL_ID}`;
                if (ASSIGNMENT) {
                    url += `&grade=${ASSIGNMENT.grade}&class=${ASSIGNMENT.class}`;
                }

                const res = await fetch(url);
                const json = await res.json();

                if (json.success) {
                    renderStudents(json.data.hs_students);
                }
            } catch (e) {
                container.innerHTML = '<div class="alert alert-danger">데이터 로드 실패</div>';
            }
        }

        function renderStudents(students) {
            const container = document.getElementById('studentListContainer');
            container.innerHTML = students.map(s => {
                const riskClass = s.status === 'danger' ? 'risk-high' : (s.status === 'warning' ? 'risk-mid' : 'risk-low');
                const badgeClass = s.status === 'danger' ? 'bg-danger' : (s.status === 'warning' ? 'bg-warning text-dark' : 'bg-success');

                return `
                    <div class="col-md-6 col-lg-4">
                        <div class="glass-card p-4 student-card h-100 ${riskClass}">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div>
                                    <h5 class="fw-bold mb-1">${s.name}</h5>
                                    <small class="text-muted">${s.student_id} | ${s.grade}학년 ${s.class}반</small>
                                </div>
                                <span class="badge ${badgeClass} rounded-pill">${s.status.toUpperCase()}</span>
                            </div>
                            
                            <div class="mb-3">
                                <div class="d-flex justify-content-between small mb-1">
                                    <span>학점 이수</span>
                                    <span>${s.total_credits} / 192</span>
                                </div>
                                <div class="progress" style="height: 6px;">
                                    <div class="progress-bar ${badgeClass}" style="width: ${Math.min(100, (s.total_credits / 192) * 100)}%"></div>
                                </div>
                            </div>

                            <div class="mb-3 small">
                                <div class="fw-bold text-muted mb-1">주요 이슈</div>
                                ${s.issues.length > 0 ? `<div class="text-danger"><i class="bi bi-exclamation-triangle-fill"></i> ${s.issues[0]}</div>` : '<div class="text-success"><i class="bi bi-check-circle-fill"></i> 문제 없음</div>'}
                            </div>

                            <button class="btn btn-sm btn-premium w-100" onclick="showDetail('${s.student_id}')">심층 분석</button>
                        </div>
                    </div>
                `;
            }).join('');
        }

        async function showDetail(studentId) {
            // 상세 시뮬레이션 데이터 호출 및 모달 표시 로직
            const myModal = new bootstrap.Modal(document.getElementById('studentDetailModal'));
            document.getElementById('modalTitle').textContent = studentId + ' 학생 상세 리포트';
            document.getElementById('modalBody').innerHTML = '<div class="text-center py-5">데이터 분석 중...</div>';
            myModal.show();

            // fetch detail simulation...
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>