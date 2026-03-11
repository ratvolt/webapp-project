<?php
require_once 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

if (isset($_POST['cancel_order'])) {
    $order_id = $_POST['order_id'];
    $is_before_friday = (int)date('N') < 5;

    if ($is_before_friday) {
        $stmt = $db->prepare("UPDATE orders SET status = 'Annullato' WHERE id = ? AND user_id = ? AND status = 'Confermato'");
        $stmt->execute([$order_id, $user_id]);
    }
    header("Location: orders.php");
    exit;
}

require_once 'includes/header.php';

$stmt = $db->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$orders = $stmt->fetchAll();
?>

<div class="card">
    <h1>I Miei Ordini</h1>

    <?php if (empty($orders)): ?>
        <div class="empty-state">
            <p>Non hai ancora effettuato ordini.</p>
            <a href="index.php" class="btn">Vai al catalogo</a>
        </div>
    <?php else: ?>
        <?php foreach ($orders as $order): ?>
            <?php
            $status_class = strtolower(str_replace(' ', '', $order['status']));
            ?>
            <div class="order-card">
                <div class="order-header">
                    <div class="order-meta">
                        <h3>Ordine #<?php echo $order['id']; ?> &mdash; <?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></h3>
                        <p>
                            <span class="badge badge-status badge-<?php echo $status_class; ?>"><?php echo $order['status']; ?></span>
                            &nbsp;&middot;&nbsp;
                            <strong>&euro;<?php echo number_format($order['total_amount'], 2); ?></strong>
                        </p>
                    </div>
                    <div>
                        <?php
                        $is_before_friday = (int)date('N') < 5;
                        if ($is_before_friday && $order['status'] === 'Confermato'): ?>
                            <form method="POST">
                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                <button type="submit" name="cancel_order" class="btn btn-danger" style="font-size: 0.85rem;" onclick="return confirm('Sei sicuro di voler annullare l\'ordine?')">Annulla</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($order['admin_note']): ?>
                    <div class="order-note">
                        <strong>Nota del panettiere:</strong> <?php echo htmlspecialchars($order['admin_note']); ?>
                    </div>
                <?php endif; ?>

                <details>
                    <summary>Dettaglio Prodotti</summary>
                    <table style="margin-top: 0.5rem; font-size: 0.9rem;">
                        <?php
                        $stmt_items = $db->prepare("SELECT oi.*, p.name FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
                        $stmt_items->execute([$order['id']]);
                        $items = $stmt_items->fetchAll();
                        foreach ($items as $item): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['name']); ?></td>
                                <td>x<?php echo $item['quantity']; ?></td>
                                <td>&euro;<?php echo number_format($item['price_at_order'] * $item['quantity'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                </details>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
