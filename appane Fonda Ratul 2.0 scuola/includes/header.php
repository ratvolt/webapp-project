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
