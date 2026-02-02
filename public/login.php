<?php
require_once __DIR__ . '/../config/config.php';

$authUrl = 'https://discord.com/api/oauth2/authorize?client_id='
    . urlencode($config['DISCORD_CLIENT_ID'])
    . '&redirect_uri=' . urlencode($config['DISCORD_REDIRECT_URI'])
    . '&response_type=code&scope=identify';

header('Location: ' . $authUrl);
exit;
