<?php
require_once '../includes/db.php';

if (!is_admin()) {
    header("Location: ../login.php");
    exit;
}

// Recupero statistiche dashboard
$total_orders = $db->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$total_earnings = $db->query("SELECT SUM(actual_amount) FROM orders WHERE status = 'Consegnato'")->fetchColumn() ?: 0;
$pending_orders = $db->query("SELECT COUNT(*) FROM orders WHERE status = 'Da confermare' OR status = 'In preparazione'")->fetchColumn();
$total_users = $db->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();

require_once '../includes/admin_header.php';
?>

<div class="stats-grid">
    <div class="stat-card">
        <h3><i class="fas fa-shopping-basket" style="color: var(--admin-primary);"></i> Ordini Totali</h3>
        <div class="value"><?php echo $total_orders; ?></div>
        <p>Ricevuti finora</p>
    </div>
    
    <div class="stat-card" style="border-top-color: var(--admin-accent);">
        <h3><i class="fas fa-euro-sign" style="color: var(--admin-accent);"></i> Incasso Totale</h3>
        <div class="value">€<?php echo number_format($total_earnings, 2); ?></div>
        <p>Ordini consegnati</p>
    </div>
    
    <div class="stat-card" style="border-top-color: #e67e22;">
        <h3><i class="fas fa-clock" style="color: #e67e22;"></i> Ordini Pendenti</h3>
        <div class="value"><?php echo $pending_orders; ?></div>
        <p>Da gestire o preparare</p>
    </div>
    
    <div class="stat-card" style="border-top-color: var(--admin-secondary);">
        <h3><i class="fas fa-users" style="color: var(--admin-secondary);"></i> Clienti Registrati</h3>
        <div class="value"><?php echo $total_users; ?></div>
        <p>Nella tua anagrafica</p>
    </div>
</div>

<div class="welcome-section" style="margin-bottom: 2.5rem; background: white; padding: 3rem; border-radius: 12px; box-shadow: var(--admin-shadow); border: 1px solid var(--admin-border); position: relative; overflow: hidden;">
    <div style="position: absolute; right: -20px; bottom: -20px; opacity: 0.05; font-size: 15rem; color: var(--admin-primary);">
        <i class="fas fa-bread-slice"></i>
    </div>
    
    <h1 style="font-family: 'Playfair Display', serif; font-size: 2.5rem; color: var(--admin-primary); margin-bottom: 0.5rem;">Benvenuta, Signora Fane</h1>
    <p style="font-size: 1.1rem; color: #636e72; margin-bottom: 2.5rem;">Il tuo panificio "Appane" oggi ha <strong><?php echo $pending_orders; ?></strong> ordini in attesa di attenzione.</p>
    
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.5rem;">
        <a href="menu.php" class="btn-admin btn-primary" style="padding: 2rem; flex-direction: column; text-align: center; border-radius: 12px;">
            <i class="fas fa-calendar-alt fa-2x" style="margin-bottom: 1rem;"></i>
            <span style="font-size: 1.2rem; font-weight: 700;">Gestisci Menù</span>
            <p style="font-size: 0.9rem; margin-top: 0.5rem; opacity: 0.8; font-weight: 400;">Componi l'offerta settimanale</p>
        </a>
        
        <a href="orders.php" class="btn-admin btn-secondary" style="padding: 2rem; flex-direction: column; text-align: center; border-radius: 12px;">
            <i class="fas fa-shopping-cart fa-2x" style="margin-bottom: 1rem;"></i>
            <span style="font-size: 1.2rem; font-weight: 700;">Vedi Ordini</span>
            <p style="font-size: 0.9rem; margin-top: 0.5rem; opacity: 0.8; font-weight: 400;">Controlla le richieste dei clienti</p>
        </a>
        
        <a href="reports.php" class="btn-admin" style="background: #2c3e50; color: white; padding: 2rem; flex-direction: column; text-align: center; border-radius: 12px;">
            <i class="fas fa-chart-line fa-2x" style="margin-bottom: 1rem;"></i>
            <span style="font-size: 1.2rem; font-weight: 700;">Andamento</span>
            <p style="font-size: 0.9rem; margin-top: 0.5rem; opacity: 0.8; font-weight: 400;">Analizza vendite e prodotti</p>
        </a>
    </div>
</div>

<?php require_once '../includes/admin_footer.php'; ?>
