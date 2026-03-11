<?php
require_once '../includes/db.php';

if (!is_admin()) {
    header("Location: ../login.php");
    exit;
}

// Elimina da storico
if (isset($_GET['delete_history'])) {
    $history_id = (int)$_GET['delete_history'];
    $db->prepare("DELETE FROM menu_history WHERE id = ?")->execute([$history_id]);
    header("Location: menu.php?success=history_deleted");
    exit;
}

// Caricamento da storico
if (isset($_GET['load_history'])) {
    $history_id = (int)$_GET['load_history'];
    $history_item = $db->query("SELECT product_ids FROM menu_history WHERE id = $history_id")->fetch();
    
    if ($history_item && !empty($history_item['product_ids'])) {
        $items = explode(',', $history_item['product_ids']);
        
        $db->beginTransaction();
        $db->exec("DELETE FROM weekly_menu");
        $stmt = $db->prepare("INSERT INTO weekly_menu (product_id) VALUES (?)");
        foreach ($items as $pid) {
            if (!empty($pid)) {
                $stmt->execute([(int)$pid]);
            }
        }
        $db->commit();
        header("Location: menu.php?success=history_loaded");
        exit;
    }
}

if (isset($_POST['save_menu'])) {
    $selected_products = $_POST['menu_items'] ?? [];
    $menu_name = $_POST['menu_name'] ?: "Menu del " . date('d/m/Y');
    
    $db->beginTransaction();
    // Aggiorna menu attuale
    $db->exec("DELETE FROM weekly_menu");
    $stmt = $db->prepare("INSERT INTO weekly_menu (product_id) VALUES (?)");
    foreach ($selected_products as $pid) {
        $stmt->execute([$pid]);
    }
    
    // Salva nello storico
    $stmt_hist = $db->prepare("INSERT INTO menu_history (menu_name, product_ids) VALUES (?, ?)");
    $stmt_hist->execute([$menu_name, implode(',', $selected_products)]);
    
    $db->commit();
    $success = "Menù pubblicato e salvato nello storico!";
}

require_once '../includes/admin_header.php';

$products = $db->query("SELECT * FROM products WHERE is_deleted = 0 ORDER BY category, name")->fetchAll();
$product_names_map = [];
foreach ($products as $p) {
    $product_names_map[$p['id']] = $p['name'];
}
$current_menu = $db->query("SELECT product_id FROM weekly_menu")->fetchAll(PDO::FETCH_COLUMN);
$history = $db->query("SELECT * FROM menu_history ORDER BY created_at DESC LIMIT 10")->fetchAll();

// LOGICA DI IDENTIFICAZIONE MENU ATTIVO
$current_menu_check = $current_menu;
sort($current_menu_check);
$current_signature = implode(',', $current_menu_check);

$active_menu_label = "Personalizzato";
foreach ($history as $h) {
    $h_ids = explode(',', $h['product_ids']);
    sort($h_ids);
    if (implode(',', $h_ids) === $current_signature && !empty($current_signature)) {
        $active_menu_label = $h['menu_name'];
        break;
    }
}

$category_emojis = [
    'Pane' => '🍞',
    'Pizze' => '🍕',
    'La Briocha' => '🥐'
];
?>

