<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../lib/permissions.php';

// 1) Handle ?lang= on this page so clicking the button updates the session
if (isset($_GET['lang']) && in_array($_GET['lang'], ['en', 'ar'], true)) {
    $_SESSION['lang'] = $_GET['lang'];
}

// 2) Read language from session
$lang = $_SESSION['lang'] ?? 'en';

// 3) Compute toggle target / label
$nextLang  = $lang === 'ar' ? 'en' : 'ar';
$nextLabel = $lang === 'ar' ? 'ENG' : 'العربية';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$stmt = $pdo->prepare('SELECT id, discord_id, discord_name, avatar_url FROM users WHERE id = ?');
$stmt->execute([$_SESSION['user_id']]);
$currentUser = $stmt->fetch();

if (!can_view_dashboard($currentUser, $config)) {
    http_response_code(403);
    exit('Forbidden');
}

// admin check (same logic as shop.php)
$isAdminNav = false;
if (isset($_SESSION['user_id'])) {
    $uStmt = $pdo->prepare('SELECT discord_id FROM users WHERE id = ?');
    $uStmt->execute([$_SESSION['user_id']]);
    $uRow = $uStmt->fetch();
    if ($uRow) {
        $isAdminNav = in_array($uRow['discord_id'], $config['ADMIN_DISCORD_IDS'] ?? [], true);
    }
}

// total stats
$totalOrders = $pdo->query("SELECT COUNT(*) AS c FROM orders WHERE status='completed'")
                   ->fetch()['c'] ?? 0;
$totalRevenue = $pdo->query("SELECT COALESCE(SUM(amount),0) AS s FROM orders WHERE status='completed'")
                    ->fetch()['s'] ?? 0;

// top items
$sqlTop = "SELECT i.id, i.title, COUNT(o.id) AS num_orders, COALESCE(SUM(o.amount),0) AS revenue
           FROM items i
           LEFT JOIN orders o ON o.item_id = i.id AND o.status='completed'
           GROUP BY i.id, i.title
           ORDER BY num_orders DESC
           LIMIT 5";
$topItems = $pdo->query($sqlTop)->fetchAll();

// recent orders
$sqlRecent = "SELECT o.*, i.title AS item_title, u.discord_name
              FROM orders o
              JOIN items i ON o.item_id = i.id
              JOIN users u ON o.user_id = u.id
              ORDER BY o.created_at DESC
              LIMIT 10";
$recent = $pdo->query($sqlRecent)->fetchAll();

// translations
$T = [
    'dashboard'     => $lang === 'ar' ? 'لوحة التحكم' : 'Dashboard',
    'orders_page'   => $lang === 'ar' ? 'الطلبات' : 'Orders',
    'items_page'    => $lang === 'ar' ? 'العناصر' : 'Items',
    'shop'          => $lang === 'ar' ? 'المتجر' : 'Shop',
    'welcome'       => $lang === 'ar' ? 'مرحباً' : 'Welcome',
    'overview'      => $lang === 'ar' ? 'نظرة عامة على أداء المتجر' : 'Overview of store performance',
    'total_orders'  => $lang === 'ar' ? 'إجمالي الطلبات المكتملة' : 'Total completed orders',
    'total_revenue' => $lang === 'ar' ? 'إجمالي الإيرادات' : 'Total revenue',
    'top_items'     => $lang === 'ar' ? 'أفضل العناصر (حسب الطلبات)' : 'Top items (by orders)',
    'recent_orders' => $lang === 'ar' ? 'أحدث الطلبات' : 'Recent orders',
    'id'            => $lang === 'ar' ? 'المعرف' : 'ID',
    'user'          => $lang === 'ar' ? 'المستخدم' : 'User',
    'item'          => $lang === 'ar' ? 'العنصر' : 'Item',
    'amount'        => $lang === 'ar' ? 'المبلغ' : 'Amount',
    'status'        => $lang === 'ar' ? 'الحالة' : 'Status',
    'date'          => $lang === 'ar' ? 'التاريخ' : 'Date',
    'orders'        => $lang === 'ar' ? 'الطلبات' : 'Orders',
    'revenue'       => $lang === 'ar' ? 'الإيرادات' : 'Revenue',
];
?>
<!DOCTYPE html>
<html lang="<?= $lang === 'ar' ? 'ar' : 'en' ?>">
<head>
    <meta charset="utf-8">
    <title>Admin - <?= htmlspecialchars($T['dashboard']) ?></title>
    <link rel="stylesheet" href="../../assets/master.css">
    <?php if ($lang === 'ar'): ?>
        <style> body { direction: rtl; } </style>
    <?php endif; ?>
</head>
<body>

