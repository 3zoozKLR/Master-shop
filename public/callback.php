<?php
require_once __DIR__ . '/../config/config.php';

if (!isset($_GET['code'])) {
    die('No code received from Discord');
}

$code = $_GET['code'];

try {
    // Exchange code for access token
    $tokenResponse = file_get_contents('https://discord.com/api/oauth2/token', false, stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => [
                'Content-Type: application/x-www-form-urlencoded',
                'Authorization: Basic ' . base64_encode($config['DISCORD_CLIENT_ID'] . ':' . $config['DISCORD_CLIENT_SECRET'])
            ],
            'content' => http_build_query([
                'client_id' => $config['DISCORD_CLIENT_ID'],
                'client_secret' => $config['DISCORD_CLIENT_SECRET'],
                'grant_type' => 'authorization_code',
                'code' => $code,
                'redirect_uri' => $config['DISCORD_REDIRECT_URI'],
                'scope' => 'identify',
            ])
        ]
    ]));

    $tokenData = json_decode($tokenResponse, true);
    $accessToken = $tokenData['access_token'];

    // Get user info
    $userResponse = file_get_contents('https://discord.com/api/users/@me', false, stream_context_create([
        'http' => [
            'header' => "Authorization: Bearer $accessToken"
        ]
    ]));

    $userData = json_decode($userResponse, true);

    $discordId = $userData['id'];
    $discordName = $userData['username'] . '#' . $userData['discriminator'];
    $avatarUrl = $userData['avatar'] 
        ? "https://cdn.discordapp.com/avatars/{$discordId}/{$userData['avatar']}.png"
        : "https://cdn.discordapp.com/embed/avatars/0.png";

    // Upsert user into DB
    $stmt = $pdo->prepare('INSERT INTO users (discord_id, discord_name, avatar_url) VALUES (?, ?, ?) 
                           ON DUPLICATE KEY UPDATE discord_name = ?, avatar_url = ?');
    $stmt->execute([$discordId, $discordName, $avatarUrl, $discordName, $avatarUrl]);

    // Get user ID and save in session
    $userIdStmt = $pdo->prepare('SELECT id FROM users WHERE discord_id = ?');
    $userIdStmt->execute([$discordId]);
    $userRow = $userIdStmt->fetch();
    $_SESSION['user_id'] = $userRow['id'];

    header('Location: shop.php');
    exit;


} catch (Exception $e) {
    die('Login failed: ' . htmlspecialchars($e->getMessage()));
}
?>
