<?php
require_once __DIR__ . '/../config/config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$lang = $_SESSION['lang'] ?? 'en';
$nextLang  = $lang === 'ar' ? 'en' : 'ar';
$nextLabel = $lang === 'ar' ? 'ENG' : 'العربية';

$stmt = $pdo->prepare('SELECT id, discord_name, avatar_url FROM users WHERE id = ?');
$stmt->execute([$_SESSION['user_id']]);
$currentUser = $stmt->fetch();

// fetch this user’s orders
$sql = "SELECT o.*, i.title AS item_title
        FROM orders o
        JOIN items i ON o.item_id = i.id
        WHERE o.user_id = ?
        ORDER BY o.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$_SESSION['user_id']]);
$orders = $stmt->fetchAll();

$Ttitle   = $lang === 'ar' ? 'طلباتي' : 'My orders';
$Titem    = $lang === 'ar' ? 'العنصر' : 'Item';
$Tamount  = $lang === 'ar' ? 'المبلغ' : 'Amount';
$Tstatus  = $lang === 'ar' ? 'الحالة' : 'Status';
$Tdate    = $lang === 'ar' ? 'التاريخ' : 'Date';
$Tshop    = $lang === 'ar' ? 'المتجر' : 'Shop';
?>
<!DOCTYPE html>
<html lang="<?= $lang === 'ar' ? 'ar' : 'en' ?>">
<head>
    <meta charset="utf-8">
    <title><?= htmlspecialchars($Ttitle) ?></title>
    <link rel="stylesheet" href="../assets/master.css">
    <?php if ($lang === 'ar'): ?>
        <style> body { direction: rtl; } </style>
    <?php endif; ?>
</head>
<body>

<div class="master-navbar">
    <div class="master-navbar-left">
        <div class="master-logo-wrap">
            <img src="../assets/master-logo.png" class="master-logo-img" alt="">
        </div>
        <div>
            <div class="master-title"><span>MASTER</span> SHOP</div>
        </div>
    </div>

    <div class="master-navbar-links">
        <a href="shop.php"><?= htmlspecialchars($Tshop) ?></a>
        <a href="my_orders.php"><?= htmlspecialchars($Ttitle) ?></a>
    </div>

    <div class="master-user">
        <a href="?lang=<?= $nextLang ?>" class="master-link" style="margin-right:12px;">
            <?= $nextLabel ?>
        </a>
        <?php if ($currentUser): ?>
            <span><?= htmlspecialchars($currentUser['discord_name']) ?></span>
            <?php if (!empty($currentUser['avatar_url'])): ?>
                <img src="<?= htmlspecialchars($currentUser['avatar_url']) ?>" alt="Avatar">
            <?php endif; ?>
            <a href="logout.php" class="master-link">
                <?= $lang === 'ar' ? 'تسجيل الخروج' : 'Logout' ?>
            </a>
        <?php endif; ?>
    </div>
</div>

<div class="master-page">
    <h1><?= htmlspecialchars($Ttitle) ?></h1>

    <table class="master-table">
        <tr>
            <th>ID</th>
            <th><?= htmlspecialchars($Titem) ?></th>
            <th><?= htmlspecialchars($Tamount) ?></th>
            <th><?= htmlspecialchars($Tstatus) ?></th>
            <th><?= htmlspecialchars($Tdate) ?></th>
        </tr>
        <?php foreach ($orders as $o): ?>
            <tr>
                <td><?= $o['id'] ?></td>
                <td><?= htmlspecialchars($o['item_title']) ?></td>
                <td><?= $o['amount'] ?></td>
                <td><?= htmlspecialchars($o['status']) ?></td>
                <td><?= $o['created_at'] ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
</div>

</body>
</html>
