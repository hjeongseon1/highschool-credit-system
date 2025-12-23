<?php
// simple-api-test.php - 간단한 API 직접 테스트
header('Content-Type: text/html; charset=utf-8');

// POST 데이터 설정
$postData = json_encode([
    'school_id' => 1,
    'student_id' => '10101'
]);

// cURL로 API 호출
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, "https://eduhp.kr/highschool-credit-system/api/student/check_exists.php");
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Content-Length: ' . strlen($postData)
]);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <title>API 직접 테스트</title>
    <style>
        body { font-family: Arial; margin: 20px; }
        pre { background: #f5f5f5; padding: 10px; overflow: auto; }
        .error { color: red; }
        .success { color: green; }
    </style>
</head>
<body>
    <h1>API 직접 테스트 결과</h1>
    
    <h2>요청 정보</h2>
    <pre><?php echo $postData; ?></pre>
    
    <h2>응답 정보</h2>
    <p>HTTP 상태 코드: <?php echo $httpCode; ?></p>
    
    <?php if ($error): ?>
        <p class="error">cURL 오류: <?php echo $error; ?></p>
    <?php else: ?>
        <h3>원본 응답:</h3>
        <pre><?php echo htmlspecialchars($response); ?></pre>
        
        <?php
        $data = json_decode($response, true);
        if ($data): ?>
            <h3>파싱된 데이터:</h3>
            <pre><?php echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE); ?></pre>
        <?php else: ?>
            <p class="error">JSON 파싱 실패</p>
        <?php endif; ?>
    <?php endif; ?>
    
    <hr>
    
    <h2>간단한 테스트 폼</h2>
    <form method="post" action="api/student/check_exists.php">
        <input type="hidden" name="test" value="1">
        <button type="submit">POST 테스트</button>
    </form>
</body>
</html>