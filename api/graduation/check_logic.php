<?php
// api/graduation/check_logic.php - 졸업요건 검증 핵심 로직 (Class)
require_once __DIR__ . '/../config.php';

class GraduationVerifier
{
    private $db;
    private $schoolId;

    // 교과군 매핑 (DB의 area 코드 -> 한국어 명칭)
    private $areaMap = [
        'Korean' => '국어',
        'Math' => '수학',
        'English' => '영어',
        'Social' => '사회',
        'Science' => '과학',
        'PE' => '체육',
        'Arts' => '예술',
        'Technology' => '생활교양', // 기술가정/제2외국어/한문/교양 -> '생활교양'으로 통칭
        'SecondLang' => '생활교양',
        'Practical' => '생활교양'
    ];

    public function __construct($schoolId)
    {
        $this->db = getDB();
        $this->schoolId = $schoolId;
    }

    /**
     * 학생의 졸업요건 충족 여부를 검증합니다.
     * @param int $studentId 학생 DB ID (hs_students.id)
     * @param int $entranceYear 입학년도 (기본 2025)
     */
    /**
     * 학생의 졸업요건 충족 여부를 검증합니다.
     * @param int $studentId 학생 DB ID (hs_students.id)
     * @param int $entranceYear 입학년도 (기본 2025)
     * @param array $simulationSubjects 추가로 선택한 과목명 배열 (시뮬레이션용)
     */
    public function checkGraduation($studentId, $entranceYear = 2025, $simulationSubjects = [])
    {
        // 1. 졸업 요건 기준 조회
        $reqs = $this->getRequirements($entranceYear);

        // 2. 학생 이수 과목 조회 (DB)
        $takenSubjects = $this->getStudentSubjects($studentId);

        // 3. 시뮬레이션 과목 추가 (DB에 없는 추가 선택 과목)
        if (!empty($simulationSubjects)) {
            $simulatedDetails = $this->getSubjectsDetails($simulationSubjects);
            $takenSubjects = array_merge($takenSubjects, $simulatedDetails);
        }

        // 4. 학점 집계
        $credits = $this->calculateCredits($takenSubjects);

        // 5. 요건 비교 및 결과 판정
        return $this->evaluate($credits, $reqs, $takenSubjects);
    }

    private function getRequirements($year)
    {
        // 졸업 기준 학점
        $stmt = $this->db->prepare("SELECT * FROM hs_graduation_requirements WHERE entrance_year = ? LIMIT 1");
        $stmt->execute([$year]);
        $row = $stmt->fetch();

        $totalRequired = $row ? (int) $row['total_credits'] : 192;
        $creativeRequired = $row ? (int) $row['creative_required'] : 18;
        $subjectRequired = $totalRequired - $creativeRequired; // 교과이수학점 (보통 174)

        // 영역별 필수 학점
        $stmt = $this->db->prepare("SELECT area, min_credits FROM hs_area_requirements WHERE entrance_year = ?");
        $stmt->execute([$year]);
        $areaRows = $stmt->fetchAll();

        $areas = [];
        foreach ($areaRows as $r) {
            $code = $r['area'];
            // Technology 매핑 처리 (DB엔 'Technology', 'SecondLanguage' 등으로 나뉠 수도 있음)
            // 여기서는 단순화를 위해 매핑 테이블 이용
            $areas[$code] = (int) $r['min_credits'];
        }

        // DB에 없으면 프론트엔드와 동일한 기본값 (Safety Fallback)
        if (empty($areas)) {
            $areas = [
                'Korean' => 10,
                'Math' => 10,
                'English' => 10,
                'Social' => 10,
                'Science' => 12,
                'PE' => 10,
                'Arts' => 10,
                'Technology' => 16
            ];
        }

        return [
            'total' => $totalRequired,
            'subject' => $subjectRequired,
            'creative' => $creativeRequired,
            'areas' => $areas
        ];
    }

