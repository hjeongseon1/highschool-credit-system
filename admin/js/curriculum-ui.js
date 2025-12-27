// curriculum-ui.js - UI 관련 로직

// 🔧 완전 분리된 학년 전환 함수
function switchToGrade(grade) {
    console.log(`🔄 학년 전환: ${currentGrade} → ${grade}`);
    
    currentGrade = grade;
    
    // 탭 활성화
    document.querySelectorAll('.grade-tab').forEach(tab => {
        tab.classList.toggle('active', parseInt(tab.dataset.grade) === grade);
    });
    
    // 내용 전환
    document.querySelectorAll('.tab-content').forEach(content => {
        content.classList.remove('active');
    });
    document.getElementById(`grade${grade}Content`).classList.add('active');
    
    // 그룹 목록 새로고침
    refreshGroupList(grade);
    clearEditForm(grade);
    
    // 기존 선택된 과목들 추적 (분리된 상태로)
    trackExistingSelections();
    
    // 해당 학년에 그룹이 있으면 첫 번째 그룹 선택
    if (gradeGroups[grade] && gradeGroups[grade].length > 0) {
        const firstGroup = gradeGroups[grade][0];
        setTimeout(() => {
            selectGroup(firstGroup.id, grade);
        }, 100);
    }
    
    updateSystemStatus(`${grade}학년 과목 선택 화면`, 'success');
}

// 🔧 학년별 독립적 교과 탭 전환
function switchToArea(areaKey, grade) {
    currentAreaTab[grade] = areaKey;
    
    console.log(`📚 ${grade}학년 ${areaKey} 교과 전환`);
    
    // 해당 학년의 탭만 활성화
    const gradeForm = document.querySelector(`#editForm${grade}`);
    if (!gradeForm) return;
    
    gradeForm.querySelectorAll('.area-tab').forEach(tab => {
        tab.classList.toggle('active', tab.dataset.area === areaKey);
    });
    
    // 해당 학년의 내용만 전환
    gradeForm.querySelectorAll('.area-content').forEach(content => {
        content.classList.remove('active');
    });
    const targetContent = gradeForm.querySelector(`#${areaKey}-content-${grade}`);
    if (targetContent) {
        targetContent.classList.add('active');
    }
    
    // 🆕 교과 탭 클릭 시 자동 그룹명 업데이트
    updateAutoGroupNameByArea(grade, areaKey);
}

// 그룹 목록 새로고침 (분리된 필수/선택 그룹 - 간단한 텍스트 형태)
function refreshGroupList(grade) {
    const allGroups = gradeGroups[grade] || [];
    
    // 필수 그룹과 선택 그룹으로 분리
    const requiredGroups = allGroups.filter(g => g.is_required === 1);
    const optionalGroups = allGroups.filter(g => g.is_required === 0);
    
    // 필수 그룹 목록 업데이트
    const requiredContainer = document.getElementById(`requiredGroupList${grade}`);
    if (requiredGroups.length === 0) {
        requiredContainer.innerHTML = `
            <div class="text-center text-muted py-3">
                <i class="bi bi-pin text-danger"></i><br>
                <small>필수 그룹이 없습니다.</small>
            </div>
        `;
    } else {
        requiredContainer.innerHTML = requiredGroups.map(group => {
            const subjectCount = (group.hs_subjects || []).length;
            const subjectNames = (group.hs_subjects || []).slice(0, 3).join(', ');
            const hasMoreSubjects = (group.hs_subjects || []).length > 3;
            const subjectDisplay = subjectNames + (hasMoreSubjects ? ` 외 ${subjectCount - 3}개` : '');
            
            return `
                <div class="group-item-simple required-group ${currentGroupId == group.id ? 'active' : ''}" 
                     onclick="selectGroup('${group.id}', ${grade})">
                    <div class="d-flex justify-content-between align-items-start">
                        <div class="flex-grow-1">
                            <div class="group-title text-danger">
                                <i class="bi bi-pin-fill"></i> <strong>${group.group_name}</strong>
                                <span class="group-info">(${group.semester}학기 · ${subjectCount}과목)</span>
                            </div>
                            <div class="group-hs_subjects text-muted">
                                ${subjectCount > 0 ? `▸ ${subjectDisplay}` : '▸ 선택된 과목이 없습니다'}
                            </div>
                        </div>
                        <button class="btn btn-sm btn-outline-danger" 
                                onclick="event.stopPropagation(); deleteGroup('${group.id}', ${grade})"
                                title="그룹 삭제">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </div>
            `;
        }).join('');
    }
    
    // 선택 그룹 목록 업데이트
    const optionalContainer = document.getElementById(`optionalGroupList${grade}`);
    if (optionalGroups.length === 0) {
        optionalContainer.innerHTML = `
            <div class="text-center text-muted py-3">
                <i class="bi bi-collection text-primary"></i><br>
                <small>선택 그룹이 없습니다.</small>
            </div>
        `;
    } else {
        optionalContainer.innerHTML = optionalGroups.map(group => {
            const subjectCount = (group.hs_subjects || []).length;
            const subjectNames = (group.hs_subjects || []).slice(0, 3).join(', ');
            const hasMoreSubjects = (group.hs_subjects || []).length > 3;
            const subjectDisplay = subjectNames + (hasMoreSubjects ? ` 외 ${subjectCount - 3}개` : '');
            
            return `
                <div class="group-item-simple optional-group ${currentGroupId == group.id ? 'active' : ''}" 
                     onclick="selectGroup('${group.id}', ${grade})">
                    <div class="d-flex justify-content-between align-items-start">
                        <div class="flex-grow-1">
                            <div class="group-title text-primary">
                                <i class="bi bi-collection"></i> <strong>${group.group_name}</strong>
                                <span class="group-info">(${group.semester}학기 · ${group.min_selection}~${group.max_selection}개 선택 · ${subjectCount}과목)</span>
                            </div>
                            <div class="group-hs_subjects text-muted">
                                ${subjectCount > 0 ? `▸ ${subjectDisplay}` : '▸ 선택된 과목이 없습니다'}
                            </div>
                        </div>
                        <button class="btn btn-sm btn-outline-primary" 
                                onclick="event.stopPropagation(); deleteGroup('${group.id}', ${grade})"
                                title="그룹 삭제">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </div>
            `;
        }).join('');
    }
}

