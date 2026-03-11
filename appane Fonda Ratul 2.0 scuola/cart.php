<?php
require_once 'includes/db.php';

if (isset($_POST['update_qty'])) {
    $product_id = $_POST['product_id'];
    $new_qty = (int)$_POST['qty'];
    if ($new_qty <= 0) {
        unset($_SESSION['cart'][$product_id]);
    } else {
        $_SESSION['cart'][$product_id] = $new_qty;
    }
    header("Location: cart.php");
    exit;
}

if (isset($_POST['remove_item'])) {
    $product_id = $_POST['product_id'];
    unset($_SESSION['cart'][$product_id]);
    header("Location: cart.php");
    exit;
}

require_once 'includes/header.php';

$cart_items = [];
$total = 0;

if (!empty($_SESSION['cart'])) {
    $ids = array_keys($_SESSION['cart']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $db->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
    $stmt->execute($ids);
    $products = $stmt->fetchAll();

    foreach ($products as $p) {
        $qty = $_SESSION['cart'][$p['id']];
        $subtotal = $p['price'] * $qty;
        $total += $subtotal;
        $cart_items[] = array_merge($p, ['qty' => $qty, 'subtotal' => $subtotal]);
    }
}
?>

<div class="card" style="padding: 3rem;">
    <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 2.5rem;">
        <i class="fas fa-shopping-basket" style="font-size: 2rem; color: var(--primary);"></i>
        <h1 style="margin: 0; font-family: 'Playfair Display', serif; font-size: 2.5rem;">Il Tuo Carrello</h1>
    </div>

    <?php if (empty($cart_items)): ?>
        <div class="empty-state" style="padding: 4rem 2rem;">
            <div style="font-size: 4rem; color: #f0eee8; margin-bottom: 1.5rem;">
                <i class="fas fa-cart-arrow-down"></i>
            </div>
            <p style="font-size: 1.2rem; color: var(--text-light); margin-bottom: 2rem;">Il tuo carrello è ancora vuoto. Profuma di pane appena sfornato qui intorno...</p>
            <a href="index.php" class="btn btn-lg">Esplora il Catalogo</a>
        </div>
    <?php else: ?>
        <div class="responsive-table-container" style="margin-bottom: 2rem;">
            <table class="responsive-table">
                <thead>
                    <tr>
                        <th style="border-radius: 12px 0 0 0;">Prodotto</th>
                        <th style="text-align: center;">Prezzo</th>
                        <th style="text-align: center;">Quantità</th>
                        <th style="text-align: right;">Subtotale</th>
                        <th style="border-radius: 0 12px 0 0;"></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cart_items as $item): ?>
                        <tr>
                            <td data-label="Prodotto">
                                <div style="display: flex; align-items: center; gap: 1rem;">
                                    <?php 
                                        $img_url = $item['image_url'] ?: 'https://images.unsplash.com/photo-1517433670267-08bbd4be890f?q=80&w=100&auto=format&fit=crop';
                                        if (strpos($img_url, 'unsplash.com/it/foto/') !== false || strpos($img_url, 'unsplash.com/photos/') !== false) {
                                            $parts = explode('/', $img_url);
                                            $photo_id = end($parts);
                                            if (strpos($photo_id, '-') !== false) {
                                                $id_parts = explode('-', $photo_id);
                                                $photo_id = end($id_parts);
                                            }
                                            $img_url = "https://images.unsplash.com/photo-{$photo_id}?q=80&w=100&auto=format&fit=crop";
                                        }
                                    ?>
                                    <img src="<?php echo $img_url; ?>" alt="" style="width: 60px; height: 60px; object-fit: cover; border-radius: 8px;">
                                    <div>
                                        <strong style="font-size: 1.1rem; color: var(--primary-dark);"><?php echo htmlspecialchars($item['name']); ?></strong>
                                        <br><small style="color: var(--text-light); font-weight: 500;"><?php echo $item['category']; ?></small>
                                    </div>
                                </div>
                            </td>
                            <td data-label="Prezzo" style="text-align: center; font-weight: 500;">
                                &euro;<?php echo number_format($item['price'], 2); ?>
                            </td>
                            <td data-label="Quantità" style="text-align: center;">
                                <form method="POST" style="display: inline-flex; align-items: center; gap: 0.5rem; justify-content: center;">
                                    <input type="hidden" name="product_id" value="<?php echo $item['id']; ?>">
                                    <input type="number" name="qty" value="<?php echo $item['qty']; ?>" min="1" style="width: 70px; text-align: center; font-weight: 700; border-color: var(--border);">
                                    <button type="submit" name="update_qty" class="btn btn-secondary" style="padding: 0.5rem; width: 40px; height: 40px;" title="Aggiorna">
                                        <i class="fas fa-sync-alt"></i>
                                    </button>
                                </form>
                            </td>
                            <td data-label="Subtotale" style="text-align: right; font-weight: 800; font-size: 1.1rem; color: var(--primary);">
                                &euro;<?php echo number_format($item['subtotal'], 2); ?>
                            </td>
                            <td data-label="" style="text-align: right;">
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="product_id" value="<?php echo $item['id']; ?>">
                                    <button type="submit" name="remove_item" class="btn btn-danger" style="padding: 0.5rem; width: 40px; height: 40px;" title="Rimuovi">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div style="background: #fcfaf5; padding: 2.5rem; border-radius: 16px; border: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 2rem;">
            <div>
                <p style="color: var(--text-light); font-size: 0.95rem; margin-bottom: 0.25rem;">Ritiro e pagamento alla consegna:</p>
                <div style="font-size: 2.2rem; font-family: 'Playfair Display', serif; font-weight: 800; color: var(--primary-dark);">
                    Totale: &euro;<?php echo number_format($total, 2); ?>
                </div>
            </div>

            <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                <a href="index.php" class="btn btn-secondary" style="padding: 1rem 2rem;">
                    <i class="fas fa-arrow-left"></i> Continua lo Shopping
                </a>
                <a href="checkout.php" class="btn btn-lg" style="padding: 1rem 2.5rem; font-size: 1.2rem;">
                    Vai alla Cassa <i class="fas fa-arrow-right" style="margin-left: 0.5rem;"></i>
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