<div style="display: grid; grid-template-columns: 3fr 1fr; gap: 2rem;">
    <div class="card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; border-bottom: 1px solid #eee; padding-bottom: 1rem;">
            <h2 style="margin: 0;"><i class="fas fa-calendar-alt"></i> Crea Menù Settimanale</h2>
            <div style="text-align: right;">
                <small style="display: block; color: #666; text-transform: uppercase; font-size: 0.7rem; font-weight: bold;">Stato Attuale sul Sito:</small>
                <span class="badge badge-success" style="padding: 0.4rem 0.8rem; font-size: 0.9rem;">
                    <i class="fas fa-globe"></i> <?php echo htmlspecialchars($active_menu_label); ?>
                </span>
            </div>
        </div>
        
        <?php if (isset($success) || isset($_GET['success'])): ?>
            <div style="background: #e8f5e9; color: #2e7d32; padding: 1rem; border-radius: 4px; margin-bottom: 1.5rem; border-left: 5px solid #2e7d32;">
                <i class="fas fa-check-circle"></i> 
                <?php 
                    if (isset($success)) echo $success;
                    elseif ($_GET['success'] == 'history_loaded') echo "Menù caricato dallo storico!";
                    elseif ($_GET['success'] == 'history_deleted') echo "Menù rimosso dallo storico.";
                    else echo 'Operazione completata!';
                ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div style="margin-bottom: 2rem; background: #fdfbf7; padding: 1.5rem; border-radius: 8px; border: 1px solid var(--admin-bg);">
                <label style="display: block; margin-bottom: 0.5rem; font-weight: bold;">Nome del nuovo Menù</label>
                <input type="text" name="menu_name" placeholder="es. Menù Pasquale, Menù Autunnale..." style="width: 100%; padding: 0.8rem; border: 1px solid #ddd; border-radius: 4px;">
                <small style="color: #666;">Lascia vuoto per usare la data odierna.</small>
            </div>

            <?php 
            $current_cat = "";
            foreach ($products as $p): 
                if ($p['category'] !== $current_cat): 
                    $current_cat = $p['category'];
                    $emoji = $category_emojis[$current_cat] ?? '📦';
                    echo "<h3 style='margin-top: 2.5rem; color: var(--admin-primary); border-bottom: 2px solid var(--admin-bg); padding-bottom: 0.5rem;'>$emoji $current_cat</h3>";
                endif;
                $is_checked = in_array($p['id'], $current_menu);
            ?>
                <label style="display: flex; align-items: center; padding: 1rem; border-bottom: 1px solid #f0f0f0; cursor: pointer; transition: background 0.2s; <?php echo $is_checked ? 'background: #fdfbf7;' : ''; ?>">
                    <input type="checkbox" name="menu_items[]" value="<?php echo $p['id']; ?>" <?php echo $is_checked ? 'checked' : ''; ?> style="width: 20px; height: 20px; margin-right: 1.5rem;">
                    <div style="flex: 1;">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <strong><?php echo htmlspecialchars($p['name']); ?></strong>
                            <span style="color: var(--admin-secondary); font-weight: bold;">€<?php echo number_format($p['price'], 2); ?></span>
                        </div>
                    </div>
                </label>
            <?php endforeach; ?>

            <div style="margin-top: 3rem; text-align: center;">
                <button type="submit" name="save_menu" class="btn" style="background: var(--admin-primary); color: white; padding: 1.2rem 4rem; font-size: 1.2rem; border-radius: 50px; border: none; cursor: pointer; box-shadow: 0 4px 15px rgba(82, 103, 39, 0.3);">
                    <i class="fas fa-paper-plane"></i> Pubblica e Salva Menù
                </button>
            </div>
        </form>
    </div>

    <div class="card" style="height: fit-content;">
        <h3 style="margin-top: 0;"><i class="fas fa-history"></i> Storico Recenti</h3>
        <p style="font-size: 0.85rem; color: #666; margin-bottom: 1.5rem;">Carica o identifica il menù attivo.</p>
        
        <div style="display: flex; flex-direction: column; gap: 1rem;">
            <?php foreach ($history as $h): 
                $h_ids = explode(',', $h['product_ids']);
                sort($h_ids);
                $is_active = (implode(',', $h_ids) === $current_signature && !empty($current_signature));
            ?>
                <div style="padding: 1.25rem; border-radius: 12px; border: 1px solid <?php echo $is_active ? 'var(--success)' : '#eee'; ?>; background: <?php echo $is_active ? 'var(--success-bg)' : 'white'; ?>; position: relative; transition: transform 0.2s;">
                    <?php if (!$is_active): ?>
                        <a href="menu.php?delete_history=<?php echo $h['id']; ?>" 
                           style="position: absolute; top: 10px; right: 10px; color: #e74c3c; opacity: 0.6;" 
                           onclick="return confirm('Eliminare questo menù dallo storico?')">
                            <i class="fas fa-trash"></i>
                        </a>
                    <?php endif; ?>
                    
                    <div style="font-weight: 800; font-family: 'Playfair Display', serif; color: <?php echo $is_active ? 'var(--success)' : 'var(--text)'; ?>; padding-right: 20px;">
                        <?php echo htmlspecialchars($h['menu_name'] ?? 'Senza Nome'); ?>
                    </div>
                    <div style="font-size: 0.75rem; color: #999; margin-bottom: 1rem;">
                        Creato il <?php echo date('d/m/Y', strtotime($h['created_at'])); ?>
                    </div>

                    <?php 
                        $h_pnames = [];
                        foreach (explode(',', $h['product_ids']) as $pid) {
                            if (isset($product_names_map[$pid])) $h_pnames[] = $product_names_map[$pid];
                        }
                    ?>
                    <details style="margin-bottom: 1rem; font-size: 0.8rem;">
                        <summary style="cursor: pointer; color: var(--primary); font-weight: 700; opacity: 0.8;">
                            Mostra prodotti (<?php echo count($h_pnames); ?>)
                        </summary>
                        <ul style="margin-top: 0.5rem; padding-left: 1.2rem; color: #666; font-family: var(--body-font); font-weight: 500;">
                            <?php foreach ($h_pnames as $pname): ?>
                                <li><?php echo htmlspecialchars($pname); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </details>

                    <?php if ($is_active): ?>
                        <div style="color: var(--success); font-weight: 800; font-size: 0.8rem; text-align: center; padding: 0.5rem; border: 1px solid var(--success); border-radius: 8px; background: white;">
                            <i class="fas fa-check-circle"></i> ATTUALMENTE ONLINE
                        </div>
                    <?php else: ?>
                        <a href="menu.php?load_history=<?php echo $h['id']; ?>" class="btn btn-sm" style="background: white; color: #333; font-size: 0.75rem; width: 100%; text-align: center; border: 1px solid #ddd; padding: 0.5rem;" onclick="return confirm('Caricare questo menù? Il menù attuale sul sito verrà sostituito.')">
                            Carica questo
                        </a>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            
            <?php if (empty($history)): ?>
                <p style="font-size: 0.85rem; color: #ccc; font-style: italic;">Nessun menù in archivio.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once '../includes/admin_footer.php'; ?>