// 그룹 선택 (수정됨 - 학년별 독립적 처리 + 과목 복원 + 필수/선택 구분)
function selectGroup(groupId, grade) {
    console.log('🔍 selectGroup 호출됨:', { groupId, grade, currentGradeGroups: gradeGroups[grade] });
    
    currentGroupId = groupId;
    currentGrade = grade;
    
    // 그룹 찾기
    let group = gradeGroups[grade].find(g => String(g.id) === String(groupId));
    
    if (!group) {
        console.error('❌ 그룹을 찾을 수 없습니다:', groupId);
        showAlert(`그룹을 찾을 수 없습니다. (ID: ${groupId})`, 'danger');
        return;
    }
    
    console.log('✅ 그룹 찾음:', group);
    
    // 현재 그룹의 커스텀 학점 정보 가져오기
    const customCredits = groupCustomCredits[groupId] || group.subject_credits || {};
    const isRequired = group.is_required === 1;
    
    // 🔧 학년별 독립적 편집 폼 생성 (필수/선택 구분)
    const formContainer = document.getElementById(`editForm${grade}`);
    formContainer.innerHTML = generateEditFormHTML(grade, group.hs_subjects || [], customCredits, isRequired);
    
    // 폼 데이터 채우기
    document.getElementById(`groupId${grade}`).value = group.id;
    document.getElementById(`groupName${grade}`).value = group.group_name || '';
    document.getElementById(`description${grade}`).value = group.description || '';
    document.getElementById(`semester${grade}`).value = group.semester || 1;
    
    // 선택 그룹인 경우에만 선택 개수 설정
    if (!isRequired) {
        document.getElementById(`minSelection${grade}`).value = group.min_selection || 1;
        document.getElementById(`maxSelection${grade}`).value = group.max_selection || 1;
    }
    
    // 그룹 목록에서 활성화
    refreshGroupList(grade);
    
// 🔧 선택된 과목 기반으로 적절한 교과 탭 자동 선택
const hs_subjects = group.hs_subjects || [];
const areaCount = {};

hs_subjects.forEach(subjectName => {
    const subject = allSubjects.find(s => s.name === subjectName);
    if (subject && subject.area) {
        areaCount[subject.area] = (areaCount[subject.area] || 0) + 1;
    }
});

// 가장 많은 과목이 속한 교과 영역 찾기
let dominantArea = 'korean'; // 기본값
if (Object.keys(areaCount).length > 0) {
    dominantArea = Object.keys(areaCount).reduce((a, b) => 
        areaCount[a] > areaCount[b] ? a : b
    );
    
    // 교과 영역을 탭 키로 변환
    const areaToTab = {
        '국어': 'korean', '영어': 'english', '수학': 'math',
        '사회': 'social', '과학': 'science', '예술': 'arts',
        '체육': 'pe', '기타': 'other', '교양': 'other'
    };
    dominantArea = areaToTab[dominantArea] || 'korean';
}

switchToArea(dominantArea, grade);
    
    // 🆕 저장된 과목들 자동 체크 복원
    setTimeout(() => {
        restoreSelectedSubjects(grade, group.hs_subjects || [], customCredits);
    }, 100);
    
    // 선택 카운트 업데이트
    updateSelectionCount(grade);
    
    const groupType = isRequired ? '필수' : '선택';
    updateSystemStatus(`${groupType} 그룹 편집 중: ${group.group_name}`, 'info');
}

// 새 그룹 추가 (필수/선택 구분)
function addNewGroup(grade, isRequired = false) {
    console.log('🆕 addNewGroup 호출됨 - 학년:', grade, '필수:', isRequired);
    console.log('  - allSubjects 개수:', allSubjects.length);
    console.log('  - selectedSubjectsByGrade:', selectedSubjectsByGrade);
    
    // 임시 그룹 ID 생성
    const newGroupId = `temp_${Date.now()}_${Math.random().toString(36).substr(2, 9)}`;
    
    // 그룹 유형에 따른 기본값 설정
    const groupType = isRequired ? '필수' : '선택';
    const groupCount = gradeGroups[grade].filter(g => g.is_required === (isRequired ? 1 : 0)).length + 1;
    
    // 새 그룹 객체 생성
    const newGroup = {
        id: newGroupId,
        group_name: `새 ${groupType} 그룹 ${groupCount}`,
        description: `새로 생성된 ${groupType} 그룹입니다`,
        grade: grade,
        semester: 1,
        min_selection: isRequired ? 0 : 1,  // 필수는 선택 개수 의미 없음
        max_selection: isRequired ? 0 : 2,  // 필수는 선택 개수 의미 없음
        is_required: isRequired ? 1 : 0,
        target_track: '전체',
        hs_subjects: [],
        subject_credits: {}
    };
    
    // 그룹 배열에 추가
    gradeGroups[grade].push(newGroup);
    
    // 현재 그룹 ID 설정
    currentGroupId = newGroupId;
    currentGrade = grade;
    
    // 그룹 목록 새로고침
    refreshGroupList(grade);
    
    // 편집 폼 생성
    const formContainer = document.getElementById(`editForm${grade}`);
    formContainer.innerHTML = generateEditFormHTML(grade, [], {}, isRequired);
    
    // 기본값 설정
    document.getElementById(`groupId${grade}`).value = newGroupId;
    document.getElementById(`groupName${grade}`).value = newGroup.group_name;
    document.getElementById(`description${grade}`).value = newGroup.description;
    document.getElementById(`semester${grade}`).value = '1';
    
    if (!isRequired) {
        document.getElementById(`minSelection${grade}`).value = '1';
        document.getElementById(`maxSelection${grade}`).value = '2';
    }
    
    updateSelectionCount(grade);
    switchToArea('korean', grade);
    
    const groupTypeText = isRequired ? '필수' : '선택';
    updateSystemStatus(`새 ${groupTypeText} 그룹 생성: ${newGroup.group_name}`, 'success');
    showAlert(`새 ${groupTypeText} 그룹이 생성되었습니다. 과목을 선택하고 저장해주세요.`, 'success');
}

