<?php
session_start();
require_once 'db_config.php';


if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "user") {
    header("Location: login_form.php");
    exit;
}

$user_id = $_SESSION["user_id"];
$update_message = "";
$error_message = "";
$success_message = "";


if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_profile'])) {
    
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    
    $stmt_user = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt_user->execute([$user_id]);
    $user = $stmt_user->fetch();

    
    $name_parts = explode(' ', $full_name, 2);
    $first_name = $name_parts[0];
    $lastname = $name_parts[1] ?? '';

    $update_fields = [
        'first_name' => $first_name,
        'lastname' => $lastname,
        'id' => $user_id
    ];
    $sql_parts = ["first_name = :first_name", "lastname = :lastname"];

    
    if ($email !== $user['email']) {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_message = "صيغة البريد الإلكتروني غير صحيحة.";
        } else {
            $stmt_email = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt_email->execute([$email, $user_id]);
            if ($stmt_email->fetch()) {
                $error_message = "البريد الإلكتروني المدخل مستخدم بالفعل.";
            } else {
                $sql_parts[] = "email = :email";
                $update_fields['email'] = $email;
            }
        }
    }
    
    
    if (empty($error_message)) {
        if (!empty($new_password)) {
            if (empty($current_password)) {
                $error_message = "يجب إدخال كلمة المرور الحالية لتغييرها.";
            } elseif (!password_verify($current_password, $user['password'])) {
                $error_message = "كلمة المرور الحالية غير صحيحة.";
            } elseif ($new_password !== $confirm_password) {
                $error_message = "كلمتا المرور الجديدتان غير متطابقتين.";
            } elseif (strlen($new_password) < 8) {
                $error_message = "يجب أن تكون كلمة المرور الجديدة 8 أحرف على الأقل.";
            } else {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $sql_parts[] = "password = :password";
                $update_fields['password'] = $hashed_password;
            }
        }
    }
    
    
    if (empty($error_message)) {
        if (count($sql_parts) > 0) {
            $sql = "UPDATE users SET " . implode(', ', $sql_parts) . " WHERE id = :id";
            $stmt_update = $pdo->prepare($sql);
            if ($stmt_update->execute($update_fields)) {
                $update_message = "تم تحديث الملف الشخصي بنجاح.";
                
                
                $_SESSION["user_name"] = $first_name . ' ' . $lastname;
            } else {
                $error_message = "حدث خطأ أثناء تحديث البيانات.";
            }
        } else {
            
            $update_message = "لم يتم إجراء أي تغييرات.";
        }
    }
}


if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_request'])) {
    $transaction_id = $_POST['transaction_id'];
    $payment_method_id = $_POST['payment_method_id'];
    $delivery_location_id = $_POST['delivery_location_id'];
    $notes = $_POST['notes'];
    
    
    $stmt = $pdo->prepare("INSERT INTO transaction_requests (user_id, transaction_id, payment_method_id, delivery_location_id, notes, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, 'pending', NOW(), NOW())");
    if ($stmt->execute([$user_id, $transaction_id, $payment_method_id, $delivery_location_id, $notes])) {
        $success_message = "تم تقديم طلبك بنجاح وسيتم مراجعته قريباً.";
    } else {
        $error_message = "حدث خطأ أثناء تقديم الطلب. يرجى المحاولة مرة أخرى.";
    }
}


if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_request'])) {
    $request_id = $_POST['request_id'];
    $payment_method_id = $_POST['payment_method_id'];
    $delivery_location_id = $_POST['delivery_location_id'];
    $notes = $_POST['notes'];
    
    
    $stmt = $pdo->prepare("UPDATE transaction_requests SET payment_method_id = ?, delivery_location_id = ?, notes = ?, updated_at = NOW() WHERE id = ? AND user_id = ?");
    if ($stmt->execute([$payment_method_id, $delivery_location_id, $notes, $request_id, $user_id])) {
        $success_message = "تم تحديث طلبك بنجاح.";
    } else {
        $error_message = "حدث خطأ أثناء تحديث الطلب. يرجى المحاولة مرة أخرى.";
    }
}


if (isset($_GET['delete_request'])) {
    $request_id = $_GET['delete_request'];
    
   
    $stmt = $pdo->prepare("DELETE FROM transaction_requests WHERE id = ? AND user_id = ? AND status = 'pending'");
    if ($stmt->execute([$request_id, $user_id])) {
        $success_message = "تم حذف الطلب بنجاح.";
    } else {
        $error_message = "حدث خطأ أثناء حذف الطلب. يرجى المحاولة مرة أخرى.";
    }
}


