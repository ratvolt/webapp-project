<?php
require_once '../includes/db.php';

if (!is_admin()) {
    header("Location: ../login.php");
    exit;
}

// Aggiungi prodotto
if (isset($_POST['add_product'])) {
    $name = $_POST['name'];
    $price = $_POST['price'];
    $category = $_POST['category'];
    $image_url = $_POST['image_url'];
    $selected_ingredients = $_POST['ingredients'] ?? [];

    // Gestione upload immagine
    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'photo';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            // Pulizia del nome file per evitare problemi con spazi o caratteri speciali
            $original_name = basename($_FILES['image_file']['name']);
            $clean_name = time() . '_' . preg_replace("/[^a-zA-Z0-9.]/", "_", $original_name);
            $target_path = $upload_dir . DIRECTORY_SEPARATOR . $clean_name;
            
            // Tenta il salvataggio
            if (move_uploaded_file($_FILES['image_file']['tmp_name'], $target_path)) {
                $image_url = 'photo/' . $clean_name;
            } else {
                // Tentativo disperato: se move_uploaded_file fallisce, proviamo copy
                if (copy($_FILES['image_file']['tmp_name'], $target_path)) {
                    $image_url = 'photo/' . $clean_name;
                } else {
                    $error = "Errore di scrittura: PHP non riesce a scrivere in " . htmlspecialchars($upload_dir) . ". Prova a trascinare la cartella 'photo' nel terminale e scrivi: sudo chmod -R 777 (spazio) [percorso]";
                }
            }
        } else {
            $error = "Errore nel caricamento del file (Codice: " . $_FILES['image_file']['error'] . "). Potrebbe essere troppo grande.";
        }
    }

    if (!isset($error)) {
        $stmt = $db->prepare("INSERT INTO products (name, price, category, image_url) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $price, $category, $image_url]);
        $product_id = $db->lastInsertId();

        if (!empty($selected_ingredients)) {
            $stmt_ing = $db->prepare("INSERT INTO product_ingredients (product_id, ingredient_id) VALUES (?, ?)");
            foreach ($selected_ingredients as $ing_id) {
                $stmt_ing->execute([$product_id, $ing_id]);
            }
        }
        $success = "Prodotto aggiunto correttamente.";
    }
}

// Modifica prodotto
if (isset($_POST['edit_product'])) {
    $id = $_POST['id'];
    $name = $_POST['name'];
    $price = $_POST['price'];
    $category = $_POST['category'];
    $image_url = $_POST['image_url'];
    $selected_ingredients = $_POST['ingredients'] ?? [];

    // Gestione upload immagine
    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'photo';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            // Pulizia del nome file per evitare problemi con spazi o caratteri speciali
            $original_name = basename($_FILES['image_file']['name']);
            $clean_name = time() . '_' . preg_replace("/[^a-zA-Z0-9.]/", "_", $original_name);
            $target_path = $upload_dir . DIRECTORY_SEPARATOR . $clean_name;
            
            // Tenta il salvataggio
            if (move_uploaded_file($_FILES['image_file']['tmp_name'], $target_path)) {
                $image_url = 'photo/' . $clean_name;
            } else {
                // Tentativo disperato: se move_uploaded_file fallisce, proviamo copy
                if (copy($_FILES['image_file']['tmp_name'], $target_path)) {
                    $image_url = 'photo/' . $clean_name;
                } else {
                    $error = "Errore di scrittura: PHP non riesce a scrivere in " . htmlspecialchars($upload_dir) . ". Prova a trascinare la cartella 'photo' nel terminale e scrivi: sudo chmod -R 777 (spazio) [percorso]";
                }
            }
        } else {
            $error = "Errore nel caricamento del file (Codice: " . $_FILES['image_file']['error'] . "). Potrebbe essere troppo grande.";
        }
    }

    if (!isset($error)) {
        $stmt = $db->prepare("UPDATE products SET name = ?, price = ?, category = ?, image_url = ? WHERE id = ?");
        $stmt->execute([$name, $price, $category, $image_url, $id]);

        // Aggiorna ingredienti
        $db->prepare("DELETE FROM product_ingredients WHERE product_id = ?")->execute([$id]);
        if (!empty($selected_ingredients)) {
            $stmt_ing = $db->prepare("INSERT INTO product_ingredients (product_id, ingredient_id) VALUES (?, ?)");
            foreach ($selected_ingredients as $ing_id) {
                $stmt_ing->execute([$id, $ing_id]);
            }
        }
        $success = "Prodotto aggiornato correttamente.";
    }
}