// 🔧 학년별 독립적 편집 폼 HTML 생성 (필수/선택 구분)
function generateEditFormHTML(grade, selectedSubjects = [], customCredits = {}, isRequired = false) {
    const isRequiredGroup = isRequired;
    
    return `
        <form id="groupForm${grade}">
            <input type="hidden" id="groupId${grade}" value="${currentGroupId || ''}">
            <input type="hidden" id="grade${grade}" value="${grade}">
            
            <!-- 그룹 유형 표시 -->
            <div class="alert ${isRequiredGroup ? 'alert-danger' : 'alert-primary'} py-2 mb-3">
                <i class="bi bi-${isRequiredGroup ? 'pin-fill' : 'collection'}"></i>
                <strong>${isRequiredGroup ? '필수 그룹' : '선택 그룹'}</strong> - 
                ${isRequiredGroup ? '학생들이 무조건 이수해야 하는 과목들' : '학생들이 선택하여 이수하는 과목들'}
            </div>
            
            <div class="row mb-3">
                <div class="col-md-6">
                    <label for="groupName${grade}" class="form-label">그룹명</label>
                    <input type="text" class="form-control" id="groupName${grade}" placeholder="예: 수학 선택" required>
                </div>
                <div class="col-md-6">
                    <label for="description${grade}" class="form-label">설명</label>
                    <input type="text" class="form-control" id="description${grade}" placeholder="그룹 설명 (선택사항)">
                </div>
            </div>
            
            <div class="row mb-3">
                <div class="col-md-3">
                    <label for="semester${grade}" class="form-label">학기</label>
                    <select class="form-select" id="semester${grade}">
                        <option value="1">1학기</option>
                        <option value="2">2학기</option>
                        <option value="0">연간</option>
                    </select>
                </div>
                ${!isRequiredGroup ? `
                <div class="col-md-3">
                    <label for="minSelection${grade}" class="form-label">최소 선택</label>
                    <input type="number" class="form-control" id="minSelection${grade}" value="1" min="1" max="10">
                </div>
                <div class="col-md-3">
                    <label for="maxSelection${grade}" class="form-label">최대 선택</label>
                    <input type="number" class="form-control" id="maxSelection${grade}" value="1" min="1" max="10">
                </div>
                ` : `
                <div class="col-md-6">
                    <div class="alert alert-danger py-2 mt-4 mb-0">
                        <i class="bi bi-info-circle"></i> <strong>필수 그룹</strong>은 선택 개수 설정이 필요하지 않습니다.
                    </div>
                </div>
                `}
                <div class="col-md-3">
                    <div class="mt-4">
                        <span class="badge ${isRequiredGroup ? 'bg-danger' : 'bg-primary'} fs-6 py-2 px-3">
                            <i class="bi bi-${isRequiredGroup ? 'pin-fill' : 'collection'}"></i>
                            ${isRequiredGroup ? '필수 이수' : '선택 이수'}
                        </span>
                    </div>
                </div>
            </div>
            
            <div class="mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6><i class="bi bi-book"></i> ${isRequiredGroup ? '필수 이수 과목' : '선택 가능 과목'}</h6>
                    <small class="text-muted">교과를 선택하여 과목을 분류해서 확인하세요</small>
                </div>
                
                <!-- 🔧 학년별 독립적 교과별 탭 -->
                <div class="subject-area-tabs">
                    ${Object.keys(subjectAreas).map(areaKey => `
                        <div class="area-tab ${areaKey === 'korean' ? 'active' : ''}" 
                             data-area="${areaKey}" onclick="switchToArea('${areaKey}', ${grade})">
                            ${subjectAreas[areaKey].icon} ${subjectAreas[areaKey].name}
                        </div>
                    `).join('')}
                </div>
                
                <!-- 🔧 학년별 독립적 교과별 내용 -->
                <div class="subject-areas-content">
                    ${generateAreaContents(grade, selectedSubjects, customCredits)}
                </div>
            </div>
            
            <div class="d-flex justify-content-between">
                <div>
                    <span class="text-muted">${isRequiredGroup ? '필수 과목' : '선택된 과목'}: </span>
                    <span class="badge ${isRequiredGroup ? 'bg-danger' : 'bg-primary'}" id="selectedCount${grade}">0</span>
                    <span class="text-muted ms-2">총 학점: </span>
                    <span class="badge bg-success" id="totalCredits${grade}">0</span>
                </div>
                
                <div>
                    <button type="button" class="btn btn-outline-secondary me-2" onclick="previewGroup(${grade})">
                        <i class="bi bi-eye"></i> 미리보기
                    </button>
                    <button type="button" class="btn ${isRequiredGroup ? 'btn-danger' : 'btn-primary'}" onclick="saveGroup(${grade})">
                        <i class="bi bi-save"></i> 저장 (그룹 + 학점)
                    </button>
                </div>
            </div>
        </form>
    `;
}

// 🔧 학년별 독립적 교과별 내용 생성
function generateAreaContents(grade, selectedSubjects, customCredits) {
    return Object.keys(subjectAreas).map(areaKey => {
        const area = subjectAreas[areaKey];
        return `
            <div class="area-content ${areaKey === 'korean' ? 'active' : ''}" id="${areaKey}-content-${grade}">
                ${generateSubjectTypesSections(grade, area.areas, selectedSubjects, customCredits)}
            </div>
        `;
    }).join('');
}

