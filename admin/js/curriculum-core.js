// curriculum-core.js - 핵심 데이터 로직

// 🚨 무한루프 방지를 위한 상태 관리 변수들
let isLoadingSubjects = false;
let isLoadingGroups = false;
let isSaving = false;
let lastLoadTime = 0;
const MIN_LOAD_INTERVAL = 2000; // 2초 간격 제한

// 기존 전역 변수들
let currentGrade = 2;
let currentGroupId = null;
let currentAreaTab = {
    2: 'korean',
    3: 'korean'
}; // 학년별 독립적 교과 탭 상태
let allSubjects = [];
let gradeGroups = {
    2: [],
    3: []
};
let creditChanges = new Map(); // 학점 변경사항 추적

// 2-3학년 과목 중복 방지를 위한 추적
let selectedSubjectsByGrade = {
    2: new Set(),
    3: new Set()
};

// 그룹별 커스텀 학점 정보 저장
let groupCustomCredits = {};

// 교과 영역 정의 (국영수사과예술체육기타 순서)
const subjectAreas = {
    'korean': { name: '국어', icon: '📝', areas: ['국어'] },
    'english': { name: '영어', icon: '🌍', areas: ['영어'] },
    'math': { name: '수학', icon: '🔢', areas: ['수학'] },
    'social': { name: '사회', icon: '🏛️', areas: ['사회'] },
    'science': { name: '과학', icon: '🔬', areas: ['과학'] },
    'arts': { name: '예술', icon: '🎨', areas: ['예술'] },
    'pe': { name: '체육', icon: '💪', areas: ['체육'] },
    'other': { name: '기타', icon: '📚', areas: ['기타', '교양'] }
};

// 시스템 상태 업데이트
function updateSystemStatus(message, type = 'info') {
    const statusElement = document.getElementById('systemStatus');
    const statusContainer = statusElement.closest('.alert');
    
    statusElement.textContent = message;
    
    // 알림 타입 변경
    statusContainer.className = `alert alert-${type} mb-4`;
}

// 🔄 API에서 과목 데이터 로드 (공통과목 제외) - 무한 호출 방지
async function loadSubjects() {
    // 중복 호출 방지
    if (isLoadingSubjects) {
        console.log('⚠️ loadSubjects 이미 실행 중, 건너뜀');
        return;
    }
    
    // 최소 간격 체크
    const now = Date.now();
    if (now - lastLoadTime < MIN_LOAD_INTERVAL) {
        console.log('⚠️ loadSubjects 호출 간격이 너무 짧음, 건너뜀');
        return;
    }
    
    isLoadingSubjects = true;
    lastLoadTime = now;
    
    try {
        updateSystemStatus('과목 데이터 로딩 중...', 'info');
        console.log('🔄 과목 데이터 로딩 시작...');
        
        const response = await fetch(`../api/subjects/list.php?school_id=${schoolId}`, {
            headers: {
                'Cache-Control': 'no-cache'
            }
        });
        console.log('📡 API 응답 상태:', response.status);
        
        if (!response.ok) {
            throw new Error(`HTTP 오류! 상태: ${response.status}`);
        }
        
        const data = await response.json();
        console.log('📦 API 응답 데이터:', data);
        
        if (data.success) {
            // 공통과목 필터링 - 화면에서 완전히 제외
            allSubjects = (data.data.subjects || []).filter(subject => {
                return subject.type !== 'common';
            });
            
            updateSystemStatus(`총 ${allSubjects.length}개 과목 로드 완료 (공통과목 제외)`, 'success');
            console.log(`✅ 공통과목 제외 후 ${allSubjects.length}개 과목 로드 완료`);
            
        } else {
            throw new Error(data.message || '과목 데이터 로드 실패');
        }
    } catch (error) {
        console.error('❌ 과목 로드 오류:', error);
        updateSystemStatus('과목 로드 실패 - 더미 데이터로 진행', 'warning');
        
        // 더미 데이터도 공통과목 제외
        allSubjects = getDummySubjects();
    } finally {
        isLoadingSubjects = false;
        console.log('✅ loadSubjects 완료');
    }
}

