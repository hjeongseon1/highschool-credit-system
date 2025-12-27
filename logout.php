<?php
// logout.php - 로그아웃 처리
session_start();
session_unset();
session_destroy();
?>
<script>
    alert('로그아웃 되었습니다.');
    location.href = 'index.php';
</script>