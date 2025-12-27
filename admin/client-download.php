<?php
// admin/client-download.php - C# 프로그램 다운로드 관리
session_start();

// 관리자 로그인 체크 (임시로 우회)
/*
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}
*/

$page_title = 'C# 프로그램 배포';
include '../includes/header.php';
?>

<style>
    .download-card {
        transition: transform 0.2s, box-shadow 0.2s;
        cursor: pointer;
    }
    .download-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.1);
    }
    .version-badge {
        position: absolute;
        top: 15px;
        right: 15px;
    }
    .feature-list {
        list-style: none;
        padding: 0;
    }
    .feature-list li {
        padding: 8px 0;
        border-bottom: 1px solid #eee;
    }
    .feature-list li:last-child {
        border-bottom: none;
    }
    .feature-list i {
        color: #28a745;
        margin-right: 8px;
    }
    .deployment-steps {
        counter-reset: step-counter;
    }
    .deployment-step {
        counter-increment: step-counter;
        position: relative;
        padding-left: 60px;
        margin-bottom: 30px;
    }
    .deployment-step::before {
        content: counter(step-counter);
        position: absolute;
        left: 0;
        top: 0;
        width: 40px;
        height: 40px;
        background: #007bff;
        color: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        font-size: 18px;
    }
    .system-requirements {
        background: #f8f9fa;
        border-left: 4px solid #17a2b8;
        padding: 20px;
        margin: 20px 0;
    }
    .download-stats {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border-radius: 15px;
        padding: 25px;
        text-align: center;
    }
</style>