// 🔄 API에서 그룹 데이터 로드 - 커스텀 학점 정보 포함
async function loadGroups() {
    if (isLoadingGroups) {
        console.log('⚠️ loadGroups 이미 실행 중, 건너뜀');
        return;
    }
    
    isLoadingGroups = true;
    
    try {
        updateSystemStatus('그룹 데이터 로딩 중...', 'info');
        console.log('🔄 그룹 데이터 로딩 시작...');
        
        // 2학년과 3학년 그룹 각각 로드
        for (const grade of [2, 3]) {
            try {
                console.log(`📡 ${grade}학년 그룹 API 호출 중...`);
                
                const response = await fetch(`../api/curriculum/get.php?grade=${grade}&school_id=${schoolId}`, {
                    method: 'GET',
                    headers: {
                        'Cache-Control': 'no-cache',
                        'Content-Type': 'application/json'
                    }
                });
                
                console.log(`📡 ${grade}학년 API 응답 상태:`, response.status);
                
                if (response.ok) {
                    const data = await response.json();
                    console.log(`📦 ${grade}학년 API 응답 데이터:`, data);
                    
                    if (data.success) {
                        const responseData = data.data;
                        if (responseData && responseData.subject_groups && Array.isArray(responseData.subject_groups)) {
                            // 그룹 데이터를 올바른 형식으로 변환
                            gradeGroups[grade] = responseData.subject_groups.map(group => {
                                console.log(`📋 ${grade}학년 그룹 처리 중:`, group.group_name);
                                console.log('  - 원본 그룹 데이터:', group);
                                console.log('  - subject_credits:', group.subject_credits);
                                
                                const mappedGroup = {
                                    id: group.id, // ID를 문자열이나 숫자 그대로 사용
                                    grade: parseInt(group.grade),
                                    group_name: group.group_name || '',
                                    description: group.description || '',
                                    semester: parseInt(group.semester) || 1,
                                    min_selection: parseInt(group.min_selection) || 1,
                                    max_selection: parseInt(group.max_selection) || 1,
                                    is_required: group.is_required === true || group.is_required === 1 ? 1 : 0,
                                    target_track: group.target_track || '전체',
                                    subjects: group.subjects || [], // 과목 배열
                                    subject_credits: group.subject_credits || {}, // 커스텀 학점 정보
                                    subject_count: group.subject_count || 0,
                                    school_id: parseInt(group.school_id) || 1,
                                    created_at: group.created_at || '',
                                    updated_at: group.updated_at || ''
                                };
                                
                                // 그룹별 커스텀 학점 정보 저장
                                if (group.subject_credits && Object.keys(group.subject_credits).length > 0) {
                                    groupCustomCredits[group.id] = group.subject_credits;
                                    console.log(`  ✅ 커스텀 학점 저장됨:`, group.subject_credits);
                                } else {
                                    // 서버에서 안 오면 로컬 스토리지에서 확인
                                    const savedCredits = localStorage.getItem(`group_credits_${group.id}`);
                                    if (savedCredits) {
                                        try {
                                            const parsedCredits = JSON.parse(savedCredits);
                                            groupCustomCredits[group.id] = parsedCredits;
                                            mappedGroup.subject_credits = parsedCredits;
                                            console.log(`  📦 로컬 스토리지에서 커스텀 학점 복원:`, parsedCredits);
                                        } catch (e) {
                                            console.error('로컬 스토리지 파싱 오류:', e);
                                        }
                                    } else {
                                        console.log(`  ⚠️ 커스텀 학점 정보 없음`);
                                    }
                                }
                                
                                return mappedGroup;
                            });
                            
                            console.log(`✅ ${grade}학년: ${gradeGroups[grade].length}개 그룹 로드됨`);
                            console.log(`🔍 ${grade}학년 그룹 ID들:`, gradeGroups[grade].map(g => g.id));
                        } else {
                            gradeGroups[grade] = [];
                            console.log(`📝 ${grade}학년: 저장된 그룹 없음 (subject_groups가 없거나 배열이 아님)`);
                        }
                    } else {
                        console.warn(`⚠️ ${grade}학년 그룹 로드 실패:`, data.Message || data.message);
                        gradeGroups[grade] = [];
                    }
                } else {
                    console.warn(`⚠️ ${grade}학년 그룹 API 오류:`, response.status, response.statusText);
                    gradeGroups[grade] = [];
                }
            } catch (error) {
                console.error(`❌ ${grade}학년 그룹 로드 중 오류:`, error);
                gradeGroups[grade] = [];
            }
            
            // UI 업데이트
            refreshGroupList(grade);
        }
        
        // 기존 선택된 과목들 추적
        trackExistingSelections();
        
        // 전체 통계 로그
        const total2 = gradeGroups[2].length;
        const total3 = gradeGroups[3].length;
        const totalGroups = total2 + total3;
        
        if (totalGroups > 0) {
            updateSystemStatus(`시스템 준비 완료! (2학년: ${total2}개, 3학년: ${total3}개 그룹)`, 'success');
            console.log(`📊 총 ${totalGroups}개 그룹 로드 완료`);
            console.log('🔍 전체 그룹 데이터:', gradeGroups);
            console.log('💰 커스텀 학점 정보:', groupCustomCredits);
        } else {
            updateSystemStatus('시스템 준비 완료! (저장된 그룹 없음)', 'info');
            console.log('📝 저장된 그룹이 없습니다');
        }
        
    } catch (error) {
        console.error('❌ 전체 그룹 로드 오류:', error);
        updateSystemStatus('그룹 로드 실패', 'warning');
        
        // 빈 배열로 초기화
        gradeGroups[2] = [];
        gradeGroups[3] = [];
        
        refreshGroupList(2);
        refreshGroupList(3);
    } finally {
        isLoadingGroups = false;
        console.log('✅ loadGroups 완료');
    }
}

