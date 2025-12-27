<?php
// admin/graduation-monitor.php - 프리미엄 통합 모니터링 대시보드
if (session_status() == PHP_SESSION_NONE) session_start();
require_once '../api/config.php';

$auth_token = $_GET['auth'] ?? null;
$is_viewer_mode = !empty($auth_token);

if (!$is_viewer_mode && !isset($_SESSION['admin_id'])) {
    header('Location: login.php'); exit;
}

$school_id = getSchoolId();
$page_title = $is_viewer_mode ? '학사 운영 실시간 리포트' : '졸업요건 모니터링';

if (!$is_viewer_mode) require_once '../includes/header.php';
?>

<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #6366f1 0%, #a855f7 100%);
            --glass-bg: rgba(255, 255, 255, 0.7);
            --card-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05), 0 8px 10px -6px rgba(0, 0, 0, 0.05);
        }

        body { 
            background: #f8fafc; 
            font-family: 'Pretendard', -apple-system, sans-serif;
            padding-top: <?= $is_viewer_mode ? '40px' : '100px' ?> !important;
            color: #1e293b;
        }

        .main-container { max-width: 1400px; margin: 0 auto; padding: 0 30px 60px 30px; }

        /* 위젯 디자인 */
        .stat-card {
            background: white; border: none; border-radius: 24px; padding: 25px;
            box-shadow: var(--card-shadow); display: flex; align-items: center; justify-content: space-between;
            transition: transform 0.2s ease;
        }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-icon { width: 56px; height: 56px; border-radius: 16px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; }

        /* 차트 섹션 정렬 */
        .dashboard-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 24px; margin-bottom: 30px; }
        .chart-card { background: white; border-radius: 24px; padding: 30px; box-shadow: var(--card-shadow); border: 1px solid rgba(0,0,0,0.03); }
        .chart-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
        .chart-title { font-size: 1.1rem; font-weight: 700; color: #334155; }

        /* 테이블 디자인 */
        .data-card { background: white; border-radius: 24px; box-shadow: var(--card-shadow); overflow: hidden; border: 1px solid rgba(0,0,0,0.03); }
        .table thead th { background: #f1f5f9; padding: 18px; font-weight: 700; text-transform: uppercase; font-size: 0.75rem; letter-spacing: 0.05em; border: none; }
        .table tbody td { padding: 18px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }

        .status-pill { padding: 6px 14px; border-radius: 12px; font-weight: 700; font-size: 0.75rem; border: none; }
        
        .btn-premium { background: var(--primary-gradient); color: white; border: none; border-radius: 14px; padding: 12px 24px; font-weight: 600; box-shadow: 0 4px 15px rgba(99, 102, 241, 0.3); }
        .btn-premium:hover { opacity: 0.9; color: white; }

        @media (max-width: 992px) { .dashboard-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

<div class="main-container">
    <div class="d-flex justify-content-between align-items-center mb-5">
        <div>
            <h2 class="fw-bold tracking-tight"><?= $is_viewer_mode ? '📊 실시간 학사 운영 리포트' : '졸업요건 모니터링' ?></h2>
            <p class="text-muted mb-0"><?= date('Y.m.d H:i') ?> 기준 분석 데이터</p>
        </div>
        <?php if (!$is_viewer_mode): ?>
        <div class="d-flex gap-3">
            <button class="btn btn-premium" onclick="generateShareLink()"><i class="bi bi-share me-2"></i>공유 링크</button>
            <button class="btn btn-light bg-white border shadow-sm rounded-4" onclick="loadData()"><i class="bi bi-arrow-clockwise"></i></button>
        </div>
        <?php endif; ?>
    </div>

    <div class="row g-4 mb-5">
        <div class="col-md-3">
            <div class="stat-card">
                <div><div class="stat-val h2 fw-bold mb-1" id="graduationReady">0</div><div class="stat-lbl">졸업 가능</div></div>
                <div class="stat-icon bg-success bg-opacity-10 text-success"><i class="bi bi-check2-circle"></i></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div><div class="stat-val h2 fw-bold mb-1" id="needsAttention">0</div><div class="stat-lbl">주의 대상</div></div>
                <div class="stat-icon bg-warning bg-opacity-10 text-warning"><i class="bi bi-exclamation-triangle"></i></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div><div class="stat-val h2 fw-bold mb-1" id="atRisk">0</div><div class="stat-lbl">졸업 위험</div></div>
                <div class="stat-icon bg-danger bg-opacity-10 text-danger"><i class="bi bi-shield-slash"></i></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div><div class="stat-val h2 fw-bold mb-1" id="totalStudents">0</div><div class="stat-lbl">전체 학생</div></div>
                <div class="stat-icon bg-primary bg-opacity-10 text-primary"><i class="bi bi-people"></i></div>
            </div>
        </div>
    </div>

    <div class="dashboard-grid">
        <div class="chart-card">
            <div class="chart-header">
                <div class="chart-title"><i class="bi bi-bar-chart-steps me-2"></i>학급별 위험군 분포</div>
                <span class="badge bg-light text-dark border">단위: 인원(명)</span>
            </div>
            <div style="height: 300px;"><canvas id="classChart"></canvas></div>
        </div>
        <div class="chart-card">
            <div class="chart-header">
                <div class="chart-title">종합 취득 비율</div>
            </div>
            <div style="height: 300px;"><canvas id="pieChart"></canvas></div>
        </div>
    </div>

    <div class="data-card">
        <div class="p-4 border-bottom d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0">학생별 상세 현황</h5>
            <?php if (!$is_viewer_mode): ?>
            <div class="d-flex gap-2">
                <select id="gradeFilter" class="form-select form-select-sm rounded-3 border-0 bg-light" onchange="runAnalysis()">
                    <option value="all">전체 학년</option>
                    <option value="3" selected>3학년</option>
                </select>
            </div>
            <?php endif; ?>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr class="text-center">
                        <th>학번</th><th>성명</th><th>소속</th><th>이수 학점</th><th>상태</th><th>미충족 상세</th>
                    </tr>
                </thead>
                <tbody id="studentTableBody" class="text-center">
                    <tr><td colspan="6" class="py-5 text-muted">분석 엔진 가동 중...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="shareModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0" style="border-radius: 30px;">
            <div class="modal-body p-5 text-center">
                <div class="mb-4"><i class="bi bi-link-45deg bg-primary bg-opacity-10 text-primary p-3 rounded-circle display-4"></i></div>
                <h4 class="fw-bold">보안 리포트 공유</h4>
                <p class="text-muted">교감, 교장 선생님께 전달할 수 있는<br>로그인 프리 보안 링크입니다.</p>
                <div class="input-group mb-4">
                    <input type="text" id="shareUrl" class="form-control bg-light border-0 py-3" readonly style="border-radius: 12px 0 0 12px;">
                    <button class="btn btn-primary px-4" onclick="copyUrl()" style="border-radius: 0 12px 12px 0;">복사</button>
                </div>
                <button class="btn btn-link text-muted text-decoration-none" data-bs-dismiss="modal">닫기</button>
            </div>
        </div>
    </div>
</div>

<script>
let rawData = [];
let classChart, pieChart;

async function loadData() {
    try {
        const res = await fetch(`../api/graduation/batch-check.php?school_id=<?= $school_id ?>`);
        const json = await res.json();
        if (json.success) {
            rawData = json.data;
            updateDashboard(json.data);
            renderCharts(json.data);
            renderTable(json.data.hs_students);
        }
    } catch (e) { alert('데이터 연동 오류'); }
}

function updateDashboard(data) {
    document.getElementById('graduationReady').innerText = data.summary.ready;
    document.getElementById('needsAttention').innerText = data.summary.warning;
    document.getElementById('atRisk').innerText = data.summary.danger;
    document.getElementById('totalStudents').innerText = data.summary.total;
}

function renderTable(students) {
    const tbody = document.getElementById('studentTableBody');
    const displayList = <?= $is_viewer_mode ? 'true' : 'false' ?> ? students.filter(s => s.status !== 'ready') : students;
    
    tbody.innerHTML = displayList.map(s => {
        const statusCfg = {
            ready: { cls: 'bg-success bg-opacity-10 text-success', txt: '정상' },
            warning: { cls: 'bg-warning bg-opacity-10 text-warning', txt: '주의' },
            danger: { cls: 'bg-danger bg-opacity-10 text-danger', txt: '위험' }
        }[s.status];
        
        return `
            <tr>
                <td class="text-muted small">${s.student_id}</td>
                <td class="fw-bold">${s.name}</td>
                <td class="small">${s.grade}-${s.class}</td>
                <td class="fw-bold text-primary">${s.total_credits} / 192</td>
                <td><span class="status-pill ${statusCfg.cls}">${statusCfg.txt}</span></td>
                <td class="text-start small text-danger">${s.issues[0] || '<span class="text-success">조건 충족</span>'}</td>
            </tr>
        `;
    }).join('');
}

function renderCharts(data) {
    const classCtx = document.getElementById('classChart').getContext('2d');
    const pieCtx = document.getElementById('pieChart').getContext('2d');

    const classStats = {};
    data.hs_students.filter(s => s.status !== 'ready').forEach(s => {
        const cls = s.class + '반';
        classStats[cls] = (classStats[cls] || 0) + 1;
    });

    if (classChart) classChart.destroy();
    classChart = new Chart(classCtx, {
        type: 'bar',
        data: {
            labels: Object.keys(classStats),
            datasets: [{
                label: '위험 인원',
                data: Object.values(classStats),
                backgroundColor: '#6366f1',
                borderRadius: 8,
                barThickness: 30
            }]
        },
        options: {
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, grid: { display: false } }, x: { grid: { display: false } } }
        }
    });

    if (pieChart) pieChart.destroy();
    pieChart = new Chart(pieCtx, {
        type: 'doughnut',
        data: {
            labels: ['정상', '주의', '위험'],
            datasets: [{
                data: [data.summary.ready, data.summary.warning, data.summary.danger],
                backgroundColor: ['#22c55e', '#eab308', '#ef4444'],
                borderWidth: 0,
                hoverOffset: 15
            }]
        },
        options: { maintainAspectRatio: false, cutout: '70%', plugins: { legend: { position: 'bottom' } } }
    });
}

function generateShareLink() {
    const token = btoa('sh_<?= $school_id ?>_'+Date.now()).substring(0, 10);
    const url = window.location.origin + window.location.pathname + '?auth=' + token;
    document.getElementById('shareUrl').value = url;
    new bootstrap.Modal(document.getElementById('shareModal')).show();
}

function copyUrl() {
    const el = document.getElementById('shareUrl');
    el.select();
    document.execCommand('copy');
    alert('링크가 복사되었습니다.');
}

document.addEventListener('DOMContentLoaded', loadData);
</script>

<?php if (!$is_viewer_mode) include '../includes/footer.php'; ?>
</body>
</html>