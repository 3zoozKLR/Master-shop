<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/config.php';

if (isset($_GET['lang']) && in_array($_GET['lang'], ['en','ar'], true)) {
    $_SESSION['lang'] = $_GET['lang'];
}
$lang = $_SESSION['lang'] ?? 'en';

$nextLang  = $lang === 'ar' ? 'en' : 'ar';
$nextLabel = $lang === 'ar' ? 'ENG' : 'العربية';




// Language switch via session
if (isset($_GET['lang']) && in_array($_GET['lang'], ['en','ar'], true)) {
    $_SESSION['lang'] = $_GET['lang'];
}
$lang = $_SESSION['lang'] ?? 'en';

// Category labels (EN/AR)
$categories = [
    'cars'        => $lang === 'ar' ? 'المركبات'           : 'Cars',
    'real_estate' => $lang === 'ar' ? 'العقارات'           : 'Real estate',
    'petrol'      => $lang === 'ar' ? 'المحطات'            : 'Petrol stations',
    'characters'  => $lang === 'ar' ? 'الشخصيات الخاصة'     : 'Characters',
];

// Current category from URL
$currentCategory = $_GET['category'] ?? 'cars';
if (!isset($categories[$currentCategory])) {
    $currentCategory = 'cars';
}

?>
<!DOCTYPE html>
<html lang="<?= $lang === 'ar' ? 'ar' : 'en' ?>">
<head>
    <title>Master Shop</title>
    <script src="https://www.paypal.com/sdk/js?client-id=<?= urlencode($config['PAYPAL_CLIENT_ID']) ?>&currency=USD&intent=capture"></script>
    <link rel="stylesheet" href="../assets/master.css">
    <?php if ($lang === 'ar'): ?>
        <style>
            body { direction: rtl; }
        </style>
    <?php endif; ?>
</head>
<body>
<div class="master-navbar">
    <div class="master-navbar-left">
        <div class="master-logo-wrap">
            <img src="../assets/master-logo.png" alt="Master Logo" class="master-logo-img">
        </div>
        <div>
            <div class="master-title"><span>MASTER</span> SHOP</div>
            <div class="master-subtitle">
                DIGITAL STORE PANEL
            </div>
        </div>
    </div>

    <div class="master-navbar-links">
        <a href="shop.php?category=<?= urlencode($currentCategory) ?>">
            <?= $lang === 'ar' ? 'المتجر' : 'Shop' ?>
        </a>
        <?php
        $isAdminNav = false;
        if (isset($_SESSION['user_id'])) {
            $uStmt = $pdo->prepare('SELECT discord_id FROM users WHERE id = ?');
            $uStmt->execute([$_SESSION['user_id']]);
            $uRow = $uStmt->fetch();
            if ($uRow) {
                $isAdminNav = in_array($uRow['discord_id'], $config['ADMIN_DISCORD_IDS'] ?? [], true);
            }
        }

        $dashLabel   = $lang === 'ar' ? 'لوحة التحكم' : 'Dashboard';
        $ordersLabel = $lang === 'ar' ? 'الطلبات'     : 'Orders';
        $itemsLabel  = $lang === 'ar' ? 'العناصر'     : 'Items';

        if ($isAdminNav):
        ?>
            <a href="admin/dashboard.php"><?= htmlspecialchars($dashLabel) ?></a>
            <a href="admin/orders.php"><?= htmlspecialchars($ordersLabel) ?></a>
            <a href="admin/items.php"><?= htmlspecialchars($itemsLabel) ?></a>
        <?php endif; ?>
    </div>

    <div class="master-user">
        <a href="?lang=<?= $nextLang ?>&category=<?= urlencode($currentCategory) ?>"
           class="master-link"
           style="margin-right:12px;">
            <?= $nextLabel ?>
        </a>

        <?php if (isset($_SESSION['user_id'])): ?>
            <?php
            $userStmt = $pdo->prepare('SELECT discord_name, avatar_url FROM users WHERE id = ?');
            $userStmt->execute([$_SESSION['user_id']]);
            $user = $userStmt->fetch();
            ?>
            <span><?= htmlspecialchars($user['discord_name']) ?></span>
            <img src="<?= htmlspecialchars($user['avatar_url']) ?>" alt="Avatar">
            <a href="logout.php" class="master-link"><?= $lang === 'ar' ? 'تسجيل الخروج' : 'Logout' ?></a>
        <?php else: ?>
            <a href="login.php" class="master-link"><?= $lang === 'ar' ? 'تسجيل الدخول عبر ديسكورد' : 'Login with Discord' ?></a>
        <?php endif; ?>
    </div>