// 🔧 학년별 독립적 과목 유형별 섹션 생성
function generateSubjectTypesSections(grade, areas, selectedSubjects, customCredits) {
    const types = ['general', 'career', 'convergence', 'professional'];
    
    console.log(`🔍 ${grade}학년 generateSubjectTypesSections 호출됨`);
    console.log(`  - 전체 과목 수:`, allSubjects.length);
    console.log(`  - 2학년 선택 과목:`, Array.from(selectedSubjectsByGrade[2] || new Set()));
    console.log(`  - areas:`, areas);
    
    // 해당 교과의 모든 과목이 필터링되었는지 확인
    let hasAnySubjects = false;
    
    const sections = types.map(type => {
        // 현재 교과 영역과 유형에 맞는 과목 필터링
        let hs_subjects = allSubjects.filter(s => 
            areas.includes(s.area) && s.type === type
        );
        
        console.log(`  - ${type} 타입 초기 과목 수:`, hs_subjects.length);
        
        // 3학년인 경우에만 2학년에서 선택된 과목 제외
        if (grade === 3 && selectedSubjectsByGrade[2]) {
            const beforeCount = hs_subjects.length;
            hs_subjects = hs_subjects.filter(s => {
                const isExcluded = selectedSubjectsByGrade[2].has(s.name);
                if (isExcluded) {
                    console.log(`    ❌ 제외된 과목: ${s.name}`);
                }
                return !isExcluded;
            });
            console.log(`  - 3학년 필터링 후 과목 수: ${beforeCount} → ${hs_subjects.length}`);
        }
        
        if (hs_subjects.length > 0) {
            hasAnySubjects = true;
        }
        
        if (hs_subjects.length === 0) return '';
        
        return `
            <div class="subject-type-section">
                <div class="type-header type-${type === 'professional' ? 'career' : type}">
                    ${getTypeDisplayName(type)} (${hs_subjects.length}개)
                </div>
                <div class="subject-list">
                    ${generateSubjectCheckboxes(grade, hs_subjects, selectedSubjects, customCredits)}
                </div>
            </div>
        `;
    }).join('');
    
    // 해당 교과에 표시할 과목이 하나도 없는 경우
    if (!hasAnySubjects && grade === 3) {
        return `
            <div class="no-hs_subjects-message">
                <i class="bi bi-info-circle"></i>
                <p><strong>${subjectAreas[currentAreaTab[grade]].name} 교과</strong></p>
                <p>2학년에서 선택한 과목을 제외하여<br>표시할 과목이 없습니다.</p>
                <small class="text-muted">다른 교과 탭을 선택해주세요.</small>
            </div>
        `;
    }
    
    return sections;
}

// 🔧 학년별 독립적 과목 체크박스 생성 (이미 선택된 과목 표시)
function generateSubjectCheckboxes(grade, hs_subjects, selectedSubjects, customCredits) {
    if (hs_subjects.length === 0) {
        if (grade === 3) {
            return '<div class="text-muted small p-3 text-center"><i class="bi bi-info-circle"></i> 2학년에서 선택한 과목을 제외하여<br>표시할 과목이 없습니다.</div>';
        }
        return '<div class="text-muted small p-2">해당 유형의 과목이 없습니다.</div>';
    }
    
    return hs_subjects.map(subject => {
        const subjectName = subject.name;
        
        // 커스텀 학점이 있으면 사용, 없으면 기본 학점 사용
        const credits = customCredits && customCredits[subjectName] ? 
            customCredits[subjectName] : 
            (subject.credits || subject.base_credits || 4);
        const originalCredits = subject.original_credits || subject.credits || 4;
        const isCustomized = customCredits && customCredits[subjectName] ? true : subject.is_customized;
        
        // selectedSubjects 배열에 포함되어 있는지 확인
        const isSelected = selectedSubjects.includes(subjectName);
        
        // ✅ 같은 학년 내 다른 그룹에서 사용 중인지 확인
        const sameGradeCheck = isSubjectUsedInOtherGroups(subjectName, grade, currentGroupId);
        
        // ✅ 이미 다른 그룹에서 선택된 과목인 경우 비활성화 표시
        if (sameGradeCheck.isUsed) {
            return `
                <div class="subject-checkbox-item subject-already-selected">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" disabled 
                               title="이미 ${sameGradeCheck.groupName} 그룹에서 선택됨">
                        <label class="form-check-label small" title="이미 ${sameGradeCheck.groupName} 그룹에서 선택됨">
                            <span class="subject-name">${subjectName}</span>
                            <span class="already-selected-badge">이미 선택됨</span>
                            <div class="text-muted small mt-1">
                                <i class="bi bi-check-circle-fill text-success"></i> 
                                ${sameGradeCheck.groupName}에서 사용 중
                            </div>
                            <div class="credit-display">
                                <span class="credit-value">${credits}학점</span>
                            </div>
                        </label>
                    </div>
                </div>
            `;
        }
        
        // 다른 학년에서 사용 중인지 확인 (3학년에서는 표시하지 않음)
        const otherGrade = grade === 2 ? 3 : 2;
        const isUsedInOtherGrade = grade === 2 && selectedSubjectsByGrade[otherGrade] && selectedSubjectsByGrade[otherGrade].has(subjectName);
        
        // 더 안전한 ID 생성 (학년별 독립)
        const safeId = subjectName.replace(/[^a-zA-Z0-9가-힣]/g, '_') + '_' + grade + '_' + Math.random().toString(36).substr(2, 5);
        
        return `
            <div class="subject-checkbox-item ${isUsedInOtherGrade ? 'subject-duplicate' : ''}">
                <div class="form-check">
                    <input class="form-check-input subject-checkbox" type="checkbox" 
                           value="${subjectName}" id="${safeId}"
                           data-subject-id="${subject.id || ''}"
                           data-subject-type="${subject.type}"
                           data-subject-area="${subject.area}"
                           data-subject-name="${subjectName}"
                           data-grade="${grade}"
                           ${isSelected ? 'checked' : ''}
                           onchange="handleSubjectSelection(this, '${subjectName}', ${grade})">
                    <label class="form-check-label small" for="${safeId}" 
                           title="${subject.area} - ${getTypeDisplayName(subject.type)}">
                        <span class="subject-name">${subjectName}</span>
                        ${isUsedInOtherGrade ? '<span class="duplicate-warning ms-1">⚠️ 3학년 선택중</span>' : ''}
                        <div class="credit-editor">
                            <input type="number" class="credit-input ${isCustomized ? 'modified' : ''}" 
                                   value="${credits}" min="1" max="10"
                                   data-subject-name="${subjectName}"
                                   data-original-credits="${originalCredits}"
                                   data-grade="${grade}"
                                   onchange="onSubjectCreditChange(this, ${grade})"
                                   onclick="event.stopPropagation(); this.select()">
                            <span class="credit-status">
                                ${isCustomized ? '<i class="bi bi-star-fill text-warning" title="커스텀 학점"></i>' : '학점'}
                            </span>
                        </div>
                    </label>
                </div>
            </div>
        `;
    }).join('');
}

