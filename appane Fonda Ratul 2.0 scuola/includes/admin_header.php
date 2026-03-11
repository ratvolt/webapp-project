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
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            APP<span>ANE</span>
        </div>
        <nav class="sidebar-menu">
            <a href="index.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">
                <i class="fas fa-tachometer-alt"></i> <span>Dashboard</span>
            </a>
            <a href="menu.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'menu.php' ? 'active' : ''; ?>">
                <i class="fas fa-calendar-alt"></i> <span>Menù Settimanale</span>
            </a>
            <a href="products.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'products.php' ? 'active' : ''; ?>">
                <i class="fas fa-bread-slice"></i> <span>Catalogo Prodotti</span>
            </a>
            <a href="ingredients.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'ingredients.php' ? 'active' : ''; ?>">
                <i class="fas fa-leaf"></i> <span>Ingredienti & Fornitori</span>
            </a>
            <a href="orders.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'orders.php' ? 'active' : ''; ?>">
                <i class="fas fa-shopping-cart"></i> <span>Gestione Ordini</span>
            </a>
            <a href="reports.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : ''; ?>">
                <i class="fas fa-chart-bar"></i> <span>Reportistica</span>
            </a>
            <a href="users.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : ''; ?>">
                <i class="fas fa-users"></i> <span>Gestione Utenti</span>
            </a>
        </nav>
        <div class="sidebar-footer">
            <a href="../index.php" style="color: #ecf0f1; text-decoration: none;">
                <i class="fas fa-external-link-alt"></i> <span>Torna al Sito</span>
            </a>
        </div>
    </div>

    <!-- Main Content Area -->
    <div class="main-content">
        <header class="admin-header">
            <div class="page-title">
                <h2><?php 
                    $page = basename($_SERVER['PHP_SELF']);
                    switch($page) {
                        case 'index.php': echo 'Dashboard'; break;
                        case 'menu.php': echo 'Menù della Settimana'; break;
                        case 'products.php': echo 'Catalogo Prodotti'; break;
                        case 'ingredients.php': echo 'Ingredienti & Fornitori'; break;
                        case 'orders.php': echo 'Gestione Ordini'; break;
                        case 'reports.php': echo 'Reportistica'; break;
                        case 'users.php': echo 'Gestione Utenti'; break;
                        default: echo 'Amministrazione';
                    }
                ?></h2>
            </div>
            <div class="user-info">
                <span>Benvenuta, <strong>Signora Fane</strong></span>
                <a href="../logout.php" class="btn btn-secondary btn-sm" style="margin-left: 1rem; padding: 0.3rem 0.8rem;">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </header>
        <div class="content-wrapper">
