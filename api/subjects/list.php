<?php
require_once '../config.php';

// ✅ 강제로 4번 학교 사용 (임시)
$school_id = 4;
error_log("list.php: 강제로 school_id=4 사용");

try {
    $db = getDB();
    
    // 2022 개정교육과정 완성된 과목 목록 (109개)
    $baseSubjects = [
        // === 국어 교과 (12개) ===
        ['name' => '공통국어1', 'type' => 'common', 'area' => '국어', 'credits' => 4, 'grade' => 1, 'semester' => 1, 'required' => 1, 'source' => 'base'],
        ['name' => '공통국어2', 'type' => 'common', 'area' => '국어', 'credits' => 4, 'grade' => 1, 'semester' => 2, 'required' => 1, 'source' => 'base'],
        ['name' => '화법과 언어', 'type' => 'general', 'area' => '국어', 'credits' => 4, 'grade' => 2, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '독서와 작문', 'type' => 'general', 'area' => '국어', 'credits' => 4, 'grade' => 2, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '언어와 매체', 'type' => 'general', 'area' => '국어', 'credits' => 4, 'grade' => 2, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '문학', 'type' => 'general', 'area' => '국어', 'credits' => 4, 'grade' => 2, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '주제 탐구 독서', 'type' => 'career', 'area' => '국어', 'credits' => 4, 'grade' => 3, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '문학과 영상', 'type' => 'career', 'area' => '국어', 'credits' => 4, 'grade' => 3, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '직무 의사소통', 'type' => 'career', 'area' => '국어', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '독서 토론과 글쓰기', 'type' => 'convergence', 'area' => '국어', 'credits' => 4, 'grade' => 3, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '매체 의사소통', 'type' => 'convergence', 'area' => '국어', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '언어생활 탐구', 'type' => 'convergence', 'area' => '국어', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],

        // === 수학 교과 (16개) ===
        ['name' => '공통수학1', 'type' => 'common', 'area' => '수학', 'credits' => 4, 'grade' => 1, 'semester' => 1, 'required' => 1, 'source' => 'base'],
        ['name' => '공통수학2', 'type' => 'common', 'area' => '수학', 'credits' => 4, 'grade' => 1, 'semester' => 2, 'required' => 1, 'source' => 'base'],
        ['name' => '대수', 'type' => 'general', 'area' => '수학', 'credits' => 4, 'grade' => 2, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '미적분Ⅰ', 'type' => 'general', 'area' => '수학', 'credits' => 4, 'grade' => 2, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '확률과 통계', 'type' => 'general', 'area' => '수학', 'credits' => 4, 'grade' => 2, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '기하', 'type' => 'career', 'area' => '수학', 'credits' => 4, 'grade' => 3, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '미적분Ⅱ', 'type' => 'career', 'area' => '수학', 'credits' => 4, 'grade' => 3, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '경제 수학', 'type' => 'career', 'area' => '수학', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '인공지능 수학', 'type' => 'career', 'area' => '수학', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '직무 수학', 'type' => 'career', 'area' => '수학', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '수학과 문화', 'type' => 'convergence', 'area' => '수학', 'credits' => 4, 'grade' => 3, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '실용 통계', 'type' => 'convergence', 'area' => '수학', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '수학과제 탐구', 'type' => 'convergence', 'area' => '수학', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],

        // === 영어 교과 (16개) ===
        ['name' => '공통영어1', 'type' => 'common', 'area' => '영어', 'credits' => 4, 'grade' => 1, 'semester' => 1, 'required' => 1, 'source' => 'base'],
        ['name' => '공통영어2', 'type' => 'common', 'area' => '영어', 'credits' => 4, 'grade' => 1, 'semester' => 2, 'required' => 1, 'source' => 'base'],
        ['name' => '영어Ⅰ', 'type' => 'general', 'area' => '영어', 'credits' => 4, 'grade' => 2, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '영어Ⅱ', 'type' => 'general', 'area' => '영어', 'credits' => 4, 'grade' => 2, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '영어 독해와 작문', 'type' => 'general', 'area' => '영어', 'credits' => 4, 'grade' => 2, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '직무 영어', 'type' => 'career', 'area' => '영어', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '영어 발표와 토론', 'type' => 'career', 'area' => '영어', 'credits' => 4, 'grade' => 3, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '심화 영어', 'type' => 'career', 'area' => '영어', 'credits' => 4, 'grade' => 3, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '영미 문학 읽기', 'type' => 'career', 'area' => '영어', 'credits' => 4, 'grade' => 3, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '심화 영어 독해와 작문', 'type' => 'career', 'area' => '영어', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '영어권 문화', 'type' => 'career', 'area' => '영어', 'credits' => 4, 'grade' => 3, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '실생활 영어 회화', 'type' => 'convergence', 'area' => '영어', 'credits' => 4, 'grade' => 3, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '미디어 영어', 'type' => 'convergence', 'area' => '영어', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '세계 문화와 영어', 'type' => 'convergence', 'area' => '영어', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],

        // === 사회 교과 (25개) ===
        ['name' => '한국사1', 'type' => 'common', 'area' => '사회', 'credits' => 3, 'grade' => 1, 'semester' => 1, 'required' => 1, 'source' => 'base'],
        ['name' => '한국사2', 'type' => 'common', 'area' => '사회', 'credits' => 3, 'grade' => 1, 'semester' => 2, 'required' => 1, 'source' => 'base'],
        ['name' => '통합사회1', 'type' => 'common', 'area' => '사회', 'credits' => 4, 'grade' => 1, 'semester' => 1, 'required' => 1, 'source' => 'base'],
        ['name' => '통합사회2', 'type' => 'common', 'area' => '사회', 'credits' => 4, 'grade' => 1, 'semester' => 2, 'required' => 1, 'source' => 'base'],
        ['name' => '세계시민과 지리', 'type' => 'general', 'area' => '사회', 'credits' => 4, 'grade' => 2, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '세계사', 'type' => 'general', 'area' => '사회', 'credits' => 4, 'grade' => 2, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '사회와 문화', 'type' => 'general', 'area' => '사회', 'credits' => 4, 'grade' => 2, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '현대사회와 윤리', 'type' => 'general', 'area' => '사회', 'credits' => 4, 'grade' => 2, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '한국지리 탐구', 'type' => 'career', 'area' => '사회', 'credits' => 4, 'grade' => 3, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '도시의 미래 탐구', 'type' => 'career', 'area' => '사회', 'credits' => 4, 'grade' => 3, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '동아시아 역사 기행', 'type' => 'career', 'area' => '사회', 'credits' => 4, 'grade' => 3, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '정치', 'type' => 'career', 'area' => '사회', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '법과 사회', 'type' => 'career', 'area' => '사회', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '경제', 'type' => 'career', 'area' => '사회', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '윤리와 사상', 'type' => 'career', 'area' => '사회', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '인문학과 윤리', 'type' => 'career', 'area' => '사회', 'credits' => 4, 'grade' => 3, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '국제 관계의 이해', 'type' => 'career', 'area' => '사회', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '여행지리', 'type' => 'convergence', 'area' => '사회', 'credits' => 4, 'grade' => 3, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '역사로 탐구하는 현대 세계', 'type' => 'convergence', 'area' => '사회', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '사회문제 탐구', 'type' => 'convergence', 'area' => '사회', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '금융과 경제생활', 'type' => 'convergence', 'area' => '사회', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '윤리문제 탐구', 'type' => 'convergence', 'area' => '사회', 'credits' => 4, 'grade' => 3, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '기후변화와 지속가능한 세계', 'type' => 'convergence', 'area' => '사회', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],

        // === 과학 교과 (23개) ===
        ['name' => '통합과학1', 'type' => 'common', 'area' => '과학', 'credits' => 4, 'grade' => 1, 'semester' => 1, 'required' => 1, 'source' => 'base'],
        ['name' => '통합과학2', 'type' => 'common', 'area' => '과학', 'credits' => 4, 'grade' => 1, 'semester' => 2, 'required' => 1, 'source' => 'base'],
        ['name' => '과학탐구실험1', 'type' => 'common', 'area' => '과학', 'credits' => 1, 'grade' => 1, 'semester' => 1, 'required' => 1, 'source' => 'base'],
        ['name' => '과학탐구실험2', 'type' => 'common', 'area' => '과학', 'credits' => 1, 'grade' => 1, 'semester' => 2, 'required' => 1, 'source' => 'base'],
        ['name' => '물리학', 'type' => 'general', 'area' => '과학', 'credits' => 4, 'grade' => 2, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '화학', 'type' => 'general', 'area' => '과학', 'credits' => 4, 'grade' => 2, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '생명과학', 'type' => 'general', 'area' => '과학', 'credits' => 4, 'grade' => 2, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '지구과학', 'type' => 'general', 'area' => '과학', 'credits' => 4, 'grade' => 2, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '역학과 에너지', 'type' => 'career', 'area' => '과학', 'credits' => 4, 'grade' => 3, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '전자기와 양자', 'type' => 'career', 'area' => '과학', 'credits' => 4, 'grade' => 3, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '물질과 에너지', 'type' => 'career', 'area' => '과학', 'credits' => 4, 'grade' => 3, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '화학 반응의 세계', 'type' => 'career', 'area' => '과학', 'credits' => 4, 'grade' => 3, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '세포와 물질대사', 'type' => 'career', 'area' => '과학', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '생물의 유전', 'type' => 'career', 'area' => '과학', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '지구시스템과학', 'type' => 'career', 'area' => '과학', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '행성우주과학', 'type' => 'career', 'area' => '과학', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '과학의 역사와 문화', 'type' => 'convergence', 'area' => '과학', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '기후변화와 환경생태', 'type' => 'convergence', 'area' => '과학', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '융합과학 탐구', 'type' => 'convergence', 'area' => '과학', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],

        // === 체육 교과 (9개) ===
        ['name' => '체육1', 'type' => 'general', 'area' => '체육', 'credits' => 3, 'grade' => 1, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '체육2', 'type' => 'general', 'area' => '체육', 'credits' => 3, 'grade' => 2, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '운동과 건강', 'type' => 'career', 'area' => '체육', 'credits' => 4, 'grade' => 3, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '스포츠문화', 'type' => 'career', 'area' => '체육', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '스포츠 과학', 'type' => 'career', 'area' => '체육', 'credits' => 4, 'grade' => 3, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '체육과 진로 탐구', 'type' => 'convergence', 'area' => '체육', 'credits' => 4, 'grade' => 3, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '생활과 체육', 'type' => 'convergence', 'area' => '체육', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '스포츠 생활1', 'type' => 'convergence', 'area' => '체육', 'credits' => 4, 'grade' => 3, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '스포츠 생활2', 'type' => 'convergence', 'area' => '체육', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],

        // === 예술 교과 (16개) ===
        ['name' => '음악', 'type' => 'general', 'area' => '예술', 'credits' => 3, 'grade' => 1, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '미술', 'type' => 'general', 'area' => '예술', 'credits' => 3, 'grade' => 1, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '연극', 'type' => 'general', 'area' => '예술', 'credits' => 3, 'grade' => 2, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '음악 연주와 창작', 'type' => 'career', 'area' => '예술', 'credits' => 4, 'grade' => 3, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '음악 감상과 비평', 'type' => 'career', 'area' => '예술', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '미술 창작', 'type' => 'career', 'area' => '예술', 'credits' => 4, 'grade' => 3, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '미술 감상과 비평', 'type' => 'career', 'area' => '예술', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '음악과 미디어', 'type' => 'convergence', 'area' => '예술', 'credits' => 4, 'grade' => 3, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '미술과 매체', 'type' => 'convergence', 'area' => '예술', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],

        // === 기술·가정/정보 교과 (15개) ===
        ['name' => '기술·가정', 'type' => 'general', 'area' => '기술가정', 'credits' => 4, 'grade' => 1, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '정보', 'type' => 'general', 'area' => '기술가정', 'credits' => 4, 'grade' => 2, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '로봇과 공학세계', 'type' => 'career', 'area' => '기술가정', 'credits' => 4, 'grade' => 3, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '생활과학 탐구', 'type' => 'career', 'area' => '기술가정', 'credits' => 4, 'grade' => 3, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '인공지능 기초', 'type' => 'career', 'area' => '기술가정', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '데이터 과학', 'type' => 'career', 'area' => '기술가정', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '창의 공학 설계', 'type' => 'convergence', 'area' => '기술가정', 'credits' => 4, 'grade' => 3, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '지식 재산 일반', 'type' => 'convergence', 'area' => '기술가정', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '생애 설계와 자립', 'type' => 'convergence', 'area' => '기술가정', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '아동발달과 부모', 'type' => 'convergence', 'area' => '기술가정', 'credits' => 4, 'grade' => 3, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '소프트웨어와 생활', 'type' => 'convergence', 'area' => '기술가정', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],

        // === 제2외국어 교과 (24개) ===
        ['name' => '독일어', 'type' => 'general', 'area' => '제2외국어', 'credits' => 4, 'grade' => 2, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '프랑스어', 'type' => 'general', 'area' => '제2외국어', 'credits' => 4, 'grade' => 2, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '스페인어', 'type' => 'general', 'area' => '제2외국어', 'credits' => 4, 'grade' => 2, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '중국어', 'type' => 'general', 'area' => '제2외국어', 'credits' => 4, 'grade' => 2, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '일본어', 'type' => 'general', 'area' => '제2외국어', 'credits' => 4, 'grade' => 2, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '러시아어', 'type' => 'general', 'area' => '제2외국어', 'credits' => 4, 'grade' => 2, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '아랍어', 'type' => 'general', 'area' => '제2외국어', 'credits' => 4, 'grade' => 2, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '베트남어', 'type' => 'general', 'area' => '제2외국어', 'credits' => 4, 'grade' => 2, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '독일어 회화', 'type' => 'career', 'area' => '제2외국어', 'credits' => 4, 'grade' => 3, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '프랑스어 회화', 'type' => 'career', 'area' => '제2외국어', 'credits' => 4, 'grade' => 3, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '스페인어 회화', 'type' => 'career', 'area' => '제2외국어', 'credits' => 4, 'grade' => 3, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '중국어 회화', 'type' => 'career', 'area' => '제2외국어', 'credits' => 4, 'grade' => 3, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '일본어 회화', 'type' => 'career', 'area' => '제2외국어', 'credits' => 4, 'grade' => 3, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '러시아어 회화', 'type' => 'career', 'area' => '제2외국어', 'credits' => 4, 'grade' => 3, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '아랍어 회화', 'type' => 'career', 'area' => '제2외국어', 'credits' => 4, 'grade' => 3, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '베트남어 회화', 'type' => 'career', 'area' => '제2외국어', 'credits' => 4, 'grade' => 3, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '독일어권 문화', 'type' => 'convergence', 'area' => '제2외국어', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '프랑스어권 문화', 'type' => 'convergence', 'area' => '제2외국어', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '스페인어권 문화', 'type' => 'convergence', 'area' => '제2외국어', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '중국 문화', 'type' => 'convergence', 'area' => '제2외국어', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '일본 문화', 'type' => 'convergence', 'area' => '제2외국어', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '러시아 문화', 'type' => 'convergence', 'area' => '제2외국어', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '아랍 문화', 'type' => 'convergence', 'area' => '제2외국어', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '베트남 문화', 'type' => 'convergence', 'area' => '제2외국어', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],

        // === 한문 교과 (5개) ===
        ['name' => '한문', 'type' => 'general', 'area' => '한문', 'credits' => 4, 'grade' => 2, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '한문 고전 읽기', 'type' => 'career', 'area' => '한문', 'credits' => 4, 'grade' => 3, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '언어생활과 한자', 'type' => 'convergence', 'area' => '한문', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],

        // === 교양 교과 (11개) ===
        ['name' => '진로와 직업', 'type' => 'general', 'area' => '교양', 'credits' => 4, 'grade' => 2, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '생태와 환경', 'type' => 'general', 'area' => '교양', 'credits' => 4, 'grade' => 2, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '인간과 철학', 'type' => 'career', 'area' => '교양', 'credits' => 4, 'grade' => 3, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '논리와 사고', 'type' => 'career', 'area' => '교양', 'credits' => 4, 'grade' => 3, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '인간과 심리', 'type' => 'career', 'area' => '교양', 'credits' => 4, 'grade' => 3, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '교육의 이해', 'type' => 'career', 'area' => '교양', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '삶과 종교', 'type' => 'career', 'area' => '교양', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '보건', 'type' => 'career', 'area' => '교양', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],
        ['name' => '인간과 경제활동', 'type' => 'convergence', 'area' => '교양', 'credits' => 4, 'grade' => 3, 'semester' => 1, 'required' => 0, 'source' => 'base'],
        ['name' => '논술', 'type' => 'convergence', 'area' => '교양', 'credits' => 4, 'grade' => 3, 'semester' => 2, 'required' => 0, 'source' => 'base'],
    ];

    // ✅ 수정된 부분: custom_subjects에서 subjects로 테이블명 변경하고 필드명 통일
    $customSubjects = [];

    // 🔍 디버깅을 위한 로그
    error_log("=== 과목 로드 시도 - school_id: " . $school_id . " ===");

    $stmt = $db->prepare("
        SELECT name, type, area, base_credits, recommended_grade, semester, is_required
        FROM subjects 
        WHERE school_id = ? 
        ORDER BY area, name
    ");

    $stmt->execute([$school_id]);
    $customResults = $stmt->fetchAll(PDO::FETCH_ASSOC);

    error_log("DB에서 가져온 커스텀 과목 수: " . count($customResults));
    error_log("실제 school_id: " . $school_id);

    // 각 결과를 하나씩 로그
    foreach ($customResults as $i => $custom) {
        error_log("커스텀 과목 $i: " . $custom['name'] . " (area: " . $custom['area'] . ", type: " . $custom['type'] . ")");
    }

    if (count($customResults) === 0) {
        error_log("❌ 커스텀 과목이 하나도 없음!");
    } else {
        error_log("✅ " . count($customResults) . "개 커스텀 과목 발견");
    }
        
    // 커스텀 과목들을 배열 형태로 변환
    foreach ($customResults as $custom) {
        $customSubjects[] = [
            'name' => $custom['name'],
            'type' => $custom['type'], // professional을 그대로 사용
            'area' => $custom['area'],
            'credits' => (int)($custom['base_credits'] ?? 4),
            'grade' => (int)($custom['recommended_grade'] ?? 2),
            'semester' => (int)($custom['semester'] ?? 1),
            'required' => (int)($custom['is_required'] ?? 0),
            'source' => 'custom'  // 커스텀 과목임을 표시
        ];
        
        error_log("커스텀 과목 추가: " . $custom['name'] . " (" . $custom['area'] . ", " . $custom['type'] . ")");
    }
    
    // 기본 과목 + 커스텀 과목 합치기
    $allSubjects = array_merge($baseSubjects, $customSubjects);
    
    // 중복 제거 (커스텀 과목 우선)
    $uniqueSubjects = [];
    $subjectNames = [];

    // 커스텀 과목 먼저 추가
    foreach ($allSubjects as $subject) {
        if (isset($subject['source']) && $subject['source'] === 'custom' && !in_array($subject['name'], $subjectNames)) {
            $uniqueSubjects[] = $subject;
            $subjectNames[] = $subject['name'];
        }
    }

    // 그 다음 기본 과목 추가
    foreach ($allSubjects as $subject) {
        if (isset($subject['source']) && $subject['source'] === 'base' && !in_array($subject['name'], $subjectNames)) {
            $uniqueSubjects[] = $subject;
            $subjectNames[] = $subject['name'];
        }
    }
        
    // 필터링 처리
    $grade = isset($_GET['grade']) ? intval($_GET['grade']) : 0;
    $area = isset($_GET['area']) ? trim($_GET['area']) : '';
    $type = isset($_GET['type']) ? trim($_GET['type']) : '';
    $semester = isset($_GET['semester']) ? intval($_GET['semester']) : 0;
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    
    $filteredSubjects = array_filter($uniqueSubjects, function($subject) use ($grade, $area, $type, $semester, $search) {
        // 학년 필터
        if ($grade > 0 && $subject['grade'] != $grade) {
            return false;
        }
        
        // 교과영역 필터
        if (!empty($area) && $subject['area'] !== $area) {
            return false;
        }
        
        // 과목유형 필터 (professional을 career로 매핑)
        $subjectType = $subject['type'];
        if ($subjectType === 'professional') {
            $subjectType = 'career';
        }
        if (!empty($type) && $subjectType !== $type) {
            return false;
        }
        
        // 학기 필터
        if ($semester > 0 && $subject['semester'] != $semester) {
            return false;
        }
        
        // 검색어 필터
        if (!empty($search) && strpos($subject['name'], $search) === false) {
            return false;
        }
        
        return true;
    });
    
    // professional 타입을 career로 변환 (교육과정 관리와 호환성을 위해)
    foreach ($filteredSubjects as &$subject) {
        if ($subject['type'] === 'professional') {
            $subject['type'] = 'career';
        }
        
        // 기본 학점 정보 추가 (교육과정 관리에서 필요)
        $subject['original_credits'] = $subject['credits'];
        $subject['is_customized'] = false;
    }
    
    error_log("최종 과목 수: " . count($filteredSubjects));
    
    // 응답 데이터 구성
    $response = [
        'success' => true,
        'data' => [
            'subjects' => array_values($filteredSubjects),
            'total_count' => count($filteredSubjects),
            'base_count' => count($baseSubjects),
            'custom_count' => count($customSubjects),
            'stats' => [
                'by_area' => [],
                'by_type' => [],
                'by_grade' => []
            ]
        ]
    ];
    
    // 통계 데이터 생성
    foreach ($filteredSubjects as $subject) {
        // 교과영역별 통계
        if (!isset($response['data']['stats']['by_area'][$subject['area']])) {
            $response['data']['stats']['by_area'][$subject['area']] = 0;
        }
        $response['data']['stats']['by_area'][$subject['area']]++;
        
        // 과목유형별 통계
        if (!isset($response['data']['stats']['by_type'][$subject['type']])) {
            $response['data']['stats']['by_type'][$subject['type']] = 0;
        }
        $response['data']['stats']['by_type'][$subject['type']]++;
        
        // 학년별 통계
        if (!isset($response['data']['stats']['by_grade'][$subject['grade']])) {
            $response['data']['stats']['by_grade'][$subject['grade']] = 0;
        }
        $response['data']['stats']['by_grade'][$subject['grade']]++;
    }
    
    // JSON 응답
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

} catch (PDOException $e) {
    error_log("Database error in subjects/list.php: " . $e->getMessage());
    
    // DB 오류 시 기본 과목만 반환
    $response = [
        'success' => true,
        'data' => [
            'subjects' => $baseSubjects,
            'total_count' => count($baseSubjects),
            'base_count' => count($baseSubjects),
            'custom_count' => 0,
            'message' => '기본 과목만 표시됩니다. (커스텀 과목 로드 실패)'
        ]
    ];
    
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    error_log("General error in subjects/list.php: " . $e->getMessage());
    
    $response = [
        'success' => false,
        'message' => '과목 목록을 불러오는 중 오류가 발생했습니다.',
        'error' => $e->getMessage()
    ];
    
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
}
?>