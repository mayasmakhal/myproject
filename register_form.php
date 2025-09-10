<?php
require_once 'db_config.php'; 

$success_message = "";
$error_message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $full_name = $_POST['full_name'] ?? '';
    $email = $_POST['email'] ?? '';
    $national_id = $_POST['national_id'] ?? '';
    $birth_date = $_POST['birth_date'] ?? '';
    $phone_code = $_POST['phone_code'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';

    
    $full_phone = $phone_code . $phone;
    
    if (empty($full_name) || empty($email) || empty($password)) {
        $error_message = "الرجاء ملء الحقول الإلزامية (الاسم، البريد الإلكتروني، كلمة المرور).";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "صيغة البريد الإلكتروني غير صحيحة.";
    } elseif (strlen($password) < 8) {
        $error_message = "يجب أن تكون كلمة المرور 8 أحرف على الأقل.";
    } elseif ($password !== $password_confirm) {
        $error_message = "كلمتا المرور غير متطابقتين.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error_message = "هذا البريد الإلكتروني مسجل بالفعل.";
            } else {
                
                $name_parts = explode(' ', trim($full_name), 2);
                $first_name = $name_parts[0];
                $lastname = $name_parts[1] ?? '';

                
                $birth_date_to_db = !empty($birth_date) ? $birth_date : null;
                $phone_to_db = !empty($full_phone) ? $full_phone : null;
                $national_id_to_db = !empty($national_id) ? $national_id : null;

                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                
                $stmt = $pdo->prepare(
                    "INSERT INTO users (first_name, lastname, email, national_id, birth_date, phone, password, role) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, 'user')"
                );
                
                if ($stmt->execute([$first_name, $lastname, $email, $national_id_to_db, $birth_date_to_db, $phone_to_db, $hashed_password])) {
                    $success_message = "تم إنشاء حسابك بنجاح! يمكنك الآن تسجيل الدخول.";
                } else {
                    $error_message = "حدث خطأ أثناء إنشاء الحساب، يرجى المحاولة مرة أخرى.";
                }
            }
        } catch (PDOException $e) {
            $error_message = "خطأ في قاعدة البيانات: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>إنشاء حساب جديد</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
    
    * { margin: 0; padding: 0; box-sizing: border-box; }
    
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
      padding: 40px 20px;
    }
    
    .register-container {
      display: flex;
      max-width: 900px;
      width: 100%;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
      border-radius: 10px;
      overflow: hidden;
    }
    
    .register-banner {
      flex-basis: 45%;
      background: linear-gradient(rgba(26, 58, 110, 0.85), rgba(26, 58, 110, 0.85));
      color: white;
      padding: 50px 40px;
      display: none;
    }
    
    .register-banner h1 { font-size: 2rem; font-weight: 700; margin-bottom: 10px; }
    .register-banner p { font-size: 1rem; margin-bottom: 15px; line-height: 1.6; }

    .register-form-container {
      flex-basis: 100%;
      background: white;
      padding: 40px;
      position: relative;
    }
    
    @media (min-width: 800px) {
        .register-banner {
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .register-form-container {
            flex-basis: 55%;
        }
    }

    .form-group { margin-bottom: 15px; }
    
    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: var(--primary-color);
        font-size: 0.9rem;
    }

    .input-wrapper { position: relative; }
    
    .input-wrapper i {
      position: absolute;
      top: 50%;
      right: 15px;
      transform: translateY(-50%);
      color: var(--dark-color);
    }
    
    .input-wrapper input, .input-wrapper select {
      width: 100%;
      padding: 10px 40px 10px 15px;
      border: 1px solid #ddd;
      border-radius: 5px;
      font-size: 1rem;
      font-family: var(--font-family);
    }
    
    .phone-input-group {
      display: flex;
      gap: 10px;
    }
    
    .phone-code {
      flex: 0 0 200px;
    }
    
    .phone-number {
      flex: 1;
    }
    
    .password-strength {
      margin-top: 5px;
      height: 5px;
      background-color: #eee;
      border-radius: 3px;
      overflow: hidden;
    }
    
    .password-strength-bar {
      height: 100%;
      width: 0%;
      transition: width 0.3s, background-color 0.3s;
    }
    
    .password-strength-text {
      font-size: 0.8rem;
      margin-top: 5px;
      text-align: right;
    }
    
    .password-match {
      font-size: 0.8rem;
      margin-top: 5px;
      text-align: right;
      display: none;
    }
    
    .password-match.valid {
      color: green;
      display: block;
    }
    
    .password-match.invalid {
      color: red;
      display: block;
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
      cursor: pointer;
      transition: background-color 0.3s;
      margin-top: 10px;
    }
    
    .submit-btn:hover {
      background-color: #0f2a52;
    }
    
    .message {
        text-align: center;
        padding: 10px;
        margin-top: 15px;
        margin-bottom: 15px;
        border-radius: 5px;
        font-weight: 600;
    }
    .message.error { color: var(--accent-color); background-color: #f8d7da; border: 1px solid #f5c6cb;}
    .message.success { color: #155724; background-color: #d4edda; border: 1px solid #c3e6cb;}
    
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
    
  </style>
</head>
<body>
  <div class="register-container">
    
    <div class="register-banner">
      <h1>نظام إدارة المنصة</h1>
      <p>بوابة التسجيل الآمنة للمستخدمين.</p>
      <p> <i class="fas fa-lock"></i>  نظام آمن ومحمي وفق أعلى معايير الأمان</p>
    </div>
    
    <div class="register-form-container">
        
        <form method="POST" action="register_form.php" id="registerForm">
            
            <div class="form-group">
                <label for="full_name">الاسم الكامل</label>
                <div class="input-wrapper">
                    <i class="fas fa-user"></i>
                    <input type="text" id="full_name" name="full_name" placeholder="أدخل اسمك الكامل" required>
                </div>
            </div>
            
            <div class="form-group">
                <label for="email">البريد الإلكتروني</label>
                <div class="input-wrapper">
                    <i class="fas fa-envelope"></i>
                    <input type="email" id="email" name="email" placeholder="example@gmail.com" required>
                </div>
            </div>

            <div class="form-group">
                <label for="national_id">الرقم الوطني</label>
                <div class="input-wrapper">
                    <i class="fas fa-id-card"></i>
                    <input type="text" id="national_id" name="national_id" placeholder="أدخل الرقم الوطني">
                </div>
            </div>

            <div class="form-group">
                <label for="birth_date">تاريخ الميلاد (اختياري)</label>
                <div class="input-wrapper">
                    <i class="fas fa-calendar-alt"></i>
                    <input type="date" id="birth_date" name="birth_date" style="padding-right: 40px;">
                </div>
            </div>

            <div class="form-group">
                <label for="phone">رقم الهاتف</label>
                <div class="phone-input-group">
                    <div class="input-wrapper phone-code">
                        <select id="phone_code" name="phone_code">
                            <option value="+963"> +963 (سوريا)</option>
                            <option value="+966"> +966 (السعودية)</option>
                            <option value="+971"> +971 (الإمارات)</option>
                            <option value="+962"> +962 (الأردن)</option>
                            <option value="+961"> +961 (لبنان)</option>
                            <option value="+20"> +20 (مصر)</option>
                            <option value="+964"> +964 (العراق)</option>
                            <option value="+974"> +974 (قطر)</option>
                            <option value="+965"> +965 (الكويت)</option>
                            <option value="+968"> +968 (عمان)</option>
                            <option value="+973"> +973 (البحرين)</option>
                        </select>
                    </div>
                    <div class="input-wrapper phone-number">
                        <i class="fas fa-phone"></i>
                        <input type="tel" id="phone" name="phone" placeholder="أدخل رقم الهاتف">
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label for="password">كلمة المرور</label>
                <div class="input-wrapper">
                    <i class="fas fa-lock"></i>
                    <input type="password" id="password" name="password" placeholder="8 أحرف على الأقل" required>
                </div>
                <div class="password-strength">
                    <div class="password-strength-bar" id="passwordStrengthBar"></div>
                </div>
                <div class="password-strength-text" id="passwordStrengthText"></div>
            </div>

            <div class="form-group">
                <label for="password_confirm">تأكيد كلمة المرور</label>
                <div class="input-wrapper">
                    <i class="fas fa-lock"></i>
                    <input type="password" id="password_confirm" name="password_confirm" placeholder="إعادة كتابة كلمة المرور" required>
                </div>
                <div class="password-match" id="passwordMatchText"></div>
            </div>

            <?php if (!empty($error_message)): ?>
                <p class="message error"><?php echo htmlspecialchars($error_message); ?></p>
            <?php endif; ?>
            <?php if (!empty($success_message)): ?>
                <p class="message success"><?php echo htmlspecialchars($success_message); ?></p>
            <?php endif; ?>

            <button type="submit" class="submit-btn"><i class="fas fa-user-plus"></i> تسجيل</button>

            <p class="form-links">
 لديك حساب بالفعل؟<a href="login_form.php">سجل الدخول</a>
                <br>
                <a href="index.php">العودة للرئيسية</a>
            </p>
        </form>
    </div>
  </div>

  <script>
    document.addEventListener('DOMContentLoaded', function() {
        const passwordInput = document.getElementById('password');
        const passwordConfirmInput = document.getElementById('password_confirm');
        const strengthBar = document.getElementById('passwordStrengthBar');
        const strengthText = document.getElementById('passwordStrengthText');
        const matchText = document.getElementById('passwordMatchText');
        
      
        passwordInput.addEventListener('input', checkPasswordStrength);
        
        
        passwordConfirmInput.addEventListener('input', checkPasswordMatch);
        
        function checkPasswordStrength() {
            const password = passwordInput.value;
            let strength = 0;
            let message = '';
            let barColor = '';
            
            
            if (password.length >= 8) strength += 20;
            
            
            if (password.match(/([A-Z])/)) strength += 20;
            
            
            if (password.match(/([a-z])/)) strength += 20;
            
            
            if (password.match(/([0-9])/)) strength += 20;
            
            
            if (password.match(/([!,@,#,$,%,^,&,*,?,_,~])/)) strength += 20;
            
           
            if (strength === 0) {
                message = '';
                barColor = 'transparent';
            } else if (strength < 40) {
                message = 'ضعيفة';
                barColor = '#d92228';
            } else if (strength < 80) {
                message = 'متوسطة';
                barColor = '#e8b417';
            } else {
                message = 'قوية';
                barColor = '#28a745';
            }
            
            
            strengthBar.style.width = strength + '%';
            strengthBar.style.backgroundColor = barColor;
            strengthText.textContent = message ? 'قوة كلمة المرور: ' + message : '';
            strengthText.style.color = barColor;
        }
        
        function checkPasswordMatch() {
            const password = passwordInput.value;
            const confirmPassword = passwordConfirmInput.value;
            
            if (confirmPassword === '') {
                matchText.style.display = 'none';
                return;
            }
            
            if (password === confirmPassword) {
                matchText.textContent = 'كلمة المرور متطابقة';
                matchText.className = 'password-match valid';
            } else {
                matchText.textContent = 'كلمة المرور غير متطابقة';
                matchText.className = 'password-match invalid';
            }
        }
        
       
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const password = passwordInput.value;
            const confirmPassword = passwordConfirmInput.value;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                checkPasswordMatch();
                passwordConfirmInput.focus();
            }
        });
    });
  </script>
</body>
</html>