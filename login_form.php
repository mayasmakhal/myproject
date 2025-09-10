<?php
session_start();
require_once 'db_config.php'; 


if (isset($_SESSION["user_id"])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin_dashboard.php");
    } elseif ($_SESSION['role'] === 'employee') {
        header("Location: employee_dashboard.php");
    } else {
        header("Location: user_dashboard.php");
    }
    exit;
}

$error_message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (empty($_POST["email"]) || empty($_POST["password"])) {
        $error_message = "الرجاء إدخال البريد الإلكتروني وكلمة المرور.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id, email, password, role, first_name, lastname FROM users WHERE email = ?");
            $stmt->execute([$_POST["email"]]);
            $user = $stmt->fetch();

            if ($user && password_verify($_POST["password"], $user["password"])) {
                
                $_SESSION["user_id"] = $user["id"];
                $_SESSION["role"] = $user["role"];
                $_SESSION["user_name"] = $user["first_name"] . " " . $user["lastname"];

                
                if ($user["role"] === "admin") {
                    header("Location: admin_dashboard.php");
                } elseif ($user["role"] === "employee") {
                    header("Location: employee_dashboard.php"); 
                } else { // 'user' role
                    header("Location: user_dashboard.php");
                }
                exit;

            } else {
                $error_message = "البريد الإلكتروني أو كلمة المرور غير صحيحة.";
            }
        } catch (PDOException $e) {
            $error_message = "حدث خطأ في النظام، يرجى المحاولة لاحقاً.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>تسجيل الدخول - نظام إدارة المنصة</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    :root {
      
      --primary-color: #1a3a6e; 
      --secondary-color: #e8b417; 
      --accent-color: #d92228; 
      --light-color: #f8f9fa;
      --dark-color: #343a40;
      --font-family: 'Cairo', sans-serif;
    }
    
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }
    
    body {
      
      font-family: var(--font-family);
      background-color: #f5f5f5;
           background-image: linear-gradient(rgba(255, 255, 255, 0.33), rgba(255,255,255,0.9)), 
                      url('images/omar-ramadan-aPMBTSXxcC8-unsplash.jpg');
      background-size: cover;
      display: flex;
      justify-content: center;
      align-items: center;
      min-height: 100vh;
      padding: 20px;
    }
     label {
            display: block; 
            margin-bottom: 5px; 
            font-weight: bold;
            color: #333;}

    .login-container {
      display: flex;
      max-width: 900px;
      width: 100%;
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
      border-radius: 10px;
      overflow: hidden;
      
    }
    
    .login-banner {
         flex: 1;
      background: linear-gradient(rgba(26, 58, 110, 0.85), rgba(26, 58, 110, 0.85));
      color: white;
      padding: 40px;
      display: flex;
      flex-direction: column;
      justify-content: center;

    }
    
    .login-banner h1 {
      font-size: 2rem;
      font-weight: 700;
      margin-bottom: 15px;
    }
    
    .login-banner p {
      font-size: 1rem;
      margin-bottom: 25px;
      line-height: 1.6;
    }

    .login-banner .security-info {
        display: flex;
        align-items: center;
        gap: 10px;
        background: rgba(255, 255, 255, 0.1);
        padding: 10px;
        border-radius: 5px;
        font-size: 0.9rem;
        margin-bottom: 25px;
    }

    .user-tags {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }

    .user-tag {
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 600;
    }

    .tag-user { background-color: var(--secondary-color); color: var(--dark-color); }
    .tag-employee { background-color: #2ecc71; color: white; }
    .tag-expat { background-color: var(--accent-color); color: white; }
    
    .login-form-container {
      flex-basis: 50%;
      background: white;
      padding: 50px 40px;
      position: relative;
    }

    .lang-switcher {
        position: absolute;
        top: 20px;
        left: 20px;
        background: var(--secondary-color);
        color: var(--dark-color);
        padding: 5px 10px;
        border-radius: 5px;
        font-weight: 600;
        text-decoration: none;
        font-size: 0.9rem;
    }
    
    .login-form-container h2 {
      color: var(--primary-color);
      margin-bottom: 10px;
      font-weight: 700;
      font-size: 1.8rem;
    }
    
    .login-form-container .form-intro {
      color: var(--dark-color);
      margin-bottom: 30px;
    }
    
    .form-group {
      position: relative;
      margin-bottom: 25px;
     
    }
    
    .form-group i {
      position: absolute;
      top: 50px;
      left: 15px;
      color: var(--primary-color);

    }
    
    .form-group input {
     width: 100%;
      padding: 12px 12px 12px 40px;
      border: 1px solid #ddd;
      border-radius: 5px;
      font-size: 16px;

    }

    .form-group input:focus {
        border-color: var(--secondary-color);
        outline: none;
    }
    
    .submit-btn {
      width: 100%;
      padding: 12px;
      background-color: var(--primary-color);
      color: white;
      border: none;
      border-radius: 5px;
      font-size: 1.1rem;
      font-weight: 600;
      font-family: var(--font-family);
      cursor: pointer;
      transition: background-color 0.3s;
    }
    
    .submit-btn:hover {
      background-color: #0d2a52; 
    }

    .error-msg {
        color: var(--accent-color);
        margin: 15px 0;
        text-align: center;
        font-size: 0.9rem;
        font-weight: 600;
        min-height: 20px;
    }
    
    .form-links {
      margin-top: 20px;
      text-align: center;
    }
    
    .form-links a {
      color: var(--primary-color);

      text-decoration: none;
      font-size: 0.9rem;
      margin: 0 10px;
      transition: color 0.3s;
    }
    
    .form-links a:hover {
      color: var(--secondary-color);
    }
    
    @media (max-width: 768px) {
      .login-container {
        flex-direction: column;
      }
      .login-banner {
        text-align: center;
      }
      .security-info {
          justify-content: center;
      }
      .user-tags {
          justify-content: center;
      }
    }
  </style>
</head>
<body>
  <div class="login-container">
    
    <div class="login-banner">
      <h1>نظام إدارة المنصة</h1>
      <p>بوابة الدخول الآمنة لإدارة النظام.</p>
      <div class="security-info">
        <i class="fas fa-shield-alt"></i>
        <span>نظام آمن ومحمي وفق أعلى معايير الأمان</span>
      </div>
      <div class="user-tags">
          <span class="user-tag tag-expat">للمشرفين</span>
          <span class="user-tag tag-employee">للموظفين</span>
          <span class="user-tag tag-user">للمستخدمين</span>
      </div>
    </div>
    
    <div class="login-form-container">
        <a href="#" class="lang-switcher">English</a>
      <h2>تسجيل الدخول</h2>
      <p class="form-intro">الرجاء إدخال بيانات الدخول الخاصة بك</p>
      
      <form method="POST" action="login_form.php" novalidate>
        <div class="form-group">
          <label for="email_field">البريد الإلكتروني</label>
          <i class="fas fa-envelope"></i>
          
          <input type="email" id="email" name="email" placeholder="البريد الإلكتروني" required>
        </div>
        
        <div class="form-group">
          <label for="password_field">كلمة المرور</label>
          <i class="fas fa-lock"></i>
          <input type="password" id="password" name="password" placeholder="كلمة المرور" required>
        </div>
        
        <p class="error-msg">
            <?php echo htmlspecialchars($error_message); ?>
        </p>

        <button type="submit" class="submit-btn"><i class="fas fa-sign-out-alt"></i>
          دخول
        </button>
      </form>
      
      <div class="form-links">
        <a href="register_form.php">ليس لديك حساب؟ الرجاء التسجيل</a>
        <br>
        <a href="index.php">العودة للرئيسية</a>
      </div>
    </div>
  </div>
</body>
</html>