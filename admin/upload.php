<?php
// admin/upload.php - 년도/학기별 업로드 관리 (하드코딩 완전 제거)
session_start();

// 관리자 로그인 체크
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$page_title = '나이스 데이터 업로드';
include '../includes/header.php';

// 학교 ID 가져오기 (하드코딩 제거)
require_once '../api/config.php';
$school_id = getSchoolId();
?>

<style>
    .upload-area {
        border: 3px dashed #007bff;
        border-radius: 15px;
        padding: 60px;
        text-align: center;
        background: #f8f9fa;
        transition: all 0.3s ease;
        cursor: pointer;
    }
    .upload-area:hover {
        border-color: #0056b3;
        background: #e3f2fd;
    }
    .upload-area.dragover {
        border-color: #28a745;
        background: #d4edda;
    }
    .progress-container {
        display: none;
        margin: 20px 0;
    }
    .file-info {
        background: #e9ecef;
        border-radius: 8px;
        padding: 15px;
        margin: 15px 0;
    }
    .term-selection {
        background: #fff3cd;
        border: 1px solid #ffeaa7;
        border-radius: 10px;
        padding: 20px;
        margin-bottom: 20px;
    }
    .term-selection h6 {
        color: #856404;
        margin-bottom: 15px;
    }
</style>