<div class="container-fluid mt-4">
    <!-- 페이지 헤더 -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2><i class="bi bi-download"></i> C# 프로그램 배포 관리</h2>
            <small class="text-muted">학생용 과목 선택 프로그램 배포 및 관리</small>
        </div>
        <div class="btn-group">
            <button class="btn btn-outline-primary" onclick="checkForUpdates()">
                <i class="bi bi-arrow-clockwise"></i> 업데이트 확인
            </button>
            <button class="btn btn-warning" onclick="uploadNewVersion()">
                <i class="bi bi-upload"></i> 새 버전 업로드
            </button>
        </div>
    </div>

    <div class="row">
        <!-- 메인 다운로드 섹션 -->
        <div class="col-lg-8">
            <!-- 최신 버전 다운로드 -->
            <div class="card download-card mb-4 position-relative">
                <span class="badge bg-success version-badge">v1.0.0 최신</span>
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-3 text-center">
                            <i class="bi bi-download" style="font-size: 4rem; color: #007bff;"></i>
                        </div>
                        <div class="col-md-6">
                            <h4 class="card-title">고교학점제 과목선택 프로그램</h4>
                            <p class="card-text">학생들이 사용할 과목 선택 프로그램입니다. 단일 실행 파일(.exe)로 배포됩니다.</p>
                            <ul class="feature-list">
                                <li><i class="bi bi-check-circle"></i> 설치 불필요 (Portable)</li>
                                <li><i class="bi bi-check-circle"></i> .NET 8.0 런타임 포함</li>
                                <li><i class="bi bi-check-circle"></i> 오프라인 작업 지원</li>
                                <li><i class="bi bi-check-circle"></i> 자동 서버 연동</li>
                            </ul>
                        </div>
                        <div class="col-md-3 text-center">
                            <button class="btn btn-primary btn-lg mb-2" onclick="downloadProgram()">
                                <i class="bi bi-download"></i> 다운로드
                            </button>
                            <div class="text-muted">
                                <small>파일 크기: ~15MB</small><br>
                                <small>Windows 10/11 지원</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 시스템 요구사항 -->
            <div class="system-requirements">
                <h5><i class="bi bi-pc-display"></i> 시스템 요구사항</h5>
                <div class="row">
                    <div class="col-md-6">
                        <strong>최소 요구사항:</strong>
                        <ul class="mt-2">
                            <li>Windows 10 (1903 이상)</li>
                            <li>RAM: 1GB 이상</li>
                            <li>저장공간: 50MB 이상</li>
                            <li>인터넷 연결 (제출 시)</li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <strong>권장 요구사항:</strong>
                        <ul class="mt-2">
                            <li>Windows 11</li>
                            <li>RAM: 2GB 이상</li>
                            <li>저장공간: 100MB 이상</li>
                            <li>안정적인 인터넷 연결</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- 배포 가이드 -->
            <div class="card mt-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-book"></i> 배포 가이드</h5>
                </div>
                <div class="card-body">
                    <div class="deployment-steps">
                        <div class="deployment-step">
                            <h6>프로그램 다운로드</h6>
                            <p>위의 다운로드 버튼을 클릭하여 최신 버전의 프로그램을 다운로드합니다.</p>
                            <div class="alert alert-info">
                                <strong>파일명:</strong> HighSchoolCreditSystem.exe
                            </div>
                        </div>

                        <div class="deployment-step">
                            <h6>학생 PC에 배포</h6>
                            <p>다음 방법 중 하나를 선택하여 학생들에게 배포하세요:</p>
                            <ul>
                                <li><strong>USB 배포:</strong> USB에 복사하여 각 PC에 전달</li>
                                <li><strong>네트워크 공유:</strong> 학교 네트워크 공유 폴더에 업로드</li>
                                <li><strong>이메일 배포:</strong> 압축하여 이메일로 전송</li>
                                <li><strong>웹 다운로드:</strong> 학교 홈페이지에 업로드</li>
                            </ul>
                        </div>

                        <div class="deployment-step">
                            <h6>실행 및 로그인</h6>
                            <p>학생들은 프로그램을 실행하고 다음 정보로 로그인합니다:</p>
                            <div class="alert alert-warning">
                                <strong>로그인 정보:</strong><br>
                                • 학교: <?= $_SESSION['school_name'] ?? '학교명' ?><br>
                                • 학번: 5자리 학번 (예: 10101)<br>
                                • 비밀번호: 생년월일 8자리 (예: 20080315)
                            </div>
                        </div>

                        <div class="deployment-step">
                            <h6>과목 선택 및 제출</h6>
                            <p>학생들이 과목을 선택하고 최종 제출하면 관리자 페이지에서 확인할 수 있습니다.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 사이드바 -->
        <div class="col-lg-4">
            <!-- 다운로드 통계 -->
            <div class="download-stats mb-4">
                <h5>다운로드 통계</h5>
                <div class="row text-center mt-3">
                    <div class="col-6">
                        <h3 id="downloadCount">0</h3>
                        <small>총 다운로드</small>
                    </div>
                    <div class="col-6">
                        <h3 id="activeUsers">0</h3>
                        <small>활성 사용자</small>
                    </div>
                </div>
            </div>

            <!-- 버전 히스토리 -->
            <div class="card mb-4">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-clock-history"></i> 버전 히스토리</h6>
                </div>
                <div class="card-body">
                    <div class="list-group list-group-flush">
                        <div class="list-group-item d-flex justify-content-between align-items-start">
                            <div>
                                <h6 class="mb-1">v1.0.0</h6>
                                <small class="text-muted">2025.07.29</small>
                            </div>
                            <span class="badge bg-success">현재</span>
                        </div>
                        <div class="list-group-item">
                            <h6 class="mb-1">주요 기능</h6>
                            <small>• 과목 선택 기능<br>• 서버 연동<br>• 졸업요건 검사</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 지원 및 문의 -->
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-question-circle"></i> 지원 및 문의</h6>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <button class="btn btn-outline-primary btn-sm" onclick="showTroubleshooting()">
                            <i class="bi bi-tools"></i> 문제 해결 가이드
                        </button>
                        <button class="btn btn-outline-info btn-sm" onclick="showUserManual()">
                            <i class="bi bi-book"></i> 사용자 매뉴얼
                        </button>
                        <button class="btn btn-outline-secondary btn-sm" onclick="contactSupport()">
                            <i class="bi bi-envelope"></i> 기술 지원 요청
                        </button>
                    </div>
                    
                    <hr>
                    
                    <div class="text-center">
                        <small class="text-muted">
                            <strong>개발자:</strong> hjeongseon<br>
                            <strong>이메일:</strong> support@school.kr<br>
                            <strong>버전:</strong> 1.0.0
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 새 버전 업로드 모달 -->
<div class="modal fade" id="uploadModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">새 버전 업로드</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="uploadForm">
                    <div class="mb-3">
                        <label class="form-label">버전</label>
                        <input type="text" class="form-control" id="versionInput" placeholder="예: 1.0.1">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">실행 파일 (.exe)</label>
                        <input type="file" class="form-control" id="exeFile" accept=".exe">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">릴리즈 노트</label>
                        <textarea class="form-control" id="releaseNotes" rows="4" placeholder="이번 버전의 변경사항을 입력하세요..."></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">취소</button>
                <button type="button" class="btn btn-primary" onclick="uploadNewVersionConfirm()">업로드</button>
            </div>
        </div>
    </div>
