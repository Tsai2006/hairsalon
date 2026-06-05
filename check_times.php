<?php
// ==========================================
// 檔案名稱：check_times.php
// 功能：接收前端傳來的日期與設計師，回傳「已被預約」或「店鋪已客滿」的時間陣列。
// ==========================================

require_once 'db.php';
header('Content-Type: application/json; charset=utf-8');

if (isset($_GET['date']) && isset($_GET['designer'])) {
    $date = $_GET['date'];
    $designer = $_GET['designer'];
    
    // 🌟 定義店鋪最大同時服務人數 (3位設計師 = 同時段最多容納3人)
    $max_capacity = 3;
    $booked_times = [];

    // 【防呆關卡一：找出全店已經客滿的時段】
    // 使用 GROUP BY 和 HAVING COUNT 來計算該時段的總客數是否已經達到上限
    $sql_full = "SELECT booking_time FROM appointments WHERE booking_date = ? GROUP BY booking_time HAVING COUNT(id) >= ?";
    $stmt_full = $conn->prepare($sql_full);
    $stmt_full->bind_param("si", $date, $max_capacity);
    $stmt_full->execute();
    $result_full = $stmt_full->get_result();
    
    while ($row = $result_full->fetch_assoc()) {
        $booked_times[] = $row['booking_time']; // 把客滿的時段塞進陣列
    }
    $stmt_full->close();

    // 【防呆關卡二：找出特定設計師被訂走的時段】
    if ($designer !== "不指定") {
        $sql_des = "SELECT booking_time FROM appointments WHERE booking_date = ? AND designer_name = ?";
        $stmt_des = $conn->prepare($sql_des);
        $stmt_des->bind_param("ss", $date, $designer);
        $stmt_des->execute();
        $result_des = $stmt_des->get_result();
        
        while ($row = $result_des->fetch_assoc()) {
            $booked_times[] = $row['booking_time'];
        }
        $stmt_des->close();
    }

    // array_unique() 確保陣列裡的時間不會重複出現，array_values() 重新整理索引
    echo json_encode(array_values(array_unique($booked_times)));
    
    $conn->close();
} else {
    echo json_encode([]);
}
?>