// Elimina prodotto
if (isset($_GET['delete'])) {
    $stmt = $db->prepare("UPDATE products SET is_deleted = 1 WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    header("Location: products.php");
    exit;
}

require_once '../includes/admin_header.php';

$products = $db->query("SELECT * FROM products WHERE is_deleted = 0 ORDER BY category, name")->fetchAll();
$all_ingredients = $db->query("SELECT * FROM ingredients ORDER BY name")->fetchAll();

$category_emojis = [
    'Pane' => '🍞',
    'Pizze' => '🍕',
    'La Briocha' => '🥐'
];
?>

<div class="admin-actions" style="margin-bottom: 2rem;">
    <button onclick="document.getElementById('add-product-form').toggleAttribute('hidden')" class="btn" style="background: var(--admin-primary); color: white;">
        <i class="fas fa-plus"></i> Aggiungi Nuovo Prodotto
    </button>
</div>

<?php if (isset($success)): ?>
    <div style="background: #e8f5e9; color: #2e7d32; padding: 1rem; border-radius: 4px; margin-bottom: 1.5rem; border-left: 5px solid #2e7d32;">
        <i class="fas fa-check-circle"></i> <?php echo $success; ?>
    </div>
<?php endif; ?>

<?php if (isset($error)): ?>
    <div style="background: #ffebee; color: #c62828; padding: 1rem; border-radius: 4px; margin-bottom: 1.5rem; border-left: 5px solid #c62828;">
        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
    </div>
<?php endif; ?>

<!-- Form Aggiunta -->
<div id="add-product-form" class="card" style="margin-bottom: 2rem; background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);" hidden>
    <h3>Nuovo Prodotto</h3>
    <form method="POST" enctype="multipart/form-data">
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
            <div>
                <label style="display: block; margin-bottom: 0.5rem;">Nome Prodotto</label>
                <input type="text" name="name" required placeholder="es. Pane ai Cereali" style="width: 100%; padding: 0.8rem; border: 1px solid #ddd; border-radius: 4px;">
            </div>
            <div>
                <label style="display: block; margin-bottom: 0.5rem;">Categoria</label>
                <select name="category" required style="width: 100%; padding: 0.8rem; border: 1px solid #ddd; border-radius: 4px;">
                    <option value="Pane">🍞 Pane</option>
                    <option value="Pizze">🍕 Pizze</option>
                    <option value="La Briocha">🥐 La Briocha</option>
                </select>
            </div>
            <div>
                <label style="display: block; margin-bottom: 0.5rem;">Prezzo (€)</label>
                <input type="number" step="0.01" name="price" required placeholder="es. 4.50" style="width: 100%; padding: 0.8rem; border: 1px solid #ddd; border-radius: 4px;">
            </div>
            <div>
                <label style="display: block; margin-bottom: 0.5rem;">Carica Immagine</label>
                <input type="file" name="image_file" accept="image/*" style="width: 100%; padding: 0.5rem; border: 1px solid #ddd; border-radius: 4px; background: #fdfdfd;">
                <p style="font-size: 0.75rem; color: #666; margin-top: 0.3rem;">Oppure inserisci URL:</p>
                <input type="text" name="image_url" placeholder="photo/nome_file.jpg o http://..." style="width: 100%; padding: 0.8rem; border: 1px solid #ddd; border-radius: 4px;">
            </div>
        </div>
        
        <div style="margin-top: 1rem;">
            <label style="display: block; margin-bottom: 0.5rem;">Seleziona Ingredienti</label>
            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 0.5rem; background: #f9f9f9; padding: 1rem; border-radius: 4px; border: 1px solid #ddd; max-height: 200px; overflow-y: auto;">
                <?php if (empty($all_ingredients)): ?>
                    <p style="color: #666; font-size: 0.9rem;">Nessun ingrediente trovato. <a href="ingredients.php">Aggiungine uno ora</a>.</p>
                <?php else: ?>
                    <?php foreach ($all_ingredients as $ing): ?>
                        <label style="font-size: 0.9rem; display: flex; align-items: center; cursor: pointer;">
                            <input type="checkbox" name="ingredients[]" value="<?php echo $ing['id']; ?>" style="margin-right: 8px; width: auto;">
                            <?php echo htmlspecialchars($ing['name']); ?>
                        </label>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        
        <div style="margin-top: 1.5rem;">
            <button type="submit" name="add_product" class="btn" style="background: var(--admin-primary); color: white; padding: 0.8rem 2rem;">Salva Prodotto</button>
            <button type="button" onclick="document.getElementById('add-product-form').setAttribute('hidden', 'true')" class="btn" style="background: #eee;">Annulla</button>
        </div>
    </form>
</div>

<!-- Lista Prodotti -->
<div class="admin-table-container">
    <table class="admin-table">
        <thead>
            <tr>
                <th>Prodotto</th>
                <th>Categoria</th>
                <th>Prezzo</th>
                <th>Ingredienti</th>
                <th style="text-align: right;">Azioni</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($products as $p): 
                $p_ing_stmt = $db->prepare("SELECT i.name FROM ingredients i JOIN product_ingredients pi ON i.id = pi.ingredient_id WHERE pi.product_id = ?");
                $p_ing_stmt->execute([$p['id']]);
                $p_ingredients = $p_ing_stmt->fetchAll(PDO::FETCH_COLUMN);

                $p_ing_ids_stmt = $db->prepare("SELECT ingredient_id FROM product_ingredients WHERE product_id = ?");
                $p_ing_ids_stmt->execute([$p['id']]);
                $p_ingredient_ids = $p_ing_ids_stmt->fetchAll(PDO::FETCH_COLUMN);
            ?>
                <tr>
                    <td style="display: flex; align-items: center; gap: 1rem;">
                        <?php if ($p['image_url']): 
                            // Pulizia del percorso da eventuali caratteri extra come @ o spazi
                            $clean_url = trim($p['image_url'], " @\t\n\r\0\x0B");
                            
                            $is_external = (strpos($clean_url, 'http') === 0);
                            $is_already_relative = (strpos($clean_url, 'photo/') === 0);
                            
                            if ($is_external) {
                                $img_src = $clean_url;
                            } elseif ($is_already_relative) {
                                $img_src = '../' . $clean_url;
                            } else {
                                // Rimuoviamo eventuale slash iniziale se presente dopo la pulizia
                                $img_src = '../photo/' . ltrim($clean_url, '/');
                            }
                        ?>
                            <img src="<?php echo htmlspecialchars($img_src); ?>" alt="" style="width: 50px; height: 50px; object-fit: cover; border-radius: 4px;">
                        <?php else: ?>
                            <div style="width: 50px; height: 50px; background: #eee; border-radius: 4px; display: grid; place-items: center; font-size: 1.5rem;">🖼️</div>
                        <?php endif; ?>
                        <strong><?php echo htmlspecialchars($p['name']); ?></strong>
                    </td>
                    <td>
                        <span style="background: var(--admin-bg); padding: 0.3rem 0.8rem; border-radius: 20px; font-size: 0.85rem;">
                            <?php echo ($category_emojis[$p['category']] ?? '') . ' ' . $p['category']; ?>
                        </span>
                    </td>
                    <td style="font-weight: bold; color: var(--admin-secondary);">€<?php echo number_format($p['price'], 2); ?></td>
                    <td style="font-size: 0.85rem; color: #666; max-width: 300px;">
                        <?php echo !empty($p_ingredients) ? implode(', ', array_map('htmlspecialchars', $p_ingredients)) : '<em style="color:#ccc;">Nessun ingrediente</em>'; ?>
                    </td>
                    <td style="text-align: right;">
                        <button onclick="document.getElementById('edit-form-<?php echo $p['id']; ?>').toggleAttribute('hidden')" class="btn btn-sm" style="color: var(--admin-primary); background: none; border: 1px solid var(--admin-primary);">
                            <i class="fas fa-edit"></i> Modifica
                        </button>
                        <a href="products.php?delete=<?php echo $p['id']; ?>" onclick="return confirm('Eliminare questo prodotto dal catalogo?')" class="btn btn-sm" style="color: #c0392b; background: none; border: 1px solid #c0392b; text-decoration: none;">
                            <i class="fas fa-trash"></i> Elimina
                        </a>
                    </td>
                </tr>
                <tr id="edit-form-<?php echo $p['id']; ?>" hidden>
                    <td colspan="5" style="background: #f9f9f9; padding: 2rem;">
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
                            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1rem;">
                                <div>
                                    <label style="display: block; margin-bottom: 0.5rem;">Nome Prodotto</label>
                                    <input type="text" name="name" value="<?php echo htmlspecialchars($p['name']); ?>" required style="width: 100%; padding: 0.6rem; border: 1px solid #ddd; border-radius: 4px;">
                                </div>
                                <div>
                                    <label style="display: block; margin-bottom: 0.5rem;">Categoria</label>
                                    <select name="category" required style="width: 100%; padding: 0.6rem; border: 1px solid #ddd; border-radius: 4px;">
                                        <option value="Pane" <?php echo $p['category'] === 'Pane' ? 'selected' : ''; ?>>🍞 Pane</option>
                                        <option value="Pizze" <?php echo $p['category'] === 'Pizze' ? 'selected' : ''; ?>>🍕 Pizze</option>
                                        <option value="La Briocha" <?php echo $p['category'] === 'La Briocha' ? 'selected' : ''; ?>>🥐 La Briocha</option>
                                    </select>
                                </div>
                                <div>
                                    <label style="display: block; margin-bottom: 0.5rem;">Prezzo (€)</label>
                                    <input type="number" step="0.01" name="price" value="<?php echo $p['price']; ?>" required style="width: 100%; padding: 0.6rem; border: 1px solid #ddd; border-radius: 4px;">
                                </div>
                                <div>
                                    <label style="display: block; margin-bottom: 0.5rem;">Carica Nuova Immagine</label>
                                    <input type="file" name="image_file" accept="image/*" style="width: 100%; padding: 0.4rem; border: 1px solid #ddd; border-radius: 4px; background: #fff;">
                                    <small style="color: #888; font-style: italic;">Nota: se carichi un file, l'URL sotto verrà ignorato.</small>
                                    <p style="font-size: 0.75rem; color: #666; margin-top: 0.3rem;">Oppure aggiorna URL:</p>
                                    <input type="text" name="image_url" value="<?php echo htmlspecialchars($p['image_url'] ?? ''); ?>" style="width: 100%; padding: 0.6rem; border: 1px solid #ddd; border-radius: 4px;">
                                </div>
                            </div>
                            <div style="margin-top: 1rem;">
                                <label style="display: block; margin-bottom: 0.5rem;">Ingredienti</label>
                                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 0.5rem; background: #fff; padding: 0.8rem; border: 1px solid #ddd; border-radius: 4px; max-height: 150px; overflow-y: auto;">
                                    <?php foreach ($all_ingredients as $ing): ?>
                                        <label style="font-size: 0.85rem; display: flex; align-items: center; cursor: pointer;">
                                            <input type="checkbox" name="ingredients[]" value="<?php echo $ing['id']; ?>" <?php echo in_array($ing['id'], $p_ingredient_ids) ? 'checked' : ''; ?> style="margin-right: 6px; width: auto;">
                                            <?php echo htmlspecialchars($ing['name']); ?>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <div style="margin-top: 1rem;">
                                <button type="submit" name="edit_product" class="btn btn-sm" style="background: var(--admin-primary); color: white;">Salva Modifiche</button>
                                <button type="button" onclick="document.getElementById('edit-form-<?php echo $p['id']; ?>').setAttribute('hidden', 'true')" class="btn btn-sm">Annulla</button>
                            </div>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once '../includes/admin_footer.php'; ?>
