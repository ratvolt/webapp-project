<?php
require_once 'includes/db.php';
require_once 'includes/image_helper.php';

// AJAX cart handler
if (isset($_POST['ajax_cart'])) {
    $product_id = $_POST['product_id'];
    $action     = $_POST['action'];

    if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

    if ($action === 'add') {
        $_SESSION['cart'][$product_id] = ($_SESSION['cart'][$product_id] ?? 0) + 1;
    } elseif ($action === 'remove') {
        if (isset($_SESSION['cart'][$product_id])) {
            $_SESSION['cart'][$product_id]--;
            if ($_SESSION['cart'][$product_id] <= 0) unset($_SESSION['cart'][$product_id]);
        }
    }

    $cart_count = 0;
    foreach ($_SESSION['cart'] as $qty) $cart_count += $qty;

    echo json_encode([
        'success'    => true,
        'qty'        => $_SESSION['cart'][$product_id] ?? 0,
        'cart_count' => $cart_count
    ]);
    exit;
}

require_once 'includes/header.php';

$stmt     = $db->query("SELECT p.* FROM products p JOIN weekly_menu wm ON p.id = wm.product_id WHERE p.is_deleted = 0");
$products = $stmt->fetchAll();

$product_ids            = array_map(fn($p) => $p['id'], $products);
$ingredients_by_product = [];
if (!empty($product_ids)) {
    $placeholders = implode(',', array_fill(0, count($product_ids), '?'));
    $ing_stmt     = $db->prepare("SELECT pi.product_id, i.name FROM ingredients i JOIN product_ingredients pi ON i.id = pi.ingredient_id WHERE pi.product_id IN ($placeholders)");
    $ing_stmt->execute($product_ids);
    while ($row = $ing_stmt->fetch()) {
        $ingredients_by_product[$row['product_id']][] = $row['name'];
    }
}

$categories = ['Pane' => [], 'Pizze' => [], 'La Briocha' => []];
foreach ($products as $p) {
    $p['display_ingredients'] = isset($ingredients_by_product[$p['id']]) ? implode(', ', $ingredients_by_product[$p['id']]) : '';
    $categories[$p['category']][] = $p;
}

$cart   = $_SESSION['cart'] ?? [];
$emojis = ['Pane' => '🍞', 'Pizze' => '🍕', 'La Briocha' => '🥐'];

$fallback = 'https://images.unsplash.com/photo-1517433670267-08bbd4be890f?q=80&w=600&auto=format&fit=crop';
?>

<div class="hero">
    <h1>Prodotti Biologici a Chilometro Zero</h1>
    <p>Il pane, le pizze e le briocha genuine della settimana.</p>
</div>

<?php if (empty($products)): ?>
    <div class="card empty-state">
        <p>Il menu della settimana è in fase di preparazione. Torna a trovarci presto!</p>
    </div>
<?php else: ?>
    <?php foreach ($categories as $catName => $catProducts): ?>
        <?php if (!empty($catProducts)): ?>
            <h2 class="category-title"><?php echo ($emojis[$catName] ?? '') . ' ' . $catName; ?></h2>
            <div class="product-grid">
                <?php foreach ($catProducts as $product): ?>
                    <?php
                    $img_url = !empty($product['image_url'])
                        ? get_image_url($product['image_url'], '')
                        : $fallback;
                    ?>
                    <div class="product-card">
                        <div class="product-image-container">
                            <img src="<?php echo htmlspecialchars($img_url); ?>"
                                 alt="<?php echo htmlspecialchars($product['name']); ?>"
                                 class="product-image"
                                 onerror="this.src='<?php echo $fallback; ?>'">
                        </div>
                        <div class="product-content">
                            <span class="badge badge-<?php echo strtolower(str_replace(' ', '', $product['category'])); ?>">
                                <?php echo $product['category']; ?>
                            </span>
                            <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                            <p class="product-ingredients">
                                <?php if (!empty($product['display_ingredients'])): ?>
                                    <i class="fas fa-leaf" style="color: var(--primary); font-size: 0.8rem;"></i>
                                    <?php echo htmlspecialchars($product['display_ingredients']); ?>
                                <?php endif; ?>
                            </p>
                            <div class="product-footer">
                                <span class="product-price">&euro;<?php echo number_format($product['price'], 2); ?></span>
                                <div class="cart-actions" data-product-id="<?php echo $product['id']; ?>">
                                    <?php $qty = $cart[$product['id']] ?? 0; ?>
                                    <button class="btn add-to-cart-btn" <?php echo $qty > 0 ? 'style="display:none;"' : ''; ?> onclick="updateCart(<?php echo $product['id']; ?>, 'add')">
                                        <i class="fas fa-plus"></i> Aggiungi
                                    </button>
                                    <div class="qty-controls" <?php echo $qty == 0 ? 'style="display:none;"' : ''; ?>>
                                        <button class="qty-btn" onclick="updateCart(<?php echo $product['id']; ?>, 'remove')">-</button>
                                        <span class="qty-val"><?php echo $qty; ?></span>
                                        <button class="qty-btn" onclick="updateCart(<?php echo $product['id']; ?>, 'add')">+</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>
<?php endif; ?>

<script>
function updateCart(productId, action) {
    const formData = new FormData();
    formData.append('ajax_cart', '1');
    formData.append('product_id', productId);
    formData.append('action', action);
    fetch('index.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            const container = document.querySelector(`.cart-actions[data-product-id="${productId}"]`);
            const btn       = container.querySelector('.add-to-cart-btn');
            const controls  = container.querySelector('.qty-controls');
            const qtyVal    = container.querySelector('.qty-val');
            const badge     = document.querySelector('.cart-count');
            if (data.qty > 0) { btn.style.display = 'none'; controls.style.display = 'inline-flex'; qtyVal.textContent = data.qty; }
            else              { btn.style.display = 'inline-flex'; controls.style.display = 'none'; }
            if (badge) { badge.textContent = data.cart_count; badge.style.display = data.cart_count > 0 ? 'inline-flex' : 'none'; }
            else if (data.cart_count > 0) { location.reload(); }
        }
    });
}
</script>

<?php require_once 'includes/footer.php'; ?>
