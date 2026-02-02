<?php
require_once __DIR__ . '/../config/config.php';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Shop Test</title>
    <style>
        body { font-family: Arial; max-width: 800px; margin: 50px auto; }
        .success { color: green; background: #d4edda; padding: 10px; border: 1px solid #c3e6cb; }
        .error { color: red; background: #f8d7da; padding: 10px; border: 1px solid #f5c6cb; }
    </style>
</head>
<body>
    <h1>Shop Setup Test</h1>
    
    <?php if (isset($_SESSION['user_id'])): ?>
        <div class="success">✅ Logged in (we will add Discord later)</div>
    <?php else: ?>
        <div class="success">✅ Config and DB working!</div>
    <?php endif; ?>
    
    <h2>Config keys loaded:</h2>
    <ul>
        <li>DISCORD_CLIENT_ID: <?= htmlspecialchars($config['DISCORD_CLIENT_ID'] ?? 'NOT SET') ?></li>
        <li>PAYPAL_CLIENT_ID: <?= htmlspecialchars($config['PAYPAL_CLIENT_ID'] ?? 'NOT SET') ?></li>
        <li>Admin IDs: <?= implode(', ', $config['ADMIN_DISCORD_IDS'] ?? []) ?></li>
    </ul>
    
    <h2>DB test:</h2>
    <?php
    try {
        $stmt = $pdo->query('SELECT COUNT(*) as c FROM users');
        $count = $stmt->fetch()['c'];
        echo "<div class='success'>✅ DB connected. Users table has $count rows.</div>";
    } catch (Exception $e) {
        echo "<div class='error'>❌ DB error: " . htmlspecialchars($e->getMessage()) . "</div>";
    }
    ?>
    
    <p><a href="login.php">Login (next page)</a></p>
</body>
</html>
