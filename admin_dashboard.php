<?php
session_start();
require_once 'db_config.php';


if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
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


if (isset($_POST['add_employee'])) {
    $first_name = $_POST['first_name']; $lastname = $_POST['lastname']; $email = $_POST['email']; $password = $_POST['password'];
    if (empty($first_name) || empty($email) || empty($password)) { set_feedback("الرجاء ملء جميع الحقول.", 'error'); }
    else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?"); $stmt->execute([$email]);
        if ($stmt->fetch()) { set_feedback("البريد الإلكتروني مستخدم بالفعل.", 'error'); }
        else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (first_name, lastname, email, password, role) VALUES (?, ?, ?, ?, 'employee')");
            if ($stmt->execute([$first_name, $lastname, $email, $hashed_password])) { set_feedback("تمت إضافة الموظف بنجاح.", 'success'); }
        }
    }
}
elseif (isset($_POST['edit_employee'])) {
    $employee_id = $_POST['employee_id']; $first_name = $_POST['first_name']; $lastname = $_POST['lastname']; $email = $_POST['email']; $password = $_POST['password'];
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?"); $stmt->execute([$email, $employee_id]);
    if ($stmt->fetch()) { set_feedback("البريد الإلكتروني مستخدم من قبل حساب آخر.", 'error'); }
    else {
        if (!empty($password)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET first_name = ?, lastname = ?, email = ?, password = ? WHERE id = ?");
            $stmt->execute([$first_name, $lastname, $email, $hashed_password, $employee_id]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET first_name = ?, lastname = ?, email = ? WHERE id = ?");
            $stmt->execute([$first_name, $lastname, $email, $employee_id]);
        }
        set_feedback("تم تحديث بيانات الموظف بنجاح.", 'success');
    }
}
elseif (isset($_GET['action']) && $_GET['action'] === 'delete_employee') {
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'employee'");
    if ($stmt->execute([$_GET['id']])) {
        set_feedback('تم حذف الموظف بنجاح.', 'success');
        header("Location: ?page=employees"); exit;
    }
}


$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$current_user = $stmt->fetch();

$page = $_GET['page'] ?? 'dashboard';


$data = [];
if ($page === 'dashboard') {
    $data['total_requests'] = $pdo->query("SELECT COUNT(*) FROM transaction_requests")->fetchColumn();
    $data['pending_requests'] = $pdo->query("SELECT COUNT(*) FROM transaction_requests WHERE status = 'pending'")->fetchColumn();
    $data['total_transactions'] = $pdo->query("SELECT COUNT(*) FROM transactions")->fetchColumn();
    $data['total_employees'] = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'employee'")->fetchColumn();
    $data['total_users'] = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();
} elseif ($page === 'users') {
    $data['users'] = $pdo->query("SELECT * FROM users WHERE role = 'user' ORDER BY created_at DESC")->fetchAll();
} elseif ($page === 'employees') {
    $data['employees'] = $pdo->query("SELECT * FROM users WHERE role = 'employee' ORDER BY created_at DESC")->fetchAll();
} elseif ($page === 'transactions') {
    $data['transactions'] = $pdo->query("SELECT * FROM transactions ORDER BY created_at DESC")->fetchAll();
} elseif ($page === 'requests') {
    $data['requests'] = $pdo->query("
        SELECT tr.*, u.first_name, u.lastname, u.phone as user_phone, 
               t.title as transaction_title, t.description as transaction_description,
               t.required_docs, t.fee, t.processing_time,
               emp.first_name as employee_fname, emp.lastname as employee_lname,
               pm.name as payment_method_name, dl.name as delivery_location_name,
               dl.address as delivery_address
        FROM transaction_requests tr 
        JOIN users u ON tr.user_id = u.id 
        JOIN transactions t ON tr.transaction_id = t.id 
        LEFT JOIN users emp ON tr.employee_id = emp.id
        LEFT JOIN payment_methods pm ON tr.payment_method_id = pm.id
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
    <title>لوحة تحكم المدير</title>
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
        .feedback-message { padding: 12px; border-radius: 5px; margin-bottom: 20px; text-align: center; font-weight: 600; }
        .feedback-message.success { background-color: #d4edda; color: #155724; }
        .feedback-message.error { background-color: #f8d7da; color: #721c24; }
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); justify-content: center; align-items: center; }
        .modal-content { background-color: white; padding: 25px; border-radius: 8px; width: 90%; max-width: 700px; max-height: 80vh; overflow-y: auto; }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid var(--light-color); padding-bottom: 10px; }
        .modal-header h2 { margin: 0; font-size: 1.2rem; }
        .close-btn { background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--gray-color); }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 600; font-size: 0.9rem; }
        .form-group input { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px; font-size: 1rem; }
        .detail-row { display: flex; margin-bottom: 15px; border-bottom: 1px solid #eee; padding-bottom: 15px; }
        .detail-label { font-weight: bold; width: 30%; color: var(--primary-color); }
        .detail-value { width: 70%; }
        .status-badge { padding: 5px 12px; border-radius: 20px; color: white; font-size: 0.9rem; font-weight: 600; }
        .status-pending { background-color: var(--warning-color); }
        .status-approved { background-color: var(--success-color); }
        .status-rejected { background-color: var(--danger-color); }
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="sidebar-header">
            <img src="images/here-is-how-syrian-flag-emoji-would-look-like-on-most-v0-7melg3zpkl7e1.png" alt="Syria Flag">
            <h2>لوحة التحكم</h2>
        </div>
        <nav class="sidebar-nav">
            <ul>
                <li><a href="?page=dashboard" class="<?php if($page == 'dashboard') echo 'active'; ?>"><i class="fas fa-home"></i> <span>الرئيسية</span></a></li>
                <li><a href="?page=employees" class="<?php if($page == 'employees') echo 'active'; ?>"><i class="fas fa-user-tie"></i> <span>إدارة الموظفين</span></a></li>
                <li><a href="?page=users" class="<?php if($page == 'users') echo 'active'; ?>"><i class="fas fa-users"></i> <span>المستخدمين</span></a></li>
                <li><a href="?page=transactions" class="<?php if($page == 'transactions') echo 'active'; ?>"><i class="fas fa-file-invoice"></i> <span>المعاملات</span></a></li>
                <li><a href="?page=requests" class="<?php if($page == 'requests') echo 'active'; ?>"><i class="fas fa-tasks"></i> <span>طلبات المعاملات</span></a></li>
                <li><a href="?page=payment_methods" class="<?php if($page == 'payment_methods') echo 'active'; ?>"><i class="fas fa-credit-card"></i> <span>طرق الدفع</span></a></li>
                <li><a href="?page=delivery_locations" class="<?php if($page == 'delivery_locations') echo 'active'; ?>"><i class="fas fa-map-marked-alt"></i> <span>أماكن التسليم</span></a></li>
                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> <span>تسجيل الخروج</span></a></li>
            </ul>
        </nav>
    </aside>

    <main class="main-content">
        <header class="header">
            <h1><?php $titles = ['dashboard' => 'لوحة التحكم', 'users' => 'إدارة المستخدمين', 'employees' => 'إدارة الموظفين', 'transactions' => 'إدارة المعاملات', 'requests' => 'طلبات المعاملات', 'payment_methods' => 'إدارة طرق الدفع', 'delivery_locations' => 'أماكن التسليم']; echo $titles[$page] ?? 'لوحة التحكم'; ?></h1>
            <div class="user-info"><span><?php echo htmlspecialchars($current_user['first_name'] . ' ' . $current_user['lastname']); ?></span> <i class="fas fa-user-circle"></i></div>
        </header>

        <div class="content">
            <?php if (!empty($feedback['message'])): ?><div class="feedback-message <?php echo $feedback['type']; ?>"><?php echo $feedback['message']; ?></div><?php endif; ?>

            <?php if ($page === 'dashboard'): ?>
                <div class="stats-grid">
                    <div class="stat-card"><div class="icon"><i class="fas fa-users"></i></div><div class="number"><?php echo $data['total_users']; ?></div><div class="label">إجمالي المستخدمين</div></div>
                    <div class="stat-card"><div class="icon"><i class="fas fa-user-tie"></i></div><div class="number"><?php echo $data['total_employees']; ?></div><div class="label">إجمالي الموظفين</div></div>
                    <div class="stat-card"><div class="icon"><i class="fas fa-file-alt"></i></div><div class="number"><?php echo $data['total_transactions']; ?></div><div class="label">إجمالي المعاملات</div></div>
                    <div class="stat-card"><div class="icon"><i class="fas fa-list-alt"></i></div><div class="number"><?php echo $data['total_requests']; ?></div><div class="label">طلبات المعاملات</div></div>
                    <div class="stat-card"><div class="icon"><i class="fas fa-clock"></i></div><div class="number"><?php echo $data['pending_requests']; ?></div><div class="label">طلبات قيد الانتظار</div></div>
                </div>
            <?php elseif ($page === 'employees'): ?>
                <div class="page-header"><button class="btn btn-primary" onclick="openModal('addEmployeeModal')"><i class="fas fa-plus"></i> إضافة موظف جديد</button></div>
                <div class="table-container"><table class="custom-table"><thead><tr><th>#</th><th>الاسم</th><th>البريد الإلكتروني</th><th>تاريخ التسجيل</th><th>الإجراءات</th></tr></thead><tbody>
                <?php if(!empty($data['employees'])): foreach($data['employees'] as $index => $emp): ?>
                <tr><td><?php echo $index + 1; ?></td><td><?php echo htmlspecialchars($emp['first_name'].' '.$emp['lastname']); ?></td><td><?php echo htmlspecialchars($emp['email']); ?></td><td><?php echo date('Y-m-d', strtotime($emp['created_at'])); ?></td><td class="actions"><button class="btn btn-warning" onclick='openEditModal(<?php echo json_encode($emp); ?>)'>تعديل</button><button class="btn btn-danger" onclick='confirmDelete(<?php echo $emp["id"]; ?>)'>حذف</button></td></tr>
                <?php endforeach; else: ?><tr><td colspan="5" style="text-align:center;">لا يوجد موظفون حالياً.</td></tr><?php endif; ?>
                </tbody></table></div>
            <?php elseif ($page === 'users'): ?>
                 <div class="table-container"><table class="custom-table"><thead><tr><th>#</th><th>الاسم</th><th>البريد الإلكتروني</th><th>الرقم الوطني</th><th>رقم الهاتف</th><th>تاريخ التسجيل</th></tr></thead><tbody>
<?php foreach($data['users'] as $index => $user): ?><tr><td><?php echo $index + 1; ?></td><td><?php echo htmlspecialchars($user['first_name'].' '.$user['lastname']); ?></td><td><?php echo htmlspecialchars($user['email']); ?></td><td><?php echo htmlspecialchars($user['national_id']); ?></td><td><?php echo htmlspecialchars($user['phone']); ?></td><td><?php echo date('Y-m-d', strtotime($user['created_at'])); ?></td></tr><?php endforeach; ?>                 </tbody></table></div>
            <?php elseif ($page === 'transactions'): ?>
                <div class="table-container"><table class="custom-table"><thead><tr><th>#</th><th>العنوان</th><th>الفئة</th><th>الرسوم</th><th>مدة الإنجاز</th><th>تاريخ الإضافة</th><th>الإجراءات</th></tr></thead><tbody>
                <?php foreach($data['transactions'] as $index => $item): ?><tr><td><?php echo $index + 1; ?></td><td><?php echo htmlspecialchars($item['title']); ?></td><td><?php echo htmlspecialchars($item['category']); ?></td><td><?php echo htmlspecialchars($item['fee']); ?></td><td><?php echo htmlspecialchars($item['processing_time']); ?></td><td><?php echo date('Y-m-d', strtotime($item['created_at'])); ?></td><td class="actions"><button class="btn btn-primary" onclick="showTransactionDetails(<?php echo $item['id']; ?>)">عرض</button></td></tr><?php endforeach; ?>
                </tbody></table></div>
            <?php elseif ($page === 'requests'): ?>
                <div class="table-container"><table class="custom-table"><thead><tr><th>#</th><th>المستخدم</th><th>نوع المعاملة</th><th>الموظف المسؤول</th><th>الحالة</th><th>تاريخ الطلب</th><th>الإجراءات</th></tr></thead><tbody>
                <?php foreach($data['requests'] as $index => $req): ?><tr><td><?php echo $index + 1; ?></td><td><?php echo htmlspecialchars($req['first_name'].' '.$req['lastname']); ?></td><td><?php echo htmlspecialchars($req['transaction_title']); ?></td><td><?php echo !empty($req['employee_fname']) ? htmlspecialchars($req['employee_fname'].' '.$req['employee_lname']) : '---'; ?></td><td><span class="status-badge status-<?php echo $req['status']; ?>"><?php if($req['status']=='pending') echo 'قيد الانتظار'; elseif($req['status']=='approved') echo 'مكتملة'; else echo 'مرفوضة'; ?></span></td><td><?php echo date('Y-m-d', strtotime($req['created_at'])); ?></td><td class="actions"><button class="btn btn-primary" onclick="showRequestDetails(<?php echo $req['id']; ?>)">عرض</button></td></tr><?php endforeach; ?>
                </tbody></table></div>
            <?php elseif ($page === 'payment_methods'): ?>
                 <div class="table-container"><table class="custom-table"><thead><tr><th>#</th><th>الاسم</th><th>الوصف</th><th>الحالة</th><th>تاريخ الإضافة</th></tr></thead><tbody>
                 <?php foreach($data['payment_methods'] as $index => $item): ?><tr><td><?php echo $index + 1; ?></td><td><?php echo htmlspecialchars($item['name']); ?></td><td><?php echo htmlspecialchars($item['description']); ?></td><td><?php echo $item['is_active'] ? 'مفعل' : 'معطل'; ?></td><td><?php echo date('Y-m-d', strtotime($item['created_at'])); ?></td></tr><?php endforeach; ?>
                </tbody></table></div>
            <?php elseif ($page === 'delivery_locations'): ?>
                <div class="table-container"><table class="custom-table"><thead><tr><th>#</th><th>اسم المكان</th><th>العنوان</th><th>ساعات العمل</th><th>رقم الهاتف</th><th>تاريخ الإضافة</th></tr></thead><tbody>
                <?php foreach($data['delivery_locations'] as $index => $item): ?><tr><td><?php echo $index + 1; ?></td><td><?php echo htmlspecialchars($item['name']); ?></td><td><?php echo htmlspecialchars($item['address']); ?></td><td><?php echo htmlspecialchars($item['working_hours']); ?></td><td><?php echo htmlspecialchars($item['phone']); ?></td><td><?php echo date('Y-m-d', strtotime($item['created_at'])); ?></td></tr><?php endforeach; ?>
                </tbody></table></div>
            <?php endif; ?>
        </div>
    </main>
    
    <div id="addEmployeeModal" class="modal"><div class="modal-content">
        <div class="modal-header"><h2>إضافة موظف جديد</h2><button class="close-btn" onclick="closeModal('addEmployeeModal')">&times;</button></div>
        <form method="POST" action="?page=employees">
            <div class="form-group"><label>الاسم الأول</label><input type="text" name="first_name" required></div>
            <div class="form-group"><label>اسم العائلة</label><input type="text" name="lastname" required></div>
            <div class="form-group"><label>البريد الإلكتروني</label><input type="email" name="email" required></div>
            <div class="form-group"><label>كلمة المرور</label><input type="password" name="password" required placeholder="8 أحرف على الأقل"></div>
            <button type="submit" name="add_employee" class="btn btn-success">إضافة</button>
        </form>
    </div></div>
    <div id="editEmployeeModal" class="modal"><div class="modal-content">
        <div class="modal-header"><h2>تعديل بيانات الموظف</h2><button class="close-btn" onclick="closeModal('editEmployeeModal')">&times;</button></div>
        <form method="POST" action="?page=employees">
            <input type="hidden" id="edit_employee_id" name="employee_id">
            <div class="form-group"><label>الاسم الأول</label><input type="text" id="edit_first_name" name="first_name" required></div>
            <div class="form-group"><label>اسم العائلة</label><input type="text" id="edit_lastname" name="lastname" required></div>
            <div class="form-group"><label>البريد الإلكتروني</label><input type="email" id="edit_email" name="email" required></div>
            <div class="form-group"><label>كلمة مرور جديدة (اتركه فارغاً لعدم التغيير)</label><input type="password" name="password"></div>
            <button type="submit" name="edit_employee" class="btn btn-success">حفظ التغييرات</button>
        </form>
    </div></div>

    
    <div id="transactionDetailsModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>تفاصيل المعاملة</h2>
                <button class="close-btn" onclick="closeModal('transactionDetailsModal')">&times;</button>
            </div>
            <div id="transactionDetailsContent"></div>
        </div>
    </div>

    
    <div id="requestDetailsModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>تفاصيل الطلب</h2>
                <button class="close-btn" onclick="closeModal('requestDetailsModal')">&times;</button>
            </div>
            <div id="requestDetailsContent"></div>
        </div>
    </div>

    <script>
        function openModal(modalId) { document.getElementById(modalId).style.display = 'flex'; }
        function closeModal(modalId) { document.getElementById(modalId).style.display = 'none'; }
        function openEditModal(employeeData) {
            document.getElementById('edit_employee_id').value = employeeData.id;
            document.getElementById('edit_first_name').value = employeeData.first_name;
            document.getElementById('edit_lastname').value = employeeData.lastname;
            document.getElementById('edit_email').value = employeeData.email;
            openModal('editEmployeeModal');
        }
        function confirmDelete(employeeId) {
            Swal.fire({
                title: 'هل أنت متأكد؟', text: "سيتم حذف هذا الموظف نهائياً!",
                icon: 'warning', showCancelButton: true, confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6', confirmButtonText: 'نعم، احذفه!', cancelButtonText: 'إلغاء'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = `?page=employees&action=delete_employee&id=${employeeId}`;
                }
            });
        }
        
        
        function showTransactionDetails(transactionId) {
            const transactions = <?php echo json_encode($data['transactions'] ?? []); ?>;
            const transaction = transactions.find(t => t.id == transactionId);
            
            if (transaction) {
                document.getElementById('transactionDetailsContent').innerHTML = `
                    <div class="detail-row">
                        <div class="detail-label">العنوان:</div>
                        <div class="detail-value">${transaction.title}</div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">الفئة:</div>
                        <div class="detail-value">${transaction.category}</div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">الوصف:</div>
                        <div class="detail-value">${transaction.description}</div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">المستندات المطلوبة:</div>
                        <div class="detail-value">${transaction.required_docs}</div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">الرسوم:</div>
                        <div class="detail-value">${transaction.fee} SYP</div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">مدة الإنجاز:</div>
                        <div class="detail-value">${transaction.processing_time}</div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">تاريخ الإنشاء:</div>
                        <div class="detail-value">${new Date(transaction.created_at).toLocaleDateString('ar-SA')}</div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">آخر تحديث:</div>
                        <div class="detail-value">${new Date(transaction.updated_at).toLocaleDateString('ar-SA')}</div>
                    </div>
                `;
                openModal('transactionDetailsModal');
            }
        }
        
        
        function showRequestDetails(requestId) {
            const requests = <?php echo json_encode($data['requests'] ?? []); ?>;
            const request = requests.find(r => r.id == requestId);
            
            if (request) {
                document.getElementById('requestDetailsContent').innerHTML = `
                    <div class="detail-row">
                        <div class="detail-label">رقم الطلب:</div>
                        <div class="detail-value">${request.id}</div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">المستخدم:</div>
                        <div class="detail-value">${request.first_name} ${request.lastname} (${request.user_phone})</div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">نوع المعاملة:</div>
                        <div class="detail-value">${request.transaction_title}</div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">الموظف المسؤول:</div>
                        <div class="detail-value">${request.employee_fname ? request.employee_fname + ' ' + request.employee_lname : 'لم يتم التخصيص بعد'}</div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">طريقة الدفع:</div>
                        <div class="detail-value">${request.payment_method_name || 'غير محدد'}</div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">مكان التسليم:</div>
                        <div class="detail-value">${request.delivery_location_name || 'غير محدد'} ${request.delivery_address ? '<br>' + request.delivery_address : ''}</div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">الحالة:</div>
                        <div class="detail-value"><span class="status-badge status-${request.status}">${request.status === 'pending' ? 'قيد الانتظار' : request.status === 'approved' ? 'مكتملة' : 'مرفوضة'}</span></div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">الرسوم:</div>
                        <div class="detail-value">${request.fee} SYP</div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">مدة الإنجاز:</div>
                        <div class="detail-value">${request.processing_time}</div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">ملاحظات:</div>
                        <div class="detail-value">${request.notes || 'لا توجد ملاحظات'}</div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">تاريخ الطلب:</div>
                        <div class="detail-value">${new Date(request.created_at).toLocaleDateString('ar-SA')}</div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">آخر تحديث:</div>
                        <div class="detail-value">${new Date(request.updated_at).toLocaleDateString('ar-SA')}</div>
                    </div>
                `;
                openModal('requestDetailsModal');
            }
        }
        
        window.onclick = function(event) { 
            if (event.target.classList.contains('modal')) { 
                event.target.style.display = 'none'; 
            } 
        }
    </script>
</body>
</html>