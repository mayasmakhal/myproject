<?php
$host = "localhost";
$user = "root";
$pass = "";
// -- اسم قاعدة البيانات الصحيح --
$db = "syrian_civil_status"; 


try {
    // إنشاء اتصال PDO
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    
    // تعيين خصائص PDO لإظهار الأخطاء التفصيلية
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
    
} catch (PDOException $e) {
    // في حال فشل الاتصال
    die("فشل الاتصال بقاعدة البيانات: " . $e->getMessage());
}

global $pdo;
?>
