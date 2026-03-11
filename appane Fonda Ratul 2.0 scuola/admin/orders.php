<?php
require_once '../includes/db.php';

if (!is_admin()) {
    header("Location: ../login.php");
    exit;
}

// Azioni bulk
if (isset($_POST['bulk_action'])) {
    $order_ids = $_POST['order_ids'] ?? [];
    $action = $_POST['action'];
    
    if (!empty($order_ids) && !empty($action)) {
        $placeholders = implode(',', array_fill(0, count($order_ids), '?'));
        $stmt = $db->prepare("UPDATE orders SET status = ? WHERE id IN ($placeholders)");
        $stmt->execute(array_merge([$action], $order_ids));
        $success = "Azione bulk '" . htmlspecialchars($action) . "' applicata a " . count($order_ids) . " ordini.";
    }
}

// Aggiorna ordine
if (isset($_POST['update_order'])) {
    $order_id = $_POST['order_id'];
    $admin_note = $_POST['admin_note'];
    $actual_amount = $_POST['actual_amount'];
    $status = $_POST['status'];
    
    $stmt = $db->prepare("UPDATE orders SET admin_note = ?, actual_amount = ?, status = ? WHERE id = ?");
    $stmt->execute([$admin_note, $actual_amount, $status, $order_id]);
    $success = "Ordine #$order_id aggiornato correttamente.";
}

// Rimuovi prodotto
if (isset($_GET['remove_item']) && isset($_GET['order_id'])) {
    $item_id = $_GET['remove_item'];
    $order_id = $_GET['order_id'];
    
    $stmt = $db->prepare("DELETE FROM order_items WHERE id = ? AND order_id = ?");
    $stmt->execute([$item_id, $order_id]);
    
    $new_total = $db->query("SELECT SUM(quantity * price_at_order) FROM order_items WHERE order_id = $order_id")->fetchColumn();
    $db->prepare("UPDATE orders SET total_amount = ? WHERE id = ?")->execute([$new_total ?: 0, $order_id]);
    
    header("Location: orders.php?view=" . $order_id);
    exit;
}

require_once '../includes/admin_header.php';

$filter_status = $_GET['status'] ?? '';
$query = "SELECT o.*, u.name as user_name FROM orders o LEFT JOIN users u ON o.user_id = u.id";
if ($filter_status) {
    $query .= " WHERE o.status = " . $db->quote($filter_status);
}
$query .= " ORDER BY o.created_at DESC";
$orders = $db->query($query)->fetchAll();

$status_colors = [
    'Confermato' => '#2ecc71',
    'Consegnato' => '#3498db',
    'Annullato' => '#e74c3c'
];
?>

<div class="filter-section" style="margin-bottom: 2rem; background: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
        <h3 style="margin: 0;"><i class="fas fa-filter"></i> Filtra Ordini</h3>
        <div>
            <a href="orders.php" class="btn btn-sm" style="background: <?php echo !$filter_status ? 'var(--admin-primary)' : '#eee'; ?>; color: <?php echo !$filter_status ? 'white' : '#333'; ?>; text-decoration: none;">Tutti</a>
            <?php foreach ($status_colors as $status => $color): ?>
                <a href="orders.php?status=<?php echo urlencode($status); ?>" class="btn btn-sm" style="background: <?php echo $filter_status === $status ? $color : '#eee'; ?>; color: <?php echo $filter_status === $status ? 'white' : '#333'; ?>; text-decoration: none;"><?php echo $status; ?></a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php if (isset($success)): ?>
    <div style="background: #e8f5e9; color: #2e7d32; padding: 1rem; border-radius: 4px; margin-bottom: 1.5rem; border-left: 5px solid #2e7d32;">
        <i class="fas fa-check-circle"></i> <?php echo $success; ?>
    </div>
<?php endif; ?>

