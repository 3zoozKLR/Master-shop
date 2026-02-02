<?php
// lib/logging.php

function log_action(PDO $pdo, array $config, int $userId = null, string $actionType, string $targetType, int $targetId = null, array $details = []): void
{
    // Save to DB (store details JSON)
    $detailsJson = $details ? json_encode($details, JSON_UNESCAPED_UNICODE) : null;

    $stmt = $pdo->prepare(
        'INSERT INTO action_logs (user_id, action_type, target_type, target_id, details) 
         VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([$userId, $actionType, $targetType, $targetId, $detailsJson]);

    // Find user name for Discord message
    $userName = 'system';
    if ($userId) {
        $u = $pdo->prepare('SELECT discord_name FROM users WHERE id = ?');
        $u->execute([$userId]);
        if ($row = $u->fetch()) {
            $userName = $row['discord_name'];
        }
    }

    // Discord webhook
    $webhooks = $config['WEBHOOKS'] ?? [];
    $url = $webhooks[$actionType] ?? null;
    if (!$url) return;

    // Build nicer content by action type
    $content = "**{$userName}** did `{$actionType}` on `{$targetType}` (ID: {$targetId})";

    if ($actionType === 'order_create' && isset($details['amount'], $details['item_title'])) {
        $content .= "\nItem: **{$details['item_title']}**, Amount: **{$details['amount']}**";
    }

    if ($actionType === 'order_update' && isset($details['old_status'], $details['new_status'])) {
        $content .= "\nStatus: `{$details['old_status']}` → `{$details['new_status']}`";
    }

    if (in_array($actionType, ['item_create','item_update','item_delete','item_hard_delete'], true)
        && isset($details['title'])) {
        $content .= "\nItem: **{$details['title']}**";
    }

    if ($details) {
        $content .= "\n```json\n" . json_encode($details, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n```";
    }

    @file_get_contents($url, false, stream_context_create([
        'http' => [
            'method'  => 'POST',
            'header'  => "Content-Type: application/json",
            'content' => json_encode(['content' => $content]),
        ]
    ]));
}
