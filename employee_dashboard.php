<?php
session_start();
require_once 'db_config.php';


if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "employee") {
    header("Location: login_form.php");
    exit;
}

$user_id = $_SESSION["user_id"];
$feedback = ['message' => '', 'type' => ''];

function set_feedback($message, $type) {
    $_SESSION['feedback'] = ['message' => $message, 'type' => $type];
}

if (isset($_SESSION['feedback'])) {
    $feedback = $_SESSION['feedback'];
    unset($_SESSION['feedback']);
}


if (isset($_POST['add_transaction'])) {
   
    if (!empty($_POST['title']) && !empty($_POST['category']) && !empty($_POST['description']) && !empty($_POST['required_docs'])) {
        $stmt = $pdo->prepare(
            "INSERT INTO transactions (title, category, description, required_docs, fee, processing_time, created_at) 
             VALUES (?, ?, ?, ?, ?, ?, NOW())"
        );
        $stmt->execute([
            $_POST['title'], 
            $_POST['category'], 
            $_POST['description'], 
            $_POST['required_docs'], 
            $_POST['fee'], 
            $_POST['processing_time']
        ]);
        set_feedback('تمت إضافة المعاملة بنجاح.', 'success');
        header("Location: ?page=transactions");
        exit;
    } else {
        set_feedback('الرجاء ملء جميع الحقول المطلوبة.', 'error');
    }
} elseif (isset($_POST['edit_transaction'])) {
    // تحديث معاملة
    $stmt = $pdo->prepare("UPDATE transactions SET title=?, category=?, description=?, required_docs=?, fee=?, processing_time=?, updated_at=NOW() WHERE id=?");
    $stmt->execute([
        $_POST['title'], $_POST['category'], $_POST['description'], $_POST['required_docs'], $_POST['fee'], $_POST['processing_time'], $_POST['id']
    ]);
    set_feedback('تم تحديث المعاملة بنجاح.', 'success');
    header("Location: ?page=transactions"); exit;
} elseif (isset($_GET['action']) && $_GET['action'] === 'delete_transaction' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("DELETE FROM transactions WHERE id=?");
    $stmt->execute([$_GET['id']]);
    set_feedback('تم حذف المعاملة بنجاح.', 'success');
    header("Location: ?page=transactions"); exit;
}


// -- إدارة طرق الدفع --
if (isset($_POST['add_payment_method'])) {
    $stmt = $pdo->prepare("INSERT INTO payment_methods (name, description, is_active, created_at) VALUES (?, ?, ?, NOW())");
    $stmt->execute([$_POST['name'], $_POST['description'], $_POST['is_active']]);
    set_feedback('تمت إضافة طريقة الدفع بنجاح.', 'success');
    header("Location: ?page=payment_methods"); exit;
} elseif (isset($_POST['edit_payment_method'])) {
    $stmt = $pdo->prepare("UPDATE payment_methods SET name=?, description=?, is_active=?, updated_at=NOW() WHERE id=?");
    $stmt->execute([$_POST['name'], $_POST['description'], $_POST['is_active'], $_POST['id']]);
    set_feedback('تم تحديث طريقة الدفع بنجاح.', 'success');
    header("Location: ?page=payment_methods"); exit;
} elseif (isset($_GET['action']) && $_GET['action'] === 'delete_payment_method' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("DELETE FROM payment_methods WHERE id=?");
    $stmt->execute([$_GET['id']]);
    set_feedback('تم حذف طريقة الدفع بنجاح.', 'success');
    header("Location: ?page=payment_methods"); exit;
} elseif (isset($_GET['action']) && $_GET['action'] === 'toggle_payment_method' && isset($_GET['id'])) {
    // Toggle is_active
    $stmt = $pdo->prepare("SELECT is_active FROM payment_methods WHERE id=?");
    $stmt->execute([$_GET['id']]);
    $cur = $stmt->fetchColumn();
    $new = $cur ? 0 : 1;
    $stmt = $pdo->prepare("UPDATE payment_methods SET is_active=?, updated_at=NOW() WHERE id=?");
    $stmt->execute([$new, $_GET['id']]);
    set_feedback('تم تغيير حالة طريقة الدفع.', 'success');
    header("Location: ?page=payment_methods"); exit;
}

