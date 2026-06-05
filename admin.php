<?php
// ==========================================
// 檔案名稱：admin.php
// 功能：店家專屬的管理後台。
// 重點技術：SQL 時空分流、XSS 防禦、DataTables 動態表格與「Excel 報表匯出」功能。
// ==========================================

require_once 'db.php';

// 設定台灣時區，確保時間判定正確
date_default_timezone_set('Asia/Taipei');

// ==========================================
// 【功能一】處理老闆按下的取消指令
// ==========================================
if (isset($_GET['delete_id'])) {
    $delete_id = $_GET['delete_id'];
    // 使用 Prepared Statement 防禦 SQL Injection
    $del_sql = "DELETE FROM appointments WHERE id = ?";
    $stmt = $conn->prepare($del_sql);
    $stmt->bind_param("i", $delete_id); 
    $stmt->execute();
    $stmt->close();
    header("Location: admin.php"); 
    exit;
}

// ==========================================
// 【功能二】時空分流 (精準到秒的判斷邏輯)
// ==========================================
$current_datetime = date('Y-m-d H:i:s');

// 查詢一：即將到來 (未來的訂單)
$sql_upcoming = "SELECT * FROM appointments WHERE CONCAT(booking_date, ' ', booking_time) >= '$current_datetime' ORDER BY booking_date ASC, booking_time ASC";
$result_upcoming = $conn->query($sql_upcoming);

