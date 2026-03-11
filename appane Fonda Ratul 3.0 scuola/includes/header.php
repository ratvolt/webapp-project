<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appane - Prodotti Bio e Genuini</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Playfair+Display:ital,wght@0,700;0,800;1,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .notif-bell {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: white;
            border: 1.5px solid var(--border);
            color: var(--text);
            text-decoration: none;
            transition: all 0.3s;
            font-size: 1rem;
        }
        .notif-bell:hover {
            border-color: var(--primary);
            color: var(--primary);
            background: #f9f7f2;
            transform: none;
        }
        .notif-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #e74c3c;
            color: white;
            font-size: 0.65rem;
            font-weight: 800;
            min-width: 18px;
            height: 18px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid var(--bg);
            line-height: 1;
        }
    </style>
</head>
<body>
    <header>
        <nav>
            <a href="index.php" class="logo">APP<span>ANE</span></a>
            <div class="nav-links">
                <a href="index.php">Catalogo</a>
                <?php if (is_admin()): ?>
                    <a href="admin/index.php">Amministrazione</a>
                <?php endif; ?>

                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="orders.php">I Miei Ordini</a>

                    <?php
                    // Bell icon with unread count
                    $unread_notif = 0;
                    if (isset($db)) {
                        $stmt_notif = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
                        $stmt_notif->execute([$_SESSION['user_id']]);
                        $unread_notif = (int)$stmt_notif->fetchColumn();
                    }
                    ?>
                    <a href="notifications.php" class="notif-bell" title="Notifiche">
                        <i class="fas fa-bell"></i>
                        <?php if ($unread_notif > 0): ?>
                            <span class="notif-badge"><?php echo $unread_notif > 9 ? '9+' : $unread_notif; ?></span>
                        <?php endif; ?>
                    </a>

                    <a href="logout.php">Esci</a>
                <?php else: ?>
                    <a href="login.php">Login</a>
                    <a href="register.php">Registrati</a>
                <?php endif; ?>

                <a href="cart.php" class="cart-link">
                    <i class="fas fa-shopping-basket"></i>
                    Carrello
                    <?php
                    $cart_count = 0;
                    if (isset($_SESSION['cart'])) {
                        foreach ($_SESSION['cart'] as $qty) $cart_count += $qty;
                    }
                    if ($cart_count > 0): ?>
                        <span class="cart-count"><?php echo $cart_count; ?></span>
                    <?php endif; ?>
                </a>
            </div>
        </nav>
    </header>
    <main>