// 🔧 학년별 독립적 과목 선택 처리 함수 (수정됨)
function handleSubjectSelection(checkbox, subjectName, grade) {
    const isChecked = checkbox.checked;
    
    if (isChecked) {
        // 같은 학년 내 다른 그룹에서 사용 중인지 확인
        const sameGradeCheck = isSubjectUsedInOtherGroups(subjectName, grade, currentGroupId);
        
        if (sameGradeCheck.isUsed) {
            checkbox.checked = false;
            showAlert(
                `❌ "${subjectName}" 과목은 이미 "${sameGradeCheck.groupName}" 그룹에서 사용 중입니다.\n\n같은 학년에서는 중복 선택할 수 없습니다.`, 
                'danger'
            );
            return;
        }
        
        // 다른 학년에서 사용 중인지 확인 (경고만)
        const otherGrade = grade === 2 ? 3 : 2;
        const isUsedInOtherGrade = selectedSubjectsByGrade[otherGrade] && selectedSubjectsByGrade[otherGrade].has(subjectName);
        
        if (isUsedInOtherGrade) {
            if (!confirm(`⚠️ "${subjectName}" 과목은 ${otherGrade}학년에서 이미 선택되었습니다.\n\n그래도 선택하시겠습니까?\n(학생들이 혼란할 수 있습니다)`)) {
                checkbox.checked = false;
                return;
            }
            
            showAlert(`⚠️ "${subjectName}" 과목이 ${otherGrade}학년과 중복 선택되었습니다.`, 'warning');
        }
    }
    
    // 🆕 과목 선택 후 자동 그룹명 업데이트
    updateAutoGroupName(grade);
    
    updateSelectionCount(grade);
}

// 같은 학년 내 다른 그룹에서 이미 사용 중인지 확인
function isSubjectUsedInOtherGroups(subjectName, currentGrade, currentGroupId) {
    const groups = gradeGroups[currentGrade] || [];
    
    for (const group of groups) {
        if (String(group.id) === String(currentGroupId)) continue;
        
        if (group.hs_subjects && group.hs_subjects.includes(subjectName)) {
            return {
                isUsed: true,
                groupName: group.group_name,
                groupId: group.id
            };
        }
    }
    
    return { isUsed: false };
}

// 🔧 학년별 독립적 선택 카운트 업데이트
function updateSelectionCount(grade) {
    const gradeForm = document.getElementById(`editForm${grade}`);
    if (!gradeForm) return;
    
    const checkboxes = gradeForm.querySelectorAll('.subject-checkbox:checked');
    const count = checkboxes.length;
    let totalCredits = 0;
    
    checkboxes.forEach(checkbox => {
        const creditInput = checkbox.closest('.subject-checkbox-item').querySelector('.credit-input');
        if (creditInput) {
            totalCredits += parseInt(creditInput.value) || 4;
        }
    });
    
    const countElement = document.getElementById(`selectedCount${grade}`);
    const creditsElement = document.getElementById(`totalCredits${grade}`);
    
    if (countElement) countElement.textContent = count;
    if (creditsElement) creditsElement.textContent = totalCredits;
}

// 편집 폼 초기화
function clearEditForm(grade) {
    const formContainer = document.getElementById(`editForm${grade}`);
    formContainer.innerHTML = `
        <div class="empty-state">
            <i class="bi bi-pencil-square"></i>
            <h4>그룹을 선택하거나 새로 만들어주세요</h4>
            <p class="mb-0">왼쪽에서 편집할 그룹을 선택하거나 새 그룹을 추가하세요.</p>
        </div>
    `;
    currentGroupId = null;
}

