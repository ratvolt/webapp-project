<?php
require_once 'includes/db.php';
require_once 'includes/header.php';

$order_id = $_GET['id'] ?? 0;
$stmt = $db->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->execute([$order_id]);
$order = $stmt->fetch();

if (!$order) {
    echo "<div class='card empty-state'><h1>Ordine non trovato</h1><p style='margin-bottom:1rem;'>L'ordine richiesto non esiste.</p><a href='index.php' class='btn'>Torna alla Home</a></div>";
    require_once 'includes/footer.php';
    exit;
}
?>

<div class="card" style="max-width: 600px; margin: 0 auto; text-align: center;">
    <h1 style="color: var(--success);">Ordine Confermato!</h1>
    <p>Grazie per aver scelto i prodotti genuini di Appane.</p>
    <div class="result-box result-box-success">
        <p><strong>Numero Ordine:</strong> #<?php echo htmlspecialchars($order_id); ?></p>
        <p><strong>Totale da pagare:</strong> &euro;<?php echo number_format($order['total_amount'], 2); ?></p>
        <p style="margin-top: 0.75rem; font-weight: 700;">Stato: Confermato</p>
    </div>
    <p style="color: var(--text-light); font-size: 0.9rem;">Prepara i contanti o il bancomat: pagherai direttamente alla consegna!</p>

    <?php if ($order['admin_note']): ?>
        <div class="alert alert-warning" style="text-align: left; margin-top: 1rem;">
            <strong>Nota:</strong> <?php echo htmlspecialchars($order['admin_note']); ?>
        </div>
    <?php endif; ?>

    <div class="result-actions">
        <a href="index.php" class="btn">Torna al Catalogo</a>
        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="orders.php" class="btn btn-secondary">I Miei Ordini</a>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
