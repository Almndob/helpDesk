<?php
// معلومات الاتصال بقاعدة البيانات
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'help');
define('CHARSET', 'utf8mb4');

// محاولة الاتصال بقاعدة البيانات
try {
    $conn = new PDO("mysql:host=" . DB_SERVER . ";dbname=" . DB_NAME . ";charset=" . CHARSET, DB_USERNAME, DB_PASSWORD);
    // ضبط وضع الخطأ PDO إلى استثناء
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("فشل الاتصال: " . $e->getMessage());
}

// تكوين الجلسة
session_start();

// دالة للتحقق من تسجيل دخول المستخدم
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// دالة للتحقق من صلاحيات المشرف
function isAdmin() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] == 'admin';
}

// دالة لتنظيف المدخلات
function cleanInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// دالة لإعادة التوجيه
function redirect($url) {
    header("Location: $url");
    exit;
}

// دالة لعرض رسائل الخطأ
function displayError($message) {
    return "<div class='alert alert-danger'>$message</div>";
}

// دالة لعرض رسائل النجاح
function displaySuccess($message) {
    return "<div class='alert alert-success'>$message</div>";
}
?>