// 🔧 기존 선택된 과목 추적을 위한 함수 (수정됨)
function trackExistingSelections() {
    // 추적 데이터 초기화
    selectedSubjectsByGrade = {
        2: new Set(),
        3: new Set()
    };
    
    console.log('📊 기존 선택 과목 추적 시작...');
    
    [2, 3].forEach(grade => {
        const groups = gradeGroups[grade] || [];
        console.log(`${grade}학년 그룹 수:`, groups.length);
        
        groups.forEach(group => {
            if (group.subjects && Array.isArray(group.subjects)) {
                group.subjects.forEach(subjectName => {
                    selectedSubjectsByGrade[grade].add(subjectName);
                });
            }
        });
        
        console.log(`${grade}학년 선택된 과목:`, Array.from(selectedSubjectsByGrade[grade]));
    });
}

// 더미 데이터 생성 함수 (3학년 과목 추가)
function getDummySubjects() {
    return [
        // 과학 과목들
        { name: '물리학', type: 'general', area: '과학', credits: 4, original_credits: 4, is_customized: false },
        { name: '화학', type: 'general', area: '과학', credits: 4, original_credits: 4, is_customized: false },
        { name: '생명과학', type: 'general', area: '과학', credits: 4, original_credits: 4, is_customized: false },
        { name: '지구과학', type: 'general', area: '과학', credits: 4, original_credits: 4, is_customized: false },
        { name: '물리학 실험', type: 'career', area: '과학', credits: 4, original_credits: 4, is_customized: false },
        { name: '화학 실험', type: 'career', area: '과학', credits: 4, original_credits: 4, is_customized: false },
        { name: '생명과학 실험', type: 'career', area: '과학', credits: 4, original_credits: 4, is_customized: false },
        { name: '과학사', type: 'career', area: '과학', credits: 4, original_credits: 4, is_customized: false },
        
        // 사회 과목들
        { name: '생활과윤리', type: 'general', area: '사회', credits: 4, original_credits: 4, is_customized: false },
        { name: '윤리와사상', type: 'general', area: '사회', credits: 4, original_credits: 4, is_customized: false },
        { name: '한국지리', type: 'general', area: '사회', credits: 4, original_credits: 4, is_customized: false },
        { name: '세계지리', type: 'general', area: '사회', credits: 4, original_credits: 4, is_customized: false },
        { name: '동아시아사', type: 'general', area: '사회', credits: 4, original_credits: 4, is_customized: false },
        { name: '세계사', type: 'general', area: '사회', credits: 4, original_credits: 4, is_customized: false },
        { name: '경제', type: 'general', area: '사회', credits: 4, original_credits: 4, is_customized: false },
        { name: '정치와법', type: 'general', area: '사회', credits: 4, original_credits: 4, is_customized: false },
        { name: '사회문화', type: 'general', area: '사회', credits: 4, original_credits: 4, is_customized: false },
        
        // 수학 과목들
        { name: '대수', type: 'general', area: '수학', credits: 4, original_credits: 4, is_customized: false },
        { name: '미적분', type: 'general', area: '수학', credits: 4, original_credits: 4, is_customized: false },
        { name: '확률과 통계', type: 'general', area: '수학', credits: 4, original_credits: 4, is_customized: false },
        { name: '기하', type: 'career', area: '수학', credits: 4, original_credits: 4, is_customized: false },
        { name: '경제 수학', type: 'career', area: '수학', credits: 4, original_credits: 4, is_customized: false },
        { name: '수학과제 탐구', type: 'career', area: '수학', credits: 4, original_credits: 4, is_customized: false },
        
        // 국어 과목들
        { name: '독서와 작문', type: 'general', area: '국어', credits: 4, original_credits: 4, is_customized: false },
        { name: '문학과 영상', type: 'general', area: '국어', credits: 4, original_credits: 4, is_customized: false },
        { name: '독서 토론과 글쓰기', type: 'general', area: '국어', credits: 4, original_credits: 4, is_customized: false },
        { name: '화법과 작문', type: 'general', area: '국어', credits: 4, original_credits: 4, is_customized: false },
        { name: '언어와 매체', type: 'general', area: '국어', credits: 4, original_credits: 4, is_customized: false },
        { name: '문학', type: 'general', area: '국어', credits: 4, original_credits: 4, is_customized: false },
        
        // 영어 과목들
        { name: '영어 회화', type: 'general', area: '영어', credits: 4, original_credits: 4, is_customized: false },
        { name: '영어 독해와 작문', type: 'general', area: '영어', credits: 4, original_credits: 4, is_customized: false },
        { name: '영어권 문화', type: 'career', area: '영어', credits: 4, original_credits: 4, is_customized: false },
        { name: '진로 영어', type: 'career', area: '영어', credits: 4, original_credits: 4, is_customized: false },
        { name: '영미 문학 읽기', type: 'career', area: '영어', credits: 4, original_credits: 4, is_customized: false },
        
        // 예술 과목들
        { name: '음악', type: 'general', area: '예술', credits: 4, original_credits: 4, is_customized: false },
        { name: '미술', type: 'general', area: '예술', credits: 4, original_credits: 4, is_customized: false },
        { name: '음악 연주', type: 'career', area: '예술', credits: 4, original_credits: 4, is_customized: false },
        { name: '음악 감상과 비평', type: 'career', area: '예술', credits: 4, original_credits: 4, is_customized: false },
        { name: '미술 창작', type: 'career', area: '예술', credits: 4, original_credits: 4, is_customized: false },
        { name: '미술 감상과 비평', type: 'career', area: '예술', credits: 4, original_credits: 4, is_customized: false },
        
        // 체육 과목들
        { name: '체육', type: 'general', area: '체육', credits: 4, original_credits: 4, is_customized: false },
        { name: '운동과 건강', type: 'career', area: '체육', credits: 4, original_credits: 4, is_customized: false },
        { name: '스포츠 생활', type: 'career', area: '체육', credits: 4, original_credits: 4, is_customized: false },
        
        // 기타 과목들
        { name: '철학', type: 'career', area: '기타', credits: 4, original_credits: 4, is_customized: false },
        { name: '논리학', type: 'career', area: '기타', credits: 4, original_credits: 4, is_customized: false },
        { name: '심리학', type: 'career', area: '기타', credits: 4, original_credits: 4, is_customized: false },
        { name: '교육학', type: 'career', area: '기타', credits: 4, original_credits: 4, is_customized: false },
        { name: '종교학', type: 'career', area: '기타', credits: 4, original_credits: 4, is_customized: false }
    ];
}