<form method="POST" id="bulk-form">
    <div style="background: #fff; padding: 1rem; border-radius: 8px; margin-bottom: 1rem; display: flex; align-items: center; gap: 1rem; border: 1px solid #eee;">
        <span style="font-weight: bold; color: #666;"><i class="fas fa-tasks"></i> Azioni Bulk:</span>
        <select name="action" style="padding: 0.5rem; border-radius: 4px; border: 1px solid #ddd;">
            <option value="">-- Seleziona Azione --</option>
            <option value="Confermato">Conferma Selezionati</option>
            <option value="Consegnato">Segna come Consegnati</option>
            <option value="Annullato">Annulla Selezionati</option>
        </select>
        <button type="submit" name="bulk_action" class="btn btn-sm" style="background: var(--admin-secondary); color: white;">Applica a selezionati</button>
    </div>

    <div class="admin-table-container">
        <table class="admin-table">
            <thead>
                <tr>
                    <th style="width: 40px;"><input type="checkbox" onclick="toggleAll(this)"></th>
                    <th>ID</th>
                    <th>Cliente</th>
                    <th>Data</th>
                    <th>CAP</th>
                    <th>Stato</th>
                    <th>Totale</th>
                    <th style="text-align: right;">Azioni</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $o): ?>
                    <tr>
                        <td><input type="checkbox" name="order_ids[]" value="<?php echo $o['id']; ?>"></td>
                        <td>#<?php echo $o['id']; ?></td>
                        <td>
                            <strong><?php echo htmlspecialchars($o['user_name'] ?: $o['guest_name']); ?></strong>
                            <?php if (!$o['user_id']): ?> <small style="color: #666;">(Ospite)</small> <?php endif; ?>
                        </td>
                        <td><?php echo date('d/m/Y H:i', strtotime($o['created_at'])); ?></td>
                        <td>
                            <span style="<?php echo strpos($o['delivery_cap'], '34') !== 0 ? 'color: #e67e22; font-weight: bold;' : ''; ?>">
                                <?php echo htmlspecialchars($o['delivery_cap']); ?>
                            </span>
                        </td>
                        <td>
                            <span style="background: <?php echo $status_colors[$o['status']] ?? '#eee'; ?>; color: white; padding: 0.2rem 0.6rem; border-radius: 4px; font-size: 0.8rem; font-weight: bold;">
                                <?php echo $o['status']; ?>
                            </span>
                        </td>
                        <td style="font-weight: bold;">€<?php echo number_format($o['total_amount'], 2); ?></td>
                        <td style="text-align: right;">
                            <button type="button" onclick="document.getElementById('order-details-<?php echo $o['id']; ?>').toggleAttribute('hidden')" class="btn btn-sm" style="background: var(--admin-primary); color: white;">
                                <i class="fas fa-eye"></i> Gestisci
                            </button>
                        </td>
                    </tr>
                    <tr id="order-details-<?php echo $o['id']; ?>" <?php echo (isset($_GET['view']) && $_GET['view'] == $o['id']) ? '' : 'hidden'; ?>>
                        <td colspan="8" style="background: #fdfbf7; padding: 2rem; border-left: 4px solid var(--admin-primary);">
                            <!-- Dettagli ordine (stessi di prima, ma con colspan 8) -->
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
                                <div>
                                    <h4 style="color: var(--admin-primary); margin-top: 0;"><i class="fas fa-truck"></i> Dettagli Consegna</h4>
                                    <p><strong>Indirizzo:</strong> <?php echo htmlspecialchars($o['delivery_address']); ?> (<?php echo htmlspecialchars($o['delivery_cap']); ?>)</p>
                                    <p><strong>Telefono:</strong> <?php echo htmlspecialchars($o['guest_phone'] ?: 'Vedi anagrafica utente'); ?></p>
                                    
                                    <h4 style="color: var(--admin-primary); margin-top: 1.5rem;"><i class="fas fa-list"></i> Prodotti Ordinati</h4>
                                    <table style="width: 100%; border-collapse: collapse; margin-top: 0.5rem;">
                                        <?php
                                        $stmt_items = $db->prepare("SELECT oi.*, p.name FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
                                        $stmt_items->execute([$o['id']]);
                                        $items = $stmt_items->fetchAll();
                                        foreach ($items as $item): ?>
                                            <tr style="border-bottom: 1px solid #eee;">
                                                <td style="padding: 0.5rem 0;"><strong><?php echo htmlspecialchars($item['name']); ?></strong></td>
                                                <td style="padding: 0.5rem 0;">x<?php echo $item['quantity']; ?></td>
                                                <td style="padding: 0.5rem 0; text-align: right;">€<?php echo number_format($item['price_at_order'] * $item['quantity'], 2); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </table>
                                </div>
                                
                                <div style="background: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
                                    <h4 style="color: var(--admin-primary); margin-top: 0;"><i class="fas fa-edit"></i> Azioni Rapide</h4>
                                    <form method="POST">
                                        <input type="hidden" name="order_id" value="<?php echo $o['id']; ?>">
                                        <div style="margin-bottom: 1rem;">
                                            <select name="status" style="width: 100%; padding: 0.8rem; border: 1px solid #ddd; border-radius: 4px; font-weight: bold;">
                                                <?php foreach ($status_colors as $status => $color): ?>
                                                    <option value="<?php echo $status; ?>" <?php echo $o['status'] === $status ? 'selected' : ''; ?>><?php echo $status; ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <button type="submit" name="update_order" class="btn" style="width: 100%; background: var(--admin-primary); color: white; padding: 0.8rem;">Aggiorna Stato</button>
                                    </form>
                                </div>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</form>

<script>
function toggleAll(source) {
    checkboxes = document.getElementsByName('order_ids[]');
    for(var i=0, n=checkboxes.length;i<n;i++) {
        checkboxes[i].checked = source.checked;
    }
}
</script>

<?php require_once '../includes/admin_footer.php'; ?>
