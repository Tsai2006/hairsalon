<?php
// ==========================================
// 檔案名稱：booking.php
// 功能：接收前端表單資料，進行嚴格的邏輯檢查(四大防呆)，確認無誤後寫入資料庫。
// ==========================================

require_once 'db.php';
header('Content-Type: application/json; charset=utf-8');
date_default_timezone_set('Asia/Taipei'); 

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $customer_name  = $_POST['customer_name'];
    $customer_gender = $_POST['customer_gender'];
    $customer_phone = $_POST['customer_phone'];
    $booking_date   = $_POST['booking_date'];
    $booking_time   = $_POST['booking_time'];
    $service_item   = $_POST['service_item'];
    $designer_name  = $_POST['designer_name'];

    // 🛑 防呆 1：時空旅人攔截 (禁止預約過去的時間)
    $current_timestamp = strtotime("now");
    $booking_timestamp = strtotime($booking_date . " " . $booking_time);
    
    if ($booking_timestamp < $current_timestamp) {
        echo json_encode(["status" => "error", "message" => "無法預約已經過去的時間喔！請重新選擇。"]);
        exit; 
    }

    // 🛑 防呆 2：無限影分身攔截 (防惡意洗版，同一天同時間同電話只能一筆)
    $check_dup_sql = "SELECT id FROM appointments WHERE customer_phone = ? AND booking_date = ? AND booking_time = ?";
    $stmt_check = $conn->prepare($check_dup_sql);
    $stmt_check->bind_param("sss", $customer_phone, $booking_date, $booking_time);
    $stmt_check->execute();
    if ($stmt_check->get_result()->num_rows > 0) {
        echo json_encode(["status" => "error", "message" => "您在這個時段已經有預約紀錄囉！請勿重複送出。"]);
        exit;
    }
    $stmt_check->close();

    // 🛑 防呆 3：店鋪總容量攔截 (防止超賣，確保整間店同時間最多只有3個客人)
    $max_capacity = 3;
    $check_capacity_sql = "SELECT COUNT(id) as total FROM appointments WHERE booking_date = ? AND booking_time = ?";
    $stmt_cap = $conn->prepare($check_capacity_sql);
    $stmt_cap->bind_param("ss", $booking_date, $booking_time);
    $stmt_cap->execute();
    $row_cap = $stmt_cap->get_result()->fetch_assoc();
    if ($row_cap['total'] >= $max_capacity) {
        echo json_encode(["status" => "error", "message" => "抱歉，這個時段本店預約已經額滿囉！請選擇其他時段。"]);
        exit;
    }
    $stmt_cap->close();

    // 🛑 防呆 4：設計師分身攔截 (檢查該設計師是否已經被訂走)
    if ($designer_name !== "不指定") {
        $check_des_sql = "SELECT id FROM appointments WHERE designer_name = ? AND booking_date = ? AND booking_time = ?";
        $stmt_des = $conn->prepare($check_des_sql);
        $stmt_des->bind_param("sss", $designer_name, $booking_date, $booking_time);
        $stmt_des->execute();
        if ($stmt_des->get_result()->num_rows > 0) {
            echo json_encode(["status" => "error", "message" => "抱歉，該設計師這個時段剛好被預約了，請選擇其他時段。"]);
            exit;
        }
        $stmt_des->close();
    }

    // 🚀 通過所有防呆，執行正式寫入 (Prepared Statement 防禦 SQL Injection)
    $stmt = $conn->prepare("INSERT INTO appointments (customer_name, customer_gender, customer_phone, booking_date, booking_time, service_item, designer_name) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssss", $customer_name, $customer_gender, $customer_phone, $booking_date, $booking_time, $service_item, $designer_name);

    if ($stmt->execute()) {
        echo json_encode(["status" => "success", "message" => "感謝您的預約，我們期待您的光臨！"]);
    } else {
        echo json_encode(["status" => "error", "message" => "預約失敗，請稍後再試。"]);
    }

    $stmt->close();
    $conn->close();

} else {
    header("Location: index.html");
    exit;
}
?>