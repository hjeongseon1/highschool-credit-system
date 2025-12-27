<?php
// admin/graduation-check.php - 졸업요건 통합 검증 시스템 (최종 수정본)
if (session_status() == PHP_SESSION_NONE) session_start();

require_once '../api/config.php';
try {
    $school_id = getSchoolId();
} catch (Exception $e) {
    header('Location: ../index.php'); exit;
}

$page_title = '졸업요건 검증';
require_once '../includes/header.php';
?>

<link rel="stylesheet" href="../assets/css/glass.css">

<style>
    body { background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); min-height: 100vh; padding-top: 100px !important; }
    .main-container { max-width: 1400px; margin: 0 auto; padding: 0 20px 50px 20px; position: relative; z-index: 1; }
    .glass-card { background: rgba(255, 255, 255, 0.45) !important; backdrop-filter: blur(15px); -webkit-backdrop-filter: blur(15px); border: 1px solid rgba(255, 255, 255, 0.3) !important; border-radius: 20px !important; box-shadow: 0 10px 30px rgba(0,0,0,0.05); padding: 25px; margin-bottom: 25px; }
    .stat-card { text-align: center; padding: 20px; border-radius: 18px; background: white; box-shadow: 0 4px 12px rgba(0,0,0,0.03); border: 1px solid #edf2f7; }
    .stat-value { font-size: 1.8rem; font-weight: 800; line-height: 1; margin-bottom: 5px; }
    .stat-label { font-size: 0.8rem; color: #64748b; font-weight: 600; }
    .table-responsive { border-radius: 15px; background: white; overflow: hidden; border: 1px solid #edf2f7; }
    .table thead th { background: #f8fafc; color: #475569; font-weight: 700; font-size: 0.8rem; text-align: center; padding: 15px 10px; }
    .table tbody td { vertical-align: middle; padding: 12px 10px; border-bottom: 1px solid #f1f5f9; text-align: center; }
    .status-badge { padding: 5px 12px; border-radius: 10px; font-weight: 700; font-size: 0.75rem; }
    .status-ready { background: #dcfce7; color: #15803d; }
    .status-warning { background: #fef3c7; color: #b45309; }
    .status-danger { background: #fee2e2; color: #b91c1c; }
    .detail-panel { background: #f8fafc; border-radius: 12px; padding: 20px; margin: 10px; border-left: 5px solid #667eea; }
    .progress-thin { height: 6px; background: #e2e8f0; border-radius: 3px; overflow: hidden; margin-top: 5px; }
    .progress-bar-fill { height: 100%; transition: width 0.5s ease; }
</style>

<div class="main-container">
    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="stat-card"><div class="stat-value text-primary" id="dash-total">0</div><div class="stat-label">조회 대상</div></div></div>
        <div class="col-md-3"><div class="stat-card"><div class="stat-value text-success" id="dash-ready">0</div><div class="stat-label">졸업 가능</div></div></div>
        <div class="col-md-3"><div class="stat-card"><div class="stat-value text-warning" id="dash-warning">0</div><div class="stat-label">이수 주의</div></div></div>
        <div class="col-md-3"><div class="stat-card"><div class="stat-value text-danger" id="dash-danger">0</div><div class="stat-label">미충족</div></div></div>
    </div>

    <div class="glass-card mb-4">
        <div class="row g-3">
            <div class="col-md-2">
                <select class="form-select border-0 shadow-sm" id="f-grade" onchange="runAnalysis()">
                    <option value="all">전체 학년</option>
                    <option value="1">1학년</option>
                    <option value="2">2학년</option>
                    <option value="3">3학년</option>
                </select>
            </div>
            <div class="col-md-2">
                <select class="form-select border-0 shadow-sm" id="f-status" onchange="runAnalysis()">
                    <option value="all">전체 상태</option>
                    <option value="ready">졸업 가능</option>
                    <option value="warning">주의</option>
                    <option value="danger">미충족</option>
                </select>
            </div>
            <div class="col-md-5">
                <input type="text" class="form-control border-0 shadow-sm" id="f-search" placeholder="성명 또는 학번 검색..." onkeyup="runAnalysis()">
            </div>
            <div class="col-md-3">
                <button class="btn btn-primary w-100 rounded-pill fw-bold shadow-sm" id="btn-run" onclick="checkAllData()">
                    <i class="bi bi-play-circle-fill me-1"></i> 검증 실행
                </button>
            </div>
        </div>
    </div>

    <div class="glass-card p-0 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th width="90">학번</th><th width="110">성명</th><th>취득학점</th><th>영역충족</th><th>상태</th><th>미충족 상세</th><th>상세</th>
                    </tr>
                </thead>
                <tbody id="result-tbody">
                    <tr><td colspan="7" class="py-5 text-muted">검증 실행 버튼을 눌러주세요.</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
const schoolId = <?= $school_id ?>;
let rawStudents = [];
let analyzedData = [];

// 1. 데이터 로드 및 초기 분석 호출
async function checkAllData() {
    const btn = document.getElementById('btn-run');
    const tbody = document.getElementById('result-tbody');
    
    btn.disabled = true;
    btn.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span> 분석 중...`;
    tbody.innerHTML = `<tr><td colspan="7" class="py-5"><div class="spinner-border text-primary"></div><p class="mt-2">실시간 데이터를 분석하고 있습니다.</p></td></tr>`;

    try {
        const res = await fetch(`../api/student/list.php?school_id=${schoolId}`);
        const json = await res.json();

        if (json.success) {
            rawStudents = (json.data.hs_students) ? json.data.hs_students : (Array.isArray(json.data) ? json.data : []);
            
            // 학년 정보를 바탕으로 기본 필터 자동 설정 (데이터가 1학년뿐이면 1학년으로 자동 변경)
            const availableGrades = [...new Set(rawStudents.map(s => s.grade.toString()))];
            const currentFilter = document.getElementById('f-grade').value;
            
            if (currentFilter !== 'all' && !availableGrades.includes(currentFilter) && availableGrades.length > 0) {
                document.getElementById('f-grade').value = availableGrades[0];
            }

            runAnalysis();
        } else {
            throw new Error(json.message);
        }
    } catch (e) {
        tbody.innerHTML = `<tr><td colspan="7" class="py-5 text-danger">데이터 로드 실패: ${e.message}</td></tr>`;
    } finally {
        btn.disabled = false;
        btn.innerHTML = `<i class="bi bi-play-circle-fill me-1"></i> 검증 실행`;
    }
}

// 2. 통합 분석 로직
function runAnalysis() {
    const fGrade = document.getElementById('f-grade').value;
    const fSearch = document.getElementById('f-search').value.toLowerCase();
    const fStatus = document.getElementById('f-status').value;

    analyzedData = rawStudents.filter(s => {
        const matchGrade = (fGrade === 'all') || (s.grade == fGrade);
        const matchSearch = s.name.toLowerCase().includes(fSearch) || s.student_id.includes(fSearch);
        return matchGrade && matchSearch;
    }).map(s => {
        let stats = { '국어':0, '수학':0, '영어':0, '사회':0, '과학':0, '체육':0, '예술':0, '기타':0 };
        let total = 0;
        let issues = [];

        if (s.hs_subjects && Array.isArray(s.hs_subjects)) {
            s.hs_subjects.forEach(sub => {
                const area = getSubjectArea(sub.subject_name);
                const credit = parseInt(sub.credits) || 0;
                stats[area] += credit;
                total += credit;
            });
        }

        // 기준 검증
        if (stats['국어'] < 8) issues.push(`국어(${8-stats['국어']})`);
        if (stats['수학'] < 8) issues.push(`수학(${8-stats['수학']})`);
        if (stats['영어'] < 8) issues.push(`영어(${8-stats['영어']})`);
        if (stats['사회'] < 14) issues.push(`사회(${14-stats['사회']})`);
        if (stats['과학'] < 10) issues.push(`과학(${10-stats['과학']})`);
        if (stats['체육'] < 10) issues.push(`체육(${10-stats['체육']})`);
        if (stats['예술'] < 10) issues.push(`예술(${10-stats['예술']})`);

        let status = 'ready';
        // 174학점 미만 혹은 필수영역 미달 시 '주의/미충족'
        if (issues.length > 0 || total < 174) {
            status = (total < 100) ? 'danger' : 'warning';
        }
        if (issues.length === 0 && total >= 174) status = 'ready';

        return { ...s, total, stats, issues, status };
    });

    if (fStatus !== 'all') {
        analyzedData = analyzedData.filter(s => s.status === fStatus);
    }

    updateUI();
}

// 3. 화면 업데이트
function updateUI() {
    const tbody = document.getElementById('result-tbody');
    let dash = { total: analyzedData.length, ready: 0, warning: 0, danger: 0 };

    if (analyzedData.length === 0) {
        tbody.innerHTML = `<tr><td colspan="7" class="py-5 text-muted">분석 결과가 없습니다. 필터를 확인해 주세요.</td></tr>`;
    } else {
        tbody.innerHTML = analyzedData.map(s => {
            dash[s.status]++;
            const statusLabel = { ready: '졸업가능', warning: '이수주의', danger: '미충족' }[s.status];
            return `
                <tr>
                    <td class="text-muted small">${s.student_id}</td>
                    <td><strong>${s.name}</strong></td>
                    <td><span class="text-primary fw-bold">${s.total}</span> / 174</td>
                    <td>${s.issues.length === 0 ? '<i class="bi bi-check-circle-fill text-success"></i>' : '<i class="bi bi-exclamation-circle-fill text-danger"></i>'}</td>
                    <td><span class="status-badge status-${s.status}">${statusLabel}</span></td>
                    <td class="small text-danger">${s.issues.join(', ') || '<span class="text-success small">조건 충족</span>'}</td>
                    <td><button class="btn btn-sm btn-white border shadow-sm" onclick="toggleDetail('${s.student_id}')">상세</button></td>
                </tr>
                <tr id="row-det-${s.student_id}" style="display:none; background:#f9fbff;">
                    <td colspan="7">
                        <div class="detail-panel text-start shadow-sm">
                            <h6 class="fw-bold mb-3"><i class="bi bi-bar-chart-fill me-2 text-primary"></i>영역별 이수 현황 (단위: 학점)</h6>
                            <div class="row row-cols-2 row-cols-md-4 g-3">
                                ${Object.entries(s.stats).map(([area, val]) => {
                                    const target = (area==='사회') ? 14 : (['국어','수학','영어'].includes(area) ? 8 : 10);
                                    const per = Math.min(100, (val/target)*100);
                                    return `
                                        <div class="col">
                                            <div class="d-flex justify-content-between small mb-1">
                                                <span>${area}</span><span class="fw-bold">${val}/${target}</span>
                                            </div>
                                            <div class="progress-thin">
                                                <div class="progress-bar-fill" style="width:${per}%; background:${per>=100?'#28a745':'#ffc107'}"></div>
                                            </div>
                                        </div>
                                    `;
                                }).join('')}
                            </div>
                        </div>
                    </td>
                </tr>
            `;
        }).join('');
    }

    document.getElementById('dash-total').textContent = dash.total;
    document.getElementById('dash-ready').textContent = dash.ready;
    document.getElementById('dash-warning').textContent = dash.warning;
    document.getElementById('dash-danger').textContent = dash.danger;
}

function getSubjectArea(name) {
    if (name.includes('국어') || name.includes('독서') || name.includes('문학')) return '국어';
    if (name.includes('수학') || name.includes('미적') || name.includes('기하')) return '수학';
    if (name.includes('영어') || name.includes('회화')) return '영어';
    if (name.includes('사회') || name.includes('지리') || name.includes('역사') || name.includes('한국사')) return '사회';
    if (name.includes('과학') || name.includes('물리') || name.includes('화학') || name.includes('생명') || name.includes('지구')) return '과학';
    if (name.includes('체육') || name.includes('운동')) return '체육';
    if (name.includes('미술') || name.includes('음악') || name.includes('예술') || name.includes('연극')) return '예술';
    return '기타';
}

function toggleDetail(id) {
    const el = document.getElementById(`row-det-${id}`);
    el.style.display = (el.style.display === 'none') ? 'table-row' : 'none';
}
</script>

<?php include '../includes/footer.php'; ?>