// -- إدارة أماكن التسليم --
if (isset($_POST['add_delivery_location'])) {
    $stmt = $pdo->prepare("INSERT INTO delivery_locations (name, address, working_hours, phone, is_active, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
    $stmt->execute([$_POST['name'], $_POST['address'], $_POST['working_hours'], $_POST['phone'], $_POST['is_active']]);
    set_feedback('تمت إضافة مكان التسليم بنجاح.', 'success');
    header("Location: ?page=delivery_locations"); exit;
} elseif (isset($_POST['edit_delivery_location'])) {
    $stmt = $pdo->prepare("UPDATE delivery_locations SET name=?, address=?, working_hours=?, phone=?, is_active=?, updated_at=NOW() WHERE id=?");
    $stmt->execute([$_POST['name'], $_POST['address'], $_POST['working_hours'], $_POST['phone'], $_POST['is_active'], $_POST['id']]);
    set_feedback('تم تحديث مكان التسليم بنجاح.', 'success');
    header("Location: ?page=delivery_locations"); exit;
} elseif (isset($_GET['action']) && $_GET['action'] === 'delete_delivery_location' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("DELETE FROM delivery_locations WHERE id=?");
    $stmt->execute([$_GET['id']]);
    set_feedback('تم حذف مكان التسليم بنجاح.', 'success');
    header("Location: ?page=delivery_locations"); exit;
} elseif (isset($_GET['action']) && $_GET['action'] === 'toggle_delivery_location' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT is_active FROM delivery_locations WHERE id=?");
    $stmt->execute([$_GET['id']]);
    $cur = $stmt->fetchColumn();
    $new = $cur ? 0 : 1;
    $stmt = $pdo->prepare("UPDATE delivery_locations SET is_active=?, updated_at=NOW() WHERE id=?");
    $stmt->execute([$new, $_GET['id']]);
    set_feedback('تم تغيير حالة مكان التسليم.', 'success');
    header("Location: ?page=delivery_locations"); exit;
}

// -- تغيير حالة الطلب --
if (isset($_POST['update_request_status'])) {
    $stmt = $pdo->prepare("UPDATE transaction_requests SET status=?, employee_id=?, updated_at=NOW() WHERE id=?");
    $stmt->execute([$_POST['status'], $user_id, $_POST['id']]);
    set_feedback('تم تحديث حالة الطلب بنجاح.', 'success');
    header("Location: ?page=requests"); exit;
}

if(isset($_GET['feedback']) && $_GET['feedback'] === 'deleted'){ set_feedback('تم الحذف بنجاح.', 'success'); }

// جلب بيانات المستخدم الحالي
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$current_user = $stmt->fetch();

$page = $_GET['page'] ?? 'dashboard';

// جلب البيانات للعرض
$data = [];
if ($page === 'dashboard') {
    $data['total_requests'] = $pdo->query("SELECT COUNT(*) FROM transaction_requests")->fetchColumn();
    $data['total_transactions'] = $pdo->query("SELECT COUNT(*) FROM transactions")->fetchColumn();
    $data['total_users'] = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();
    $data['payment_methods_count'] = $pdo->query("SELECT COUNT(*) FROM payment_methods")->fetchColumn();
} elseif ($page === 'users') {
    $data['users'] = $pdo->query("SELECT * FROM users WHERE role = 'user' ORDER BY created_at DESC")->fetchAll();
} elseif ($page === 'transactions') {
    $data['transactions'] = $pdo->query("SELECT * FROM transactions ORDER BY created_at DESC")->fetchAll();
} elseif ($page === 'requests') {
    $data['requests'] = $pdo->query("
        SELECT tr.*, u.first_name, u.lastname, t.title as transaction_title, dl.name as delivery_location_name
        FROM transaction_requests tr 
        JOIN users u ON tr.user_id = u.id 
        JOIN transactions t ON tr.transaction_id = t.id
        LEFT JOIN delivery_locations dl ON tr.delivery_location_id = dl.id
        ORDER BY tr.created_at DESC
    ")->fetchAll();
} elseif ($page === 'payment_methods') {
    $data['payment_methods'] = $pdo->query("SELECT * FROM payment_methods ORDER BY created_at DESC")->fetchAll();
} elseif ($page === 'delivery_locations') {
    $data['delivery_locations'] = $pdo->query("SELECT * FROM delivery_locations ORDER BY created_at DESC")->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم الموظف</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            --primary-color: #2c3e50; --secondary-color: #3498db; --light-color: #ecf0f1;
            --gray-color: #95a5a6; --success-color: #27ae60; --danger-color: #e74c3c;
            --warning-color: #f39c12; --font-family: 'Cairo', sans-serif; --bg-color: #f8f9fa;
        }
        body { font-family: var(--font-family); margin: 0; background-color: var(--bg-color); display: flex; font-size: 14px; }
        .sidebar { width: 250px; background-color: var(--primary-color); color: white; height: 100vh; position: fixed; right: 0; top: 0; display: flex; flex-direction: column; }
        .sidebar-header { padding: 15px; text-align: center; border-bottom: 1px solid rgba(255, 255, 255, 0.1); display: flex; align-items: center; justify-content: center; gap: 10px; }
        .sidebar-header img { width: 40px; height: 40px; border-radius: 50%; }
        .sidebar-header h2 { margin: 0; font-size: 1.2rem; }
        .sidebar-nav { flex-grow: 1; overflow-y: auto; }
        .sidebar-nav ul { list-style: none; padding: 0; margin: 15px 0; }
        .sidebar-nav a { display: flex; align-items: center; padding: 12px 20px; color: var(--light-color); text-decoration: none; transition: all 0.2s; font-size: 0.95rem; border-right: 3px solid transparent; }
        .sidebar-nav a:hover { background-color: rgba(255, 255, 255, 0.05); }
        .sidebar-nav a.active { background-color: rgba(52, 152, 219, 0.2); border-right-color: var(--secondary-color); color: white; }
        .sidebar-nav a i { margin-left: 12px; width: 20px; font-size: 1rem; }
        .main-content { margin-right: 250px; width: calc(100% - 250px); padding: 20px; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
        .header h1 { font-size: 1.8rem; color: var(--primary-color); margin: 0; }
        .header .user-info { font-size: 1rem; color: var(--primary-color); font-weight: 600; }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .btn { padding: 8px 18px; border: none; border-radius: 5px; cursor: pointer; font-family: var(--font-family); font-size: 0.9rem; text-decoration: none; color: white; }
        .btn-success { background-color: var(--success-color); } .btn-danger { background-color: var(--danger-color); }
        .btn-warning { background-color: var(--warning-color); } .btn-primary { background-color: var(--secondary-color); }
        .table-container { background-color: white; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .custom-table { width: 100%; border-collapse: collapse; text-align: right; }
        .custom-table th, .custom-table td { padding: 12px 15px; border-bottom: 1px solid var(--light-color); }
        .custom-table th { color: var(--gray-color); font-size: 0.85rem; text-transform: uppercase; font-weight: 600; }
        .custom-table td { color: var(--primary-color); font-size: 0.95rem; }
        .custom-table .actions a, .custom-table .actions button { margin: 0 4px; font-size: 0.8rem; padding: 6px 12px;}
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; }
        .stat-card { background-color: white; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); text-align: right; }
        .stat-card .icon { font-size: 1.8rem; color: var(--secondary-color); margin-bottom: 10px; }
        .stat-card .number { font-size: 2rem; font-weight: 700; color: var(--primary-color); }
        .stat-card .label { font-size: 0.95rem; color: var(--gray-color); }
        .status-badge { padding: 4px 10px; border-radius: 15px; color: white; font-size: 0.8rem; font-weight: 600; }
        .status-pending { background-color: var(--warning-color); }
        .status-approved, .status-مكتملة { background-color: var(--success-color); }
        .status-rejected { background-color: var(--danger-color); }
        .feedback-message { padding: 12px; border-radius: 5px; margin-bottom: 20px; text-align: center; font-weight: 600; }
        .feedback-message.success { background-color: #d4edda; color: #155724; }
        .feedback-message.error { background-color: #f8d7da; color: #721c24; }
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); justify-content: center; align-items: center; }
        .modal-content { background-color: white; padding: 25px; border-radius: 8px; width: 90%; max-width: 700px; }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid var(--light-color); padding-bottom: 10px; }
        .modal-header h2 { margin: 0; font-size: 1.2rem; }
        .close-btn { background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--gray-color); }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 600; font-size: 0.9rem; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px; font-size: 1rem; font-family: var(--font-family); }
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="sidebar-header">
            <img src="images/here-is-how-syrian-flag-emoji-would-look-like-on-most-v0-7melg3zpkl7e1.png" alt="Syria Flag">
            <h2>لوحة تحكم الموظف</h2>
        </div>
        <nav class="sidebar-nav">
            <ul>
                <li><a href="?page=dashboard" class="<?php if($page == 'dashboard') echo 'active'; ?>"><i class="fas fa-home"></i> <span>الرئيسية</span></a></li>
                <li><a href="?page=requests" class="<?php if($page == 'requests') echo 'active'; ?>"><i class="fas fa-tasks"></i> <span>طلبات المعاملات</span></a></li>
                <li><a href="?page=transactions" class="<?php if($page == 'transactions') echo 'active'; ?>"><i class="fas fa-file-invoice"></i> <span>إدارة المعاملات</span></a></li>
                <li><a href="?page=payment_methods" class="<?php if($page == 'payment_methods') echo 'active'; ?>"><i class="fas fa-credit-card"></i> <span>طرق الدفع</span></a></li>
                <li><a href="?page=delivery_locations" class="<?php if($page == 'delivery_locations') echo 'active'; ?>"><i class="fas fa-map-marked-alt"></i> <span>أماكن التسليم</span></a></li>
                <li><a href="?page=users" class="<?php if($page == 'users') echo 'active'; ?>"><i class="fas fa-users"></i> <span>المستخدمين</span></a></li>
                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> <span>تسجيل الخروج</span></a></li>
            </ul>
        </nav>
    </aside>

    <main class="main-content">
        <header class="header">
            <h1><?php $titles = ['dashboard' => 'لوحة التحكم', 'users' => 'عرض المستخدمين', 'transactions' => 'إدارة المعاملات', 'requests' => 'طلبات المعاملات', 'payment_methods' => 'إدارة طرق الدفع', 'delivery_locations' => 'إدارة أماكن التسليم']; echo $titles[$page] ?? 'لوحة التحكم'; ?></h1>
            <div class="user-info"><span><?php echo htmlspecialchars($current_user['first_name'] . ' ' . $current_user['lastname']); ?></span> <i class="fas fa-user-circle"></i></div>
        </header>

        <div class="content">
            <?php if (!empty($feedback['message'])): ?><div class="feedback-message <?php echo $feedback['type']; ?>"><?php echo $feedback['message']; ?></div><?php endif; ?>

            <?php if ($page === 'dashboard'): ?>
                <div class="stats-grid">
                    <div class="stat-card"><div class="icon"><i class="fas fa-users"></i></div><div class="number"><?php echo $data['total_users']; ?></div><div class="label">إجمالي المستخدمين</div></div>
                    <div class="stat-card"><div class="icon"><i class="fas fa-file-alt"></i></div><div class="number"><?php echo $data['total_transactions']; ?></div><div class="label">إجمالي المعاملات</div></div>
                    <div class="stat-card"><div class="icon"><i class="fas fa-list-alt"></i></div><div class="number"><?php echo $data['total_requests']; ?></div><div class="label">طلبات المعاملات</div></div>
                    <div class="stat-card"><div class="icon"><i class="fas fa-credit-card"></i></div><div class="number"><?php echo $data['payment_methods_count']; ?></div><div class="label">طرق الدفع</div></div>
                </div>

            <?php elseif ($page === 'users'): ?>
                <div class="table-container">
                    <table class="custom-table">
                        <thead><tr><th>#</th><th>الاسم</th><th>البريد</th><th>الهوية</th><th>تاريخ الإنشاء</th></tr></thead>
                        <tbody>
                        <?php foreach($data['users'] as $index => $u): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td><?php echo htmlspecialchars($u['first_name'].' '.$u['lastname']); ?></td>
                                <td><?php echo htmlspecialchars($u['email']); ?></td>
                                <td><?php echo htmlspecialchars($u['national_id']); ?></td>
                                <td><?php echo date('Y-m-d', strtotime($u['created_at'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php elseif ($page === 'requests'): ?>
                <div class="table-container">
                    <table class="custom-table">
                        <thead><tr><th>#</th><th>المستخدم</th><th>نوع المعاملة</th><th>عنوان التوصيل</th><th>الحالة</th><th>تاريخ الطلب</th><th>الإجراءات</th></tr></thead>
                        <tbody>
                        <?php foreach($data['requests'] as $index => $req): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td><?php echo htmlspecialchars($req['first_name'].' '.$req['lastname']); ?></td>
                                <td><?php echo htmlspecialchars($req['transaction_title']); ?></td>
                                <td><?php echo htmlspecialchars($req['delivery_location_name'] ?? $req['notes']); ?></td>
                                <td><span class="status-badge status-<?php echo $req['status']; ?>"><?php if($req['status']=='pending') echo 'قيد الانتظار'; elseif($req['status']=='approved') echo 'مكتملة'; else echo 'مرفوضة'; ?></span></td>
                                <td><?php echo date('Y-m-d', strtotime($req['created_at'])); ?></td>
                                <td class="actions">
                                    <button class="btn btn-primary" onclick='openViewRequestModal(<?php echo json_encode($req); ?>)'><i class="fas fa-eye"></i> عرض</button>
                                    <button class="btn btn-warning" onclick='openUpdateRequestModal(<?php echo json_encode($req); ?>)'><i class="fas fa-edit"></i> تعديل الحالة</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php elseif ($page === 'transactions'): ?>
                <div class="page-header"><button class="btn btn-primary" onclick="openModal('addTransactionModal')"><i class="fas fa-plus"></i> إضافة معاملة جديدة</button></div>
                <div class="table-container">
                    <table class="custom-table">
                        <thead><tr><th>#</th><th>العنوان</th><th>الفئة</th><th>الرسوم</th><th>مدة الإنجاز</th><th>تاريخ الإنشاء</th><th>الإجراءات</th></tr></thead>
                        <tbody>
                        <?php foreach($data['transactions'] as $index => $t): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td><?php echo htmlspecialchars($t['title']); ?></td>
                                <td><?php echo htmlspecialchars($t['category']); ?></td>
                                <td><?php echo htmlspecialchars($t['fee']); ?></td>
                                <td><?php echo htmlspecialchars($t['processing_time']); ?></td>
                                <td><?php echo date('Y-m-d', strtotime($t['created_at'])); ?></td>
                                <td class="actions">
                                    <button class="btn btn-primary" onclick='openEditTransactionModal(<?php echo json_encode($t); ?>)'><i class="fas fa-edit"></i> تعديل</button>
                                    <button class="btn btn-danger" onclick="confirmDelete('transaction', <?php echo $t['id']; ?>)"><i class="fas fa-trash"></i> حذف</button>
                                    <button class="btn btn-success" onclick='openViewTransactionModal(<?php echo json_encode($t); ?>)'><i class="fas fa-eye"></i> عرض</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php elseif ($page === 'payment_methods'): ?>
                <div class="page-header"><button class="btn btn-primary" onclick="openModal('addPaymentMethodModal')"><i class="fas fa-plus"></i> إضافة طريقة دفع</button></div>
                <div class="table-container">
                    <table class="custom-table">
                        <thead><tr><th>#</th><th>الاسم</th><th>الوصف</th><th>الحالة</th><th>تاريخ الإنشاء</th><th>الإجراءات</th></tr></thead>
                        <tbody>
                        <?php foreach($data['payment_methods'] as $index => $pm): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td><?php echo htmlspecialchars($pm['name']); ?></td>
                                <td><?php echo htmlspecialchars($pm['description']); ?></td>
                                <td><?php echo $pm['is_active'] ? 'مفعلة' : 'معطلة'; ?></td>
                                <td><?php echo date('Y-m-d', strtotime($pm['created_at'])); ?></td>
                                <td class="actions">
                                    <button class="btn btn-primary" onclick='openEditPaymentMethodModal(<?php echo json_encode($pm); ?>)'><i class="fas fa-edit"></i> تعديل</button>
                                    <a class="btn btn-warning" href="?page=payment_methods&action=toggle_payment_method&id=<?php echo $pm['id']; ?>"> <i class="fas fa-x"></i> تغيير الحالة</a>
                                    <button class="btn btn-danger" onclick="confirmDelete('payment_method', <?php echo $pm['id']; ?>)"> <i class="fas fa-trash"></i> حذف</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php elseif ($page === 'delivery_locations'): ?>
                <div class="page-header"><button class="btn btn-primary" onclick="openModal('addDeliveryLocationModal')"><i class="fas fa-plus"></i> إضافة مكان تسليم</button></div>
                <div class="table-container">
                    <table class="custom-table">
                        <thead><tr><th>#</th><th>الاسم</th><th>العنوان</th><th>ساعات العمل</th><th>الهاتف</th><th>الحالة</th><th>الإجراءات</th></tr></thead>
                        <tbody>
                        <?php foreach($data['delivery_locations'] as $index => $dl): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td><?php echo htmlspecialchars($dl['name']); ?></td>
                                <td><?php echo htmlspecialchars($dl['address']); ?></td>
                                <td><?php echo htmlspecialchars($dl['working_hours']); ?></td>
                                <td><?php echo htmlspecialchars($dl['phone']); ?></td>
                                <td><?php echo $dl['is_active'] ? 'مفعلة' : 'معطلة'; ?></td>
                                <td class="actions">
                                    <button class="btn btn-primary" onclick='openEditDeliveryLocationModal(<?php echo json_encode($dl); ?>)'>تعديل</button>
                                    <a class="btn btn-warning" href="?page=delivery_locations&action=toggle_delivery_location&id=<?php echo $dl['id']; ?>">تغيير الحالة</a>
                                    <button class="btn btn-danger" onclick="confirmDelete('delivery_location', <?php echo $dl['id']; ?>)">حذف</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php endif; ?>
        </div>
    </main>
    
    <!-- Modals -->
    <div id="addTransactionModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>إضافة معاملة جديدة</h2>
            <button class="close-btn" onclick="closeModal('addTransactionModal')">&times;</button>
        </div>
        <form method="POST" action="?page=transactions">
            <div class="form-group">
                <label for="title">عنوان المعاملة</label>
                <input type="text" id="title" name="title" required>
            </div>
            <div class="form-group">
                <label for="category">الفئة</label>
                <input type="text" id="category" name="category" required>
            </div>
            <div class="form-group">
                <label for="description">الوصف</label>
                <textarea id="description" name="description" rows="3" required></textarea>
            </div>
            <div class="form-group">
                <label for="required_docs">الأوراق المطلوبة</label>
                <textarea id="required_docs" name="required_docs" rows="3" required></textarea>
            </div>
            <div class="form-group">
                <label for="fee">الرسوم (مثال: 200 SYP)</label>
                <input type="text" id="fee" name="fee">
            </div>
            <div class="form-group">
                <label for="processing_time">مدة الإنجاز (مثال: 5 أيام عمل)</label>
                <input type="text" id="processing_time" name="processing_time">
            </div>
            <button type="submit" name="add_transaction" class="btn btn-success">إضافة المعاملة</button>
        </form>
    </div>
</div>

    <div id="editTransactionModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>تعديل المعاملة</h2>
            <button class="close-btn" onclick="closeModal('editTransactionModal')">&times;</button>
        </div>
        <form method="POST" action="?page=transactions">
            <input type="hidden" name="id" id="edit_tx_id">
            <div class="form-group">
                <label for="edit_title">عنوان المعاملة</label>
                <input type="text" id="edit_title" name="title" required>
            </div>
            <div class="form-group">
                <label for="edit_category">الفئة</label>
                <input type="text" id="edit_category" name="category" required>
            </div>
            <div class="form-group">
                <label for="edit_description">الوصف</label>
                <textarea id="edit_description" name="description" rows="3" required></textarea>
            </div>
            <div class="form-group">
                <label for="edit_required_docs">الأوراق المطلوبة</label>
                <textarea id="edit_required_docs" name="required_docs" rows="3" required></textarea>
            </div>
            <div class="form-group">
                <label for="edit_fee">الرسوم</label>
                <input type="text" id="edit_fee" name="fee">
            </div>
            <div class="form-group">
                <label for="edit_processing_time">مدة الإنجاز</label>
                <input type="text" id="edit_processing_time" name="processing_time">
            </div>
            <button type="submit" name="edit_transaction" class="btn btn-success">حفظ التغييرات</button>
        </form>
    </div>
</div>

<div id="viewTransactionModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>عرض المعاملة</h2>
            <button class="close-btn" onclick="closeModal('viewTransactionModal')">&times;</button>
        </div>
        <div id="viewTransactionBody"></div>
    </div>
</div>

<!-- Payment Method Modals -->
<div id="addPaymentMethodModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>إضافة طريقة دفع</h2>
            <button class="close-btn" onclick="closeModal('addPaymentMethodModal')">&times;</button>
        </div>
        <form method="POST" action="?page=payment_methods">
            <div class="form-group"><label>الاسم</label><input name="name" required></div>
            <div class="form-group"><label>الوصف</label><textarea name="description"></textarea></div>
            <div class="form-group"><label>الحالة</label><select name="is_active"><option value="1">مفعل</option><option value="0">معطل</option></select></div>
            <button class="btn btn-success" name="add_payment_method">إضافة</button>
        </form>
    </div>
</div>

<div id="editPaymentMethodModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>تعديل طريقة الدفع</h2>
            <button class="close-btn" onclick="closeModal('editPaymentMethodModal')">&times;</button>
        </div>
        <form method="POST" action="?page=payment_methods">
            <input type="hidden" name="id" id="pm_id">
            <div class="form-group"><label>الاسم</label><input name="name" id="pm_name" required></div>
            <div class="form-group"><label>الوصف</label><textarea name="description" id="pm_description"></textarea></div>
            <div class="form-group"><label>الحالة</label><select name="is_active" id="pm_is_active"><option value="1">مفعل</option><option value="0">معطل</option></select></div>
            <button class="btn btn-success" name="edit_payment_method">حفظ</button>
        </form>
    </div>
</div>

<!-- Delivery Modals -->
<div id="addDeliveryLocationModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>إضافة مكان تسليم</h2>
            <button class="close-btn" onclick="closeModal('addDeliveryLocationModal')">&times;</button>
        </div>
        <form method="POST" action="?page=delivery_locations">
            <div class="form-group"><label>الاسم</label><input name="name" required></div>
            <div class="form-group"><label>العنوان</label><input name="address" required></div>
            <div class="form-group"><label>ساعات العمل</label><input name="working_hours"></div>
            <div class="form-group"><label>الهاتف</label><input name="phone"></div>
            <div class="form-group"><label>الحالة</label><select name="is_active"><option value="1">مفعل</option><option value="0">معطل</option></select></div>
            <button class="btn btn-success" name="add_delivery_location">إضافة</button>
        </form>
    </div>
</div>

<div id="editDeliveryLocationModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>تعديل مكان التسليم</h2>
            <button class="close-btn" onclick="closeModal('editDeliveryLocationModal')">&times; </button>
        </div>
        <form method="POST" action="?page=delivery_locations">
            <input type="hidden" name="id" id="dl_id">
            <div class="form-group"><label>الاسم</label><input name="name" id="dl_name" required></div>
            <div class="form-group"><label>العنوان</label><input name="address" id="dl_address" required></div>
            <div class="form-group"><label>ساعات العمل</label><input name="working_hours" id="dl_working_hours"></div>
            <div class="form-group"><label>الهاتف</label><input name="phone" id="dl_phone"></div>
            <div class="form-group"><label>الحالة</label><select name="is_active" id="dl_is_active"><option value="1">مفعل</option><option value="0">معطل</option></select></div>
            <button class="btn btn-success" name="edit_delivery_location">حفظ</button>
        </form>
    </div>
</div>

<!-- Request Update Modal -->
<div id="updateRequestModal" class="modal">
    <div class="modal-content">
        <div class="modal-header"><h2>تعديل حالة الطلب</h2><button class="close-btn" onclick="closeModal('updateRequestModal')">&times;</button></div>
        <form method="POST" action="?page=requests">
            <input type="hidden" name="id" id="req_id">
            <div class="form-group"><label>الحالة</label>
                <select name="status" id="req_status">
                    <option value="pending">قيد الانتظار</option>
                    <option value="approved">مكتملة</option>
                    <option value="rejected">مرفوضة</option>
                </select>
            </div>
            <button class="btn btn-success" name="update_request_status">حفظ</button>
        </form>
    </div>
</div>

<script>
    function openModal(modalId) { document.getElementById(modalId).style.display = 'flex'; }
    function closeModal(modalId) { document.getElementById(modalId).style.display = 'none'; }
    window.onclick = function(event) { if (event.target.classList.contains('modal')) { event.target.style.display = 'none'; } }

    function openViewRequestModal(reqData) {
        Swal.fire({
            title: 'تفاصيل الطلب',
            html: `
                <div style="text-align: right;">
                    <p><strong>المستخدم:</strong> ${reqData.first_name} ${reqData.lastname}</p>
                    <p><strong>نوع المعاملة:</strong> ${reqData.transaction_title}</p>
                    <p><strong>الحالة:</strong> ${reqData.status}</p>
                    <p><strong>عنوان التوصيل:</strong> ${reqData.delivery_location_name || 'غير محدد'}</p>
                    <p><strong>تاريخ الطلب:</strong> ${new Date(reqData.created_at).toLocaleDateString()}</p>
                    <p><strong>الملاحظات:</strong> ${reqData.notes || 'لا يوجد'}</p>
                </div>
            `,
            confirmButtonText: 'إغلاق'
        });
    }

    function openUpdateRequestModal(reqData) {
        document.getElementById('req_id').value = reqData.id;
        document.getElementById('req_status').value = reqData.status;
        openModal('updateRequestModal');
    }

    function openEditTransactionModal(tx) {
        document.getElementById('edit_tx_id').value = tx.id;
        document.getElementById('edit_title').value = tx.title;
        document.getElementById('edit_category').value = tx.category;
        document.getElementById('edit_description').value = tx.description;
        document.getElementById('edit_required_docs').value = tx.required_docs;
        document.getElementById('edit_fee').value = tx.fee;
        document.getElementById('edit_processing_time').value = tx.processing_time;
        openModal('editTransactionModal');
    }

    function openViewTransactionModal(tx) {
        var body = document.getElementById('viewTransactionBody');
        body.innerHTML = `
            <div style="text-align: right;">
                <p><strong>العنوان:</strong> ${tx.title}</p>
                <p><strong>الفئة:</strong> ${tx.category}</p>
                <p><strong>الوصف:</strong> ${tx.description}</p>
                <p><strong>الأوراق المطلوبة:</strong> ${tx.required_docs}</p>
                <p><strong>الرسوم:</strong> ${tx.fee || '-'} </p>
                <p><strong>مدة الإنجاز:</strong> ${tx.processing_time || '-'} </p>
            </div>
        `;
        openModal('viewTransactionModal');
    }

    function openEditPaymentMethodModal(pm) {
        document.getElementById('pm_id').value = pm.id;
        document.getElementById('pm_name').value = pm.name;
        document.getElementById('pm_description').value = pm.description;
        document.getElementById('pm_is_active').value = pm.is_active;
        openModal('editPaymentMethodModal');
    }

    function openEditDeliveryLocationModal(dl) {
        document.getElementById('dl_id').value = dl.id;
        document.getElementById('dl_name').value = dl.name;
        document.getElementById('dl_address').value = dl.address;
        document.getElementById('dl_working_hours').value = dl.working_hours;
        document.getElementById('dl_phone').value = dl.phone;
        document.getElementById('dl_is_active').value = dl.is_active;
        openModal('editDeliveryLocationModal');
    }

    function confirmDelete(type, id) {
        var urlMap = {
            'transaction': '?page=transactions&action=delete_transaction&id=',
            'payment_method': '?page=payment_methods&action=delete_payment_method&id=',
            'delivery_location': '?page=delivery_locations&action=delete_delivery_location&id='
        };
        Swal.fire({
            title: 'هل أنت متأكد؟',
            text: 'هذه العملية لا يمكن التراجع عنها.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'نعم، احذف',
            cancelButtonText: 'إلغاء'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = urlMap[type] + id;
            }
        });
    }
</script>
</body>
</html>
