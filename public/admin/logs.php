<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../lib/permissions.php';


// auth + admin check
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$stmt = $pdo->prepare('SELECT id, discord_id, discord_name FROM users WHERE id = ?');
$stmt->execute([$_SESSION['user_id']]);
$currentUser = $stmt->fetch();

if (!can_view_logs($currentUser, $config)) {
    http_response_code(403);
    exit('Forbidden');
}


$sql = "SELECT l.*, u.discord_name 
        FROM action_logs l
        LEFT JOIN users u ON l.user_id = u.id
        ORDER BY l.created_at DESC
        LIMIT 100";
$logs = $pdo->query($sql)->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <link rel="stylesheet" href="../../assets/master.css">
    <title>Admin - Logs</title>
</head>
<body>
    <h1>Action Logs</h1>
    <table class="master-table">
        <tr>
            <th>Time</th>
            <th>User</th>
            <th>Action</th>
            <th>Target</th>
            <th>Details (raw)</th>
        </tr>
        <?php foreach ($logs as $log): ?>
        <tr>
            <td><?= htmlspecialchars($log['created_at']) ?></td>
            <td><?= htmlspecialchars($log['discord_name'] ?? 'system') ?></td>
            <td><?= htmlspecialchars($log['action_type']) ?></td>
            <td><?= htmlspecialchars($log['target_type']) ?> #<?= (int)$log['target_id'] ?></td>
            <td><code><?= htmlspecialchars($log['details']) ?></code></td>
        </tr>
        <?php endforeach; ?>
    </table>
</body>
<?php include __DIR__ . '/_nav.php'; ?>
</html>
