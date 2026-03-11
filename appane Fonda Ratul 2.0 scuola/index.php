<?php
require_once 'includes/db.php';

// AJAX Carrello
if (isset($_POST['ajax_cart'])) {
    $product_id = $_POST['product_id'];
    $action = $_POST['action']; // add, remove, set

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
        'success' => true,
        'qty' => $_SESSION['cart'][$product_id] ?? 0,
        'cart_count' => $cart_count
    ]);
    exit;
}

require_once 'includes/header.php';

// Prodotti menu
$stmt = $db->query("SELECT p.* FROM products p JOIN weekly_menu wm ON p.id = wm.product_id WHERE p.is_deleted = 0");
$products = $stmt->fetchAll();

// Carica ingredienti
$product_ids = array_map(function($p) { return $p['id']; }, $products);
$ingredients_by_product = [];
if (!empty($product_ids)) {
    $placeholders = implode(',', array_fill(0, count($product_ids), '?'));
    $ing_stmt = $db->prepare("SELECT pi.product_id, i.name FROM ingredients i JOIN product_ingredients pi ON i.id = pi.ingredient_id WHERE pi.product_id IN ($placeholders)");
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

$cart = $_SESSION['cart'] ?? [];
$emojis = ['Pane' => '🍞', 'Pizze' => '🍕', 'La Briocha' => '🥐'];
?>

<div class="hero">
    <h1>Prodotti Biologici a Chilometro Zero</h1>
    <p>Il pane, le pizze e le briocha genuine della settimana.</p>
</div>

<?php if (empty($products)): ?>
    <div class="card empty-state">
        <p>Il menu della settimana e in fase di preparazione. Torna a trovarci presto!</p>
    </div>
<?php else: ?>
    <?php foreach ($categories as $catName => $catProducts): ?>
        <?php if (!empty($catProducts)): ?>
            <h2 class="category-title">
                <?php echo ($emojis[$catName] ?? '') . ' ' . $catName; ?>
            </h2>
            <div class="product-grid">
                <?php foreach ($catProducts as $product): ?>
                    <div class="product-card">
                        <div class="product-image-container">
                            <?php 
                                $raw_img = $product['image_url'] ?: 'https://images.unsplash.com/photo-1517433670267-08bbd4be890f?q=80&w=600&auto=format&fit=crop';
                                
                                // Pulizia preliminare: togliamo @, spazi, slash iniziali, ecc.
                                $clean_raw = trim($raw_img, " @/\t\n\r\0\x0B");
                                
                                // Determina l'URL finale
                                if (strpos($clean_raw, 'http') === 0) {
                                    // Gestione speciale Unsplash
                                    if (strpos($clean_raw, 'unsplash.com/it/foto/') !== false || strpos($clean_raw, 'unsplash.com/photos/') !== false) {
                                        $parts = explode('/', $clean_raw);
                                        $photo_id = end($parts);
                                        if (strpos($photo_id, '-') !== false) {
                                            $id_parts = explode('-', $photo_id);
                                            $photo_id = end($id_parts);
                                        }
                                        $img_url = "https://images.unsplash.com/photo-{$photo_id}?q=80&w=600&auto=format&fit=crop";
                                    } else {
                                        $img_url = $clean_raw;
                                    }
                                } elseif (strpos($clean_raw, 'photo/') === 0) {
                                    $img_url = $clean_raw;
                                } else {
                                    $img_url = 'photo/' . $clean_raw;
                                }
                            ?>
                            <img src="<?php echo $img_url; ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="product-image">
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

    fetch('index.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const container = document.querySelector(`.cart-actions[data-product-id="${productId}"]`);
            const btn = container.querySelector('.add-to-cart-btn');
            const controls = container.querySelector('.qty-controls');
            const qtyVal = container.querySelector('.qty-val');
            const cartCountBadge = document.querySelector('.cart-count');

            if (data.qty > 0) {
                btn.style.display = 'none';
                controls.style.display = 'inline-flex';
                qtyVal.textContent = data.qty;
            } else {
                btn.style.display = 'inline-flex';
                controls.style.display = 'none';
            }

            if (cartCountBadge) {
                cartCountBadge.textContent = data.cart_count;
                cartCountBadge.style.display = data.cart_count > 0 ? 'inline-flex' : 'none';
            } else if (data.cart_count > 0) {
                location.reload();
            }
        }
    });
}
</script>

<?php require_once 'includes/footer.php'; ?>
