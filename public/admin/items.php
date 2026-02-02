<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../lib/logging.php';
require_once __DIR__ . '/../../lib/permissions.php';


// language from session
if (isset($_GET['lang']) && in_array($_GET['lang'], ['en', 'ar'], true)) {
    $_SESSION['lang'] = $_GET['lang'];
}

$lang = $_SESSION['lang'] ?? 'en';
$nextLang  = $lang === 'ar' ? 'en' : 'ar';
$nextLabel = $lang === 'ar' ? 'ENG' : 'العربية';


// auth + admin check
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$stmt = $pdo->prepare('SELECT id, discord_id, discord_name, avatar_url FROM users WHERE id = ?');
$stmt->execute([$_SESSION['user_id']]);
$currentUser = $stmt->fetch();

if (!can_manage_items($currentUser, $config)) {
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


// handle form actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $title    = trim($_POST['title'] ?? '');
        $desc     = trim($_POST['description'] ?? '');
        $img      = trim($_POST['image_url'] ?? '');
        $price    = (float)($_POST['price'] ?? 0);
        $category = $_POST['category'] ?? 'cars';

        $stmt = $pdo->prepare(
            'INSERT INTO items (title, description, image_url, price, category, created_by_user_id) 
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$title, $desc, $img, $price, $category, $currentUser['id']]);
        $itemId = (int)$pdo->lastInsertId();

        log_action($pdo, $config, $currentUser['id'], 'item_create', 'item', $itemId, [
            'title'    => $title,
            'price'    => $price,
            'category' => $category,
        ]);

        header('Location: items.php');
        exit;
    }

    if ($action === 'update') {
        $id       = (int)$_POST['id'];
        $title    = trim($_POST['title'] ?? '');
        $desc     = trim($_POST['description'] ?? '');
        $img      = trim($_POST['image_url'] ?? '');
        $price    = (float)($_POST['price'] ?? 0);
        $active   = isset($_POST['active']) ? 1 : 0;
        $category = $_POST['category'] ?? 'cars';

        // fetch old values
        $oldStmt = $pdo->prepare('SELECT title, price, description, category FROM items WHERE id = ?');
        $oldStmt->execute([$id]);
        $old = $oldStmt->fetch() ?: ['title' => null, 'price' => null, 'description' => null, 'category' => null];

        $stmt = $pdo->prepare(
            'UPDATE items 
             SET title = ?, description = ?, image_url = ?, price = ?, category = ?, active = ? 
             WHERE id = ?'
        );
        $stmt->execute([$title, $desc, $img, $price, $category, $active, $id]);

        log_action($pdo, $config, $currentUser['id'], 'item_update', 'item', $id, [
            'title'        => $title,
            'old_price'    => $old['price'],
            'new_price'    => $price,
            'old_desc'     => $old['description'],
            'new_desc'     => $desc,
            'old_category' => $old['category'],
            'new_category' => $category,
        ]);

        header('Location: items.php');
        exit;
    }

    if ($action === 'delete') {
        // soft delete (deactivate)
        $id = (int)$_POST['id'];

        // get title for log
        $t = $pdo->prepare('SELECT title FROM items WHERE id = ?');
        $t->execute([$id]);
        $titleRow = $t->fetch();
        $title = $titleRow['title'] ?? 'Unknown';

        $stmt = $pdo->prepare('UPDATE items SET active = 0 WHERE id = ?');
        $stmt->execute([$id]);

        log_action($pdo, $config, $currentUser['id'], 'item_delete', 'item', $id, [
            'title' => $title,
        ]);

        header('Location: items.php');
        exit;
    }

    if ($action === 'hard_delete') {
        $id = (int)$_POST['id'];

        // block ONLY if there are pending orders for this item
        $stmt = $pdo->prepare("SELECT COUNT(*) AS c FROM orders WHERE item_id = ? AND status = 'pending'");
        $stmt->execute([$id]);
        $pendingCount = (int)($stmt->fetch()['c'] ?? 0);

        if ($pendingCount > 0) {
            // cannot hard delete if there are pending orders
            header('Location: items.php');
            exit;
        }

        // get title for log before delete
        $t = $pdo->prepare('SELECT title FROM items WHERE id = ?');
        $t->execute([$id]);
        $titleRow = $t->fetch();
        $title = $titleRow['title'] ?? 'Unknown';

        $stmt = $pdo->prepare('DELETE FROM items WHERE id = ?');
        $stmt->execute([$id]);

        log_action($pdo, $config, $currentUser['id'], 'item_hard_delete', 'item', $id, [
            'title' => $title,
        ]);

        header('Location: items.php');
        exit;
    }
}