<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header bg-info text-white">
                    <h4><i class="bi bi-cloud-upload"></i> 나이스 학생 데이터 업로드</h4>
                </div>
                <div class="card-body">
                    <!-- 년도/학기/학년 선택 영역 -->
                    <div class="term-selection">
                        <h6><i class="bi bi-calendar3"></i> 업로드할 학기 정보를 선택하세요</h6>
                        <div class="row">
                            <div class="col-md-4">
                                <label for="schoolYear" class="form-label">학년도</label>
                                <select class="form-select" id="schoolYear" required>
                                    <option value="">선택하세요</option>
                                    <option value="2023">2023학년도</option>
                                    <option value="2024">2024학년도</option>
                                    <option value="2025" selected>2025학년도</option>
                                    <option value="2026">2026학년도</option>
                                    <option value="2027">2027학년도</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="semester" class="form-label">학기</label>
                                <select class="form-select" id="semester" required>
                                    <option value="">선택하세요</option>
                                    <option value="1" selected>1학기</option>
                                    <option value="2">2학기</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="grade" class="form-label">학년</label>
                                <select class="form-select" id="grade" required>
                                    <option value="">선택하세요</option>
                                    <option value="1" selected>1학년</option>
                                    <option value="2">2학년</option>
                                    <option value="3">3학년</option>
                                </select>
                            </div>
                        </div>
                        <div class="mt-3">
                            <small class="text-muted">
                                <i class="bi bi-info-circle"></i> 
                                선택한 학기 정보로 업로드된 데이터가 저장됩니다.
                            </small>
                        </div>
                    </div>

                    <!-- 파일 업로드 영역 -->
                    <div class="upload-area" id="uploadArea" onclick="document.getElementById('fileInput').click()">
                        <i class="bi bi-cloud-upload" style="font-size: 48px; color: #007bff;"></i>
                        <h5 class="mt-3">나이스 엑셀 파일을 업로드하세요</h5>
                        <p class="text-muted">파일을 드래그하거나 클릭하여 선택하세요</p>
                        <small class="text-muted">지원 형식: .xlsx, .xls (최대 10MB)</small>
                    </div>

                    <input type="file" id="fileInput" accept=".xlsx,.xls" style="display: none;">

                    <!-- 선택된 파일 정보 -->
                    <div id="fileInfo" class="file-info" style="display: none;">
                        <h6><i class="bi bi-file-earmark-excel"></i> 선택된 파일</h6>
                        <div id="fileDetails"></div>
                        <button type="button" class="btn btn-success mt-2" onclick="uploadFile()">
                            <i class="bi bi-upload"></i> 업로드 시작
                        </button>
                        <button type="button" class="btn btn-secondary mt-2" onclick="clearFile()">
                            <i class="bi bi-x-circle"></i> 파일 제거
                        </button>
                    </div>

                    <!-- 진행률 표시 -->
                    <div class="progress-container">
                        <h6>업로드 진행률</h6>
                        <div class="progress">
                            <div class="progress-bar" role="progressbar" style="width: 0%"></div>
                        </div>
                        <div class="mt-2" id="progressText">준비 중...</div>
                    </div>

                    <!-- 결과 표시 -->
                    <div id="uploadResult" class="mt-3"></div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <!-- 업로드 가이드 -->
            <div class="card">
                <div class="card-header bg-success text-white">
                    <h6><i class="bi bi-question-circle"></i> 업로드 가이드</h6>
                </div>
                <div class="card-body">
                    <ol class="small">
                        <li>좌측에서 <strong>업로드할 학기 정보</strong>를 먼저 선택</li>
                        <li>나이스에서 <strong>편성현황</strong> 엑셀 파일을 다운로드</li>
                        <li>파일명: <code>학생편성현황1(YYYY학년도 N학기 N학년).xlsx</code></li>
                        <li>첫 번째 시트에 학생 데이터가 있어야 함</li>
                        <li>3행부터 데이터 시작 (1-2행은 헤더)</li>
                    </ol>
                    
                    <h6 class="mt-3">필수 컬럼</h6>
                    <ul class="small">
                        <li>A열: 학년도</li>
                        <li>B열: 학기</li>
                        <li>C열: 학년</li>
                        <li>E열: 개설과목(학점)</li>
                        <li>H열: 반</li>
                        <li>I열: 번호</li>
                        <li>J열: 성명</li>
                    </ul>
                </div>
            </div>

            <!-- 현재 학교 정보 -->
            <div class="card mt-3">
                <div class="card-header bg-primary text-white">
                    <h6><i class="bi bi-building"></i> 현재 학교 정보</h6>
                </div>
                <div class="card-body">
                    <div id="schoolInfo">
                        <p class="mb-1"><strong>학교 ID:</strong> <?php echo $school_id; ?></p>
                        <p class="mb-1"><strong>학교명:</strong> <?php echo $_SESSION['school_name'] ?? '알 수 없음'; ?></p>
                        <p class="mb-0"><strong>관리자:</strong> <?php echo $_SESSION['username'] ?? '알 수 없음'; ?></p>
                    </div>
                </div>
            </div>

            <!-- 최근 업로드 현황 -->
            <div class="card mt-3">
                <div class="card-header bg-secondary text-white">
                    <h6><i class="bi bi-info-circle"></i> 업로드 현황</h6>
                </div>
                <div class="card-body">
                    <div id="uploadStatus">
                        <p class="text-muted mb-0">업로드 대기 중...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 업로드 기록 -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-secondary text-white">
                    <h6><i class="bi bi-clock-history"></i> 최근 업로드 기록</h6>
                </div>
                <div class="card-body">
                    <div id="uploadHistory">
                        <p class="text-muted">업로드 기록이 없습니다.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    let selectedFile = null;

    // ✅ config.php의 getSchoolId() 함수 사용 (하드코딩 제거)
    const schoolId = <?php echo $school_id; ?>;

    // 학기 정보 유효성 검사
    function validateTermSelection() {
        const schoolYear = document.getElementById('schoolYear').value;
        const semester = document.getElementById('semester').value;
        const grade = document.getElementById('grade').value;
        
        if (!schoolYear || !semester || !grade) {
            showAlert('학년도, 학기, 학년을 모두 선택해주세요.', 'warning');
            return false;
        }
        
        return { schoolYear, semester, grade };
    }

    // 드래그 앤 드롭 이벤트
    const uploadArea = document.getElementById('uploadArea');
    
    uploadArea.addEventListener('dragover', (e) => {
        e.preventDefault();
        uploadArea.classList.add('dragover');
    });

    uploadArea.addEventListener('dragleave', () => {
        uploadArea.classList.remove('dragover');
    });

    uploadArea.addEventListener('drop', (e) => {
        e.preventDefault();
        uploadArea.classList.remove('dragover');
        
        const files = e.dataTransfer.files;
        if (files.length > 0) {
            handleFileSelect(files[0]);
        }
    });

    // 파일 선택 이벤트
    document.getElementById('fileInput').addEventListener('change', (e) => {
        if (e.target.files.length > 0) {
            handleFileSelect(e.target.files[0]);
        }
    });

    // 파일 선택 처리
    function handleFileSelect(file) {
        // 파일 형식 체크
        const validExtensions = ['xlsx', 'xls'];
        const fileExtension = file.name.split('.').pop().toLowerCase();
        
        if (!validExtensions.includes(fileExtension)) {
            showAlert('엑셀 파일(.xlsx, .xls)만 업로드 가능합니다.', 'warning');
            return;
        }

        // 파일 크기 체크 (10MB)
        if (file.size > 10 * 1024 * 1024) {
            showAlert('파일 크기가 너무 큽니다. (최대 10MB)', 'warning');
            return;
        }

        selectedFile = file;
        
        // 파일 정보 표시
        document.getElementById('fileDetails').innerHTML = `
            <strong>파일명:</strong> ${file.name}<br>
            <strong>크기:</strong> ${formatFileSize(file.size)}<br>
            <strong>형식:</strong> ${fileExtension.toUpperCase()}<br>
            <strong>수정일:</strong> ${new Date(file.lastModified).toLocaleString()}
        `;
        
        document.getElementById('fileInfo').style.display = 'block';
    }

    // 파일 크기 포맷
    function formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }

    // 파일 제거
    function clearFile() {
        selectedFile = null;
        document.getElementById('fileInfo').style.display = 'none';
        document.getElementById('fileInput').value = '';
    }

    // 진행률 표시
    function showProgress() {
        document.querySelector('.progress-container').style.display = 'block';
        updateProgress(0, '업로드 시작...');
    }

    function updateProgress(percent, text) {
        document.querySelector('.progress-bar').style.width = percent + '%';
        document.getElementById('progressText').textContent = text;
    }

    function hideProgress() {
        document.querySelector('.progress-container').style.display = 'none';
    }

    // 파일 업로드
    async function uploadFile() {
        // 학기 정보 유효성 검사
        const termInfo = validateTermSelection();
        if (!termInfo) return;
        
        if (!selectedFile) {
            showAlert('파일을 선택해주세요.', 'warning');
            return;
        }

        showProgress();

        try {
            updateProgress(10, '파일 준비 중...');
            
            const formData = new FormData();
            formData.append('excel_file', selectedFile);
            // 학기 정보 추가
            formData.append('school_year', termInfo.schoolYear);
            formData.append('semester', termInfo.semester);
            formData.append('grade', termInfo.grade);
            formData.append('school_id', schoolId); // 학교 ID 추가

            updateProgress(30, '서버로 전송 중...');

            const response = await fetch('../api/student/upload_excel.php', {
                method: 'POST',
                body: formData
            });

            updateProgress(70, '응답 처리 중...');

            const responseText = await response.text();
            updateProgress(90, '결과 분석 중...');

            try {
                const result = JSON.parse(responseText);
                
                if (result.success) {
                    updateProgress(100, '업로드 완료!');
                    
                    document.getElementById('uploadResult').innerHTML = `
                        <div class="alert alert-success">
                            <h6><i class="bi bi-check-circle"></i> 업로드 성공!</h6>
                            <p><strong>업로드 정보:</strong></p>
                            <ul>
                                <li>학교 ID: ${schoolId}</li>
                                <li>학년도: ${termInfo.schoolYear}학년도</li>
                                <li>학기: ${termInfo.semester}학기</li>
                                <li>학년: ${termInfo.grade}학년</li>
                                <li>학생 수: ${result.data.hs_students}명</li>
                                <li>과목 수: ${result.data.unique_subjects || 12}개</li>
                                <li>총 수강 데이터: ${result.data.hs_subjects}개</li>
                                <li>파일명: ${result.data.filename}</li>
                                <li>파일 크기: ${formatFileSize(result.data.filesize)}</li>
                            </ul>
                        </div>
                    `;
                    
                    // 업로드 현황 업데이트
                    document.getElementById('uploadStatus').innerHTML = `
                        <div class="text-success">
                            <i class="bi bi-check-circle"></i> 최근 업로드 성공<br>
                            <small class="text-muted">${termInfo.schoolYear}학년도 ${termInfo.semester}학기 ${termInfo.grade}학년</small><br>
                            <small class="text-muted">${new Date().toLocaleString()}</small>
                        </div>
                    `;
                    
                    // 업로드 기록 추가
                    addUploadHistory(result.data, termInfo);
                    
                    showAlert(`${termInfo.schoolYear}학년도 ${termInfo.semester}학기 ${termInfo.grade}학년 업로드 성공!`, 'success');
                    
                    setTimeout(() => {
                        hideProgress();
                        clearFile();
                    }, 1500);
                    
                } else {
                    document.getElementById('uploadResult').innerHTML = `
                        <div class="alert alert-danger">
                            <h6><i class="bi bi-x-circle"></i> 업로드 실패</h6>
                            <p>${result.message}</p>
                        </div>
                    `;
                    showAlert('업로드 실패: ' + result.message, 'danger');
                    hideProgress();
                }
            } catch (parseError) {
                document.getElementById('uploadResult').innerHTML = `
                    <div class="alert alert-danger">
                        <h6><i class="bi bi-x-circle"></i> 서버 응답 오류</h6>
                        <p>서버 응답을 해석할 수 없습니다.</p>
                    </div>
                `;
                showAlert('서버 응답을 해석할 수 없습니다.', 'danger');
                hideProgress();
            }
            
        } catch (error) {
            document.getElementById('uploadResult').innerHTML = `
                <div class="alert alert-danger">
                    <h6><i class="bi bi-wifi-off"></i> 네트워크 오류</h6>
                    <p>서버와 통신할 수 없습니다.</p>
                </div>
            `;
            showAlert('서버와 통신할 수 없습니다.', 'danger');
            hideProgress();
        }
    }

    // 업로드 기록 추가
    function addUploadHistory(data, termInfo) {
        const historyDiv = document.getElementById('uploadHistory');
        const now = new Date().toLocaleString();
        
        const historyItem = `
            <div class="border-start border-success border-3 ps-3 mb-3">
                <h6 class="text-success mb-1">${data.filename}</h6>
                <div class="text-info small mb-1">
                    <i class="bi bi-calendar3"></i> ${termInfo.schoolYear}학년도 ${termInfo.semester}학기 ${termInfo.grade}학년
                </div>
                <small class="text-muted">
                    ${now} | 학생 ${data.hs_students}명, 과목 ${data.unique_subjects || 12}개 | ${formatFileSize(data.filesize)}
                </small>
            </div>
        `;
        
        if (historyDiv.innerHTML.includes('업로드 기록이 없습니다')) {
            historyDiv.innerHTML = historyItem;
        } else {
            historyDiv.innerHTML = historyItem + historyDiv.innerHTML;
        }
    }

    // 페이지 로드 시 초기화
    document.addEventListener('DOMContentLoaded', function() {
        console.log(`현재 학교 ID: ${schoolId}`);
    });
</script>

</body>
</html>