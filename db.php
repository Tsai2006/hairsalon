<?php
// ==========================================
// 檔案名稱：db.php
// 功能：負責與 MySQL 資料庫建立連線，是所有後端程式的地基。
// ==========================================

$host = "localhost";      // 伺服器位置 (本機端)
$username = "root";       // 資料庫帳號
$password = "";           // 資料庫密碼 (XAMPP預設為空)
$dbname = "hairsalon_db"; // 資料庫名稱

// 建立 MySQLi 物件導向連線
$conn = new mysqli($host, $username, $password, $dbname);

// 【錯誤處理機制防護網】
if ($conn->connect_error) {
    die("資料庫連線失敗: " . $conn->connect_error);
}

// 設定資料庫溝通的語言編碼，確保支援中文與 Emoji 不變亂碼
$conn->set_charset("utf8mb4");
?>