<?php
// ==========================================
// 檔案名稱：my_booking.php
// 功能：前台讓顧客查詢自己預約的功能。展示了表單的 POST 處理、狀態保留(State Preservation) 以及隱藏表單技巧。
// ==========================================

require_once 'db.php';
$search_results = null; // 用來存放查詢結果的變數
$msg = ''; // 用來存放系統提示訊息

// 檢查是否是表單送出的 POST 請求
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // ==========================================
    // 動作一：如果收到了「取消」指令，先執行刪除
    // ==========================================
    if (isset($_POST['action']) && $_POST['action'] == 'cancel') {
        $cancel_id = $_POST['cancel_id'];
        
        // 為了安全，使用 prepare statement 執行刪除
        $del_sql = "DELETE FROM appointments WHERE id = ?";
        $del_stmt = $conn->prepare($del_sql);
        $del_stmt->bind_param("i", $cancel_id);
        
        // 執行刪除並設定提示訊息
        if ($del_stmt->execute()) {
            $msg = "<div class='alert alert-success fw-bold text-center py-3'>✅ 您的預約已成功取消！</div>";
        } else {
            $msg = "<div class='alert alert-danger fw-bold text-center py-3'>❌ 取消失敗，請聯繫店家處理。</div>";
        }
        $del_stmt->close();
    } 
    
    // ==========================================
    // 動作二：執行查詢
    // 【邏輯巧思】不管客人剛剛是「點擊查詢」還是「剛完成取消動作」，
    // 只要有傳名字跟電話過來，系統就會重新撈一次最新資料！解決狀態遺失的問題。
    // ==========================================
    if (isset($_POST['search_name']) && isset($_POST['search_phone'])) {
        $name = $_POST['search_name'];
        $phone = $_POST['search_phone'];
        
        // SQL：尋找符合姓名與電話，且日期大於等於今天 (也就是「未來的預約」)
        $sql = "SELECT * FROM appointments WHERE customer_name = ? AND customer_phone = ? AND booking_date >= CURDATE() ORDER BY booking_date ASC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $name, $phone);
        $stmt->execute();
        $search_results = $stmt->get_result(); // 把結果塞給上面的變數
    }
}
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Salon Logo - 查詢/取消預約</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="style.css">
    <style>
        body { background-color: var(--morandi-light); }
        .search-card { background: white; padding: 40px; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.05); margin-top: 50px; }
        .result-card { border-left: 5px solid var(--morandi-blue); background-color: #fafafa; border-radius: 8px; padding: 20px; margin-bottom: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.02); }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold text-uppercase" href="index.html">Salon Logo</a>
            <div class="d-flex">
                <a class="btn btn-outline-light btn-sm fw-bold" href="index.html">← 返回首頁</a>
            </div>
        </div>
    </nav>

    <div class="container pb-5">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                
                <div class="search-card">
                    <h3 class="text-center fw-bold mb-4" style="color: var(--morandi-blue-dark);">🔍 查詢 / 取消預約</h3>
                    
                    <?php echo $msg; ?>
                    
                    <p class="text-muted text-center mb-4">請輸入您預約時留下的姓名與手機號碼</p>
                    
                    <form method="POST" action="my_booking.php">
                        <input type="hidden" name="action" value="search">
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">顧客姓名</label>
                            <input type="text" class="form-control" name="search_name" required placeholder="例如：王小明" value="<?php echo isset($_POST['search_name']) ? htmlspecialchars($_POST['search_name']) : ''; ?>">
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-bold">手機號碼</label>
                            <input type="tel" class="form-control" name="search_phone" required placeholder="例如：0912345678" maxlength="10" value="<?php echo isset($_POST['search_phone']) ? htmlspecialchars($_POST['search_phone']) : ''; ?>">
                        </div>
                        <button type="submit" class="btn btn-morandi w-100 fw-bold py-2">尋找我的預約</button>
                    </form>
                </div>

                <?php if ($search_results !== null): ?>
                    <div class="mt-5">
                        <h4 class="fw-bold mb-3">📋 您的預約紀錄</h4>
                        
                        <?php if ($search_results->num_rows > 0): ?>
                            
                            <?php while($row = $search_results->fetch_assoc()): ?>
                                <div class="result-card">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <h5 class="fw-bold text-primary mb-0"><?php echo htmlspecialchars($row['booking_date']); ?> (<?php echo htmlspecialchars($row['booking_time']); ?>)</h5>
                                        <span class="badge bg-secondary"><?php echo htmlspecialchars($row['service_item']); ?></span>
                                    </div>
                                    <p class="mb-1 text-muted"><strong>設計師：</strong> <?php echo htmlspecialchars($row['designer_name']); ?></p>
                                    <p class="mb-3 text-muted"><strong>預約人：</strong> <?php echo htmlspecialchars($row['customer_name']); ?> (<?php echo htmlspecialchars($row['customer_phone']); ?>)</p>
                                    
                                    <button type="button" onclick="confirmClientCancel(<?php echo $row['id']; ?>)" class="btn btn-outline-danger btn-sm w-100 fw-bold">取消此筆預約</button>
                                    
                                    <form id="cancelForm_<?php echo $row['id']; ?>" method="POST" action="my_booking.php" style="display:none;">
                                        <input type="hidden" name="action" value="cancel">
                                        <input type="hidden" name="cancel_id" value="<?php echo $row['id']; ?>">
                                        
                                        <input type="hidden" name="search_name" value="<?php echo htmlspecialchars($row['customer_name']); ?>">
                                        <input type="hidden" name="search_phone" value="<?php echo htmlspecialchars($row['customer_phone']); ?>">
                                    </form>
                                </div>
                            <?php endwhile; ?>
                            
                        <?php else: ?>
                            <div class="alert alert-light text-center border py-4">
                                <p class="mb-0 text-muted">目前沒有未來的預約紀錄喔！</p>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // 前台專用的 SweetAlert 取消邏輯
        function confirmClientCancel(formId) {
            Swal.fire({
                title: '確定要取消預約嗎？',
                text: "取消後將無法復原，需重新排隊預約喔！",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#8e9a9d',
                confirmButtonText: '確定取消',
                cancelButtonText: '再想想'
            }).then((result) => {
                if (result.isConfirmed) {
                    // 如果客人點擊了確定，用 JavaScript 抓取對應 id 的隱藏表單，並發動 submit() 送出！
                    document.getElementById('cancelForm_' + formId).submit();
                }
            })
        }
    </script>
</body>
</html>