// 알림 표시 함수
function showAlert(message, type = 'info') {
    const alertClass = {
        'success': 'alert-success',
        'danger': 'alert-danger', 
        'warning': 'alert-warning',
        'info': 'alert-info'
    }[type] || 'alert-info';
    
    const alertHtml = `
        <div class="alert ${alertClass} alert-dismissible fade show position-fixed" 
             style="top: 80px; right: 20px; z-index: 1050; min-width: 300px;">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;
    
    document.body.insertAdjacentHTML('beforeend', alertHtml);
    
    // 3초 후 자동 제거
    setTimeout(() => {
        const alerts = document.querySelectorAll('.alert');
        if (alerts.length > 0) {
            alerts[alerts.length - 1].remove();
        }
    }, 3000);
}

// 🔍 디버깅용 함수
function checkNetworkRequests() {
    console.log('🔍 현재 API 호출 상태:');
    console.log('- isLoadingSubjects:', isLoadingSubjects);
    console.log('- isLoadingGroups:', isLoadingGroups);
    console.log('- isSaving:', isSaving);
    console.log('- lastLoadTime:', new Date(lastLoadTime).toLocaleTimeString());
    console.log('- allSubjects 개수:', allSubjects.length);
    console.log('- gradeGroups:', gradeGroups);
    console.log('- selectedSubjectsByGrade:', selectedSubjectsByGrade);
    console.log('- groupCustomCredits:', groupCustomCredits);
}

// 전역으로 디버깅 함수 노출
window.checkNetworkRequests = checkNetworkRequests;