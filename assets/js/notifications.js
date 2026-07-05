/**
 * DriveForHire — Real-time Notification Polling
 */
(function() {
    const POLL_INTERVAL = 30000; // 30 seconds
    let lastCount = 0;

    async function pollNotifications() {
        try {
            const response = await fetch('/api/notifications.php?action=count', {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await response.json();
            if (data.success) {
                const count = data.count;
                // Update all badge elements
                document.querySelectorAll('[id*="notifBell"] .badge, .notif-badge').forEach(badge => {
                    if (count > 0) {
                        badge.textContent = count > 9 ? '9+' : count;
                        badge.style.display = '';
                    } else {
                        badge.style.display = 'none';
                    }
                });
                // Show browser notification if count increased
                if (count > lastCount && lastCount > 0 && 'Notification' in window && Notification.permission === 'granted') {
                    new Notification('DriveForHire', {
                        body: `You have ${count} new notification${count > 1 ? 's' : ''}`,
                        icon: '/assets/images/favicon.ico'
                    });
                }
                lastCount = count;
            }
        } catch (e) {
            // Fail silently
        }
    }

    // Request notification permission on first visit
    if ('Notification' in window && Notification.permission === 'default') {
        document.addEventListener('click', function firstClick() {
            Notification.requestPermission();
            document.removeEventListener('click', firstClick);
        });
    }

    // Start polling when page is visible
    document.addEventListener('DOMContentLoaded', () => {
        if (document.body.dataset.userId) {
            pollNotifications();
            setInterval(pollNotifications, POLL_INTERVAL);
        }
    });

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') pollNotifications();
    });
})();
