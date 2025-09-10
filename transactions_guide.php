<?php
require_once __DIR__ . '/db_config.php';
global $pdo;


if (!isset($pdo)) {
    die("فشل في الاتصال بقاعدة البيانات");
}


session_start();
if (isset($_GET['lang']) && in_array($_GET['lang'], ['ar', 'en'])) {
    $_SESSION['lang'] = $_GET['lang'];
}
$lang = $_SESSION['lang'] ?? 'ar';


$translations = [
    'ar' => [
        'title' => 'دليل المعاملات - منصة الأحوال الشخصية',
        'platform_name' => 'منصة إنجاز المعاملات',
        'home' => 'العودة للرئيسية',
        'dashboard' => 'لوحة التحكم',
        'guide_title' => 'دليل المعاملات الإلكترونية',
        'guide_subtitle' => 'كل ما تحتاج معرفته عن معاملات الأحوال الشخصية للمغتربين',
        'add_transaction' => 'إضافة معاملة جديدة',
        'required_docs' => 'الأوراق المطلوبة:',
        'edit' => 'تعديل',
        'delete' => 'حذف',
        'delete_confirm' => 'هل أنت متأكد من حذف هذه المعاملة؟',
        'fee' => 'رسوم:',
        'switch_lang' => 'English',
        'dir' => 'rtl'
    ],
    'en' => [
        'title' => 'Transactions Guide - Personal Status Platform',
        'platform_name' => 'Transactions Platform',
        'home' => 'Back to Home',
        'dashboard' => 'Dashboard',
        'guide_title' => 'Electronic Transactions Guide',
        'guide_subtitle' => 'Everything you need to know about personal status transactions for expatriates',
        'add_transaction' => 'Add New Transaction',
        'required_docs' => 'Required Documents:',
        'edit' => 'Edit',
        'delete' => 'Delete',
        'delete_confirm' => 'Are you sure you want to delete this transaction?',
        'fee' => 'Fee:',
        'switch_lang' => 'العربية',
        'dir' => 'ltr'
    ]
];

try {
   
    $stmt = $pdo->query("SELECT * FROM transactions ORDER BY category, title");
    $transactions = $stmt->fetchAll();
    
    
    $categorized = [];
    foreach ($transactions as $transaction) {
        $categorized[$transaction['category']][] = $transaction;
    }
    
} catch (PDOException $e) {
    die("حدث خطأ في جلب البيانات: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="<?= $lang ?>" dir="<?= $translations[$lang]['dir'] ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $translations[$lang]['title'] ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        :root {
            --primary-color: #1a3a6e;
            --secondary-color: #e8b417;
            --light-color: #f8f9fa;
            --dark-color: #343a40;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            background-color: #f5f5f5;
            margin: 0;
            padding: 0;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .header {
            background: linear-gradient(rgba(26, 58, 110, 0.9), rgba(26, 58, 110, 0.9));
            color: white;
            padding: 3rem 0;
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .header h1 {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }
        
        .lang-switcher {
            margin-left: 15px;
            background: var(--secondary-color);
            color: var(--primary-color);
            border: none;
            padding: 5px 10px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
        }
        
        .lang-switcher:hover {
            opacity: 0.9;
        }

.navbar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1rem 2rem;
  background-color: #ffffff;
  box-shadow: 0 2px 6px rgba(0,0,0,0.1);
}

    </style>
</head>
<body>
    
    <nav class="navbar">
        <div class="nav-links">
            <span class="brand"><?= $translations[$lang]['platform_name'] ?></span>
            <a href="?lang=<?= $lang === 'ar' ? 'en' : 'ar' ?>" class="lang-switcher">
                <?= $translations[$lang]['switch_lang'] ?>
            </a>
        </div>
        <div class="nav-links">
            <a href="index.php" class="btn"><?= $translations[$lang]['home'] ?></a>
            <?php if (isset($_SESSION['admin'])): ?>
                <a href="admin/dashboard.php" class="btn"><?= $translations[$lang]['dashboard'] ?></a>
            <?php endif; ?>
        </div>
    </nav>

   
    <div class="header">
        <div class="container">
            <h1><i class="fas fa-book-open"></i> <?= $translations[$lang]['guide_title'] ?></h1>
            <p><?= $translations[$lang]['guide_subtitle'] ?></p>
        </div>
    </div>

    <div class="container">
        <?php if (isset($_SESSION['admin'])): ?>
            <a href="admin/add_transaction.php" class="btn btn-add"><i class="fas fa-plus"></i> <?= $translations[$lang]['add_transaction'] ?></a>
        <?php endif; ?>

        <?php foreach ($categorized as $category => $items): ?>
            <div class="category">
                <div class="category-header">
                    <i class="fas fa-folder"></i>
                    <h2><?= htmlspecialchars($category) ?></h2>
                </div>
                
                <ul class="transactions-list">
                    <?php foreach ($items as $item): ?>
                        <li class="transaction-item">
                            <div class="transaction-title">
                                <span><?= htmlspecialchars($item['title']) ?></span>
                                <?php if (!empty($item['fee'])): ?>
                                    <span style="color: var(--secondary-color); font-weight: bold;">
                                        <?= $translations[$lang]['fee'] ?> <?= htmlspecialchars($item['fee']) ?> SYP
                                    </span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="transaction-desc">
                                <?= nl2br(htmlspecialchars($item['description'])) ?>
                            </div>
                            
                            <?php if (!empty($item['required_docs'])): ?>
                                <div class="required-docs">
                                    <h4><i class="fas fa-file-alt"></i> <?= $translations[$lang]['required_docs'] ?></h4>
                                    <ul class="docs-list">
                                        <?php $docs = explode("\n", $item['required_docs']); ?>
                                        <?php foreach ($docs as $doc): ?>
                                            <?php if (!empty(trim($doc))): ?>
                                                <li><?= htmlspecialchars(trim($doc)) ?></li>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (isset($_SESSION['admin'])): ?>
                                <div class="admin-actions">
                                    <a href="admin/edit_transaction.php?id=<?= $item['id'] ?>" class="btn btn-edit">
                                        <i class="fas fa-edit"></i> <?= $translations[$lang]['edit'] ?>
                                    </a>
                                    <a href="admin/delete_transaction.php?id=<?= $item['id'] ?>" class="btn btn-delete" onclick="return confirm('<?= $translations[$lang]['delete_confirm'] ?>')">
                                        <i class="fas fa-trash"></i> <?= $translations[$lang]['delete'] ?>
                                    </a>
                                </div>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endforeach; ?>
    </div>
</body>
</html>