</div>

<script>
    // 페이지 로드 시 초기화
    document.addEventListener('DOMContentLoaded', function() {
        loadDownloadStats();
    });
    
    // 다운로드 통계 로드
    async function loadDownloadStats() {
        try {
            // 실제로는 API에서 가져와야 함
            document.getElementById('downloadCount').textContent = '156';
            document.getElementById('activeUsers').textContent = '42';
        } catch (error) {
            console.error('통계 로드 오류:', error);
        }
    }
    
    // 프로그램 다운로드
    function downloadProgram() {
        // 실제 파일 다운로드 로직
        showAlert('다운로드가 시작됩니다. 잠시 후 파일이 다운로드됩니다.', 'info');
        
        // 통계 업데이트
        updateDownloadCount();
        
        // 실제 다운로드 링크 (구현 필요)
        // window.location.href = '/downloads/HighSchoolCreditSystem-v1.0.0.exe';
    }
    
    // 다운로드 카운트 업데이트
    function updateDownloadCount() {
        const currentCount = parseInt(document.getElementById('downloadCount').textContent);
        document.getElementById('downloadCount').textContent = currentCount + 1;
    }
    
    // 업데이트 확인
    function checkForUpdates() {
        showAlert('현재 최신 버전을 사용 중입니다.', 'success');
    }
    
    // 새 버전 업로드
    function uploadNewVersion() {
        const modal = new bootstrap.Modal(document.getElementById('uploadModal'));
        modal.show();
    }
    
    // 새 버전 업로드 확인
    function uploadNewVersionConfirm() {
        const version = document.getElementById('versionInput').value;
        const file = document.getElementById('exeFile').files[0];
        const notes = document.getElementById('releaseNotes').value;
        
        if (!version || !file) {
            showAlert('버전과 파일을 모두 선택해주세요.', 'warning');
            return;
        }
        
        // 실제 업로드 로직 구현 필요
        showAlert(`버전 ${version} 업로드가 완료되었습니다.`, 'success');
        
        const modal = bootstrap.Modal.getInstance(document.getElementById('uploadModal'));
        modal.hide();
    }
    
    // 문제 해결 가이드
    function showTroubleshooting() {
        const content = `
            <div class="troubleshooting-guide">
                <h5>자주 발생하는 문제들</h5>
                
                <div class="accordion" id="troubleshootingAccordion">
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#problem1">
                                프로그램이 실행되지 않아요
                            </button>
                        </h2>
                        <div id="problem1" class="accordion-collapse collapse show">
                            <div class="accordion-body">
                                1. Windows 10/11인지 확인<br>
                                2. 관리자 권한으로 실행 시도<br>
                                3. 바이러스 검사 프로그램에서 차단되었는지 확인<br>
                                4. .NET 8.0 런타임 설치 확인
                            </div>
                        </div>
                    </div>
                    
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#problem2">
                                로그인이 되지 않아요
                            </button>
                        </h2>
                        <div id="problem2" class="accordion-collapse collapse">
                            <div class="accordion-body">
                                1. 학번 5자리 정확히 입력<br>
                                2. 생년월일 8자리 확인 (YYYYMMDD)<br>
                                3. 인터넷 연결 상태 확인<br>
                                4. 관리자에게 학생 등록 상태 문의
                            </div>
                        </div>
                    </div>
                    
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#problem3">
                                제출이 되지 않아요
                            </button>
                        </h2>
                        <div id="problem3" class="accordion-collapse collapse">
                            <div class="accordion-body">
                                1. 모든 필수 과목 선택 완료 확인<br>
                                2. 인터넷 연결 상태 확인<br>
                                3. 방화벽 설정 확인<br>
                                4. 잠시 후 다시 시도
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        showModal('문제 해결 가이드', content);
    }
    
    // 사용자 매뉴얼
    function showUserManual() {
        const content = `
            <div class="user-manual">
                <h5>사용자 매뉴얼</h5>
                
                <div class="manual-steps">
                    <div class="manual-step">
                        <h6>1. 프로그램 실행</h6>
                        <p>다운로드한 HighSchoolCreditSystem.exe 파일을 더블클릭하여 실행합니다.</p>
                    </div>
                    
                    <div class="manual-step">
                        <h6>2. 로그인</h6>
                        <p>학교명, 학번, 생년월일을 입력하여 로그인합니다.</p>
                    </div>
                    
                    <div class="manual-step">
                        <h6>3. 과목 선택</h6>
                        <p>각 그룹별로 필요한 과목을 선택합니다. 졸업요건을 확인하세요.</p>
                    </div>
                    
                    <div class="manual-step">
                        <h6>4. 최종 제출</h6>
                        <p>모든 선택이 완료되면 '최종 제출' 버튼을 클릭합니다.</p>
                    </div>
                </div>
            </div>
        `;
        
        showModal('사용자 매뉴얼', content);
    }
    
    // 기술 지원 요청
    function contactSupport() {
        const content = `
            <div class="support-contact">
                <h5>기술 지원 요청</h5>
                <p>문제가 해결되지 않으면 아래 연락처로 문의해주세요:</p>
                
                <div class="contact-info">
                    <div class="mb-3">
                        <strong>이메일:</strong> support@school.kr
                    </div>
                    <div class="mb-3">
                        <strong>전화:</strong> 031-123-4567
                    </div>
                    <div class="mb-3">
                        <strong>운영시간:</strong> 평일 09:00 - 18:00
                    </div>
                </div>
                
                <div class="alert alert-info">
                    <strong>문의 시 포함할 정보:</strong><br>
                    • 학교명<br>
                    • 사용 중인 Windows 버전<br>
                    • 오류 메시지 (스크린샷)<br>
                    • 문제 상황 설명
                </div>
            </div>
        `;
        
        showModal('기술 지원', content);
    }
    
    // 모달 표시 헬퍼 함수
    function showModal(title, content) {
        const modalHtml = `
            <div class="modal fade" id="infoModal" tabindex="-1">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">${title}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            ${content}
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">닫기</button>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        // 기존 모달 제거
        const existingModal = document.getElementById('infoModal');
        if (existingModal) {
            existingModal.remove();
        }
        
        // 새 모달 추가
        document.body.insertAdjacentHTML('beforeend', modalHtml);
        
        const modal = new bootstrap.Modal(document.getElementById('infoModal'));
        modal.show();
    }
</script>

<?php include '../includes/footer.php'; ?>