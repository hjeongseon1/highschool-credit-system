<?php
// student/subject-selection.php
session_start();
require_once '../api/config.php';

if (!isset($_SESSION['student_id'])) {
    header('Location: ../student-login.php');
    exit;
}

$session_id = $_SESSION['student_id']; 
$school_id = $_SESSION['school_id'];
$student_name = $_SESSION['student_name'] ?? '학생';
$display_info = '';

// 학생 정보 DB 조회
try {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT id, student_id, name, grade, class, number FROM hs_students WHERE id = ? AND school_id = ?");
    $stmt->execute([$session_id, $school_id]);
    $student_info = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($student_info) {
        $student_name = $student_info['name'];
        $real_student_id_str = $student_info['student_id'];
        if (!empty($student_info['grade']) && !empty($student_info['class'])) {
            $display_info = "{$student_info['grade']}학년 {$student_info['class']}반 {$student_info['number']}번";
        } else {
            $display_info = $real_student_id_str;
        }
    } else {
        $display_info = "정보 없음";
    }
} catch (Exception $e) { $display_info = "오류"; }
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>졸업 시뮬레이션 | <?= htmlspecialchars($student_name) ?></title>
    
    <link rel="stylesheet" as="style" crossorigin href="https://cdn.jsdelivr.net/gh/orioncactus/pretendard@v1.3.8/dist/web/static/pretendard.css" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/glass.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <style>
        body { font-family: 'Pretendard', sans-serif; background-color: #f5f7fa; }
        .page-container { max-width: 1400px; margin: 0 auto; padding: 2rem; }
        .career-sidebar { position: sticky; top: 100px; max-height: calc(100vh - 120px); overflow-y: auto; }
        .career-sidebar::-webkit-scrollbar { width: 4px; }
        .career-sidebar::-webkit-scrollbar-thumb { background-color: rgba(0,0,0,0.1); border-radius: 3px; }
        .nav-pills .nav-link { color: #555; background: rgba(255, 255, 255, 0.5); border: 1px solid rgba(255, 255, 255, 0.2); margin-right: 5px; border-radius: 12px; font-weight: 600; transition: all 0.2s; }
        .nav-pills .nav-link.active { background: var(--primary-gradient, linear-gradient(135deg, #667eea 0%, #764ba2 100%)); color: white; box-shadow: 0 4px 10px rgba(102, 126, 234, 0.3); border: none; }
        .semester-tab-wrapper { display: flex; justify-content: center; gap: 10px; margin-bottom: 20px; }
        .btn-semester { border-radius: 20px; padding: 5px 25px; font-weight: 600; font-size: 0.85rem; border: 1px solid #ddd; background: white; color: #666; transition: all 0.2s; }
        .btn-semester.active { background: #333; color: white; border-color: #333; }
        .subject-card { cursor: pointer; border-left: 3px solid transparent; transition: all 0.15s ease; position: relative; overflow: hidden; height: 100%; }
        .subject-card:hover { transform: translateY(-2px); box-shadow: 0 3px 10px rgba(0,0,0,0.08); }
        .subject-card.selected { border-left-color: #667eea; background: rgba(102, 126, 234, 0.08); }
        .subject-card.recommended { border-right: 3px dashed #92FE9D; }
        .btn-detail { font-size: 0.7rem; padding: 2px 6px; border-radius: 4px; background: #f1f5f9; color: #64748b; border: 1px solid #e2e8f0; z-index: 10; position: relative; transition: all 0.2s; }
        .btn-detail:hover { background: #e2e8f0; color: #334155; }
        .recommendation-badge { font-size: 0.6rem; position: absolute; top: 0; right: 0; background: linear-gradient(135deg, #d4fc79 0%, #96e6a1 100%); padding: 4px 6px; border-radius: 0 0 0 8px; color: #1a5c1a; font-weight: 800; z-index: 1; }
        .area-stat-item { padding: 8px 12px; border-radius: 8px; background: rgba(255, 255, 255, 0.6); margin-bottom: 6px; border: 1px solid rgba(255,255,255,0.8); }
        .career-option { padding: 10px; border-radius: 12px; border: 1px solid rgba(255,255,255,0.4); margin-bottom: 8px; cursor: pointer; transition: all 0.2s ease; background: rgba(255,255,255,0.4); backdrop-filter: blur(5px); }
        .career-option:hover, .career-option.active { background: white; transform: scale(1.02); border-color: #667eea; box-shadow: 0 2px 10px rgba(102, 126, 234, 0.1); }
        .career-option.active i { color: #667eea; }
        .career-option i { font-size: 1.2rem; display: block; margin-bottom: 4px;}
        .roadmap-line { width: 3px; height: 18px; background: linear-gradient(to bottom, #667eea, #764ba2); margin-right: 8px; border-radius: 2px; }
        .badge-snu { background-color: #dc3545; color: white; } 
        .badge-5univ { background-color: #0d6efd; color: white; } 
        .badge-korea { background-color: #9d1e35; color: white; } 
        .badge-yonsei { background-color: #003684; color: white; } 
        .badge-common { background-color: #198754; color: white; }
        .animate-fade-in { animation: fadeIn 0.4s ease-out; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(5px); } to { opacity: 1; transform: translateY(0); } }
        .extra-small { font-size: 0.75rem; }
        
        /* 분석 모달 스타일 */
        .grade-column { background: #f8f9fa; border-radius: 12px; padding: 15px; height: 100%; border: 1px solid #e9ecef; }
        .grade-title { font-weight: 800; color: #495057; text-align: center; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 2px solid #e9ecef; }
        .analysis-table th { background-color: #f1f3f5; font-size: 0.85rem; }
        .analysis-table td { font-size: 0.85rem; vertical-align: middle; }
        .status-ok { color: #198754; font-weight: bold; }
        .status-warn { color: #dc3545; font-weight: bold; }
    </style>
</head>

<body>
    <nav class="glass-nav py-2 sticky-top" style="background: rgba(255, 255, 255, 0.9); backdrop-filter: blur(10px); border-bottom: 1px solid rgba(0,0,0,0.05);">
        <div class="container-fluid px-4 d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-3">
                <h4 class="mb-0 fw-bold" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Road to March</h4>
                <span class="badge bg-light text-secondary border rounded-pill px-2">학생 모드</span>
            </div>
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="btn btn-outline-primary rounded-pill btn-sm fw-bold border-0 bg-light" data-bs-toggle="modal" data-bs-target="#univGuideModal">
                    <i class="bi bi-book-half me-1"></i> 가이드북
                </button>
                <div class="text-end border-start ps-3 ms-2">
                    <div class="fw-bold text-dark small"><?= htmlspecialchars($student_name) ?></div>
                    <small class="text-muted extra-small"><?= htmlspecialchars($display_info) ?></small>
                </div>
                <a href="../logout.php" class="btn btn-light btn-sm rounded-circle text-danger" title="로그아웃"><i class="bi bi-power"></i></a>
            </div>
        </div>
    </nav>

    <div class="page-container pt-3">
        <div class="row g-4">
            
            <div class="col-lg-3">
                <div class="career-sidebar">
                    <div class="card border-0 mb-3 shadow-sm overflow-hidden text-white" 
                         style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 15px;">
                        <div class="card-body p-3 position-relative">
                            <i class="bi bi-lightbulb-fill position-absolute text-white opacity-25" style="font-size: 4rem; top: -10px; right: -10px;"></i>
                            <h6 class="fw-bold mb-1">진로가 고민되나요?</h6>
                            <a href="https://www.career.go.kr/cnet/front/estim/estimMain.do" target="_blank" 
                               class="btn btn-light btn-sm rounded-pill px-3 fw-bold text-primary shadow-sm stretched-link" style="font-size: 0.8rem;">
                                 적성검사 하러가기
                            </a>
                        </div>
                    </div>

                    <div class="glass-card p-3">
                        <ul class="nav nav-pills nav-fill mb-3" id="sidebarTab" role="tablist">
                            <li class="nav-item">
                                <button class="nav-link active py-1 small" id="career-tab" data-bs-toggle="pill" data-bs-target="#career-pane" type="button"
                                    data-bs-toggle="tooltip" data-bs-placement="top" data-bs-title="희망 진로에 딱 맞는 과목을 추천해드려요! 🎓">
                                    <i class="bi bi-compass me-1"></i>진로
                                </button>
                            </li>
                            <li class="nav-item">
                                <button class="nav-link py-1 small" id="grad-tab" data-bs-toggle="pill" data-bs-target="#grad-pane" type="button"
                                    data-bs-toggle="tooltip" data-bs-placement="top" data-bs-title="졸업을 위해 꼭 채워야 하는 최소 기준이에요! ✅">
                                    <i class="bi bi-mortarboard me-1"></i>졸업요건
                                </button>
                            </li>
                        </ul>

                        <div class="tab-content">
                            <div class="tab-pane fade show active" id="career-pane">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h6 class="fw-bold text-dark mb-0 small">희망 계열 선택</h6>
                                </div>
                                <div id="careerOptions" class="row row-cols-2 g-2">
                                    <div class="col-12 text-center py-3"><div class="spinner-border text-primary spinner-border-sm"></div></div>
                                </div>
                            </div>

                            <div class="tab-pane fade" id="grad-pane">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h6 class="fw-bold mb-0 text-dark small">이수 현황</h6>
                                    <span id="mainStatusBadge" class="badge bg-secondary rounded-pill p-1 px-2 extra-small">계산 중...</span>
                                </div>
                                
                                <div class="alert alert-light border mb-3 p-2 extra-small text-secondary bg-opacity-50" style="font-size: 0.75rem;">
                                    <i class="bi bi-info-circle-fill text-primary me-1"></i>
                                    표시된 숫자는 <strong>졸업 필수 최소 학점</strong>입니다.<br>
                                    (졸업하려면 더 많이 들어서 총 192학점을 채워야 해요!)
                                </div>

                                <div class="d-grid gap-2 mb-3">
                                    <button class="btn btn-primary btn-sm fw-bold shadow-sm" onclick="saveSimulation()">
                                        <i class="bi bi-check-lg me-1"></i>저장
                                    </button>
                                    
                                    <button class="btn btn-info btn-sm fw-bold text-white shadow-sm" onclick="openAnalysisModal()">
                                        <i class="bi bi-bar-chart-fill me-1"></i>상세 분석 & 통계
                                    </button>

                                    <button class="btn btn-outline-secondary btn-sm" onclick="resetSim()">
                                        <i class="bi bi-arrow-counterclockwise me-1"></i>초기화
                                    </button>
                                </div>

                                <div id="basicCheckAlert" class="alert alert-danger d-none animate-fade-in mb-2 p-2 small border-danger" role="alert">
                                    <div class="d-flex">
                                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                                        <div class="extra-small fw-bold" id="basicCheckMessage"></div>
                                    </div>
                                </div>

                                <div class="mb-3 p-2 rounded-3 bg-white shadow-sm border">
                                    <div class="d-flex justify-content-between mb-1">
                                        <span class="fw-bold text-secondary extra-small">총 학점 (목표: 192)</span>
                                        <span class="fw-bold text-primary small"><span id="totalCredits">0</span> / 192</span>
                                    </div>
                                    <div class="progress" style="height: 6px; border-radius: 3px; background-color: #e9ecef;">
                                        <div id="totalCreditProgress" class="progress-bar bg-primary" style="width: 0%"></div>
                                    </div>
                                </div>

                                <div id="areaStatsList" class="d-flex flex-column gap-1" style="max-height: 400px; overflow-y: auto;"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-9">
                <div class="glass-card mb-3 p-1 overflow-hidden d-flex justify-content-center shadow-sm" style="border-radius: 50px; max-width: 400px; margin:0 auto;">
                    <ul class="nav nav-pills w-100" id="gradeTabs">
                        <li class="nav-item w-50"><button class="nav-link w-100 active rounded-pill fw-bold py-1" data-grade="2" onclick="setGrade(2)">2학년</button></li>
                        <li class="nav-item w-50"><button class="nav-link w-100 rounded-pill fw-bold py-1" data-grade="3" onclick="setGrade(3)">3학년</button></li>
                    </ul>
                </div>

                <div class="semester-tab-wrapper">
                    <button class="btn-semester active" id="semBtn-1" onclick="setSemester(1)">1학기</button>
                    <button class="btn-semester" id="semBtn-2" onclick="setSemester(2)">2학기</button>
                </div>

                <div id="careerRecommendationAlert" class="glass-card p-3 mb-3 d-none animate-fade-in bg-white border-primary border-opacity-25">
                    <div class="d-flex align-items-center gap-3">
                        <div class="bg-primary bg-opacity-10 p-2 rounded-circle"><i class="bi bi-stars fs-5 text-primary"></i></div>
                        <div>
                            <div class="fw-bold text-dark small mb-1">대학별 권장 과목 분석 결과</div>
                            <div class="text-muted extra-small">
                                <span id="recCareerName" class="fw-bold text-primary"></span> 계열은 
                                <span class="badge badge-5univ ms-1 rounded-pill">5개대 핵심</span>
                                <span class="badge badge-snu ms-1 rounded-pill">서울대</span>
                                과목을 우선 선택하세요.
                            </div>
                        </div>
                    </div>
                </div>

                <div id="subjectContainer"></div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="analysisModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title fw-bold"><i class="bi bi-bar-chart-fill me-2"></i>나의 교육과정 상세 분석</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4 bg-light">
                    
                    <h5 class="fw-bold mb-3 text-primary"><i class="bi bi-calendar3 me-2"></i>학년별 나의 선택</h5>
                    <div class="row g-3 mb-4" style="min-height: 200px;">
                        <div class="col-md-4">
                            <div class="grade-column">
                                <div class="grade-title text-primary">1학년 (공통)</div>
                                <div id="listGrade1" class="d-flex flex-column gap-2"></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="grade-column">
                                <div class="grade-title text-success">2학년 (선택)</div>
                                <div id="listGrade2" class="d-flex flex-column gap-2"></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="grade-column">
                                <div class="grade-title text-danger">3학년 (선택)</div>
                                <div id="listGrade3" class="d-flex flex-column gap-2"></div>
                            </div>
                        </div>
                    </div>

                    <hr class="my-4">

                    <h5 class="fw-bold mb-3 text-primary"><i class="bi bi-clipboard-check me-2"></i>졸업 요건 정밀 진단</h5>
                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0 analysis-table text-center">
                                    <thead class="table-light">
                                        <tr>
                                            <th style="width: 15%;">영역</th>
                                            <th style="width: 20%;">나의 학점 / 필수</th>
                                            <th style="width: 15%;">달성률</th>
                                            <th style="width: 50%;">진단 결과 및 해설</th>
                                        </tr>
                                    </thead>
                                    <tbody id="analysisTableBody">
                                        </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">닫기</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="univGuideModal" tabindex="-1" aria-hidden="true"> <div class="modal-dialog modal-xl modal-dialog-scrollable"> <div class="modal-content"> <div class="modal-header bg-primary text-white"> <h5 class="modal-title fw-bold"><i class="bi bi-journal-check me-2"></i>서울 주요대학 전공연계 권장과목 가이드</h5> <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button> </div> <div class="modal-body p-4"> <div class="alert alert-warning mb-4"> <strong>💡 필독:</strong> 이 자료는 대학 입학처에서 공식 발표한 자료를 바탕으로 구성되었습니다. 수강신청 전 자신의 희망 전공에 필요한 과목이 무엇인지 꼭 확인하세요! </div> <h5 class="fw-bold mb-3 text-primary border-bottom pb-2">1. 서울대학교 전공 연계 이수 과목</h5> <div class="table-responsive mb-4"> <table class="table table-bordered table-sm small text-center align-middle"> <thead class="table-light"> <tr><th>모집단위</th><th style="width:35%">핵심 권장과목 (필수)</th><th style="width:35%">권장과목 (도움)</th></tr> </thead> <tbody> <tr><td class="fw-bold">인문·사회·경영</td><td>-</td><td>미적분, 확률과 통계</td></tr> <tr><td class="fw-bold">수리·통계·물리</td><td>미적분, 기하</td><td>확통, 물II, 화II, 지II 중 택 1</td></tr> <tr><td class="fw-bold">공과대학</td><td>미적분, 기하, 물II</td><td>확통, 화II</td></tr> <tr><td class="fw-bold">의예과</td><td>미적분, 화I, 생I, 생II</td><td>확통, 물I, 화II</td></tr> <tr><td class="fw-bold">약학과</td><td>미적분, 화I, 화II, 생I, 생II</td><td>확통, 기하, 물I</td></tr> </tbody> </table> </div> <h5 class="fw-bold mb-3 text-success border-bottom pb-2">2. 5개 대학(연세·고려 등) 핵심 과목</h5> <ul class="list-group list-group-flush mb-4 small"> <li class="list-group-item"><strong>수학·컴퓨터:</strong> 미적분, 기하(핵심) / 확률과 통계(권장)</li> <li class="list-group-item"><strong>전기·전자·기계:</strong> 미적분, 기하, 물I, 물II(핵심) / 화I(권장)</li> <li class="list-group-item"><strong>생명과학·의학:</strong> 화I, 생I, 생II(핵심) / 미적분, 확통, 화II(권장)</li> </ul> </div> <div class="modal-footer"> <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">닫기</button> </div> </div> </div> </div> <div class="modal fade" id="subjectDetailModal" tabindex="-1" aria-hidden="true"> <div class="modal-dialog modal-dialog-centered"> <div class="modal-content"> <div class="modal-header border-bottom-0 pb-0"> <h5 class="modal-title fw-bold" id="detailModalTitle">과목명</h5> <button type="button" class="btn-close" data-bs-dismiss="modal"></button> </div> <div class="modal-body pt-2"> <span class="badge bg-light text-primary border mb-3" id="detailModalCategory">교과영역</span> <p class="text-secondary" id="detailModalDesc" style="line-height:1.6; font-size:0.95rem;"></p> </div> <div class="modal-footer border-top-0 pt-0"> <button type="button" class="btn btn-light btn-sm w-100 fw-bold" data-bs-dismiss="modal">닫기</button> </div> </div> </div> </div>

    <script>
        const SCHOOL_ID = <?= $school_id ?>;
        const STUDENT_ID = '<?= $session_id ?>'; 
        
        let mySubjects = new Set();    
        let mySelections = new Set();  
        let recommendedSubjects = new Set();
        let recDetailsMap = new Map();
        let groupDataCache = []; 
        let lastSimulationData = null; // 분석용 데이터 저장 변수
        
        let currentGrade = 2;
        let currentSemester = 1;

        document.addEventListener('DOMContentLoaded', async function () {
            const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]');
            const tooltipList = [...tooltipTriggerList].map(tooltipTriggerEl => new bootstrap.Tooltip(tooltipTriggerEl));

            await loadInitialData();
            await loadCareerPaths();
            await preloadAllMandatorySubjects();
            loadSubjects(currentGrade, currentSemester);
        });

        async function preloadAllMandatorySubjects() {
            const targets = [{g: 2, s: 1}, {g: 2, s: 2}, {g: 3, s: 1}, {g: 3, s: 2}];
            const promises = targets.map(t => 
                fetch(`../api/curriculum/get.php?school_id=${SCHOOL_ID}&grade=${t.g}&semester=${t.s}`)
                .then(res => res.json())
            );

            const results = await Promise.all(promises);
            results.forEach((json, index) => {
                if(json.success && json.data.hs_subject_groups) {
                    const {g, s} = targets[index];
                    json.data.hs_subject_groups.forEach(group => {
                        if(group.is_required == 1 || group.is_required == true) {
                            group.available_subjects.forEach(sub => {
                                const key = `${sub.name}_${g}_${s}`;
                                mySubjects.add(sub.name);
                                mySelections.add(key);
                            });
                        }
                    });
                }
            });
            await updateSimulation();
        }

        function setGrade(grade) {
            currentGrade = grade;
            loadSubjects(currentGrade, currentSemester);
        }

        function setSemester(sem) {
            currentSemester = sem;
            document.querySelectorAll('.btn-semester').forEach(btn => btn.classList.remove('active'));
            document.getElementById(`semBtn-${sem}`).classList.add('active');
            loadSubjects(currentGrade, currentSemester);
        }

        async function loadInitialData() {
            try {
                const res = await fetch(`../api/simulation/verify.php?student_id=${STUDENT_ID}`);
                const json = await res.json();
                
                if (json.success && json.data.current_subjects) {
                    json.data.current_subjects.forEach(s => {
                        mySubjects.add(s.subject_name);
                        const savedGrade = s.grade ? parseInt(s.grade) : currentGrade; 
                        const savedSemester = s.semester ? parseInt(s.semester) : 1;
                        mySelections.add(`${s.subject_name}_${savedGrade}_${savedSemester}`);
                    });
                    updateStatusUI(json.data);
                }
            } catch (e) { console.error("데이터 로드 실패", e); }
        }

        async function loadCareerPaths() {
            try {
                const res = await fetch(`../api/career/recommend.php`);
                const json = await res.json();
                const container = document.getElementById('careerOptions');
                if (json.success) {
                    container.innerHTML = json.data.categories.map(cat => `
                        <div class="col">
                            <div class="career-option text-center h-100 d-flex flex-column justify-content-center p-2" 
                                 onclick="selectCareer(${cat.id}, '${cat.category_name}')" id="career-${cat.id}">
                                <i class="bi bi-${cat.icon || 'star'} text-gradient mb-1" style="font-size:1.2rem;"></i>
                                <div class="extra-small fw-bold text-dark text-truncate">${cat.category_name}</div>
                            </div>
                        </div>
                    `).join('');
                }
            } catch (e) {}
        }

        async function selectCareer(id, name) {
            document.querySelectorAll('.career-option').forEach(el => el.classList.remove('active'));
            const target = document.getElementById(`career-${id}`);
            if(target) target.classList.add('active');
            try {
                const res = await fetch(`../api/career/recommend.php?career_id=${id}`);
                const json = await res.json();
                recommendedSubjects.clear();
                recDetailsMap.clear();
                if (json.success) {
                    json.data.recommendations.forEach(r => {
                        recommendedSubjects.add(r.subject_name);
                        if(r.description) recDetailsMap.set(r.subject_name, { desc: r.description });
                    });
                    document.getElementById('careerRecommendationAlert').classList.remove('d-none');
                    document.getElementById('recCareerName').textContent = name;
                    loadSubjects(currentGrade, currentSemester);
                }
            } catch (e) {}
        }

        async function loadSubjects(grade, semester) {
            document.querySelectorAll('#gradeTabs .nav-link').forEach(b => b.classList.remove('active', 'shadow-sm', 'bg-primary', 'text-white'));
            const activeBtn = document.querySelector(`#gradeTabs button[data-grade="${grade}"]`);
            if(activeBtn) activeBtn.classList.add('active', 'shadow-sm', 'bg-primary', 'text-white');
            
            const container = document.getElementById('subjectContainer');
            container.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-primary"></div></div>';

            try {
                const res = await fetch(`../api/curriculum/get.php?school_id=${SCHOOL_ID}&grade=${grade}&semester=${semester}`);
                const json = await res.json();
                if (json.success) {
                    groupDataCache = json.data.hs_subject_groups; 
                    renderSubjects(groupDataCache);
                } else {
                    container.innerHTML = '<div class="alert alert-warning text-center small">등록된 과목이 없습니다.</div>';
                }
            } catch (e) { 
                container.innerHTML = '<div class="alert alert-danger small">데이터 로드 실패</div>'; 
            }
        }

        function renderSubjects(groups) {
            const container = document.getElementById('subjectContainer');
            container.innerHTML = "";
            
            if (!groups || groups.length === 0) {
                container.innerHTML = '<div class="text-center text-muted py-5 small">표시할 과목이 없습니다.</div>';
                return;
            }

            let requiredHtml = "";
            let electiveHtml = "";

            groups.forEach(group => {
                const isRequiredGroup = (group.is_required == 1 || group.is_required == true);
                let selectText = "";
                if (!isRequiredGroup) {
                    const min = parseInt(group.min_selection) || 0;
                    const max = parseInt(group.max_selection) || 0;
                    if (min > 0 && max > 0) {
                        selectText = min === max ? `(${min}과목 필수)` : `(${min}~${max}과목 선택 가능)`;
                    } else if (min > 0) {
                        selectText = `(최소 ${min}과목 이상)`;
                    }
                }

                const subjects = group.available_subjects.map(sub => {
                    const selectionKey = `${sub.name}_${currentGrade}_${currentSemester}`;
                    
                    if (isRequiredGroup) {
                        mySubjects.add(sub.name);
                        mySelections.add(selectionKey);
                    }

                    const isSelected = mySelections.has(selectionKey);
                    const isRec = recommendedSubjects.has(sub.name);
                    const recInfo = recDetailsMap.get(sub.name);

                    let badgeHtml = '';
                    if (isRec && recInfo && recInfo.desc) {
                        const desc = recInfo.desc;
                        if (desc.includes('서울대')) badgeHtml += `<span class="badge badge-snu extra-small ms-1">서울대</span>`;
                        else if (desc.includes('5개대')) badgeHtml += `<span class="badge badge-5univ extra-small ms-1">5개대</span>`;
                        else badgeHtml += `<span class="badge badge-common extra-small ms-1">추천</span>`;
                    } else if (isRec) {
                        badgeHtml = `<span class="recommendation-badge animate-fade-in">추천</span>`;
                    }

                    const clickAttr = isRequiredGroup ? "" : `onclick="toggleSubject(this, '${sub.name}', ${group.id})"`;
                    const styleAttr = isRequiredGroup ? 'style="cursor: default; opacity: 0.95; border-left-color: #dc3545;"' : "";
                    const descText = sub.description || "";
                    const descHtml = descText ? `<div class="d-flex justify-content-between align-items-end mt-2"><div class="text-secondary extra-small text-truncate" style="font-size:0.7rem; opacity:0.8; max-width:80%;">${descText}</div><button class="btn-detail" onclick="showSubjectDetail(event, '${sub.name}', '${sub.category || "교과"}', '${descText.replace(/'/g, "\\'")}')">상세</button></div>` : "";

                    return `
                        <div class="col-6 col-md-4 mb-2">
                            <div class="glass-card p-2 px-3 subject-card ${isSelected ? 'selected' : ''} ${isRec ? 'recommended' : ''}" 
                                 ${clickAttr} ${styleAttr}>
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <div class="text-muted extra-small fw-bold text-truncate">${group.group_name}</div>
                                    ${isRec && !badgeHtml ? '<i class="bi bi-star-fill text-warning extra-small"></i>' : ''}
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <div class="fw-bold text-dark d-flex align-items-center flex-wrap gap-1 small" style="line-height:1.2;">
                                        ${sub.name} ${isRequiredGroup ? '<span class="badge bg-danger-subtle text-danger extra-small ms-1">필수</span>' : ''} ${badgeHtml}
                                    </div>
                                    <span class="badge bg-light text-secondary border extra-small">${sub.credits || 4}</span>
                                </div>
                                ${descHtml}
                            </div>
                        </div>
                    `;
                }).join('');

                if (isRequiredGroup) { requiredHtml += subjects; } 
                else {
                    electiveHtml += `
                        <div class="mb-4 animate-fade-in">
                            <h6 class="fw-bold mb-2 d-flex align-items-center text-dark small">
                                <div class="roadmap-line"></div>${group.group_name} 
                                <span class="text-primary ms-2" style="font-size:0.7rem;">${selectText}</span>
                            </h6>
                            <div class="row g-2">${subjects}</div>
                        </div>
                    `;
                }
            });

            let finalContent = "";
            if (requiredHtml) {
                finalContent += `
                    <div class="mb-5 animate-fade-in">
                        <h6 class="fw-bold mb-3 d-flex align-items-center text-danger small">
                            <div class="roadmap-line" style="background: #dc3545;"></div>📌 학교 지정 필수 과목 (자동 선택)
                        </h6>
                        <div class="row g-2">${requiredHtml}</div>
                    </div>
                    <hr class="my-4 opacity-25">
                `;
            }
            finalContent += electiveHtml;
            container.innerHTML = finalContent;
            
            updateSimulation();
        }

        function showSubjectDetail(e, name, category, desc) {
            e.stopPropagation();
            document.getElementById('detailModalTitle').textContent = name;
            document.getElementById('detailModalCategory').textContent = category;
            document.getElementById('detailModalDesc').textContent = desc;
            new bootstrap.Modal(document.getElementById('subjectDetailModal')).show();
        }

        async function toggleSubject(el, name, groupId) {
            const selectionKey = `${name}_${currentGrade}_${currentSemester}`;
            const isAdding = !mySelections.has(selectionKey);

            if (isAdding) {
                const group = groupDataCache.find(g => g.id == groupId);
                if (group && group.max_selection > 0) {
                    const selectedCount = group.available_subjects.filter(s => mySelections.has(`${s.name}_${currentGrade}_${currentSemester}`)).length;
                    if (selectedCount >= group.max_selection) {
                        alert(`해당 그룹에서는 최대 ${group.max_selection}과목까지만 선택할 수 있습니다.`);
                        return;
                    }
                }
                mySubjects.add(name);
                mySelections.add(selectionKey);
                el.classList.add('selected');
            } else {
                mySelections.delete(selectionKey);
                let foundInOther = false;
                for(let key of mySelections) { if(key.startsWith(name + "_")) { foundInOther = true; break; } }
                if(!foundInOther) mySubjects.delete(name);
                el.classList.remove('selected');
            }
            await updateSimulation();
        }

        async function updateSimulation() {
            try {
                const res = await fetch('../api/simulation/verify.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ school_id: SCHOOL_ID, student_id: STUDENT_ID, subjects: Array.from(mySubjects) })
                });
                const json = await res.json();
                if (json.success) {
                    lastSimulationData = json.data; // ★ 분석용 데이터 저장
                    updateStatusUI(json.data);
                }
            } catch (e) {}
        }

        function updateStatusUI(data) {
            const total = data.total_credits;
            document.getElementById('totalCredits').textContent = total;
            document.getElementById('totalCreditProgress').style.width = Math.min(100, (total / 192) * 100) + '%';
            
            const badge = document.getElementById('mainStatusBadge');
            if (data.is_passed) {
                badge.className = 'badge bg-success rounded-pill p-1 px-2 extra-small animate-fade-in';
                badge.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i>가능';
            } else {
                badge.className = 'badge bg-secondary rounded-pill p-1 px-2 extra-small';
                badge.textContent = '진행중';
            }
            
            const areaList = document.getElementById('areaStatsList');
            areaList.innerHTML = data.areas.map(area => `
                <div class="area-stat-item">
                    <div class="d-flex justify-content-between extra-small mb-1">
                        <span class="fw-bold text-dark">${area.name}</span>
                        <span class="${area.is_satisfied ? 'text-success' : 'text-danger'} fw-bold">
                            ${area.earned} / <span class="text-muted" style="font-size: 0.8em;">필수</span> ${area.required}
                        </span>
                    </div>
                    <div class="progress" style="height: 4px; background-color:rgba(0,0,0,0.05);"><div class="progress-bar ${area.is_satisfied ? 'bg-success' : 'bg-danger'}" style="width: ${Math.min(100, (area.earned/area.required)*100)}%"></div></div>
                </div>`).join('');
        }

        // ★ [새 기능] 상세 분석 모달 열기 및 데이터 시각화
        function openAnalysisModal() {
            // 1. 학년별 리스트 생성
            const grades = { 1: [], 2: [], 3: [] };
            
            mySelections.forEach(key => {
                const parts = key.split('_');
                const name = parts.slice(0, parts.length - 2).join('_'); 
                const grade = parseInt(parts[parts.length - 2]);
                const semester = parseInt(parts[parts.length - 1]);
                
                if (grades[grade]) {
                    grades[grade].push({ name, semester });
                }
            });

            // 정렬 및 렌더링
            for (let g = 1; g <= 3; g++) {
                grades[g].sort((a, b) => a.semester - b.semester);
                const container = document.getElementById(`listGrade${g}`);
                if (grades[g].length === 0) {
                    container.innerHTML = '<span class="text-muted small text-center py-3">선택 없음</span>';
                } else {
                    container.innerHTML = grades[g].map(sub => 
                        `<div class="bg-white p-2 rounded border shadow-sm small d-flex justify-content-between">
                            <span>${sub.name}</span>
                            <span class="badge bg-light text-secondary border">${sub.semester}학기</span>
                        </div>`
                    ).join('');
                }
            }

            // 2. 졸업 요건 상세 진단 테이블 생성
            if (lastSimulationData) {
                const tbody = document.getElementById('analysisTableBody');
                tbody.innerHTML = lastSimulationData.areas.map(area => {
                    const diff = area.earned - area.required;
                    let msg = "";
                    let statusClass = "";
                    
                    if (diff >= 0) {
                        msg = `<i class="bi bi-check-circle-fill me-1"></i>필수 학점 충족 (${diff > 0 ? '+' + diff + ' 초과 달성' : '딱 맞음'})`;
                        statusClass = "status-ok";
                    } else {
                        // 부족한 학점을 채우려면 몇 과목(대략 4학점 기준) 더 들어야 하는지 계산
                        const needed = Math.abs(diff);
                        const subCount = Math.ceil(needed / 4); 
                        msg = `<i class="bi bi-exclamation-triangle-fill me-1"></i><strong>${needed}학점 부족!</strong> (약 ${subCount}과목 더 선택 필요)`;
                        statusClass = "status-warn";
                    }

                    return `
                        <tr>
                            <td class="fw-bold">${area.name}</td>
                            <td>${area.earned} / ${area.required}</td>
                            <td>
                                <div class="progress" style="height: 6px;">
                                    <div class="progress-bar ${diff >= 0 ? 'bg-success' : 'bg-danger'}" 
                                         style="width: ${Math.min(100, (area.earned/area.required)*100)}%"></div>
                                </div>
                            </td>
                            <td class="${statusClass} text-start ps-4">${msg}</td>
                        </tr>
                    `;
                }).join('');
            }

            new bootstrap.Modal(document.getElementById('analysisModal')).show();
        }

        async function saveSimulation() {
            try {
                const subjectsToSave = [];
                mySelections.forEach(key => {
                    const lastUnder = key.lastIndexOf('_');
                    const secondLastUnder = key.lastIndexOf('_', lastUnder - 1);
                    const name = key.substring(0, secondLastUnder);
                    const grade = parseInt(key.substring(secondLastUnder + 1, lastUnder));
                    const semester = parseInt(key.substring(lastUnder + 1));
                    if (grade === 1) return; 
                    subjectsToSave.push({ name: name, grade: grade, semester: semester });
                });

                const res = await fetch('../api/student/save_selection.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ student_id: STUDENT_ID, selections: subjectsToSave })
                });
                const json = await res.json();
                if (json.success) alert('저장 완료');
                else alert('실패: ' + json.message);
            } catch (e) { alert('오류'); }
        }

        async function resetSim() { 
            if(confirm('정말 초기화하시겠습니까?\n저장된 2, 3학년 선택 내역이 모두 삭제됩니다.')) { 
                try {
                    const res = await fetch('../api/student/reset_selection.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ student_id: STUDENT_ID })
                    });
                    const json = await res.json();
                    if (json.success) {
                        mySubjects.clear(); mySelections.clear(); recommendedSubjects.clear();
                        await preloadAllMandatorySubjects();
                        loadSubjects(currentGrade, currentSemester);
                        alert('초기화 완료되었습니다.');
                    } else { alert('초기화 실패: ' + json.message); }
                } catch (e) { alert('서버 통신 오류'); }
            } 
        }
    </script>
</body>
</html>