<?php
// api/setup/init_subjects.php - 2022 개정 교육과정 과목 데이터 초기화 스크립트
require_once '../config.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $db = getDB();
    if ($db === null) {
        throw new Exception('DB 연결 실패');
    }

    // 1. hs_subjects 테이블 생성
    $sql = "CREATE TABLE IF NOT EXISTS `hs_subjects` (
        `id` int NOT NULL AUTO_INCREMENT,
        `name` varchar(100) NOT NULL COMMENT '과목명',
        `type` varchar(50) NOT NULL COMMENT '과목 유형 (일반선택, 진로선택, 융합선택 등)',
        `area` varchar(50) NOT NULL COMMENT '교과 영역 (국어/수학/영어/사회/과학/체육/예술/생활교양)',
        `credits` int NOT NULL DEFAULT 4 COMMENT '기본 학점',
        `code` varchar(50) DEFAULT NULL COMMENT '과목 코드',
        `description` text COMMENT '과목 설명',
        `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `name` (`name`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='표준 교육과정 과목 목록';";

    $db->exec($sql);
    echo "hs_subjects 테이블 확인 결과: 생성됨/존재함\n";

    // 2. 2022 개정 교육과정 주요 과목 리스트 (필수 및 주요 선택 과목)
    $hs_subjects = [
        // 국어
        ['name' => '공통국어1', 'type' => '공통', 'area' => '국어', 'credits' => 4],
        ['name' => '공통국어2', 'type' => '공통', 'area' => '국어', 'credits' => 4],
        ['name' => '화법과 언어', 'type' => '일반선택', 'area' => '국어', 'credits' => 4],
        ['name' => '독서와 작문', 'type' => '일반선택', 'area' => '국어', 'credits' => 4],
        ['name' => '문학', 'type' => '일반선택', 'area' => '국어', 'credits' => 4],
        ['name' => '화법과 미디어', 'type' => '진로선택', 'area' => '국어', 'credits' => 4],
        ['name' => '주제 탐구 독서', 'type' => '진로선택', 'area' => '국어', 'credits' => 4],
        ['name' => '문학 읽기와 비평', 'type' => '진로선택', 'area' => '국어', 'credits' => 4],

        // 수학
        ['name' => '공통수학1', 'type' => '공통', 'area' => '수학', 'credits' => 4],
        ['name' => '공통수학2', 'type' => '공통', 'area' => '수학', 'credits' => 4],
        ['name' => '대수', 'type' => '일반선택', 'area' => '수학', 'credits' => 4],
        ['name' => '미적분I', 'type' => '일반선택', 'area' => '수학', 'credits' => 4],
        ['name' => '확률과 통계', 'type' => '일반선택', 'area' => '수학', 'credits' => 4],
        ['name' => '미적분II', 'type' => '진로선택', 'area' => '수학', 'credits' => 4],
        ['name' => '기하', 'type' => '진로선택', 'area' => '수학', 'credits' => 4],
        ['name' => '경제 수학', 'type' => '진로선택', 'area' => '수학', 'credits' => 4],
        ['name' => '인공지능 수학', 'type' => '진로선택', 'area' => '수학', 'credits' => 4],

        // 영어
        ['name' => '공통영어1', 'type' => '공통', 'area' => '영어', 'credits' => 4],
        ['name' => '공통영어2', 'type' => '공통', 'area' => '영어', 'credits' => 4],
        ['name' => '영어I', 'type' => '일반선택', 'area' => '영어', 'credits' => 4],
        ['name' => '영어II', 'type' => '일반선택', 'area' => '영어', 'credits' => 4],
        ['name' => '영어 독해와 작문', 'type' => '일반선택', 'area' => '영어', 'credits' => 4],
        ['name' => '직무 영어', 'type' => '진로선택', 'area' => '영어', 'credits' => 4],
        ['name' => '영어 발표와 토론', 'type' => '진로선택', 'area' => '영어', 'credits' => 4],

        // 사회(역사/도덕 포함)
        ['name' => '통합사회1', 'type' => '공통', 'area' => '사회', 'credits' => 4],
        ['name' => '통합사회2', 'type' => '공통', 'area' => '사회', 'credits' => 4],
        ['name' => '한국사1', 'type' => '공통', 'area' => '사회', 'credits' => 3],
        ['name' => '한국사2', 'type' => '공통', 'area' => '사회', 'credits' => 3],
        ['name' => '세계시민과 지리', 'type' => '일반선택', 'area' => '사회', 'credits' => 4],
        ['name' => '세계사', 'type' => '일반선택', 'area' => '사회', 'credits' => 4],
        ['name' => '사회구조와 문화', 'type' => '일반선택', 'area' => '사회', 'credits' => 4],
        ['name' => '현대사회와 윤리', 'type' => '일반선택', 'area' => '사회', 'credits' => 4],
        ['name' => '정치와 법', 'type' => '일반선택', 'area' => '사회', 'credits' => 4],
        ['name' => '경제', 'type' => '일반선택', 'area' => '사회', 'credits' => 4],

        // 과학
        ['name' => '통합과학1', 'type' => '공통', 'area' => '과학', 'credits' => 4],
        ['name' => '통합과학2', 'type' => '공통', 'area' => '과학', 'credits' => 4],
        ['name' => '과학탐구실험1', 'type' => '공통', 'area' => '과학', 'credits' => 1],
        ['name' => '과학탐구실험2', 'type' => '공통', 'area' => '과학', 'credits' => 1],
        ['name' => '물리학', 'type' => '일반선택', 'area' => '과학', 'credits' => 4],
        ['name' => '화학', 'type' => '일반선택', 'area' => '과학', 'credits' => 4],
        ['name' => '생명과학', 'type' => '일반선택', 'area' => '과학', 'credits' => 4],
        ['name' => '지구과학', 'type' => '일반선택', 'area' => '과학', 'credits' => 4],
        ['name' => '역학적 시스템', 'type' => '진로선택', 'area' => '과학', 'credits' => 4],
        ['name' => '전자기와 양자', 'type' => '진로선택', 'area' => '과학', 'credits' => 4],

        // 체육/예술
        ['name' => '체육1', 'type' => '공통', 'area' => '체육', 'credits' => 2],
        ['name' => '체육2', 'type' => '공통', 'area' => '체육', 'credits' => 2],
        ['name' => '운동과 건강', 'type' => '일반선택', 'area' => '체육', 'credits' => 2],
        ['name' => '스포츠 생활', 'type' => '진로선택', 'area' => '체육', 'credits' => 2],
        ['name' => '음악', 'type' => '일반선택', 'area' => '예술', 'credits' => 2],
        ['name' => '미술', 'type' => '일반선택', 'area' => '예술', 'credits' => 2],
        ['name' => '연극', 'type' => '일반선택', 'area' => '예술', 'credits' => 2],

        // 생활/교양/정보
        ['name' => '기술·가정', 'type' => '일반선택', 'area' => '생활교양', 'credits' => 4],
        ['name' => '정보', 'type' => '일반선택', 'area' => '생활교양', 'credits' => 3],
        ['name' => '인공지능 기초', 'type' => '진로선택', 'area' => '생활교양', 'credits' => 3],
        ['name' => '제2외국어I', 'type' => '일반선택', 'area' => '생활교양', 'credits' => 4],
        ['name' => '한문I', 'type' => '일반선택', 'area' => '생활교양', 'credits' => 4],
        ['name' => '철학', 'type' => '일반선택', 'area' => '생활교양', 'credits' => 4],
        ['name' => '논리학', 'type' => '일반선택', 'area' => '생활교양', 'credits' => 4],
        ['name' => '심리학', 'type' => '일반선택', 'area' => '생활교양', 'credits' => 4],
        ['name' => '교육학', 'type' => '일반선택', 'area' => '생활교양', 'credits' => 4]
    ];

    // 3. 데이터 삽입 (중복 시 무시)
    $stmt = $db->prepare("INSERT IGNORE INTO hs_subjects (name, type, area, credits) VALUES (?, ?, ?, ?)");

    $count = 0;
    foreach ($hs_subjects as $s) {
        $stmt->execute([$s['name'], $s['type'], $s['area'], $s['credits']]);
        if ($stmt->rowCount() > 0) {
            $count++;
        }
    }

    echo "성공적으로 처리됨: {$count}개 과목 추가 완료.\n";
    echo "초기화 작업이 완료되었습니다.";

} catch (Exception $e) {
    http_response_code(500);
    echo "오류 발생: " . $e->getMessage();
}
?>