// 💾 그룹 + 학점 통합 저장 함수 (수정됨)
async function saveGroup(grade) {
    // 중복 저장 방지
    if (isSaving) {
        console.log('⚠️ saveGroup 이미 실행 중, 건너뜀');
        showAlert('이미 저장 중입니다. 잠시만 기다려주세요.', 'warning');
        return;
    }
    
    isSaving = true;
    
    try {
        // 1️⃣ 먼저 학점 변경사항 저장
        if (creditChanges.size > 0) {
            updateSystemStatus('학점 변경사항 저장 중...', 'info');
            console.log(`💰 ${creditChanges.size}개 과목의 학점 변경사항 저장 시작`);
            
            let creditSuccessCount = 0;
            let creditErrorCount = 0;
            
            for (const [subjectName, changeData] of creditChanges) {
                const requestData = {
                    school_id: schoolId || 1,
                    subject_name: changeData.subject_name,
                    custom_credits: changeData.custom_credits,
                    original_credits: changeData.original_credits,
                    modified_by: 'admin'
                };
                
                try {
                    const response = await fetch('../api/subjects/credits/save.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json; charset=utf-8',
                        },
                        body: JSON.stringify(requestData)
                    });
                    
                    const result = await response.json();
                    
                    if (result.success) {
                        creditSuccessCount++;
                    } else {
                        console.error(`${subjectName} 학점 저장 실패:`, result.message);
                        creditErrorCount++;
                    }
                } catch (error) {
                    console.error(`${subjectName} 학점 저장 오류:`, error);
                    creditErrorCount++;
                }
                
                // 요청 간 간격 추가
                await new Promise(resolve => setTimeout(resolve, 50));
            }
            
            if (creditSuccessCount > 0) {
                creditChanges.clear();
                
                // 수정 상태 클래스 제거
                document.querySelectorAll('.credit-input.modified').forEach(input => {
                    input.classList.remove('modified');
                });
                
                console.log(`✅ 학점 저장 완료: ${creditSuccessCount}개 성공, ${creditErrorCount}개 실패`);
            }
        }
        
        // 2️⃣ 그룹 데이터 저장
        updateSystemStatus('그룹 저장 중...', 'info');
        
        // 현재 그룹이 필수 그룹인지 확인
        const currentGroup = gradeGroups[grade].find(g => String(g.id) === String(currentGroupId));
        const isRequiredGroup = currentGroup ? currentGroup.is_required === 1 : false;
        
        // formData 생성 - 필수 필드 포함
        const formData = {
            id: document.getElementById(`groupId${grade}`).value,
            school_id: schoolId || 1,  // school_id 필수
            grade: grade,  // grade 필수
            group_name: document.getElementById(`groupName${grade}`).value.trim(),  // group_name 필수
            description: document.getElementById(`description${grade}`).value.trim(),
            semester: parseInt(document.getElementById(`semester${grade}`).value),
            target_track: '전체',
            min_selection: 0,
            max_selection: 0,
            is_required: isRequiredGroup ? 1 : 0,
            hs_subjects: []  // hs_subjects 배열 필수 - 빈 배열로 초기화
        };
        
        // 선택 그룹인 경우에만 선택 개수 설정
        if (!isRequiredGroup) {
            const minSelectionElement = document.getElementById(`minSelection${grade}`);
            const maxSelectionElement = document.getElementById(`maxSelection${grade}`);
            
            if (minSelectionElement && maxSelectionElement) {
                formData.min_selection = parseInt(minSelectionElement.value) || 1;
                formData.max_selection = parseInt(maxSelectionElement.value) || 1;
            }
        }

        // 선택된 과목들과 커스텀 학점 수집
        const customCreditsTemp = {};
        const gradeForm = document.getElementById(`editForm${grade}`);
        const selectedCheckboxes = gradeForm.querySelectorAll('.subject-checkbox:checked');
        
        // hs_subjects 배열에 선택된 과목들 추가
        selectedCheckboxes.forEach(checkbox => {
            const subjectName = checkbox.value;
            formData.hs_subjects.push(subjectName);  // hs_subjects 배열에 추가
            
            // 커스텀 학점 확인
            const creditInput = checkbox.closest('.subject-checkbox-item').querySelector('.credit-input');
            if (creditInput) {
                const customCredit = parseInt(creditInput.value);
                const originalCredit = parseInt(creditInput.dataset.originalCredits);
                
                // 원래 학점과 다른 경우만 저장
                if (customCredit !== originalCredit) {
                    customCreditsTemp[subjectName] = customCredit;
                }
            }
        });
        
        // 커스텀 학점이 있는 경우에만 추가
        if (Object.keys(customCreditsTemp).length > 0) {
            formData.subject_credits = customCreditsTemp;
        }
        
        console.log('💾 전송할 그룹 데이터:', formData);

        // 유효성 검사
        if (!formData.group_name) {
            showAlert('그룹명을 입력해주세요.', 'warning');
            isSaving = false;
            return;
        }

        if (formData.hs_subjects.length === 0) {
            showAlert('최소 1개 이상의 과목을 선택해주세요.', 'warning');
            isSaving = false;
            return;
        }
        
        // API 호출
        const controller = new AbortController();
        const timeoutId = setTimeout(() => controller.abort(), 10000);
        
        const response = await fetch('../api/curriculum/save.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(formData),
            signal: controller.signal
        });

        clearTimeout(timeoutId);
        
        if (!response.ok) {
            throw new Error(`서버 오류: ${response.status} ${response.statusText}`);
        }

        const result = await response.json();
        console.log('📡 그룹 저장 서버 응답:', result);

        if (result.success) {
            // 기존 과목들을 추적에서 제거 (현재 그룹에서만)
            const oldGroup = gradeGroups[grade].find(g => String(g.id) === String(currentGroupId));
            if (oldGroup && oldGroup.hs_subjects) {
                oldGroup.hs_subjects.forEach(subjectName => {
                    selectedSubjectsByGrade[grade].delete(subjectName);
                });
            }
            
            // 새로운 과목들을 추적에 추가
            formData.hs_subjects.forEach(subjectName => {
                selectedSubjectsByGrade[grade].add(subjectName);
            });
            
            // 실제 반환된 그룹 ID 가져오기
            const savedGroupId = result.data.group_id || currentGroupId;
            
            // 로컬 데이터 업데이트
            const groupIndex = gradeGroups[grade].findIndex(g => String(g.id) === String(currentGroupId));
            
            if (groupIndex !== -1) {
                gradeGroups[grade][groupIndex] = {
                    ...gradeGroups[grade][groupIndex],
                    ...formData,
                    id: savedGroupId,
                    subject_credits: customCreditsTemp
                };
            } else {
                const tempIndex = gradeGroups[grade].findIndex(g => g.id === currentGroupId);
                if (tempIndex !== -1) {
                    gradeGroups[grade][tempIndex] = {
                        ...gradeGroups[grade][tempIndex],
                        ...formData,
                        id: savedGroupId,
                        subject_credits: customCreditsTemp
                    };
                }
            }
            
            // 커스텀 학점 정보 저장
            groupCustomCredits[savedGroupId] = customCreditsTemp;
            
            // 로컬 스토리지에도 저장
            if (Object.keys(customCreditsTemp).length > 0) {
                localStorage.setItem(`group_credits_${savedGroupId}`, JSON.stringify(customCreditsTemp));
            }
            
            currentGroupId = savedGroupId;
            
            refreshGroupList(grade);
            showSaveMessage();
            
            const subjectCount = result.data.subjects_connected || formData.hs_subjects.length;
            const creditMessage = creditChanges.size > 0 ? ` (${creditSuccessCount}개 과목 학점 변경 포함)` : '';
            
            updateSystemStatus(`저장 완료: ${subjectCount}개 과목 연결${creditMessage}`, 'success');
            showAlert(`그룹과 학점이 모두 저장되었습니다. (${subjectCount}개 과목 연결)`, 'success');
            
        } else {
            updateSystemStatus('그룹 저장 실패', 'danger');
            showAlert('저장 실패: ' + (result.message || '알 수 없는 오류'), 'danger');
        }
    } catch (error) {
        console.error('❌ 통합 저장 오류:', error);
        
        if (error.name === 'AbortError') {
            updateSystemStatus('요청 시간 초과', 'danger');
            showAlert('요청 시간이 초과되었습니다. 네트워크 상태를 확인해주세요.', 'danger');
        } else {
            updateSystemStatus('저장 실패', 'danger');
            showAlert('저장 실패: ' + error.message, 'danger');
        }
    } finally {
        isSaving = false;
        console.log('✅ 통합 저장 완료');
    }
}

