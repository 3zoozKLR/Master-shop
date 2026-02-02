<?php

function is_admin(array $user, array $config): bool {
    return in_array($user['discord_id'], $config['ADMIN_DISCORD_IDS'] ?? [], true);
}

function is_staff(array $user, array $config): bool {
    // admins are also staff
    if (is_admin($user, $config)) return true;
    return in_array($user['discord_id'], $config['STAFF_DISCORD_IDS'] ?? [], true);
}

function can_manage_items(array $user, array $config): bool {
    // only admins can create/edit/delete items
    return is_admin($user, $config);
}

function can_view_orders(array $user, array $config): bool {
    // admins + staff
    return is_staff($user, $config);
}

function can_change_order_status(array $user, array $config): bool {
    // maybe only admins can change status; adjust if you want staff too
    return is_admin($user, $config);
}

function can_view_logs(array $user, array $config): bool {
    // admins + staff
    return is_staff($user, $config);
}

function can_view_dashboard(array $user, array $config): bool {
    return is_staff($user, $config);
}
