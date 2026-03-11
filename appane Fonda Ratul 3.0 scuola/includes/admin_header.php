<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Appane</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Playfair+Display:ital,wght@0,700;0,800;1,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/admin.css">
</head>
<body class="admin-body">
    <div class="sidebar">
        <div class="sidebar-header">APP<span>ANE</span></div>
        <nav class="sidebar-menu">
            <a href="index.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'index.php'         ? 'active' : ''; ?>">
                <i class="fas fa-tachometer-alt"></i> <span>Dashboard</span>
            </a>
            <a href="menu.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'menu.php'           ? 'active' : ''; ?>">
                <i class="fas fa-calendar-alt"></i> <span>Menù Settimanale</span>
            </a>
            <a href="products.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'products.php'   ? 'active' : ''; ?>">
                <i class="fas fa-bread-slice"></i> <span>Catalogo Prodotti</span>
            </a>
            <a href="ingredients.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'ingredients.php' ? 'active' : ''; ?>">
                <i class="fas fa-leaf"></i> <span>Ingredienti & Fornitori</span>
            </a>
            <a href="orders.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'orders.php'       ? 'active' : ''; ?>">
                <i class="fas fa-shopping-cart"></i> <span>Gestione Ordini</span>
            </a>
            <a href="reports.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'reports.php'     ? 'active' : ''; ?>">
                <i class="fas fa-chart-bar"></i> <span>Reportistica</span>
            </a>
            <a href="users.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'users.php'         ? 'active' : ''; ?>">
                <i class="fas fa-users"></i> <span>Gestione Utenti</span>
            </a>
            <a href="notifications.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'notifications.php' ? 'active' : ''; ?>"
               style="display:flex; align-items:center; justify-content:space-between;">
                <span><i class="fas fa-bell"></i> <span>Notifiche</span></span>
                <?php
                $unread_total = (int)$db->query("SELECT COUNT(*) FROM notifications WHERE is_read = 0")->fetchColumn();
                if ($unread_total > 0): ?>
                    <span style="background:#e74c3c; color:white; font-size:0.7rem; font-weight:800; min-width:18px; height:18px; border-radius:50%; display:inline-flex; align-items:center; justify-content:center;">
                        <?php echo $unread_total > 9 ? '9+' : $unread_total; ?>
                    </span>
                <?php endif; ?>
            </a>
        </nav>
        <div class="sidebar-footer">
            <a href="../index.php"><i class="fas fa-external-link-alt"></i> <span>Torna al Sito</span></a>
        </div>
    </div>

    <div class="main-content">
        <header class="admin-header">
            <div>
                <h2 style="margin:0; font-size:16px; font-weight:600; font-family:'Inter',sans-serif;"><?php
                    $page = basename($_SERVER['PHP_SELF']);
                    $titles = [
                        'index.php'         => 'Dashboard',
                        'menu.php'          => 'Menù della Settimana',
                        'products.php'      => 'Catalogo Prodotti',
                        'ingredients.php'   => 'Ingredienti & Fornitori',
                        'orders.php'        => 'Gestione Ordini',
                        'reports.php'       => 'Reportistica',
                        'users.php'         => 'Gestione Utenti',
                        'notifications.php' => 'Notifiche Clienti',
                    ];
                    echo $titles[$page] ?? 'Amministrazione';
                ?></h2>
            </div>

            <!-- Username top right -->
            <div style="display:flex; align-items:center; gap:12px;">
                <?php
                // Get the actual logged-in admin name from DB
                $admin_name = 'Admin';
                if (isset($_SESSION['user_id'])) {
                    $stmt_admin = $db->prepare("SELECT name FROM users WHERE id = ?");
                    $stmt_admin->execute([$_SESSION['user_id']]);
                    $admin_row  = $stmt_admin->fetch();
                    if ($admin_row) $admin_name = $admin_row['name'];
                }
                ?>
                <div style="display:flex; align-items:center; gap:8px; background:#f8f9fb; border:1px solid var(--admin-border); border-radius:6px; padding:6px 12px;">
                    <i class="fas fa-user-circle" style="color:var(--admin-primary); font-size:16px;"></i>
                    <span style="font-size:13px; font-weight:600; color:var(--admin-text);"><?php echo htmlspecialchars($admin_name); ?></span>
                </div>
                <a href="../logout.php" style="display:flex; align-items:center; gap:6px; padding:6px 12px; background:#fff; border:1px solid var(--admin-border); border-radius:6px; color:var(--admin-text); text-decoration:none; font-size:13px; font-weight:500; transition:background 0.15s;">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </header>
        <div class="content-wrapper">