<?php
require_once 'includes/db.php';
require_once 'includes/image_helper.php';

if (isset($_POST['update_qty'])) {
    $product_id = $_POST['product_id'];
    $new_qty    = (int)$_POST['qty'];
    if ($new_qty <= 0) unset($_SESSION['cart'][$product_id]);
    else               $_SESSION['cart'][$product_id] = $new_qty;
    header("Location: cart.php"); exit;
}
if (isset($_POST['remove_item'])) {
    unset($_SESSION['cart'][$_POST['product_id']]);
    header("Location: cart.php"); exit;
}

require_once 'includes/header.php';

$cart_items = [];
$total      = 0;
$fallback   = 'https://images.unsplash.com/photo-1517433670267-08bbd4be890f?q=80&w=100&auto=format&fit=crop';

if (!empty($_SESSION['cart'])) {
    $ids          = array_keys($_SESSION['cart']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt         = $db->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $p) {
        $qty          = $_SESSION['cart'][$p['id']];
        $subtotal     = $p['price'] * $qty;
        $total       += $subtotal;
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
            <div style="font-size: 4rem; color: #f0eee8; margin-bottom: 1.5rem;"><i class="fas fa-cart-arrow-down"></i></div>
            <p style="font-size: 1.2rem; color: var(--text-light); margin-bottom: 2rem;">Il tuo carrello è ancora vuoto.</p>
            <a href="index.php" class="btn">Esplora il Catalogo</a>
        </div>
    <?php else: ?>
        <div style="margin-bottom: 2rem;">
            <table style="width:100%; border-collapse:collapse;">
                <thead>
                    <tr>
                        <th style="text-align:left; padding:10px; border-bottom:2px solid var(--border);">Prodotto</th>
                        <th style="text-align:center; padding:10px; border-bottom:2px solid var(--border);">Prezzo</th>
                        <th style="text-align:center; padding:10px; border-bottom:2px solid var(--border);">Quantità</th>
                        <th style="text-align:right; padding:10px; border-bottom:2px solid var(--border);">Subtotale</th>
                        <th style="border-bottom:2px solid var(--border);"></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cart_items as $item): ?>
                        <?php
                        $img_url = !empty($item['image_url'])
                            ? get_image_url($item['image_url'], '')
                            : $fallback;
                        ?>
                        <tr>
                            <td style="padding:12px 10px; border-bottom:1px solid var(--border);">
                                <div style="display:flex; align-items:center; gap:1rem;">
                                    <img src="<?php echo htmlspecialchars($img_url); ?>"
                                         alt=""
                                         onerror="this.src='<?php echo $fallback; ?>'"
                                         style="width:60px; height:60px; object-fit:cover; border-radius:8px; flex-shrink:0;">
                                    <div>
                                        <strong style="color:var(--primary-dark);"><?php echo htmlspecialchars($item['name']); ?></strong>
                                        <br><small style="color:var(--text-light);"><?php echo $item['category']; ?></small>
                                    </div>
                                </div>
                            </td>
                            <td style="text-align:center; padding:12px 10px; border-bottom:1px solid var(--border);">
                                &euro;<?php echo number_format($item['price'], 2); ?>
                            </td>
                            <td style="text-align:center; padding:12px 10px; border-bottom:1px solid var(--border);">
                                <form method="POST" style="display:inline-flex; align-items:center; gap:0.5rem;">
                                    <input type="hidden" name="product_id" value="<?php echo $item['id']; ?>">
                                    <input type="number" name="qty" value="<?php echo $item['qty']; ?>" min="1" style="width:70px; text-align:center; font-weight:700;">
                                    <button type="submit" name="update_qty" class="btn btn-secondary" style="padding:0.5rem; width:40px; height:40px;">
                                        <i class="fas fa-sync-alt"></i>
                                    </button>
                                </form>
                            </td>
                            <td style="text-align:right; padding:12px 10px; border-bottom:1px solid var(--border); font-weight:800; color:var(--primary);">
                                &euro;<?php echo number_format($item['subtotal'], 2); ?>
                            </td>
                            <td style="text-align:right; padding:12px 10px; border-bottom:1px solid var(--border);">
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="product_id" value="<?php echo $item['id']; ?>">
                                    <button type="submit" name="remove_item" class="btn btn-danger" style="padding:0.5rem; width:40px; height:40px;">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div style="background:#fcfaf5; padding:2.5rem; border-radius:16px; border:1px solid var(--border); display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:2rem;">
            <div>
                <p style="color:var(--text-light); font-size:0.95rem; margin-bottom:0.25rem;">Ritiro e pagamento alla consegna:</p>
                <div style="font-size:2.2rem; font-family:'Playfair Display',serif; font-weight:800; color:var(--primary-dark);">
                    Totale: &euro;<?php echo number_format($total, 2); ?>
                </div>
            </div>
            <div style="display:flex; gap:1rem; flex-wrap:wrap;">
                <a href="index.php" class="btn btn-secondary" style="padding:1rem 2rem;"><i class="fas fa-arrow-left"></i> Continua</a>
                <a href="checkout.php" class="btn btn-lg" style="padding:1rem 2.5rem;">Vai alla Cassa <i class="fas fa-arrow-right"></i></a>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>