</div>

<div class="master-page">
    <div class="master-section-header">
        <div>
            <h1><?= $lang === 'ar' ? 'المتجر' : 'Store' ?></h1>
            <p>
                <?= $lang === 'ar'
                    ? 'اختر قسمًا لعرض العناصر والدفع عبر باي بال.'
                    : 'Choose a category to view items and pay with PayPal.' ?>
            </p>
        </div>
        <div class="master-pill">
            <span class="master-pill-dot"></span>
            <span><?= $lang === 'ar' ? 'مدفوعات آمنة' : 'Secure payments' ?></span>
        </div>
    </div>

    <!-- Category bar -->
    <div style="margin-bottom:16px; display:flex; gap:8px; flex-wrap:wrap;">
        <?php foreach ($categories as $key => $label): ?>
            <?php
            $isActive = ($key === $currentCategory);
            ?>
            <a href="shop.php?category=<?= $key ?>&lang=<?= $lang ?>"
               class="master-link"
               style="padding:6px 12px; border-radius:999px;
                      border:1px solid <?= $isActive ? 'var(--accent-strong)' : 'rgba(255,255,255,0.12)' ?>;
                      background: <?= $isActive ? 'rgba(124,77,255,0.18)' : 'transparent' ?>;">
                <?= htmlspecialchars($label) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="items-grid">
        <?php
        $stmt = $pdo->prepare('SELECT * FROM items WHERE active=1 AND category=? ORDER BY created_at DESC');
        $stmt->execute([$currentCategory]);
        $items = $stmt->fetchAll();
        foreach ($items as $item):
        ?>
        <div class="item-card">
            <div class="item-image-wrapper">
                <img src="<?= htmlspecialchars($item['image_url']) ?>" class="item-image" alt="<?= htmlspecialchars($item['title']) ?>">
                <div class="item-tag">MASTER</div>
            </div>
            <div class="item-box">
                <div class="item-title"><?= htmlspecialchars($item['title']) ?></div>
                <p class="item-description"><?= nl2br(htmlspecialchars($item['description'])) ?></p>
                <div class="item-footer">
                    <div class="item-price">$<?= number_format($item['price'], 2) ?></div>
                </div>
                <div class="paypal-slot" id="paypal-button-<?= $item['id'] ?>"></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
<?php
$stmtItems = $pdo->prepare('SELECT id, price FROM items WHERE active=1 AND category=? ORDER BY created_at DESC');
$stmtItems->execute([$currentCategory]);
while ($item = $stmtItems->fetch()):
?>
  paypal.Buttons({
    style: {
      layout: 'vertical',
      color:  'gold',
      shape:  'rect',
      label:  'paypal'
    },
    createOrder: function (data, actions) {
      return actions.order.create({
        purchase_units: [{
          amount: { value: '<?= $item['price'] ?>' }
        }]
      });
    },
    onApprove: function (data, actions) {
      return actions.order.capture().then(function (details) {
        return fetch('paypal-complete.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            orderID: data.orderID,
            itemId: <?= $item['id'] ?>,
            amount: '<?= $item['price'] ?>'
          })
        }).then(function (res) {
          if (res.ok) {
            alert('Purchase logged for ' + details.payer.name.given_name);
            location.reload();
          } else {
            alert('Paid, but logging failed (check server).');
          }
        });
      });
    },
    onError: function (err) {
      console.error('PayPal error:', err);
      alert('PayPal error, check console.');
    }
  }).render('#paypal-button-<?= $item['id'] ?>');
<?php endwhile; ?>
});
</script>

<div style="margin-top:40px; padding:16px 0; border-top:1px solid rgba(255,255,255,0.08); text-align:center; font-size:0.9rem; opacity:0.85;">
    <div>
        <?= $lang === 'ar'
            ? 'جميع حقوقك محفوظة في متجر ماستر'
            : 'All your rights are preserved in Master Shop' ?>
    </div>
    <div style="margin-top:6px;">
        <a href="https://discord.gg/rm0"
           target="_blank"
           rel="noopener"
           class="master-link">
            <?= $lang === 'ar' ? 'دخول سيرفر الديسكورد' : 'Join our Discord server' ?>
        </a>
    </div> 
</div>


</body>
</html>
