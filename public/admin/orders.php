<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../lib/permissions.php';
require_once __DIR__ . '/../../lib/logging.php';

// 1) Handle ?lang= and store in session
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

// check if current discord user is admin/staff
$stmt = $pdo->prepare('SELECT id, discord_id, discord_name, avatar_url FROM users WHERE id = ?');
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if (!can_view_orders($user, $config)) {
    http_response_code(403);
    exit('Forbidden');
}

// admin nav check
$isAdminNav = false;
if (isset($_SESSION['user_id'])) {
    $uStmt = $pdo->prepare('SELECT discord_id FROM users WHERE id = ?');
    $uStmt->execute([$_SESSION['user_id']]);
    $uRow = $uStmt->fetch();
    if ($uRow) {
        $isAdminNav = in_array($uRow['discord_id'], $config['ADMIN_DISCORD_IDS'] ?? [], true);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!can_change_order_status($user, $config)) {
        http_response_code(403);
        exit('Forbidden');
    }

    $orderId   = (int)($_POST['order_id'] ?? 0);
    $newStatus = $_POST['status'] ?? '';

    if ($orderId && in_array($newStatus, ['pending', 'completed', 'declined', 'refunded'], true)) {

        // Get old status BEFORE update
        $stmtOld = $pdo->prepare('SELECT status FROM orders WHERE id = ?');
        $stmtOld->execute([$orderId]);
        $old = $stmtOld->fetch();
        $oldStatus = $old['status'] ?? null;

        // Do the update
        $stmt = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
        $stmt->execute([$newStatus, $orderId]);

        // Log with old + new status
        log_action($pdo, $config, $_SESSION['user_id'], 'order_update', 'order', $orderId, [
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
        ]);
    }

    header('Location: orders.php');
    exit;
}

// fetch orders + item + user
$sql = "SELECT o.*, i.title AS item_title, u.discord_name
        FROM orders o
        JOIN items i ON o.item_id = i.id
        JOIN users u ON o.user_id = u.id
        ORDER BY o.created_at DESC
        LIMIT 50";
$rows = $pdo->query($sql)->fetchAll();

// translations
$T = [
    'dashboard'     => $lang === 'ar' ? 'لوحة التحكم' : 'Dashboard',
    'orders_page'   => $lang === 'ar' ? 'الطلبات' : 'Orders',
    'items_page'    => $lang === 'ar' ? 'العناصر' : 'Items',
    'shop'          => $lang === 'ar' ? 'المتجر' : 'Shop',
    'recent_orders' => $lang === 'ar' ? 'أحدث الطلبات' : 'Recent Orders',
    'id'            => $lang === 'ar' ? 'المعرف' : 'ID',
    'user'          => $lang === 'ar' ? 'المستخدم' : 'User',
    'item'          => $lang === 'ar' ? 'العنصر' : 'Item',
    'amount'        => $lang === 'ar' ? 'المبلغ' : 'Amount',
    'status'        => $lang === 'ar' ? 'الحالة' : 'Status',
    'paypal_id'     => $lang === 'ar' ? 'معرف باي بال' : 'PayPal ID',
    'date'          => $lang === 'ar' ? 'التاريخ' : 'Date',
];
?>
<!DOCTYPE html>
<html lang="<?= $lang === 'ar' ? 'ar' : 'en' ?>">
<head>
    <meta charset="utf-8">
    <link rel="stylesheet" href="../../assets/master.css">
    <title>Admin - <?= htmlspecialchars($T['orders_page']) ?></title>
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

        <?php if ($user): ?>
            <span><?= htmlspecialchars($user['discord_name']) ?></span>
            <?php if (!empty($user['avatar_url'])): ?>
                <img src="<?= htmlspecialchars($user['avatar_url']) ?>" alt="Avatar">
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
            <h1><?= htmlspecialchars($T['recent_orders']) ?></h1>
        </div>
    </div>

    <table class="master-table">
        <tr>
            <th><?= htmlspecialchars($T['id']) ?></th>
            <th><?= htmlspecialchars($T['user']) ?></th>
            <th><?= htmlspecialchars($T['item']) ?></th>
            <th><?= htmlspecialchars($T['amount']) ?></th>
            <th><?= htmlspecialchars($T['status']) ?></th>
            <th><?= htmlspecialchars($T['paypal_id']) ?></th>
            <th><?= htmlspecialchars($T['date']) ?></th>
        </tr>
        <?php foreach ($rows as $row): ?>
        <tr>
            <td><?= $row['id'] ?></td>
            <td><?= htmlspecialchars($row['discord_name']) ?></td>
            <td><?= htmlspecialchars($row['item_title']) ?></td>
            <td><?= $row['amount'] ?></td>
            <td>
                <form method="post" style="display:flex; gap:4px; align-items:center;">
                    <input type="hidden" name="order_id" value="<?= $row['id'] ?>">
                    <select name="status">
                        <option value="pending"   <?= $row['status']==='pending'   ? 'selected' : '' ?>>pending</option>
                        <option value="completed" <?= $row['status']==='completed' ? 'selected' : '' ?>>completed</option>
                        <option value="declined"  <?= $row['status']==='declined'  ? 'selected' : '' ?>>declined</option>
                        <option value="refunded"  <?= $row['status']==='refunded'  ? 'selected' : '' ?>>refunded</option>
                    </select>
                    <button type="submit">Save</button>
                </form>
            </td>
            <td><?= htmlspecialchars($row['paypal_order_id']) ?></td>
            <td><?= $row['created_at'] ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>

</body>
</html>