<div class="master-navbar">
    <div class="master-navbar-left">
        <div class="master-logo-wrap">
            <img src="../../assets/master-logo.png" alt="Master Logo" class="master-logo-img">
        </div>
        <div>
            <div class="master-title"><span>MASTER</span> SHOP</div>
            <div class="master-subtitle">
                ADMIN PANEL
            </div>
        </div>
    </div>

    <div class="master-navbar-links">
        <a href="../../public/shop.php">
            <?= htmlspecialchars($T['shop']) ?>
        </a>
        <?php if ($isAdminNav): ?>
            <a href="dashboard.php"><?= htmlspecialchars($T['dashboard']) ?></a>
            <a href="orders.php"><?= htmlspecialchars($T['orders_page']) ?></a>
            <a href="items.php"><?= htmlspecialchars($T['items_page']) ?></a>
        <?php endif; ?>
    </div>

    <div class="master-user">
        <a href="?lang=<?= $nextLang ?>"
           class="master-link"
           style="margin-right:12px;">
            <?= $nextLabel ?>
        </a>

        <?php if ($currentUser): ?>
            <span><?= htmlspecialchars($currentUser['discord_name']) ?></span>
            <?php if (!empty($currentUser['avatar_url'])): ?>
                <img src="<?= htmlspecialchars($currentUser['avatar_url']) ?>" alt="Avatar">
            <?php endif; ?>
            <a href="../logout.php" class="master-link">
                <?= $lang === 'ar' ? 'تسجيل الخروج' : 'Logout' ?>
            </a>
        <?php endif; ?>
    </div>
</div>

<div class="master-page">

    <div class="master-section-header">
        <div>
            <h1><?= htmlspecialchars($T['dashboard']) ?></h1>
            <p>
                <?= $lang === 'ar'
                    ? $T['welcome'] . '، ' . htmlspecialchars($currentUser['discord_name']) . ' 👋'
                    : $T['welcome'] . ', ' . htmlspecialchars($currentUser['discord_name']) . ' 👋' ?>
            </p>
        </div>
        <div class="master-pill">
            <span class="master-pill-dot"></span>
            <span><?= htmlspecialchars($T['overview']) ?></span>
        </div>
    </div>

    <!-- Stats cards -->
    <div style="display:flex; gap:16px; flex-wrap:wrap; margin-bottom:24px;">
        <div class="card" style="flex:1; min-width:220px;">
            <h3><?= htmlspecialchars($T['total_orders']) ?></h3>
            <p style="font-size:2rem; margin-top:8px;"><?= (int)$totalOrders ?></p>
        </div>
        <div class="card" style="flex:1; min-width:220px;">
            <h3><?= htmlspecialchars($T['total_revenue']) ?></h3>
            <p style="font-size:2rem; margin-top:8px;">$<?= number_format($totalRevenue, 2) ?></p>
        </div>
    </div>

    <!-- Top items -->
    <div style="margin-bottom:24px;">
        <h2><?= htmlspecialchars($T['top_items']) ?></h2>
        <table class="master-table">
            <tr>
                <th><?= htmlspecialchars($T['id']) ?></th>
                <th><?= htmlspecialchars($T['item']) ?></th>
                <th><?= htmlspecialchars($T['orders']) ?></th>
                <th><?= htmlspecialchars($T['revenue']) ?></th>
            </tr>
            <?php foreach ($topItems as $it): ?>
                <tr>
                    <td><?= $it['id'] ?></td>
                    <td><?= htmlspecialchars($it['title']) ?></td>
                    <td><?= $it['num_orders'] ?></td>
                    <td>$<?= number_format($it['revenue'], 2) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>

    <!-- Recent orders -->
    <div>
        <h2><?= htmlspecialchars($T['recent_orders']) ?></h2>
        <table class="master-table">
            <tr>
                <th><?= htmlspecialchars($T['id']) ?></th>
                <th><?= htmlspecialchars($T['user']) ?></th>
                <th><?= htmlspecialchars($T['item']) ?></th>
                <th><?= htmlspecialchars($T['amount']) ?></th>
                <th><?= htmlspecialchars($T['status']) ?></th>
                <th><?= htmlspecialchars($T['date']) ?></th>
            </tr>
            <?php foreach ($recent as $row): ?>
                <tr>
                    <td><?= $row['id'] ?></td>
                    <td><?= htmlspecialchars($row['discord_name']) ?></td>
                    <td><?= htmlspecialchars($row['item_title']) ?></td>
                    <td><?= $row['amount'] ?></td>
                    <td><?= $row['status'] ?></td>
                    <td><?= $row['created_at'] ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>

</div>

</body>
</html>