// 🗑️ 그룹 삭제 (수정됨 - UI 즉시 업데이트)
async function deleteGroup(groupId, grade) {
    if (!confirm('이 그룹을 삭제하시겠습니까? 연결된 모든 과목도 함께 삭제됩니다.')) return;
    
    try {
        updateSystemStatus('그룹 삭제 중...', 'info');
        
        // 삭제할 그룹의 과목들을 추적에서 제거
        const deletedGroup = gradeGroups[grade].find(g => String(g.id) === String(groupId));
        if (deletedGroup && deletedGroup.hs_subjects) {
            deletedGroup.hs_subjects.forEach(subjectName => {
                selectedSubjectsByGrade[grade].delete(subjectName);
            });
        }
        
        // 로컬 데이터에서 즉시 제거 (UI 업데이트를 위해)
        gradeGroups[grade] = gradeGroups[grade].filter(g => String(g.id) !== String(groupId));
        
        // 커스텀 학점 정보도 제거
        delete groupCustomCredits[groupId];
        localStorage.removeItem(`group_credits_${groupId}`);
        
        // UI 즉시 업데이트
        refreshGroupList(grade);
        
        if (String(currentGroupId) === String(groupId)) {
            clearEditForm(grade);
            currentGroupId = null;
        }
        
        // API 호출
        const response = await fetch('../api/curriculum/delete.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                group_id: groupId
            })
        });
        
        if (!response.ok) {
            throw new Error(`서버 오류: ${response.status} ${response.statusText}`);
        }
        
        const result = await response.json();
        console.log('삭제 응답:', result);
        
        if (result.success) {
            const deletedCount = result.data?.deleted_subjects_count || 0;
            updateSystemStatus(`그룹 삭제 완료: ${deletedCount}개 과목 연결 해제`, 'success');
            showAlert(`그룹이 삭제되었습니다. (${deletedCount}개 과목 연결 해제)`, 'success');
        } else {
            // 서버 삭제 실패 시 로컬 데이터 복원
            if (deletedGroup) {
                gradeGroups[grade].push(deletedGroup);
                refreshGroupList(grade);
                
                // 과목 추적도 복원
                if (deletedGroup.hs_subjects) {
                    deletedGroup.hs_subjects.forEach(subjectName => {
                        selectedSubjectsByGrade[grade].add(subjectName);
                    });
                }
                
                // 커스텀 학점 정보 복원
                if (deletedGroup.subject_credits) {
                    groupCustomCredits[groupId] = deletedGroup.subject_credits;
                }
            }
            
            throw new Error(result.message || '그룹 삭제 실패');
        }
        
    } catch (error) {
        console.error('삭제 오류:', error);
        updateSystemStatus('그룹 삭제 실패', 'danger');
        showAlert('삭제 실패: ' + error.message, 'danger');
        
        // 오류 발생 시 데이터 다시 로드
        await loadGroups();
    }
}

// 저장 완료 메시지 표시
function showSaveMessage() {
    const message = document.getElementById('saveMessage');
    if (message) {
        message.style.display = 'block';
        setTimeout(() => {
            message.style.display = 'none';
        }, 3000);
    }
}

// 그룹 미리보기 (수정됨 - 커스텀 학점 표시)
function previewGroup(grade) {
    if (!currentGroupId) return;
    
    const selectedSubjects = [];
    const gradeForm = document.getElementById(`editForm${grade}`);
    gradeForm.querySelectorAll('.subject-checkbox:checked').forEach(checkbox => {
        const subject = allSubjects.find(s => s.name === checkbox.value);
        if (subject) {
            // 커스텀 학점 확인
            const creditInput = checkbox.closest('.subject-checkbox-item').querySelector('.credit-input');
            const customCredit = creditInput ? parseInt(creditInput.value) : subject.credits;
            
            selectedSubjects.push({
                ...subject,
                credits: customCredit,
                isCustomized: customCredit !== (subject.original_credits || subject.credits)
            });
        }
    });
    
    const groupName = document.getElementById(`groupName${grade}`).value;
    const minSelection = document.getElementById(`minSelection${grade}`).value;
    const maxSelection = document.getElementById(`maxSelection${grade}`).value;
    const semester = document.getElementById(`semester${grade}`).value;
    const isRequired = document.getElementById(`isRequired${grade}`).checked;
    
    let preview = `=== ${groupName} ===\n\n`;
    preview += `📅 학기: ${semester}학기\n`;
    preview += `📊 선택 조건: ${minSelection}~${maxSelection}개 선택\n`;
    preview += `⭐ 필수 여부: ${isRequired ? '필수' : '선택'}\n\n`;
    preview += `📚 선택 가능 과목 (${selectedSubjects.length}개):\n`;
    
    // 과목을 유형별로 분류해서 표시
    const byType = {};
    selectedSubjects.forEach(subject => {
        if (!byType[subject.type]) byType[subject.type] = [];
        byType[subject.type].push(subject);
    });
    
    Object.keys(byType).forEach(type => {
        preview += `\n[${getTypeDisplayName(type)}]\n`;
        byType[type].forEach(subject => {
            preview += `• ${subject.name} (${subject.credits}학점${subject.isCustomized ? ' ⭐' : ''}) - ${subject.area}\n`;
        });
    });
    
    alert(preview);
}

function getTypeDisplayName(type) {
    const typeNames = {
        'general': '일반선택',
        'career': '진로선택',
        'convergence': '융합선택',
        'professional': '전문교과'
    };
    return typeNames[type] || type;
}

