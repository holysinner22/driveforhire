<?php
/**
 * Notifications API
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

Auth::requireLogin();

$action = get('action', 'list');
$userId = Auth::id();

switch ($action) {
    case 'mark_read':
        $id = Security::sanitizeInt(get('id'));
        if ($id) db()->execute("UPDATE notifications SET is_read=1, read_at=NOW() WHERE id=? AND user_id=?", [$id, $userId]);
        Security::jsonResponse(['success' => true]);
        break;

    case 'mark_all':
        db()->execute("UPDATE notifications SET is_read=1, read_at=NOW() WHERE user_id=?", [$userId]);
        Security::jsonResponse(['success' => true]);
        break;

    case 'count':
        $count = Notification::getUnreadCount($userId);
        Security::jsonResponse(['success' => true, 'count' => $count]);
        break;

    case 'list':
    default:
        $page  = max(1, (int)get('page', 1));
        $notifs = db()->paginate(
            "SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC",
            [$userId], $page, 15
        );
        Security::jsonResponse(['success' => true, 'data' => $notifs]);
}
