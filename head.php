<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $_title ?? 'Untitled' ?></title>
    <link rel="stylesheet" href="/css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <script src="/js/app.js"></script>
</head>
<body>
    <div id="info"><?= temp('info') ?></div>

    <style>
        header {
            background: linear-gradient(135deg, rgba(26, 31, 46, 0.95), rgba(15, 20, 25, 0.95));
            border-bottom: 2px solid rgba(212, 175, 55, 0.2);
            padding: 24px 20px;
            position: sticky;
            top: 0;
            z-index: 999;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
        }

        header .header-container {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 30px;
        }

        header .header-left a {
            text-decoration: none;
            color: inherit;
        }

        header h1 {
            margin: 0;
            font-size: 52px;
            font-weight: 900;
            background: linear-gradient(135deg, var(--primary), rgba(212, 175, 55, 0.7));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            transition: all 0.3s ease;
            cursor: pointer;
            letter-spacing: 0.5px;
        }

        header h1:hover {
            transform: scale(1.05);
            filter: drop-shadow(0 0 8px rgba(212, 175, 55, 0.4));
        }

        header .header-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .user-info-container {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-info {
            text-align: right;
        }

        .user-name {
            margin: 0;
            color: var(--primary);
            font-weight: 700;
            font-size: 14px;
        }

        .user-role {
            margin: 4px 0 0;
            color: var(--text-secondary);
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .user-actions {
            display: flex;
            gap: 10px;
            border-left: 1px solid rgba(212, 175, 55, 0.2);
            padding-left: 15px;
        }

        .user-action-link {
            padding: 8px 12px;
            background: rgba(212, 175, 55, 0.1);
            color: var(--primary);
            text-decoration: none;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
            border: 1px solid rgba(212, 175, 55, 0.2);
            white-space: nowrap;
        }

        .user-action-link:hover {
            background: rgba(212, 175, 55, 0.2);
            border-color: var(--primary);
            transform: translateY(-2px);
        }

        nav {
            background: linear-gradient(90deg, rgba(26, 31, 46, 0.85), rgba(20, 25, 40, 0.85));
            border-bottom: 1px solid rgba(212, 175, 55, 0.15);
            padding: 0;
            display: flex;
            justify-content: center;
            gap: 0;
            flex-wrap: wrap;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
        }

        nav a {
            color: var(--text-secondary);
            text-decoration: none;
            padding: 14px 18px;
            font-weight: 600;
            font-size: 13px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border-bottom: 2px solid transparent;
            position: relative;
        }

        nav a:hover {
            color: var(--primary);
            border-bottom-color: var(--primary);
            background: rgba(212, 175, 55, 0.08);
        }

        nav a:active {
            transform: scale(0.98);
        }

        .nav-with-badge {
            position: relative;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        
        .nav-link-style {
            color: var(--text-secondary);
            text-decoration: none;
            padding: 14px 18px;
            font-weight: 600;
            font-size: 13px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border-bottom: 2px solid transparent;
            position: relative;
        }
        .nav-link-style:hover {
            color: var(--primary);
            border-bottom-color: var(--primary);
            background: rgba(212, 175, 55, 0.08);
        }
        
        .notif-nav-wrapper {
            position: relative;
            display: inline-block;
        }

        .nav-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 22px;
            height: 22px;
            padding: 0 6px;
            background: linear-gradient(135deg, #ef4444, #ff6b6b);
            color: white;
            border-radius: 50%;
            font-size: 11px;
            font-weight: 700;
            animation: badgePulse 2s infinite;
            box-shadow: 0 0 8px rgba(239, 68, 68, 0.5);
            margin-left: 4px;
        }

        @keyframes badgePulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.15); }
        }

        .notification-bell {
            position: relative;
            cursor: pointer;
            font-size: 20px;
            transition: all 0.3s ease;
        }

        .notification-bell:hover {
            transform: scale(1.1);
        }

        .notification-dropdown {
            position: fixed;
            top: 100%;
            right: 0;
            background: rgba(20, 25, 40, 0.98);
            border: 1px solid rgba(212, 175, 55, 0.3);
            border-radius: 8px;
            min-width: 320px;
            max-width: 380px;
            max-height: 400px;
            overflow-y: auto;
            z-index: 99999;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.4);
            display: none;
            box-sizing: border-box;
        }

        .notification-dropdown.show {
            display: block;
        }

        .notification-item {
            padding: 12px 16px;
            border-bottom: 1px solid rgba(212, 175, 55, 0.1);
            color: var(--text-primary);
            font-size: 13px;
            line-height: 1.4;
            transition: background 0.2s ease;
            cursor: pointer;
            word-break: break-word;
        }

        .notification-item:hover {
            background: rgba(212, 175, 55, 0.08);
        }

        .notification-item.unread {
            background: rgba(212, 175, 55, 0.05);
            font-weight: 600;
        }

        .notification-item:last-child {
            border-bottom: none;
        }

        .notification-timestamp {
            font-size: 11px;
            color: var(--text-secondary);
            margin-top: 4px;
        }

        .notification-divider {
            border-top: 1px solid rgba(212, 175, 55, 0.15);
            margin: 8px 0;
        }

        .notification-order-id {
            font-weight: 700;
            color: var(--primary);
        }

        .notifications-empty {
            padding: 20px 16px;
            text-align: center;
            color: var(--text-secondary);
            font-size: 13px;
        }

        @media (max-width: 768px) {
            header .header-container {
                flex-direction: column;
                gap: 15px;
            }

            header h1 {
                font-size: 36px;
            }

            .user-actions {
                border-left: none;
                border-top: 1px solid rgba(212, 175, 55, 0.2);
                padding-left: 0;
                padding-top: 10px;
                width: 100%;
                justify-content: flex-end;
            }

            nav {
                gap: 5px;
            }

            nav a {
                padding: 10px 12px;
                font-size: 12px;
            }
        }
    </style>

    <?php
    if (!isset($unread_notifications_count)) {
        $unread_notifications_count = 0;
        if ($_user && $_user->role == 'student') {
            $stm = $_db->prepare('SELECT COUNT(*) as cnt FROM notifications WHERE user_id = ? AND is_read = false');
            $stm->execute([$_user->user_id]);
            $nres = $stm->fetch();
            $unread_notifications_count = $nres?->cnt ?? 0;
        }
    }
    ?>

    <header>
        <div class="header-container">
            <div class="header-left">
                <a href="/">
                    <h1>🍽️ TAR UMT Cafeteria</h1>
                </a>
            </div>
            <div class="header-right">
                <?php if ($_user): ?>
                    <div class="user-info-container">
                        <div class="user-info">
                            <p class="user-name"><?= $_user->name ?></p>
                            <p class="user-role"><?= ucfirst($_user->role) ?></p>
                        </div>
                        <div class="user-actions">
                            <a href="/user/password.php" class="user-action-link">🔒 Password</a>
                            <a href="/user/logout.php" class="user-action-link logout">🚪 Logout</a>
                        </div>
                        
                    </div>
                <?php else: ?>
                    <div class="user-info-container">
                        <p style="color: var(--text-secondary); font-size: 14px;">👋 Welcome, Guest</p>
                    </div>
                <?php endif ?>
            </div>
        </div>
    </header>
    
    <nav>
        <?php 
        $cart_count = 0;
        $pending_orders_count = 0;
        $unread_notifications_count = 0;
        
        if ($_user && $_user->role == 'student') {
            $stm = $_db->prepare('SELECT COUNT(*) as cnt FROM "order" WHERE user_id = ? AND (status IS NULL OR status = \'Pending\')');
            $stm->execute([$_user->user_id]);
            $result = $stm->fetch();
            $pending_orders_count = $result?->cnt ?? 0;
            
            $stm = $_db->prepare('SELECT COUNT(*) as cnt FROM notifications WHERE user_id = ? AND is_read = false');
            $stm->execute([$_user->user_id]);
            $nres = $stm->fetch();
            $unread_notifications_count = $nres?->cnt ?? 0;
        } elseif ($_user && ($_user->role == 'staff' || $_user->role == 'admin')) {
            $stm = $_db->query('SELECT COUNT(*) as cnt FROM "order" WHERE status IS NULL OR status = \'Pending\'');
            $result = $stm->fetch();
            $pending_orders_count = $result?->cnt ?? 0;
        }
        ?>
        <?php if ($_user?->role == 'admin'): ?>
            <a href="/product/list.php">📦 Products</a>
            <a href="/admin/addproduct.php">➕ Add Product</a>
            <a href="/admin/memberlist.php">👥 Students</a>
            <a href="/order/orderhistory.php" class="nav-with-badge">📋 Orders <?php if ($pending_orders_count > 0): ?><span class="nav-badge"><?= $pending_orders_count ?></span><?php endif ?></a>
            <a href="/admin/addStaff.php">👔 Add Staff</a>
            <a href="/admin/stafflist.php">👔 Staff</a>
            <a href="/admin/chat.php">💬 Chat</a>
            <a href="/user/profile.php">👤 Profile</a>
        <?php elseif ($_user?->role == 'staff'): ?>
            <a href="/product/list.php">📦 Products</a>
            <a href="/order/orderhistory.php" class="nav-with-badge">📋 Orders <?php if ($pending_orders_count > 0): ?><span class="nav-badge"><?= $pending_orders_count ?></span><?php endif ?></a>
            <a href="/admin/memberlist.php">👥 Students</a>
            <a href="/admin/chat.php">💬 Chat</a>
            <a href="/user/profile.php">👤 Profile</a>
        <?php elseif ($_user?->role == 'student'): ?>
            <a href="/product/detail.php">📦 Products</a>
            <a href="/order/cart.php" class="nav-with-badge">🛒 Cart <span class="nav-badge" id="cart-badge" style="display: none;"></span></a>
            <a href="/order/orderhistory.php" class="nav-with-badge">📋 History <?php if ($pending_orders_count > 0): ?><span class="nav-badge"><?= $pending_orders_count ?></span><?php endif ?></a>
            <a href="/user/profile.php">👤 Profile</a>
            <a href="/user/chat.php">💬 Chat</a>
            <div class="notif-nav-wrapper">
                <a href="javascript:void(0)" class="nav-with-badge" onclick="toggleNotifications()" id="navNotificationsLink">🔔 Notifications <?php if ($unread_notifications_count > 0): ?><span class="nav-badge" id="nav-notif-badge"><?= $unread_notifications_count ?></span><?php else: ?><span class="nav-badge" id="nav-notif-badge" style="display:none;"></span><?php endif ?></a>
                <div class="notification-dropdown" id="notificationDropdownNav"></div>
            </div>
        <?php elseif(!$_user): ?>
            <a href="/product/list.php">📦 Products</a>
            <a href="/user/register.php">📝 Register</a>
            <a href="/user/login.php">🔐 Login</a>
        <?php endif ?>
    </nav>

    <script>
        let notifLoading = false;
        let notifToggleTs = 0;
        function positionDropdownHeader() {
            const dropdown = document.getElementById('notificationDropdownHeader');
            const link = document.getElementById('headerNotificationsLink');
            if (!dropdown || !link) return;
            const rect = link.getBoundingClientRect();
            const width = Math.max(320, dropdown.getBoundingClientRect().width || 320);
            const left = Math.max(8, Math.min(rect.left, window.innerWidth - width - 8));
            dropdown.style.top = `${rect.bottom + 8}px`;
            dropdown.style.left = `${left}px`;
        }

        function positionDropdown() {
            const dropdown = document.getElementById('notificationDropdownNav');
            const navLink = document.getElementById('navNotificationsLink');
            if (!dropdown || !navLink) return;
            const rect = navLink.getBoundingClientRect();
            const width = Math.max(320, dropdown.getBoundingClientRect().width || 320);
            const left = Math.max(8, Math.min(rect.left, window.innerWidth - width - 8));
            dropdown.style.top = `${rect.bottom + 8}px`;
            dropdown.style.left = `${left}px`;
        }

        function toggleNotifications() {
            const now = Date.now();
            if (now - notifToggleTs < 200) return;
            notifToggleTs = now;
            const dropdown = document.getElementById('notificationDropdownNav');
            const navLink = document.getElementById('navNotificationsLink');
            if (dropdown && dropdown.parentElement && dropdown.parentElement !== document.body) {
                document.body.appendChild(dropdown);
            }
            dropdown.classList.toggle('show');
            if (dropdown.classList.contains('show')) {
                positionDropdown();
                loadNotifications();
                window.addEventListener('resize', positionDropdown);
                window.addEventListener('scroll', positionDropdown, { passive: true });
            } else {
                window.removeEventListener('resize', positionDropdown);
                window.removeEventListener('scroll', positionDropdown);
            }
        }

        function loadNotifications() {
            if (notifLoading) return;
            notifLoading = true;
            const dropdown = document.getElementById('notificationDropdownNav');
            const dropdownHeader = document.getElementById('notificationDropdownHeader');
            if (!dropdown && !dropdownHeader) return;
            fetch('/api/get_notifications.php')
                .then(async (response) => {
                    const text = await response.text();
                    let data = null;
                    try {
                        data = JSON.parse(text);
                    } catch (e) {
                        if (dropdown) dropdown.innerHTML = '<div class=\"notifications-empty\">Error loading notifications</div>';
                        if (dropdownHeader) dropdownHeader.innerHTML = '<div class=\"notifications-empty\">Error loading notifications</div>';
                        console.error('Notifications API returned non-JSON:', text);
                        notifLoading = false;
                        return null;
                    }
                    return data;
                })
                .then((data) => {
                    if (!data) return;
                    if (dropdown) dropdown.innerHTML = '';
                    if (dropdownHeader) dropdownHeader.innerHTML = '';
                    if (data.notifications && data.notifications.length > 0) {
                        let unreadCount = 0;
                        let html = '';
                        let htmlHeader = '';
                        data.notifications.forEach((notif) => {
                            const unreadClass = !notif.is_read ? 'unread' : '';
                            const timestamp = new Date(notif.timestamp).toLocaleString();
                            const msg = notif.message || '';
                            let messageText = msg;
                            let orderIdHtml = '';
                            const match = msg.match(/Order ID:\s*(\d+)/i);
                            if (match) {
                                messageText = msg.replace(/Order ID:\s*\d+/i, '').trim();
                                orderIdHtml = `<div class=\"notification-divider\"></div><div class=\"notification-order-id\">Order ID: ${match[1]}</div>`;
                            }
                            const itemHtml = `<div class=\"notification-item ${unreadClass}\" onclick=\"markAsRead(${notif.id})\"><div class=\"notification-message\">${messageText}</div>${orderIdHtml}<div class=\"notification-timestamp\">${timestamp}</div></div>`;
                            if (dropdown) html += itemHtml;
                            if (dropdownHeader) htmlHeader += itemHtml;
                            if (!notif.is_read) unreadCount++;
                        });
                        if (dropdown) dropdown.innerHTML = html;
                        if (dropdownHeader) dropdownHeader.innerHTML = htmlHeader;
                        const navBadge = document.getElementById('nav-notif-badge');
                        const headerBadge = document.getElementById('header-notif-badge');
                        if (navBadge) {
                            if (unreadCount > 0) {
                                navBadge.textContent = unreadCount;
                                navBadge.style.display = 'inline-block';
                            } else {
                                navBadge.style.display = 'none';
                            }
                        }
                        if (headerBadge) {
                            if (unreadCount > 0) {
                                headerBadge.textContent = unreadCount;
                                headerBadge.style.display = 'inline-block';
                            } else {
                                headerBadge.style.display = 'none';
                            }
                        }
                        positionDropdown();
                        positionDropdownHeader();
                    } else {
                        if (dropdown) dropdown.innerHTML = '<div class=\"notifications-empty\">No notifications</div>';
                        if (dropdownHeader) dropdownHeader.innerHTML = '<div class=\"notifications-empty\">No notifications</div>';
                        positionDropdown();
                        positionDropdownHeader();
                    }
                    notifLoading = false;
                })
                .catch((error) => {
                    if (dropdown) dropdown.innerHTML = '<div class=\"notifications-empty\">Error loading notifications</div>';
                    if (dropdownHeader) dropdownHeader.innerHTML = '<div class=\"notifications-empty\">Error loading notifications</div>';
                    console.error('Error fetching notifications:', error);
                    positionDropdown();
                    positionDropdownHeader();
                    notifLoading = false;
                });
        }

        function markAsRead(notifId) {
            fetch('/api/mark_notification_read.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ notification_id: notifId })
            }).then(() => {
                loadNotifications();
            });
        }

        document.addEventListener('click', function(e) {
            const navLink = document.getElementById('navNotificationsLink');
            const dropdown = document.getElementById('notificationDropdownNav');
            const headerLink = document.getElementById('headerNotificationsLink');
            const dropdownHeader = document.getElementById('notificationDropdownHeader');
            if (navLink && dropdown && !navLink.contains(e.target) && !dropdown.contains(e.target)) {
                dropdown.classList.remove('show');
            }
            if (headerLink && dropdownHeader && !headerLink.contains(e.target) && !dropdownHeader.contains(e.target)) {
                dropdownHeader.classList.remove('show');
            }
        });

        window.addEventListener('load', function() {
            loadNotifications();
            setInterval(loadNotifications, 5000);
        });
    </script>

    <main>
