<?php
require_once 'highschool/api/config.php';
$pdo = getDB();
$sql = "
SET FOREIGN_KEY_CHECKS=0;
-- 1. school_subject_credits (No hs_ prefix, as per new code)
CREATE TABLE IF NOT EXISTS `school_subject_credits` (
  `id` int NOT NULL AUTO_INCREMENT,
  `school_id` int NOT NULL,
  `subject_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `custom_credits` int NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- 2. hs_subjects (Has prefix)
CREATE TABLE IF NOT EXISTS `hs_subjects` (
  `id` int NOT NULL AUTO_INCREMENT,
  `school_id` int DEFAULT 1,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `credits` int DEFAULT 4,
  `base_credits` int DEFAULT 4,
  `area` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT '일반선택',
  `category` varchar(50) DEFAULT '공통',
  `grade` int DEFAULT NULL,
  `semester` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `name_idx` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- 3. graduation_requirements (No prefix)
CREATE TABLE IF NOT EXISTS `graduation_requirements` (
  `id` int NOT NULL AUTO_INCREMENT,
  `entrance_year` int NOT NULL,
  `total_credits` int NOT NULL DEFAULT 192,
  `creative_required` int NOT NULL DEFAULT 18,
  `common_required` int DEFAULT 84,
  `elective_required` int DEFAULT 108,
  `school_id` int DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- 4. area_requirements (No prefix)
CREATE TABLE IF NOT EXISTS `area_requirements` (
  `id` int NOT NULL AUTO_INCREMENT,
  `entrance_year` int NOT NULL,
  `area` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `min_credits` int NOT NULL,
  `notes` text,
  `school_id` int DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- 5. hs_student_selections (Has prefix)
CREATE TABLE IF NOT EXISTS `hs_student_selections` (
  `id` int NOT NULL AUTO_INCREMENT,
  `student_id` int NOT NULL,
  `curriculum_id` int NOT NULL DEFAULT 1,
  `target_grade` int DEFAULT NULL,
  `is_finalized` tinyint(1) DEFAULT 0,
  `counselor_teacher_id` int DEFAULT NULL,
  `notes` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- 6. hs_student_selection_details (Has prefix)
CREATE TABLE IF NOT EXISTS `hs_student_selection_details` (
  `id` int NOT NULL AUTO_INCREMENT,
  `selection_id` int NOT NULL,
  `group_id` int NOT NULL DEFAULT 0,
  `subject_id` int NOT NULL DEFAULT 0,
  `credits` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- 7. hs_counseling_records (Has prefix)
CREATE TABLE IF NOT EXISTS `hs_counseling_records` (
  `id` int NOT NULL AUTO_INCREMENT,
  `student_id` int NOT NULL,
  `teacher_id` int DEFAULT NULL,
  `selection_id` int NOT NULL,
  `question` text,
  `recommendation` text,
  `warnings` json DEFAULT NULL,
  `selected_subjects` json DEFAULT NULL,
  `notes` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- 8. hs_curriculum_groups (Ensuring it exists)
CREATE TABLE IF NOT EXISTS `hs_curriculum_groups` (
  `id` int NOT NULL AUTO_INCREMENT,
  `grade` int NOT NULL,
  `group_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `semester` int DEFAULT '1',
  `min_selection` int DEFAULT '1',
  `max_selection` int DEFAULT '1',
  `is_required` tinyint DEFAULT '1',
  `target_track` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT '전체',
  `school_id` int DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- 9. hs_curriculum_group_subjects
CREATE TABLE IF NOT EXISTS `hs_curriculum_group_subjects` (
  `id` int NOT NULL AUTO_INCREMENT,
  `group_id` int NOT NULL,
  `subject_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- === Data Population ===
INSERT IGNORE INTO `graduation_requirements` (`entrance_year`, `total_credits`, `creative_required`) 
VALUES (2025, 192, 18);
INSERT IGNORE INTO `area_requirements` (`entrance_year`, `area`, `min_credits`) VALUES 
(2025, 'Korean', 10), (2025, 'Math', 10), (2025, 'English', 10), (2025, 'Social', 10),
(2025, 'Science', 12), (2025, 'PE', 10), (2025, 'Arts', 10), (2025, 'Technology', 16);
-- === User Requested Fixes ===
UPDATE `hs_subjects` SET school_id = 1 WHERE school_id IS NULL;
UPDATE `hs_subjects` SET area = 'English' WHERE name LIKE '%영어%' AND school_id = 1;
UPDATE `hs_subjects` SET area = 'Social' WHERE name LIKE '%사회%' AND school_id = 1;
UPDATE `hs_subjects` SET area = 'Social' WHERE name LIKE '%한국사%' AND school_id = 1;
UPDATE `hs_subjects` SET area = 'Science' WHERE name LIKE '%과학%' AND school_id = 1;
UPDATE `hs_subjects` SET area = 'PE' WHERE name LIKE '%체육%' OR name LIKE '%스포츠%' AND school_id = 1;
UPDATE `hs_subjects` SET area = 'Arts' WHERE name LIKE '%음악%' OR name LIKE '%미술%' AND school_id = 1;
UPDATE `hs_subjects` SET area = 'Technology' WHERE name LIKE '%기술%' OR name LIKE '%정보%' AND school_id = 1;
INSERT IGNORE INTO `hs_subjects` (school_id, name, type, area, category, base_credits) VALUES
(1, '공통영어1', 'common', 'English', '공통', 3),
(1, '통합사회1', 'common', 'Social', '공통', 4);
-- Deduplication
DELETE t1 FROM `hs_subjects` t1
INNER JOIN `hs_subjects` t2
WHERE t1.id < t2.id
AND t1.name = t2.name
AND t1.school_id = t2.school_id
AND t1.school_id = 1;
UPDATE `hs_students` SET entrance_year = 2025 WHERE entrance_year IS NULL;
SET FOREIGN_KEY_CHECKS=1;
";
try {
    $pdo->exec($sql);
    echo "SQL Execution Successful!";
} catch (PDOException $e) {
    echo "SQL Execution Failed: " . $e->getMessage();
}
?>