// list items with pending_order_count
$sql = "SELECT i.*, 
               (SELECT COUNT(*) FROM orders o WHERE o.item_id = i.id AND o.status = 'pending') AS pending_order_count
        FROM items i
        ORDER BY i.created_at DESC";
$items = $pdo->query($sql)->fetchAll();

// labels
$shopLabel   = $lang === 'ar' ? 'المتجر' : 'Shop';
$dashLabel   = $lang === 'ar' ? 'لوحة التحكم' : 'Dashboard';
$ordersLabel = $lang === 'ar' ? 'الطلبات' : 'Orders';
$itemsLabel  = $lang === 'ar' ? 'العناصر' : 'Items';
$manageItems = $lang === 'ar' ? 'إدارة العناصر' : 'Manage Items';
$addNewItem  = $lang === 'ar' ? 'إضافة عنصر جديد' : 'Add new item';
$existing    = $lang === 'ar' ? 'العناصر الحالية' : 'Existing items';
?>
<!DOCTYPE html>
<html lang="<?= $lang === 'ar' ? 'ar' : 'en' ?>">
<head>
    <meta charset="utf-8">
    <link rel="stylesheet" href="../../assets/master.css">
    <title>Admin - <?= htmlspecialchars($itemsLabel) ?></title>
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
            <?= htmlspecialchars($shopLabel) ?>
        </a>
        <?php if ($isAdminNav): ?>
            <a href="dashboard.php"><?= htmlspecialchars($dashLabel) ?></a>
            <a href="orders.php"><?= htmlspecialchars($ordersLabel) ?></a>
            <a href="items.php"><?= htmlspecialchars($itemsLabel) ?></a>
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
    <h1><?= htmlspecialchars($manageItems) ?></h1>

    <h2><?= htmlspecialchars($addNewItem) ?></h2>

    <div class="card" style="max-width:720px; margin-bottom:24px;">
        <form method="post" style="display:flex; flex-direction:column; gap:16px; padding:8px 0;">
            <input type="hidden" name="action" value="create">

            <div style="display:flex; gap:16px; flex-wrap:wrap;">
                <div style="flex:1; min-width:220px;">
                    <label style="display:block; font-size:0.9rem; opacity:0.8; margin-bottom:4px;">
                        <?= $lang === 'ar' ? 'العنوان' : 'Title' ?>
                    </label>
                    <input type="text" name="title" required
                           class="master-input"
                           style="width:100%;">
                </div>

                <div style="flex:1; min-width:220px;">
                    <label style="display:block; font-size:0.9rem; opacity:0.8; margin-bottom:4px;">
                        <?= $lang === 'ar' ? 'السعر (دولار)' : 'Price (USD)' ?>
                    </label>
                    <input type="number" step="0.01" min="0" name="price" required
                           class="master-input"
                           style="width:100%;">
                </div>
            </div>

            <div style="display:flex; gap:16px; flex-wrap:wrap;">
                <div style="flex:1; min-width:220px;">
                    <label style="display:block; font-size:0.9rem; opacity:0.8; margin-bottom:4px;">
                        <?= $lang === 'ar' ? 'رابط الصورة' : 'Image URL' ?>
                    </label>
                    <input type="text" name="image_url"
                           class="master-input"
                           style="width:100%;">
                </div>

                <div style="flex:1; min-width:220px;">
                    <label style="display:block; font-size:0.9rem; opacity:0.8; margin-bottom:4px;">
                        <?= $lang === 'ar' ? 'القسم' : 'Category' ?>
                    </label>
                    <select name="category" class="master-input" style="width:100%;">
                        <option value="cars">Cars / المركبات</option>
                        <option value="real_estate">Real estate / العقارات</option>
                        <option value="petrol">Petrol stations / المحطات</option>
                        <option value="characters">Characters / الشخصيات الخاصة</option>
                    </select>
                </div>
            </div>

            <div>
                <label style="display:block; font-size:0.9rem; opacity:0.8; margin-bottom:4px;">
                    <?= $lang === 'ar' ? 'الوصف' : 'Description' ?>
                </label>
                <textarea name="description" rows="4"
                          class="master-input"
                          style="width:100%; resize:vertical;"></textarea>
            </div>

            <div style="display:flex; justify-content:flex-end; margin-top:8px;">
                <button type="submit" class="master-button">
                    <?= $lang === 'ar' ? 'إنشاء العنصر' : 'Create item' ?>
                </button>
            </div>
        </form>
    </div>

    <h2><?= htmlspecialchars($existing) ?></h2>
    <table class="master-table">
        <tr>
            <th>ID</th>
            <th>Preview</th>
            <th>Data</th>
            <th>Actions</th>
        </tr>
        <?php foreach ($items as $item): ?>
        <tr>
            <td><?= $item['id'] ?></td>
            <td>
                <?php if ($item['image_url']): ?>
                    <img src="<?= htmlspecialchars($item['image_url']) ?>" style="width:100px;height:70px;object-fit:cover;">
                <?php endif; ?>
            </td>
            <td>
                <form method="post">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="id" value="<?= $item['id'] ?>">
                    <p>Title: <input type="text" name="title" value="<?= htmlspecialchars($item['title']) ?>"></p>
                    <p>Description:<br>
                        <textarea name="description" rows="3"><?= htmlspecialchars($item['description']) ?></textarea>
                    </p>
                    <p>Image URL: <input type="text" name="image_url" value="<?= htmlspecialchars($item['image_url']) ?>"></p>
                    <p>Price: <input type="text" name="price" value="<?= $item['price'] ?>"></p>
                    <p>Category:
                        <select name="category">
                            <option value="cars"        <?= $item['category']==='cars' ? 'selected' : '' ?>>Cars / المركبات</option>
                            <option value="real_estate" <?= $item['category']==='real_estate' ? 'selected' : '' ?>>Real estate / العقارات</option>
                            <option value="petrol"      <?= $item['category']==='petrol' ? 'selected' : '' ?>>Petrol stations / المحطات</option>
                            <option value="characters"  <?= $item['category']==='characters' ? 'selected' : '' ?>>Characters / الشخصيات الخاصة</option>
                        </select>
                    </p>
                    <p>
                        <label>
                            <input type="checkbox" name="active" <?= $item['active'] ? 'checked' : '' ?>> Active
                        </label>
                    </p>
                    <p><button type="submit">Save</button></p>
                </form>
            </td>
            <td>
                <!-- Soft delete (deactivate) -->
                <form method="post" onsubmit="return confirm('Deactivate this item? It will be hidden from shop but kept in DB.');">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= $item['id'] ?>">
                    <button type="submit">Deactivate</button>
                </form>

                <?php if ((int)$item['pending_order_count'] === 0): ?>
                    <!-- Hard delete (only if no pending orders) -->
                    <form method="post" onsubmit="return confirm('PERMANENTLY delete this item? This cannot be undone.');" style="margin-top:5px;">
                        <input type="hidden" name="action" value="hard_delete">
                        <input type="hidden" name="id" value="<?= $item['id'] ?>">
                        <button type="submit" style="color:red;">Hard Delete</button>
                    </form>
                <?php else: ?>
                    <div style="color:#888;font-size:12px;margin-top:5px;">
                        Cannot hard-delete (has <?= (int)$item['pending_order_count'] ?> pending orders)
                    </div>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>

</body>
</html>
