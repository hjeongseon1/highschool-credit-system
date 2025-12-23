<?php
// student/index.php - 학생 메인 페이지 (리다이렉트)
session_start();

// 학생 로그인 확인
if (!isset($_SESSION['student_id']) || $_SESSION['user_type'] !== 'student') {
    // 로그인 안 된 경우 로그인 페이지로
    header('Location: ../student-login.php');
    exit;
}

// 로그인된 경우 과목 선택 페이지로 바로 이동
header('Location: subject-selection.php');
exit;