// 🔧 학년별 독립적 과목 학점 변경 이벤트
function onSubjectCreditChange(input, grade) {
    const subjectName = input.dataset.subjectName;
    const originalCredits = parseInt(input.dataset.originalCredits);
    const newCredits = parseInt(input.value);
    
    if (isNaN(newCredits) || newCredits < 1 || newCredits > 10) {
        showAlert('학점은 1~10 사이의 값이어야 합니다.', 'warning');
        input.focus();
        return;
    }
    
    if (newCredits === originalCredits) {
        // 원래 값과 같으면 변경 목록에서 제거
        creditChanges.delete(subjectName);
        input.classList.remove('modified');
    } else {
        // 변경된 값을 저장
        creditChanges.set(subjectName, {
            subject_name: subjectName,
            custom_credits: newCredits,
            original_credits: originalCredits
        });
        input.classList.add('modified');
    }
    
    // 해당 과목의 allSubjects 배열도 업데이트
    const subject = allSubjects.find(s => s.name === subjectName);
    if (subject) {
        subject.credits = newCredits;
        subject.is_customized = (newCredits !== originalCredits);
    }
    
    // 선택 카운트 업데이트 (학점 반영)
    updateSelectionCount(grade);
}

// 🆕 교과 탭 클릭 시 자동 그룹명 업데이트 함수
function updateAutoGroupNameByArea(grade, areaKey) {
    const groupNameInput = document.getElementById(`groupName${grade}`);
    if (!groupNameInput) return;
    
    // 현재 그룹명이 기본 패턴인지 확인 (자동 생성된 이름만 변경)
    const currentName = groupNameInput.value;
    const isAutoGenerated = /^(새 그룹|.*그룹)( \d+)?$/.test(currentName) || currentName.includes('그룹');
    
    // 수동으로 변경한 그룹명은 건드리지 않음
    if (!isAutoGenerated && !currentName.startsWith('새 그룹')) {
        return;
    }
    
    // 교과 영역을 한글명으로 변환
    const areaDisplayName = subjectAreas[areaKey] ? subjectAreas[areaKey].name : areaKey;
    
    // 새로운 그룹명 생성
    const newGroupName = `${areaDisplayName} 그룹`;
    
    // 그룹명 업데이트
    groupNameInput.value = newGroupName;
    
    console.log(`🏷️ 교과 탭 클릭으로 그룹명 업데이트: ${currentName} → ${newGroupName}`);
}

// 🆕 자동 그룹명 업데이트 함수 (과목 선택 기반 - 사용 안 함)
function updateAutoGroupName(grade) {
    const gradeForm = document.getElementById(`editForm${grade}`);
    if (!gradeForm) return;
    
    const groupNameInput = document.getElementById(`groupName${grade}`);
    if (!groupNameInput) return;
    
    // 현재 그룹명이 기본 패턴인지 확인 (자동 생성된 이름만 변경)
    const currentName = groupNameInput.value;
    const isAutoGenerated = /^(새 그룹|.*그룹)( \d+)?$/.test(currentName) || currentName.includes('그룹');
    
    // 수동으로 변경한 그룹명은 건드리지 않음
    if (!isAutoGenerated && !currentName.startsWith('새 그룹')) {
        return;
    }
    
    // 선택된 과목들의 교과 영역 분석
    const selectedCheckboxes = gradeForm.querySelectorAll('.subject-checkbox:checked');
    const areaCount = {};
    
    selectedCheckboxes.forEach(checkbox => {
        const subjectArea = checkbox.dataset.subjectArea;
        if (subjectArea) {
            areaCount[subjectArea] = (areaCount[subjectArea] || 0) + 1;
        }
    });
    
    // 선택된 과목이 없으면 기본 이름 유지
    if (Object.keys(areaCount).length === 0) {
        return;
    }
    
    // 가장 많이 선택된 교과 영역 찾기
    const dominantArea = Object.keys(areaCount).reduce((a, b) => 
        areaCount[a] > areaCount[b] ? a : b
    );
    
    // 과목 유형도 분석
    const typeCount = {};
    selectedCheckboxes.forEach(checkbox => {
        const subjectType = checkbox.dataset.subjectType;
        if (subjectType) {
            typeCount[subjectType] = (typeCount[subjectType] || 0) + 1;
        }
    });
    
    const dominantType = Object.keys(typeCount).reduce((a, b) => 
        typeCount[a] > typeCount[b] ? a : b, ''
    );
    
    // 새로운 그룹명 생성
    let newGroupName = `${dominantArea} 그룹`;
    
    // 유형이 명확하면 추가
    if (typeCount[dominantType] === selectedCheckboxes.length && selectedCheckboxes.length > 1) {
        const typeDisplayName = getTypeDisplayName(dominantType);
        newGroupName = `${dominantArea} ${typeDisplayName}`;
    }
    
    // 그룹명 업데이트
    groupNameInput.value = newGroupName;
    
    console.log(`🏷️ 자동 그룹명 업데이트: ${currentName} → ${newGroupName}`);
}

// 🆕 저장된 과목들 자동 체크 복원 함수
function restoreSelectedSubjects(grade, subjectNames, customCredits) {
    console.log(`🔄 ${grade}학년 과목 복원 시작:`, subjectNames);
    
    const gradeForm = document.getElementById(`editForm${grade}`);
    if (!gradeForm) {
        console.error('❌ 편집 폼을 찾을 수 없음');
        return;
    }
    
    // 모든 체크박스 초기화
    gradeForm.querySelectorAll('.subject-checkbox').forEach(checkbox => {
        checkbox.checked = false;
    });
    
    // 저장된 과목들 체크 복원
    subjectNames.forEach(subjectName => {
        const checkbox = gradeForm.querySelector(`.subject-checkbox[value="${subjectName}"]`);
        if (checkbox) {
            checkbox.checked = true;
            console.log(`✅ 복원됨: ${subjectName}`);
            
            // 커스텀 학점도 복원
            if (customCredits && customCredits[subjectName]) {
                const creditInput = checkbox.closest('.subject-checkbox-item').querySelector('.credit-input');
                if (creditInput) {
                    creditInput.value = customCredits[subjectName];
                    creditInput.classList.add('modified');
                    console.log(`💰 학점 복원: ${subjectName} = ${customCredits[subjectName]}학점`);
                }
            }
        } else {
            console.warn(`⚠️ 과목을 찾을 수 없음: ${subjectName}`);
        }
    });
    
    // 선택 카운트 업데이트
    updateSelectionCount(grade);
    
    console.log(`✅ ${grade}학년 과목 복원 완료: ${subjectNames.length}개`);
}