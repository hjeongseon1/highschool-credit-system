<?php
if (session_status() == PHP_SESSION_NONE) { session_start(); }
require_once '../includes/header.php';
require_once '../api/config.php';

// 로그인 체크
if (!isset($_SESSION['user_id'])) {
    echo "<script>location.href='/login.php';</script>";
    exit;
}

$pdo = getDB();
// 내 현재 정보 가져오기
$stmt = $pdo->prepare("SELECT * FROM hs_admins WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$me = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<div class="container mt-5" style="max-width: 600px;">
    <div class="card shadow-sm border-0" style="border-radius: 16px;">
        <div class="card-body p-4">
            <h4 class="fw-bold mb-4"><i class="bi bi-person-circle me-2"></i>내 정보 수정</h4>
            
            <form id="myInfoForm">
                <div class="mb-3">
                    <label class="form-label text-muted">아이디</label>
                    <input type="text" class="form-control" value="<?= htmlspecialchars($me['username']) ?>" disabled>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">이름</label>
                    <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($me['name']) ?>" required>
                </div>

                <hr class="my-4">
                <h6 class="fw-bold mb-3 text-primary">비밀번호 변경</h6>
                
                <div class="mb-3">
                    <label class="form-label">현재 비밀번호</label>
                    <input type="password" name="current_password" class="form-control" placeholder="본인 확인을 위해 입력하세요">
                </div>
                
                <div class="mb-3">
                    <label class="form-label">새 비밀번호</label>
                    <input type="password" name="new_password" class="form-control" placeholder="변경할 경우에만 입력">
                </div>
                
                <div class="d-grid mt-4">
                    <button type="button" class="btn btn-primary btn-lg" onclick="updateMyInfo()">저장하기</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
async function updateMyInfo() {
    const form = document.getElementById('myInfoForm');
    const formData = new FormData(form);

    try {
        const res = await fetch('../api/admin/update_my_profile.php', {
            method: 'POST',
            body: formData
        });
        const json = await res.json();
        
        if (json.success) {
            alert('정보가 수정되었습니다.');
            location.reload();
        } else {
            alert(json.message);
        }
    } catch (e) {
        alert('시스템 오류');
    }
}
</script>

<?php include '../includes/footer.php'; ?>