// 查詢二：歷史紀錄 (過去的訂單)
$sql_history = "SELECT * FROM appointments WHERE CONCAT(booking_date, ' ', booking_time) < '$current_datetime' ORDER BY booking_date DESC, booking_time DESC";
$result_history = $conn->query($sql_history);
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>沙龍後台管理系統</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap5.min.css" rel="stylesheet">
    
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        :root { --morandi-blue: #8e9a9d; --morandi-blue-dark: #5c686b; --morandi-light: #f4f6f7; }
        body { background-color: var(--morandi-light); font-family: 'Helvetica Neue', Arial, sans-serif; }
        .navbar-admin { background-color: var(--morandi-blue-dark); }
        .table-container { background-color: white; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.05); padding: 25px; margin-top: 20px; }
        .table thead { background-color: var(--morandi-blue); color: white; }
        .nav-tabs .nav-link.active { font-weight: bold; color: var(--morandi-blue-dark); border-bottom: 3px solid var(--morandi-blue-dark); }
        .nav-tabs .nav-link { color: #6c757d; }
        
        /* 微調 DataTables 套件的搜尋框與分頁按鈕 */
        div.dataTables_wrapper div.dataTables_filter input { border-radius: 6px; border: 1px solid #ccc; padding: 4px 10px; }
        .page-item.active .page-link { background-color: var(--morandi-blue-dark); border-color: var(--morandi-blue-dark); }
        
        /* 🌟 微調匯出按鈕的間距，讓它跟搜尋框排在一起更好看 */
        .dt-buttons { margin-bottom: 15px; }
    </style>
</head>
<body>
    <nav class="navbar navbar-admin p-3 shadow-sm">
        <div class="container-fluid">
            <span class="navbar-brand mb-0 h3 fw-bold text-white">✂️ Salon Logo - 店家專屬預約管理後台</span>
            <a href="index.html" class="btn btn-outline-light btn-sm fw-bold">🏠 返回前台首頁</a>
        </div>
    </nav>

    <div class="container-fluid px-4 mb-5">
        <div class="table-container">
            <h4 class="fw-bold mb-4 text-secondary">📅 顧客預約管理面板</h4>
            
            <ul class="nav nav-tabs mb-4" id="myTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active fs-5" id="upcoming-tab" data-bs-toggle="tab" data-bs-target="#upcoming" type="button" role="tab">🟢 即將到來</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fs-5" id="history-tab" data-bs-toggle="tab" data-bs-target="#history" type="button" role="tab">📁 歷史紀錄</button>
                </li>
            </ul>

            <div class="tab-content" id="myTabContent">
                
                <div class="tab-pane fade show active" id="upcoming" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle table-bordered">
                            <thead>
                                <tr class="text-center">
                                    <th>預約編號</th><th>預約日期</th><th>時段</th><th>顧客姓名</th><th>性別</th><th>聯絡電話</th><th>服務項目</th><th>指定設計師</th><th>取消預約</th>
                                </tr>
                            </thead>
                            <tbody class="text-center">
                                <?php
                                if ($result_upcoming->num_rows > 0) {
                                    while($row = $result_upcoming->fetch_assoc()) {
                                        // 【XSS 防禦】輸出時一律繳械
                                        $safe_id = htmlspecialchars($row['id']);
                                        $safe_date = htmlspecialchars($row['booking_date']);
                                        $safe_time = htmlspecialchars($row['booking_time']);
                                        $safe_name = htmlspecialchars($row['customer_name']);
                                        $safe_gender = htmlspecialchars($row['customer_gender']);
                                        $safe_phone = htmlspecialchars($row['customer_phone']);
                                        $safe_service = htmlspecialchars($row['service_item']);
                                        $safe_designer = htmlspecialchars($row['designer_name']);

                                        echo "<tr>
                                            <td class='text-muted'>#{$safe_id}</td>
                                            <td class='fw-bold text-primary'>{$safe_date}</td>
                                            <td class='fw-bold text-danger'>{$safe_time}</td>
                                            <td class='fw-bold'>{$safe_name}</td>
                                            <td>{$safe_gender}</td>
                                            <td>{$safe_phone}</td>
                                            <td><span class='badge bg-secondary px-3 py-2'>{$safe_service}</span></td>
                                            <td><span class='badge border border-dark text-dark px-3 py-2'>{$safe_designer}</span></td>
                                            <td>
                                                <button onclick='confirmAdminCancel({$safe_id})' class='btn btn-sm btn-outline-danger fw-bold'>取消</button>
                                            </td>
                                        </tr>";
                                    }
                                } else {
                                    echo "<tr><td colspan='9' class='text-center py-5 text-muted fs-5'>目前沒有未來的預約紀錄。</td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="tab-pane fade" id="history" role="tabpanel">
                    <div class="table-responsive">
                        <table id="historyTable" class="table table-hover align-middle table-bordered opacity-75" style="width:100%">
                            <thead>
                                <tr class="text-center">
                                    <th>預約編號</th><th>預約日期</th><th>時段</th><th>顧客姓名</th><th>性別</th><th>聯絡電話</th><th>服務項目</th><th>指定設計師</th><th>訂單成立時間</th>
                                </tr>
                            </thead>
                            <tbody class="text-center">
                                <?php
                                if ($result_history->num_rows > 0) {
                                    while($row = $result_history->fetch_assoc()) {
                                        // 歷史紀錄同樣套用 XSS 防護
                                        $safe_id = htmlspecialchars($row['id']);
                                        $safe_date = htmlspecialchars($row['booking_date']);
                                        $safe_time = htmlspecialchars($row['booking_time']);
                                        $safe_name = htmlspecialchars($row['customer_name']);
                                        $safe_gender = htmlspecialchars($row['customer_gender']);
                                        $safe_phone = htmlspecialchars($row['customer_phone']);
                                        $safe_service = htmlspecialchars($row['service_item']);
                                        $safe_designer = htmlspecialchars($row['designer_name']);
                                        $safe_created = htmlspecialchars($row['created_at']);

                                        echo "<tr>
                                            <td class='text-muted'>#{$safe_id}</td>
                                            <td class='fw-bold'>{$safe_date}</td>
                                            <td class='fw-bold'>{$safe_time}</td>
                                            <td>{$safe_name}</td>
                                            <td>{$safe_gender}</td>
                                            <td>{$safe_phone}</td>
                                            <td>{$safe_service}</td>
                                            <td>{$safe_designer}</td>
                                            <td class='small text-muted'>{$safe_created}</td>
                                        </tr>";
                                    }
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

    <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.bootstrap5.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script> <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>

    <script>
        $(document).ready(function() {
            // 初始化歷史紀錄表格
            $('#historyTable').DataTable({
                // 切換成繁體中文
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/zh-HANT.json'
                },
                // 預設排序：依照預約日期 (第1欄) 降冪排序，最新完成的在最上面
                order: [[1, 'desc']],
                pageLength: 10,
                
                // 【匯出按鈕核心設定】
                // dom 屬性用來控制 DataTables 各元件的排版位置 (B=Buttons, f=Filter, r=Processing, t=Table, i=Info, p=Pagination)
                dom: '<"row"<"col-sm-12 col-md-6 mb-2"B><"col-sm-12 col-md-6"f>>rtip',
                
                // 定義按鈕：產生 Excel 與 CSV 下載按鈕
                buttons: [
                    {
                        extend: 'excelHtml5',
                        text: '📊 匯出 Excel',
                        className: 'btn btn-success btn-sm fw-bold me-2',
                        // 自動產生包含今天日期的動態檔名
                        title: 'Salon_歷史預約紀錄_' + new Date().toISOString().split('T')[0]
                    },
                    {
                        extend: 'csvHtml5',
                        text: '📄 匯出 CSV',
                        className: 'btn btn-info btn-sm fw-bold text-white',
                        title: 'Salon_歷史預約紀錄_' + new Date().toISOString().split('T')[0],
                        // 確保 CSV 匯出支援 UTF-8 (加 BOM)，避免中文用 Excel 打開變亂碼
                        bom: true 
                    }
                ]
            });
        });

        // 取消訂單二次確認視窗
        function confirmAdminCancel(id) {
            Swal.fire({
                title: '確定要取消這筆預約嗎？',
                html: '預約編號 <b>#' + id + '</b> 將被永久取消！',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#8e9a9d',
                confirmButtonText: '確定取消',
                cancelButtonText: '保留不變'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'admin.php?delete_id=' + id;
                }
            })
        }
    </script>
</body>
</html>