    private function getStudentSubjects($studentId)
    {
        $sql = "
            SELECT 
                ss.subject_name,
                ss.credits,
                ss.is_creative,
                s.area as db_area,
                s.type as db_type
            FROM student_hs_subjects ss
            LEFT JOIN hs_subjects s ON ss.subject_name = s.name
            WHERE ss.student_id = ?
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$studentId]);
        return $stmt->fetchAll();
    }

    private function getSubjectsDetails($subjectNames)
    {
        if (empty($subjectNames))
            return [];

        $placeholders = implode(',', array_fill(0, count($subjectNames), '?'));

        $sql = "
            SELECT 
                name as subject_name,
                credits,
                0 as is_creative,
                area as db_area,
                type as db_type
            FROM hs_subjects 
            WHERE name IN ($placeholders)
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($subjectNames);
        return $stmt->fetchAll();
    }

    private function calculateCredits($hs_subjects)
    {
        $summary = [
            'total' => 0,          // 총 이수학점 (창체 포함)
            'subject_total' => 0,  // 교과 이수학점
            'creative_total' => 0, // 창체 이수학점
            'areas' => []          // 영역별 이수학점
        ];

        // 영역 초기화
        foreach ($this->areaMap as $code => $name) {
            $summary['areas'][$code] = 0;
        }

        foreach ($hs_subjects as $s) {
            $credits = (int) $s['credits'];
            $isCreative = (int) $s['is_creative']; // 1 or 0

            $summary['total'] += $credits;

            if ($isCreative) {
                $summary['creative_total'] += $credits;
                continue;
            }

            $summary['subject_total'] += $credits;

            // 교과 영역 판별 (DB 정보 우선)
            $areaCode = null;

            if (!empty($s['db_area'])) {
                // DB에 이미 'Korean', 'Math' 등의 코드가 저장되어 있음
                if (isset($this->areaMap[$s['db_area']])) {
                    $areaCode = $s['db_area'];
                } else {
                    // 특수 매핑 처리
                    if ($s['db_area'] == 'Technology/Second Language')
                        $areaCode = 'Technology';
                    else if ($s['db_area'] == 'SecondLang')
                        $areaCode = 'SecondLang';
                    else if ($s['db_area'] == 'Practical')
                        $areaCode = 'Practical';
                    else
                        $areaCode = 'Technology'; // 기본값
                }
            } else {
                // DB에 없는 과목 (레거시 데이터 등): 이름으로 추측 (최후의 수단)
                $areaCode = $this->guessAreaByName($s['subject_name']);
            }

            if ($areaCode && isset($summary['areas'][$areaCode])) {
                $summary['areas'][$areaCode] += $credits;
            } else {
                // 정의되지 않은 영역은 'Technology'(기타)로 합산
                $summary['areas']['Technology'] += $credits;
            }
        }

        return $summary;
    }

    // 이름 기반 추측 (Backup Logic)
    private function guessAreaByName($name)
    {
        if (preg_match('/국어|문학|화법|작문|독서/u', $name))
            return 'Korean';
        if (preg_match('/수학|미적분|기하|확률|통계/u', $name))
            return 'Math';
        if (preg_match('/영어|English/u', $name))
            return 'English';
        if (preg_match('/사회|역사|지리|도덕|윤리|한국사|경제|정치|법/u', $name))
            return 'Social';
        if (preg_match('/과학|물리|화학|생명|지구/u', $name))
            return 'Science';
        if (preg_match('/체육|운동|스포츠/u', $name))
            return 'PE';
        if (preg_match('/음악|미술|예술/u', $name))
            return 'Arts';
        return 'Technology';
    }

    private function evaluate($credits, $reqs, $subjectList)
    {
        $issues = [];
        $pass = true;

        // 1. 총 학점 체크 (창체 포함 192)
        if ($credits['total'] < $reqs['total']) {
            $pass = false;
            $gap = $reqs['total'] - $credits['total'];
            $issues[] = "총 학점 부족 (-{$gap})";
        }

        // 2. 교과 학점 체크 (보통 174)
        if ($credits['subject_total'] < $reqs['subject']) {
            $pass = false;
            $gap = $reqs['subject'] - $credits['subject_total'];
            $issues[] = "교과 학점 부족 (-{$gap})";
        }

        // 3. 영역별 체크
        foreach ($reqs['areas'] as $code => $required) {
            $earned = $credits['areas'][$code] ?? 0;
            if ($earned < $required) {
                // 사회 탐구 영역은 '한국사' 포함 여부에 따라 유연할 수 있음 (여기선 단순 비교)
                $pass = false;
                $gap = $required - $earned;
                $name = $this->areaMap[$code] ?? $code;
                $issues[] = "{$name} 영역 부족 (-{$gap})";
            }
        }

        return [
            'is_passed' => $pass,
            'status' => $pass ? 'ready' : ($credits['total'] >= 150 ? 'warning' : 'danger'),
            'total_credits' => $credits['total'],
            'subject_credits' => $credits['subject_total'],
            'creative_credits' => $credits['creative_total'],
            'area_details' => $credits['areas'],
            'requirements' => $reqs,
            'issues' => $issues
        ];
    }
}
?>