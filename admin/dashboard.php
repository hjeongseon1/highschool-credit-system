<?php
// admin/dashboard.php - 학년별 필터링 기능이 포함된 대시보드
if (session_status() == PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['school_id']) || !isset($_SESSION['username'])) {
    header('Location: index.php'); exit;
}

$page_title = '관리자 대시보드';
$school_name = $_SESSION['school_name'] ?? '학교';
$username = $_SESSION['username'] ?? '관리자';
$school_id = $_SESSION['school_id'];

require_once '../api/config.php';
include '../includes/header.php';
?>

<link rel="stylesheet" href="../assets/css/glass.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
    body { background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); min-height: 100vh; padding-top: 90px !important; }
    .main-container { max-width: 1400px; margin: 0 auto; padding: 0 25px 50px 25px; }
    
    .welcome-banner {
        background: rgba(255, 255, 255, 0.45); backdrop-filter: blur(15px);
        border: 1px solid rgba(255, 255, 255, 0.3); border-radius: 25px;
        padding: 40px; margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center;
    }

    .stat-widget {
        background: white; border-radius: 20px; padding: 25px; border: none;
        box-shadow: 0 10px 25px rgba(0,0,0,0.03); height: 100%; transition: transform 0.3s;
    }
    .stat-widget:hover { transform: translateY(-5px); }
    .stat-label { color: #64748b; font-weight: 600; font-size: 0.85rem; }
    .stat-value { font-size: 2rem; font-weight: 800; color: #1e293b; margin-top: 5px; }

    .quick-link {
        background: rgba(255, 255, 255, 0.8); border-radius: 20px; padding: 20px; 
        text-decoration: none; color: #334155; display: flex; align-items: center;
        transition: 0.2s; margin-bottom: 15px; border: 1px solid white;
    }
    .quick-link:hover { background: white; transform: scale(1.02); color: #000; box-shadow: 0 10px 20px rgba(0,0,0,0.05); }
    .quick-icon { width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; margin-right: 15px; }

    .dashboard-card { background: white; border-radius: 24px; padding: 30px; box-shadow: 0 10px 30px rgba(0,0,0,0.03); height: 100%; }
    
    /* 학년 선택 탭 스타일 */
    .grade-selector {
        background: #f1f5f9; border-radius: 12px; padding: 5px; display: inline-flex; gap: 5px;
    }
    .grade-btn {
        border: none; background: none; padding: 8px 20px; border-radius: 8px; 
        font-weight: 600; font-size: 0.85rem; color: #64748b; transition: all 0.2s;
    }
    .grade-btn.active { background: white; color: #6366f1; box-shadow: 0 4px 10px rgba(0,0,0,0.05); }
</style>

<div class="main-container">
    <div class="welcome-banner shadow-sm">
        <div>
            <h1 class="fw-bold text-dark mb-2"><?= htmlspecialchars($username) ?>님, 안녕하세요! 👋</h1>
            <p class="text-secondary mb-0 fw-medium"><?= htmlspecialchars($school_name) ?> 실시간 학사 지표 대시보드</p>
        </div>
        <div class="d-none d-md-block text-end">
            <div class="fw-bold text-primary mb-1">SYSTEM MONITORING</div>
            <div class="small text-muted"><?= date('Y-m-d H:i') ?></div>
        </div>
    </div>

    <div class="row g-4 mb-5">
        <div class="col-md-3">
            <div class="stat-widget">
                <div class="stat-label">전체 등록 학생</div>
                <div class="stat-value" id="totalStudents">-</div>
                <div class="mt-2 small text-primary fw-bold">DB 연동 완료</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-widget">
                <div class="stat-label" id="avgLabel">전체 평균 이수 학점</div>
                <div class="stat-value text-success" id="avgCredits">-</div>
                <div class="mt-2 small text-muted">선택 학년 기준</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-widget border-bottom border-danger border-4">
                <div class="stat-label text-danger">이수 경고/주의</div>
                <div class="stat-value text-danger" id="atRiskCount">-</div>
                <div class="mt-2 small text-muted">집중 관리 인원</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-widget" style="background: linear-gradient(135deg, #6366f1, #a855f7); color: white;">
                <div class="stat-label text-white-50">기준 졸업 학점</div>
                <div class="stat-value text-white">192학점</div>
                <div class="mt-2 small text-white-50">2022 개정 기준</div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="dashboard-card">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h5 class="fw-bold mb-1">학급별 평균 이수 학점</h5>
                        <p class="small text-muted mb-0">선택한 학년의 반별 이수 현황을 비교합니다.</p>
                    </div>
                    <div class="grade-selector">
                        <button class="grade-btn active" onclick="changeGrade('all', this)">전체</button>
                        <button class="grade-btn" onclick="changeGrade('1', this)">1학년</button>
                        <button class="grade-btn" onclick="changeGrade('2', this)">2학년</button>
                        <button class="grade-btn" onclick="changeGrade('3', this)">3학년</button>
                    </div>
                </div>
                <div style="height: 350px;"><canvas id="mainChart"></canvas></div>
            </div>
        </div>

        <div class="col-lg-4">
            <h5 class="fw-bold mb-4 px-2">바로가기</h5>
            <div class="px-1">
                <a href="upload.php" class="quick-link shadow-sm">
                    <div class="quick-icon bg-primary bg-opacity-10 text-primary"><i class="bi bi-cloud-upload"></i></div>
                    <div><div class="fw-bold">데이터 업로드</div><small class="text-muted">나이스 엑셀 등록</small></div>
                </a>
                <a href="graduation-check.php" class="quick-link shadow-sm">
                    <div class="quick-icon bg-success bg-opacity-10 text-success"><i class="bi bi-file-earmark-check"></i></div>
                    <div><div class="fw-bold">졸업 요건 검증</div><small class="text-muted">개별 취득 학점 분석</small></div>
                </a>
                <a href="graduation-monitor.php" class="quick-link shadow-sm">
                    <div class="quick-icon bg-danger bg-opacity-10 text-danger"><i class="bi bi-graph-up"></i></div>
                    <div><div class="fw-bold">실시간 모니터링</div><small class="text-muted">관리자용 요약 리포트</small></div>
                </a>
                <a href="curriculum.php" class="quick-link shadow-sm">
                    <div class="quick-icon bg-warning bg-opacity-10 text-warning"><i class="bi bi-gear"></i></div>
                    <div><div class="fw-bold">교육과정 배정</div><small class="text-muted">과목 선택 그룹 설정</small></div>
                </a>
            </div>
        </div>
    </div>
</div>

<script>
    const schoolId = <?= json_encode($school_id) ?>;
    let allStudentsData = [];
    let mainChart;
    let currentGradeFilter = 'all';

    document.addEventListener('DOMContentLoaded', loadInitialData);

    async function loadInitialData() {
        try {
            const res = await fetch(`../api/student/list.php?school_id=${schoolId}`);
            const json = await res.json();
            if (json.success) {
                allStudentsData = json.data.hs_students || json.data || [];
                document.getElementById('totalStudents').textContent = allStudentsData.length + '명';
                updateDashboard();
            }
        } catch (e) { console.error('Data Error', e); }
    }

    function changeGrade(grade, btn) {
        // 버튼 UI 변경
        document.querySelectorAll('.grade-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        
        // 필터값 변경 및 업데이트
        currentGradeFilter = grade;
        updateDashboard();
    }

    function updateDashboard() {
        // 학년 필터링
        const filtered = currentGradeFilter === 'all' 
            ? allStudentsData 
            : allStudentsData.filter(s => s.grade.toString() === currentGradeFilter);

        const classData = {};
        let totalCreditsSum = 0;
        let atRiskCount = 0;

        filtered.forEach(s => {
            let sTotal = 0;
            if (s.hs_subjects && Array.isArray(s.hs_subjects)) {
                sTotal = s.hs_subjects.reduce((sum, sub) => sum + (parseInt(sub.credits) || 0), 0);
            } else if (s.total_credits) {
                sTotal = parseInt(s.total_credits);
            }

            if(!classData[s.class]) classData[s.class] = { sum: 0, count: 0 };
            classData[s.class].sum += sTotal;
            classData[s.class].count++;
            totalCreditsSum += sTotal;

            // 주의/위험군 (학년별 기준치가 다르므로 간단히 상태값으로 판단)
            if (s.status === 'danger' || s.status === 'warning') atRiskCount++;
        });

        // 위젯 업데이트
        const avg = filtered.length > 0 ? Math.round(totalCreditsSum / filtered.length) : 0;
        document.getElementById('avgCredits').textContent = avg + '학점';
        document.getElementById('atRiskCount').textContent = atRiskCount + '명';
        document.getElementById('avgLabel').textContent = (currentGradeFilter === 'all' ? '전체' : currentGradeFilter + '학년') + ' 평균 이수 학점';

        // 차트 갱신
        const sortedClasses = Object.keys(classData).sort((a, b) => a - b);
        const labels = sortedClasses.map(c => c + '반');
        const averages = sortedClasses.map(c => Math.round(classData[c].sum / classData[c].count));

        if(mainChart) mainChart.destroy();
        const ctx = document.getElementById('mainChart').getContext('2d');
        mainChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: '평균 취득 학점',
                    data: averages,
                    backgroundColor: 'rgba(99, 102, 241, 0.8)',
                    borderRadius: 10,
                    barThickness: 25
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { 
                        beginAtZero: true, 
                        max: currentGradeFilter === '3' ? 200 : (currentGradeFilter === '2' ? 140 : 70), // 학년별 적정 최대치 조절
                        grid: { borderDash: [5, 5] } 
                    },
                    x: { grid: { display: false } }
                }
            }
        });
    }
</script>

<?php include '../includes/footer.php'; ?>