$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();


$current_page = $_GET['page'] ?? 'home';


if ($current_page == 'home') {
    $stmt_req = $pdo->prepare("SELECT status FROM transaction_requests WHERE user_id = ?");
    $stmt_req->execute([$user_id]);
    $requests = $stmt_req->fetchAll();

    $total_requests = count($requests);
    $pending_requests = count(array_filter($requests, fn($r) => $r['status'] === 'pending'));
    $completed_requests = count(array_filter($requests, fn($r) => $r['status'] === 'approved'));
    $rejected_requests = count(array_filter($requests, fn($r) => $r['status'] === 'rejected'));
} elseif ($current_page == 'guide') {
    $transactions = $pdo->query("SELECT * FROM transactions ORDER BY id")->fetchAll();
} elseif ($current_page == 'requests') {
    $stmt_req_details = $pdo->prepare("
        SELECT tr.id, tr.status, tr.created_at, tr.notes, t.title as transaction_title, 
               pm.name as payment_method_name, dl.name as delivery_location_name
        FROM transaction_requests tr
        JOIN transactions t ON tr.transaction_id = t.id
        LEFT JOIN payment_methods pm ON tr.payment_method_id = pm.id
        LEFT JOIN delivery_locations dl ON tr.delivery_location_id = dl.id
        WHERE tr.user_id = ?
        ORDER BY tr.created_at DESC
    ");
    $stmt_req_details->execute([$user_id]);
    $user_requests = $stmt_req_details->fetchAll();
} elseif ($current_page == 'new_request') {
    
    $transactions = $pdo->query("SELECT * FROM transactions ORDER BY title")->fetchAll();
    $payment_methods = $pdo->query("SELECT * FROM payment_methods WHERE is_active = 1 ORDER BY name")->fetchAll();
    $delivery_locations = $pdo->query("SELECT * FROM delivery_locations WHERE is_active = 1 ORDER BY name")->fetchAll();
    
    
    $selected_transaction = $_GET['transaction_id'] ?? null;
} elseif ($current_page == 'edit_request') {
    
    $request_id = $_GET['id'] ?? null;
    if ($request_id) {
        $stmt = $pdo->prepare("
            SELECT tr.*, t.title as transaction_title 
            FROM transaction_requests tr 
            JOIN transactions t ON tr.transaction_id = t.id 
            WHERE tr.id = ? AND tr.user_id = ?
        ");
        $stmt->execute([$request_id, $user_id]);
        $edit_request = $stmt->fetch();
        
        if ($edit_request) {
            $payment_methods = $pdo->query("SELECT * FROM payment_methods WHERE is_active = 1 ORDER BY name")->fetchAll();
            $delivery_locations = $pdo->query("SELECT * FROM delivery_locations WHERE is_active = 1 ORDER BY name")->fetchAll();
        } else {
            $error_message = "الطلب غير موجود أو لا يمكنك تعديله.";
            header("Location: ?page=requests");
            exit;
        }
    } else {
        header("Location: ?page=requests");
        exit;
    }
} elseif ($current_page == 'request_detail') {
    
    $request_id = $_GET['id'] ?? null;
    if ($request_id) {
        $stmt = $pdo->prepare("
            SELECT tr.*, t.title as transaction_title, t.description as transaction_description, 
                   t.required_docs, t.fee, t.processing_time,
                   pm.name as payment_method_name, dl.name as delivery_location_name,
                   dl.address as delivery_address, dl.working_hours, dl.phone as location_phone
            FROM transaction_requests tr 
            JOIN transactions t ON tr.transaction_id = t.id 
            LEFT JOIN payment_methods pm ON tr.payment_method_id = pm.id
            LEFT JOIN delivery_locations dl ON tr.delivery_location_id = dl.id
            WHERE tr.id = ? AND tr.user_id = ?
        ");
        $stmt->execute([$request_id, $user_id]);
        $request_detail = $stmt->fetch();
        
        if (!$request_detail) {
            $error_message = "الطلب غير موجود أو لا يمكنك عرضه.";
            header("Location: ?page=requests");
            exit;
        }
    } else {
        header("Location: ?page=requests");
        exit;
    }
}


$payment_methods_general = $pdo->query("SELECT * FROM payment_methods WHERE is_active = 1")->fetchAll();
$delivery_locations_general = $pdo->query("SELECT * FROM delivery_locations WHERE is_active = 1")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #2c3e50; --secondary-color: #3498db; --light-color: #ecf0f1;
            --gray-color: #95a5a6; --success-color: #27ae60; --danger-color: #e74c3c;
            --warning-color: #f39c12; --font-family: 'Cairo', sans-serif;
        }
        body { font-family: var(--font-family); margin: 0; background-color: #f4f7f6; display: flex; }
        .sidebar { width: 260px; background-color: var(--primary-color); color: white; height: 100vh; position: fixed; right: 0; top: 0; padding-top: 20px; }
        .sidebar-header { padding: 20px; text-align: center; font-size: 1.5rem; font-weight: 700; border-bottom: 1px solid rgba(255, 255, 255, 0.1); }
        .sidebar-nav ul { list-style: none; padding: 0; margin: 20px 0; }
        .sidebar-nav a { display: flex; align-items: center; padding: 15px 25px; color: var(--light-color); text-decoration: none; transition: background-color 0.3s; font-size: 1.1rem; }
        .sidebar-nav a:hover, .sidebar-nav a.active { background-color: var(--secondary-color); }
        .sidebar-nav a i { margin-left: 15px; width: 20px; }
        .main-content { margin-right: 260px; width: calc(100% - 260px); padding: 20px; }
        .header { display: flex; justify-content: space-between; align-items: center; background-color: white; padding: 15px 25px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); margin-bottom: 25px; }
        .header h1 { font-size: 1.8rem; color: var(--primary-color); margin: 0; }
        .user-info { font-size: 1.1rem; font-weight: 600; color: var(--primary-color); }
        .user-info i { margin-left: 8px; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; }
        .stat-card { background-color: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); display: flex; flex-direction: column; align-items: center; text-align: center; }
        .stat-card .icon { font-size: 2.5rem; margin-bottom: 15px; width: 60px; height: 60px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; }
        .stat-card .number { font-size: 2.2rem; font-weight: 700; margin-bottom: 5px; }
        .stat-card .label { font-size: 1.1rem; color: var(--gray-color); }
        .total .icon { background-color: var(--secondary-color); } .total .number { color: var(--secondary-color); }
        .pending .icon { background-color: var(--warning-color); } .pending .number { color: var(--warning-color); }
        .completed .icon { background-color: var(--success-color); } .completed .number { color: var(--success-color); }
        .rejected .icon { background-color: var(--danger-color); } .rejected .number { color: var(--danger-color); }
        .table-container { background-color: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); margin-bottom: 25px; }
        .custom-table { width: 100%; border-collapse: collapse; text-align: right; }
        .custom-table th, .custom-table td { padding: 15px; border-bottom: 1px solid var(--light-color); }
        .custom-table th { font-size: 1rem; color: var(--gray-color); }
        .custom-table td { font-size: 1.1rem; color: var(--primary-color); }
        .btn-action { display: inline-block; padding: 8px 15px; border-radius: 5px; color: white; text-decoration: none; margin: 0 5px; font-size: 0.9rem; border: none; cursor: pointer; }
        .btn-view { background-color: var(--secondary-color); }
        .btn-edit { background-color: var(--warning-color); }
        .btn-delete { background-color: var(--danger-color); }
        .btn-new { background-color: var(--success-color); }
        .status-badge { padding: 5px 12px; border-radius: 20px; color: white; font-size: 0.9rem; font-weight: 600; }
        .status-pending { background-color: var(--warning-color); }
        .status-approved { background-color: var(--success-color); }
        .status-rejected { background-color: var(--danger-color); }
        .profile-form-container { max-width: 600px; margin: 40px auto; background-color: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
        .request-form-container { max-width: 800px; margin: 40px auto; background-color: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
        .request-detail-container { max-width: 800px; margin: 40px auto; background-color: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-weight: 600; color: var(--primary-color); margin-bottom: 8px; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 5px; font-family: var(--font-family); font-size: 1rem; }
        .form-group textarea { min-height: 100px; }
        .form-group small { color: var(--gray-color); }
        .btn-submit { background-color: var(--primary-color); color: white; padding: 12px 20px; font-size: 1.1rem; border: none; border-radius: 5px; cursor: pointer; }
        .message { text-align: center; padding: 10px; margin-top: -10px; margin-bottom: 15px; border-radius: 5px; font-weight: 600; }
        .message.error { color: var(--danger-color); background-color: #f8d7da; border: 1px solid #f5c6cb;}
        .message.success { color: var(--success-color); background-color: #d4edda; border: 1px solid #c3e6cb;}
        .transaction-details { padding: 15px; background-color: #f9f9f9; border-radius: 5px; margin-top: 10px; }
        .transaction-details h4 { margin-top: 0; color: var(--primary-color); }
        .action-buttons { display: flex; justify-content: flex-end; margin-top: 20px; }
        .action-buttons .btn-action { margin-left: 10px; }
        .detail-row { display: flex; margin-bottom: 15px; border-bottom: 1px solid #eee; padding-bottom: 15px; }
        .detail-label { font-weight: bold; width: 30%; color: var(--primary-color); }
        .detail-value { width: 70%; }
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.5); }
        .modal-content { background-color: #fefefe; margin: 10% auto; padding: 20px; border: 1px solid #888; width: 80%; max-width: 600px; border-radius: 8px; }
        .close { color: #aaa; float: left; font-size: 28px; font-weight: bold; cursor: pointer; }
        .transaction-modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.5); }
        .transaction-modal-content { background-color: #fefefe; margin: 5% auto; padding: 20px; border: 1px solid #888; width: 80%; max-width: 700px; border-radius: 8px; }
    </style>
</head>
<body>

    <aside class="sidebar">
        <div class="sidebar-header">لوحة التحكم</div>
        <nav class="sidebar-nav">
            <ul>
                <li><a href="?page=home" class="<?php if($current_page == 'home') echo 'active'; ?>"><i class="fas fa-home"></i> الرئيسية</a></li>
                <li><a href="?page=guide" class="<?php if($current_page == 'guide') echo 'active'; ?>"><i class="fas fa-book-open"></i> دليل المعاملات</a></li>
                <li><a href="?page=requests" class="<?php if($current_page == 'requests') echo 'active'; ?>"><i class="fas fa-file-alt"></i> طلباتي</a></li>
                <li><a href="?page=profile" class="<?php if($current_page == 'profile') echo 'active'; ?>"><i class="fas fa-user-edit"></i> تعديل الملف الشخصي</a></li>
                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> تسجيل الخروج</a></li>
            </ul>
        </nav>
    </aside>

    <main class="main-content">
        <header class="header">
            <h1><?php
                if ($current_page == 'home') echo 'الرئيسية';
                elseif ($current_page == 'guide') echo 'دليل المعاملات';
                elseif ($current_page == 'requests') echo 'طلبات المعاملات الخاصة بي';
                elseif ($current_page == 'profile') echo 'تعديل الملف الشخصي';
                elseif ($current_page == 'new_request') echo 'تقديم طلب جديد';
                elseif ($current_page == 'edit_request') echo 'تعديل الطلب';
                elseif ($current_page == 'request_detail') echo 'تفاصيل الطلب';
            ?></h1>
            <div class="user-info"><i class="fas fa-user-circle"></i><span>أهلاً بك، <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['lastname']); ?></span></div>
        </header>

        <div class="content">
            <?php if (!empty($success_message)): ?>
                <div class="message success"><?php echo $success_message; ?></div>
            <?php endif; ?>
            <?php if (!empty($error_message)): ?>
                <div class="message error"><?php echo $error_message; ?></div>
            <?php endif; ?>

            <?php if ($current_page == 'home'): ?>
                <div class="stats-grid">
                    <div class="stat-card total"><div class="icon"><i class="fas fa-list-ol"></i></div><div class="number"><?php echo $total_requests; ?></div><div class="label">إجمالي الطلبات</div></div>
                    <div class="stat-card pending"><div class="icon"><i class="fas fa-clock"></i></div><div class="number"><?php echo $pending_requests; ?></div><div class="label">طلبات قيد الانتظار</div></div>
                    <div class="stat-card completed"><div class="icon"><i class="fas fa-check-circle"></i></div><div class="number"><?php echo $completed_requests; ?></div><div class="label">طلبات مكتملة</div></div>
                    <div class="stat-card rejected"><div class="icon"><i class="fas fa-times-circle"></i></div><div class="number"><?php echo $rejected_requests; ?></div><div class="label">طلبات مرفوضة</div></div>
                </div>

                <div class="action-buttons">
                    <a href="?page=new_request" class="btn-action btn-new"><i class="fas fa-plus"></i> تقديم طلب جديد</a>
                </div>

            <?php elseif ($current_page == 'guide'): ?>
                <div class="table-container">
                    <table class="custom-table">
                        <thead><tr><th>#</th><th>العنوان</th><th>الفئة</th><th>الرسوم</th><th>مدة الإنجاز</th><th>الإجراءات</th></tr></thead>
                        <tbody>
                            <?php if (!empty($transactions)): ?>
                                <?php foreach ($transactions as $index => $t): ?>
                                    <tr>
                                        <td><?php echo $index + 1; ?></td>
                                        <td><?php echo htmlspecialchars($t['title']); ?></td>
                                        <td><?php echo htmlspecialchars($t['category']); ?></td>
                                        <td><?php echo htmlspecialchars($t['fee']); ?> SYP</td>
                                        <td><?php echo htmlspecialchars($t['processing_time']); ?></td>
                                        <td>
                                            <button type="button" class="btn-action btn-view" onclick="showTransactionDetails(<?php echo $t['id']; ?>)"> <i class="fas fa-eye"></i> عرض</button>
                                            <a href="?page=new_request&transaction_id=<?php echo $t['id']; ?>" class="btn-action btn-new">طلب</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="6" style="text-align:center;">لا توجد معاملات متاحة.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                
                <div id="transactionModal" class="transaction-modal">
                    <div class="transaction-modal-content">
                        <span class="close" onclick="closeTransactionModal()">&times;</span>
                        <h2 id="modalTitle">تفاصيل المعاملة</h2>
                        <div id="modalContent"></div>
                    </div>
                </div>

            <?php elseif ($current_page == 'requests'): ?>
                <div class="action-buttons">
                    <a href="?page=new_request" class="btn-action btn-new"><i class="fas fa-plus"></i> تقديم طلب جديد</a>
                </div>

                <div class="table-container">
                    <table class="custom-table">
                        <thead><tr><th>#</th><th>نوع المعاملة</th><th>طريقة الدفع</th><th>مكان التسليم</th><th>الحالة</th><th>تاريخ الطلب</th><th>الإجراءات</th></tr></thead>
                        <tbody>
                            <?php if (!empty($user_requests)): ?>
                                <?php foreach ($user_requests as $index => $req): ?>
                                    <tr>
                                        <td><?php echo $index + 1; ?></td>
                                        <td><?php echo htmlspecialchars($req['transaction_title']); ?></td>
                                        <td><?php echo htmlspecialchars($req['payment_method_name'] ?? 'غير محدد'); ?></td>
                                        <td><?php echo htmlspecialchars($req['delivery_location_name'] ?? 'غير محدد'); ?></td>
                                        <td><span class="status-badge status-<?php echo $req['status']; ?>"><?php 
                                            if($req['status']=='pending') echo 'قيد الانتظار';
                                            elseif($req['status']=='approved') echo 'مكتمل';
                                            elseif($req['status']=='rejected') echo 'مرفوض';
                                        ?></span></td>
                                        <td><?php echo date('Y-m-d', strtotime($req['created_at'])); ?></td>
                                        <td>
                                            <a href="?page=request_detail&id=<?php echo $req['id']; ?>" class="btn-action btn-view">عرض</a>
                                            <?php if ($req['status'] == 'pending'): ?>
                                                <a href="?page=edit_request&id=<?php echo $req['id']; ?>" class="btn-action btn-edit">تعديل</a>
                                                <a href="?page=requests&delete_request=<?php echo $req['id']; ?>" class="btn-action btn-delete" onclick="return confirm('هل أنت متأكد من حذف هذا الطلب؟')">حذف</a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="7" style="text-align:center;">ليس لديك أي طلبات حالياً.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            <?php elseif ($current_page == 'new_request' || $current_page == 'edit_request'): ?>
                <div class="request-form-container">
                    <h2><?php echo $current_page == 'new_request' ? 'تقديم طلب جديد' : 'تعديل الطلب'; ?></h2>
                    
                    <form method="POST" action="">
                        <?php if ($current_page == 'edit_request'): ?>
                            <input type="hidden" name="request_id" value="<?php echo $edit_request['id']; ?>">
                        <?php endif; ?>
                        
                        <div class="form-group">
                            <label for="transaction_id">نوع المعاملة</label>
                            <select id="transaction_id" name="transaction_id" required <?php echo ($current_page == 'edit_request') ? 'disabled' : ''; ?>>
                                <option value="">اختر نوع المعاملة</option>
                                <?php foreach ($transactions as $t): ?>
                                    <option value="<?php echo $t['id']; ?>" 
                                        <?php if (($current_page == 'new_request' && isset($selected_transaction) && $selected_transaction == $t['id']) || ($current_page == 'edit_request' && $edit_request['transaction_id'] == $t['id'])) echo 'selected'; ?>>
                                        <?php echo htmlspecialchars($t['title']); ?> (<?php echo htmlspecialchars($t['fee']); ?> SYP)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if ($current_page == 'edit_request'): ?>
                                <input type="hidden" name="transaction_id" value="<?php echo $edit_request['transaction_id']; ?>">
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-group">
                            <label for="payment_method_id">طريقة الدفع</label>
                            <select id="payment_method_id" name="payment_method_id" required>
                                <option value="">اختر طريقة الدفع</option>
                                <?php foreach ($payment_methods as $pm): ?>
                                    <option value="<?php echo $pm['id']; ?>" 
                                        <?php if (($current_page == 'edit_request' && $edit_request['payment_method_id'] == $pm['id'])) echo 'selected'; ?>>
                                        <?php echo htmlspecialchars($pm['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="delivery_location_id">مكان التسليم</label>
                            <select id="delivery_location_id" name="delivery_location_id" required>
                                <option value="">اختر مكان التسليم</option>
                                <?php foreach ($delivery_locations as $dl): ?>
                                    <option value="<?php echo $dl['id']; ?>" 
                                        <?php if (($current_page == 'edit_request' && $edit_request['delivery_location_id'] == $dl['id'])) echo 'selected'; ?>>
                                        <?php echo htmlspecialchars($dl['name']); ?> - <?php echo htmlspecialchars($dl['address']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="notes">ملاحظات (اختياري)</label>
                            <textarea id="notes" name="notes" placeholder="أي ملاحظات إضافية تريد إضافتها"><?php echo $current_page == 'edit_request' ? htmlspecialchars($edit_request['notes'] ?? '') : ''; ?></textarea>
                        </div>
                        
                        <div class="action-buttons">
                            <button type="submit" name="<?php echo $current_page == 'new_request' ? 'submit_request' : 'update_request'; ?>" class="btn-submit"><?php echo $current_page == 'new_request' ? 'تقديم الطلب' : 'تحديث الطلب'; ?></button>
                            <a href="?page=<?php echo $current_page == 'new_request' ? 'guide' : 'requests'; ?>" class="btn-action btn-delete">إلغاء</a>
                        </div>
                    </form>
                </div>

            <?php elseif ($current_page == 'request_detail'): ?>
                <div class="request-detail-container">
                    <h2>تفاصيل الطلب #<?php echo $request_detail['id']; ?></h2>
                    
                    <div class="detail-row">
                        <div class="detail-label">نوع المعاملة:</div>
                        <div class="detail-value"><?php echo htmlspecialchars($request_detail['transaction_title']); ?></div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label">الوصف:</div>
                        <div class="detail-value"><?php echo htmlspecialchars($request_detail['transaction_description']); ?></div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label">المستندات المطلوبة:</div>
                        <div class="detail-value"><?php echo htmlspecialchars($request_detail['required_docs']); ?></div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label">الرسوم:</div>
                        <div class="detail-value"><?php echo htmlspecialchars($request_detail['fee']); ?> SYP</div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label">مدة الإنجاز:</div>
                        <div class="detail-value"><?php echo htmlspecialchars($request_detail['processing_time']); ?></div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label">طريقة الدفع:</div>
                        <div class="detail-value"><?php echo htmlspecialchars($request_detail['payment_method_name'] ?? 'غير محدد'); ?></div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label">مكان التسليم:</div>
                        <div class="detail-value">
                            <?php echo htmlspecialchars($request_detail['delivery_location_name'] ?? 'غير محدد'); ?>
                            <?php if (!empty($request_detail['delivery_address'])): ?>
                                <br><small><?php echo htmlspecialchars($request_detail['delivery_address']); ?></small>
                            <?php endif; ?>
                            <?php if (!empty($request_detail['working_hours'])): ?>
                                <br><small>ساعات العمل: <?php echo htmlspecialchars($request_detail['working_hours']); ?></small>
                            <?php endif; ?>
                            <?php if (!empty($request_detail['location_phone'])): ?>
                                <br><small>هاتف: <?php echo htmlspecialchars($request_detail['location_phone']); ?></small>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label">الحالة:</div>
                        <div class="detail-value">
                            <span class="status-badge status-<?php echo $request_detail['status']; ?>"><?php 
                                if($request_detail['status']=='pending') echo 'قيد الانتظار';
                                elseif($request_detail['status']=='approved') echo 'مكتمل';
                                elseif($request_detail['status']=='rejected') echo 'مرفوض';
                            ?></span>
                        </div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label">تاريخ الطلب:</div>
                        <div class="detail-value"><?php echo date('Y-m-d H:i', strtotime($request_detail['created_at'])); ?></div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label">آخر تحديث:</div>
                        <div class="detail-value"><?php echo date('Y-m-d H:i', strtotime($request_detail['updated_at'])); ?></div>
                    </div>
                    
                    <?php if (!empty($request_detail['notes'])): ?>
                    <div class="detail-row">
                        <div class="detail-label">ملاحظات:</div>
                        <div class="detail-value"><?php echo htmlspecialchars($request_detail['notes']); ?></div>
                    </div>
                    <?php endif; ?>
                    
                    <div class="action-buttons">
                        <a href="?page=requests" class="btn-action btn-view">العودة إلى الطلبات</a>
                        <?php if ($request_detail['status'] == 'pending'): ?>
                            <a href="?page=edit_request&id=<?php echo $request_detail['id']; ?>" class="btn-action btn-edit">تعديل</a>
                        <?php endif; ?>
                    </div>
                </div>

            <?php elseif ($current_page == 'profile'): ?>
                <div class="profile-form-container">
                    <form method="POST" action="?page=profile">
                        <?php if($update_message): ?><div class="message success"><?php echo $update_message; ?></div><?php endif; ?>
                        <?php if($error_message): ?><div class="message error"><?php echo $error_message; ?></div><?php endif; ?>
                        <div class="form-group">
                            <label for="full_name">الاسم الكامل</label>
                            <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($user['first_name'] . ' ' . $user['lastname']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="email">البريد الإلكتروني</label>
                            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                        </div>
                        <hr style="margin: 30px 0;">
                        <div class="form-group">
                            <label for="current_password">كلمة المرور الحالية (مطلوبة فقط عند تغيير كلمة المرور)</label>
                            <input type="password" id="current_password" name="current_password">
                        </div>
                        <div class="form-group">
                            <label for="new_password">كلمة المرور الجديدة</label>
                            <small>اتركه فارغاً إن كنت لا تريد تغيير كلمة المرور</small>
                            <input type="password" id="new_password" name="new_password">
                        </div>
                        <div class="form-group">
                            <label for="confirm_password">تأكيد كلمة المرور الجديدة</label>
                            <input type="password" id="confirm_password" name="confirm_password">
                        </div>
                        <button type="submit" name="update_profile" class="btn-submit">حفظ التغييرات</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <script>
        
        function showTransactionDetails(transactionId) {
            
           
            
            const transactions = <?php echo json_encode($transactions); ?>;
            const transaction = transactions.find(t => t.id == transactionId);
            
            if (transaction) {
                document.getElementById('modalTitle').textContent = transaction.title;
                document.getElementById('modalContent').innerHTML = `
                    <div class="transaction-details">
                        <p><strong>الوصف:</strong> ${transaction.description}</p>
                        <p><strong>المستندات المطلوبة:</strong> ${transaction.required_docs}</p>
                        <p><strong>الرسوم:</strong> ${transaction.fee} SYP</p>
                        <p><strong>مدة الإنجاز:</strong> ${transaction.processing_time}</p>
                    </div>
                    <div class="action-buttons">
                        <a href="?page=new_request&transaction_id=${transaction.id}" class="btn-action btn-new">تقديم طلب</a>
                    </div>
                `;
                
                document.getElementById('transactionModal').style.display = 'block';
            }
        }

        function closeTransactionModal() {
            document.getElementById('transactionModal').style.display = 'none';
        }

        
        window.onclick = function(event) {
            const modal = document.getElementById('transactionModal');
            if (event.target == modal) {
                closeTransactionModal();
            }
        }
    </script>
</body>
</html>