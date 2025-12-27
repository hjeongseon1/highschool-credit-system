<?php
// api/init_database.php - 데이터베이스 초기화 스크립트
header('Content-Type: application/json; charset=utf-8');

// 직접 데이터베이스 연결 (config.php 없이)
define('DB_HOST', 'mysql57db.hosting.kr');
define('DB_NAME', 'hkwjyvcgfttivj9r_highschool-credit-system');
define('DB_USER', 'hkwjyvcgfttivj9r_hjeongseon');
define('DB_PASS', 'h4075923!!');

function initDatabase()
{
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $pdo = new PDO($dsn, DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // 학교 테이블 생성
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS hs_schools (
                id INT AUTO_INCREMENT PRIMARY KEY,
                school_name VARCHAR(100) NOT NULL,
                city VARCHAR(50),
                school_type VARCHAR(20) DEFAULT '일반고',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // 기본 학교 데이터 삽입
        $pdo->exec("
            INSERT IGNORE INTO hs_schools (id, school_name, city, school_type) VALUES 
            (1, '의왕고등학교', '의왕시', '일반고'),
            (2, '우성고등학교', '의왕시', '일반고'),
            (3, '백운고등학교', '의왕시', '일반고'),
            (4, '모락고등학교', '의왕시', '일반고')
        ");

        // 학생 테이블 생성
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS hs_students (
                id INT AUTO_INCREMENT PRIMARY KEY,
                school_id INT NOT NULL,
                student_id VARCHAR(20) NOT NULL,
                name VARCHAR(50) NOT NULL,
                grade INT DEFAULT 1,
                class INT DEFAULT 1,
                number INT DEFAULT 1,
                department VARCHAR(20) DEFAULT '일반',
                birth_date DATE NULL,
                phone VARCHAR(20),
                email VARCHAR(100),
                parent_phone VARCHAR(20),
                address TEXT,
                password VARCHAR(255),
                temp_password VARCHAR(20),
                password_set_at TIMESTAMP NULL,
                notes TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY unique_student (school_id, student_id),
                FOREIGN KEY (school_id) REFERENCES hs_schools(id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // 교육과정 테이블 생성
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS hs_curriculums (
                id INT AUTO_INCREMENT PRIMARY KEY,
                school_id INT NOT NULL,
                name VARCHAR(100) NOT NULL,
                target_year INT,
                description TEXT,
                is_active BOOLEAN DEFAULT TRUE,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (school_id) REFERENCES hs_schools(id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // 과목 테이블 생성
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS hs_subjects (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) NOT NULL,
                code VARCHAR(20),
                credits INT DEFAULT 4,
                grade INT DEFAULT 1,
                semester INT DEFAULT 1,
                subject_type VARCHAR(20) DEFAULT '일반',
                category VARCHAR(50),
                department VARCHAR(50),
                teacher VARCHAR(50),
                classroom VARCHAR(20),
                max_students INT,
                is_required BOOLEAN DEFAULT FALSE,
                is_creative BOOLEAN DEFAULT FALSE,
                prerequisites TEXT,
                description TEXT,
                notes TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // 과목 그룹 테이블 생성
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS hs_subject_groups (
                id INT AUTO_INCREMENT PRIMARY KEY,
                curriculum_id INT NOT NULL,
                group_name VARCHAR(100) NOT NULL,
                description TEXT,
                grade INT NOT NULL,
                semester INT NOT NULL,
                min_selection INT DEFAULT 1,
                max_selection INT DEFAULT 1,
                is_required BOOLEAN DEFAULT TRUE,
                target_track VARCHAR(50),
                display_order INT DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (curriculum_id) REFERENCES hs_curriculums(id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // 그룹-과목 연결 테이블
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS hs_group_subjects (
                group_id INT NOT NULL,
                subject_id INT NOT NULL,
                PRIMARY KEY (group_id, subject_id),
                FOREIGN KEY (group_id) REFERENCES hs_subject_groups(id),
                FOREIGN KEY (subject_id) REFERENCES hs_subjects(id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // 학생 과목 선택 테이블
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS student_hs_subjects (
                id INT AUTO_INCREMENT PRIMARY KEY,
                student_id INT NOT NULL,
                subject_name VARCHAR(100) NOT NULL,
                credits INT DEFAULT 4,
                grade INT DEFAULT 1,
                semester INT DEFAULT 1,
                is_creative BOOLEAN DEFAULT FALSE,
                selected_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (student_id) REFERENCES hs_students(id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        return [
            'success' => true,
            'message' => '데이터베이스 초기화 완료',
            'tables_created' => [
                'hs_schools',
                'hs_students',
                'hs_curriculums',
                'hs_subjects',
                'hs_subject_groups',
                'hs_group_subjects',
                'student_hs_subjects'
            ]
        ];

    } catch (PDOException $e) {
        return [
            'success' => false,
            'message' => '데이터베이스 초기화 실패: ' . $e->getMessage(),
            'error_code' => $e->getCode()
        ];
    }
}

// 실행
$result = initDatabase();
echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
?>