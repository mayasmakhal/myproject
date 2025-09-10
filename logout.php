<?php
// بداية الجلسة
session_start();

// تسجيل وقت تسجيل الخروج للنشاط الأمني
if (isset($_SESSION['user_id'])) {
    require_once 'db_config.php';
    
    try {
        $stmt = $pdo->prepare("UPDATE users SET last_logout = NOW() WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
    } catch (PDOException $e) {
        error_log("Error updating last logout time: " . $e->getMessage());
    }
}

// تنظيف بيانات الجلسة بشكل آمن
$_SESSION = array();

// تدمير كوكيز الجلسة إذا وجدت
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 86400, // الوقت في الماضي للتأكد من الحذف
        $params["path"],
        $params["domain"],
        $params["secure"],  // يجب أن يكون true في بيئة الإنتاج
        $params["httponly"] // حماية من الوصول عبر JavaScript
    );
}

// تدمير الجلسة
session_destroy();

// منع التخزين المؤقت للصفحات المحمية
header("Cache-Control: no-cache, no-store, must-revalidate"); // HTTP 1.1
header("Pragma: no-cache"); // HTTP 1.0
header("Expires: 0"); // Proxies

// إعادة التوجيه إلى صفحة تسجيل الدخول مع رسالة نجاح
header("Location: login_form.php?logout=success");
exit();
?>