<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/image_helper.php';

if (!isset($_SESSION['user_id']) || !is_admin()) {
    header("Location: ../login.php");
    exit;
}

// Statuses — reduced set as requested
$statuses = ['Da confermare', 'Confermato', 'Consegnato', 'Annullato'];

// --- Handle status update ---
if (isset($_POST['update_status'])) {
    $new_status  = $_POST['status'];
    $order_id    = (int)$_POST['order_id'];
    $admin_note  = $_POST['admin_note'];

    $db->prepare("UPDATE orders SET status = ?, admin_note = ? WHERE id = ?")
       ->execute([$new_status, $admin_note, $order_id]);

    // Auto-notification when order is marked as delivered
    if ($new_status === 'Consegnato') {
        // Find the registered user for this order (guests have no account to notify)
        $order_row = $db->prepare("SELECT user_id, id FROM orders WHERE id = ?");
        $order_row->execute([$order_id]);
        $order_row = $order_row->fetch();

        if (!empty($order_row['user_id'])) {
            $auto_msg = "Il tuo ordine #$order_id è stato consegnato. Grazie per aver scelto Appane! 🍞";
            $db->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)")
               ->execute([$order_row['user_id'], $auto_msg]);
        }
    }

    header("Location: orders.php?updated=1");
    exit;
}

// --- Handle manual notification ---
if (isset($_POST['send_notification'])) {
    $target_user_id = (int)$_POST['notif_user_id'];
    $message        = trim($_POST['notif_message']);
    $order_id_ref   = (int)$_POST['order_id'];

    if ($target_user_id > 0 && $message !== '') {
        $db->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)")
           ->execute([$target_user_id, $message]);
    }
    header("Location: orders.php?notif_sent=1#order-" . $order_id_ref);
    exit;
}

// --- Filters ---
$where  = [];
$params = [];

$filter_status = $_GET['status'] ?? '';
$filter_search = trim($_GET['search'] ?? '');

if ($filter_status) {
    $where[]  = "o.status = ?";
    $params[] = $filter_status;
}

if ($filter_search) {
    $where[]  = "(o.id = ? OR o.guest_name LIKE ? OR o.guest_email LIKE ? OR u.name LIKE ? OR u.email LIKE ?)";
    $params[] = is_numeric($filter_search) ? (int)$filter_search : 0;
    $params[] = "%$filter_search%";
    $params[] = "%$filter_search%";
    $params[] = "%$filter_search%";
    $params[] = "%$filter_search%";
}

$where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $db->prepare("
    SELECT o.*,
           u.id        AS registered_user_id,
           COALESCE(u.name,  o.guest_name)  AS customer_name,
           COALESCE(u.email, o.guest_email) AS customer_email,
           COALESCE(u.phone, o.guest_phone) AS customer_phone
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
    $where_sql
    ORDER BY
        CASE o.status WHEN 'Da confermare' THEN 0 ELSE 1 END,
        o.created_at DESC
");
$stmt->execute($params);
$orders = $stmt->fetchAll();

$pending_count = (int)$db->query("SELECT COUNT(*) FROM orders WHERE status = 'Da confermare'")->fetchColumn();

require_once __DIR__ . '/../includes/admin_header.php';
?>

<div class="content-wrapper">

    <div class="admin-header">
        <h2>
            <i class="fas fa-receipt"></i> Gestione Ordini
            <?php if ($pending_count > 0): ?>
                <span class="badge badge-danger" style="margin-left:10px; font-size:12px;"><?php echo $pending_count; ?> in attesa</span>
            <?php endif; ?>
        </h2>
        <span class="user-info"><?php echo count($orders); ?> ordini trovati</span>
    </div>

    <?php if (isset($_GET['updated'])): ?>
        <div class="alert alert-success" style="margin-bottom:16px;"><i class="fas fa-check"></i> Ordine aggiornato con successo.</div>
    <?php endif; ?>
    <?php if (isset($_GET['notif_sent'])): ?>
        <div class="alert alert-success" style="margin-bottom:16px;"><i class="fas fa-bell"></i> Notifica inviata al cliente.</div>
    <?php endif; ?>

    <!-- Filters -->
    <div class="card" style="margin-bottom:20px;">
        <form method="GET" style="display:flex; gap:12px; align-items:flex-end; flex-wrap:wrap;">
            <div>
                <label>Cerca (nome, email, #ordine)</label>
                <input type="text" name="search" value="<?php echo htmlspecialchars($filter_search); ?>" placeholder="es. Mario, #42..." style="width:220px;">
            </div>
            <div>
                <label>Stato</label>
                <select name="status" style="width:190px;">
                    <option value="">— Tutti —</option>
                    <?php foreach ($statuses as $s): ?>
                        <option value="<?php echo $s; ?>" <?php echo $filter_status === $s ? 'selected' : ''; ?>>
                            <?php echo $s; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="display:flex; gap:8px;">
                <button type="submit" class="btn-admin btn-primary"><i class="fas fa-search"></i> Filtra</button>
                <a href="orders.php" class="btn-admin btn-secondary">Reset</a>
            </div>
        </form>
    </div>

    <!-- Orders list -->
    <?php if (empty($orders)): ?>
        <div class="card" style="text-align:center; padding:40px; color:#7f8c8d;">
            <i class="fas fa-inbox" style="font-size:2rem; margin-bottom:12px; display:block;"></i>
            Nessun ordine trovato.
        </div>
    <?php else: ?>
        <?php foreach ($orders as $order): ?>
            <?php
            $badge_map = [
                'Da confermare' => 'badge-warning',
                'Confermato'    => 'badge-info',
                'Consegnato'    => 'badge-success',
                'Annullato'     => 'badge-danger',
            ];
            $badge       = $badge_map[$order['status']] ?? 'badge-info';
            $is_pending  = $order['status'] === 'Da confermare';
            $has_account = !empty($order['registered_user_id']);
            $out_of_zone = $order['delivery_cap'] !== '34100';
            ?>

            <div class="card" id="order-<?php echo $order['id']; ?>"
                 style="margin-bottom:16px; <?php echo $is_pending ? 'border-left:4px solid #e67e22;' : ''; ?>">

                <!-- Header row -->
                <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:12px; margin-bottom:14px;">
                    <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                        <strong style="font-size:15px;">Ordine #<?php echo $order['id']; ?></strong>
                        <span style="color:#7f8c8d; font-size:13px;">
                            <?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?>
                        </span>
                        <span class="badge <?php echo $badge; ?>"><?php echo $order['status']; ?></span>
                        <?php if (!$has_account): ?>
                            <span class="badge badge-info">Ospite</span>
                        <?php endif; ?>
                        <?php if ($out_of_zone): ?>
                            <span class="badge badge-danger" title="CAP fuori zona 34100">
                                <i class="fas fa-map-marker-alt"></i> CAP <?php echo htmlspecialchars($order['delivery_cap']); ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <strong style="font-size:16px; color:#526727;">
                        &euro;<?php echo number_format($order['total_amount'], 2); ?>
                    </strong>
                </div>

                <!-- Quick approve/reject — only for pending out-of-zone orders -->
                <?php if ($is_pending): ?>
                    <div style="background:#fff8e1; border:1px solid #f6c943; border-radius:6px; padding:12px 14px; margin-bottom:14px; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px;">
                        <div style="font-size:13px; font-weight:600; color:#856404;">
                            <i class="fas fa-exclamation-triangle" style="margin-right:6px;"></i>
                            CAP <?php echo htmlspecialchars($order['delivery_cap']); ?> — fuori zona 34100. Approvare o rifiutare?
                        </div>
                        <div style="display:flex; gap:8px;">
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="order_id"   value="<?php echo $order['id']; ?>">
                                <input type="hidden" name="status"     value="Confermato">
                                <input type="hidden" name="admin_note" value="">
                                <button type="submit" name="update_status" class="btn-admin" style="background:#27ae60; color:#fff;">
                                    <i class="fas fa-check"></i> Approva
                                </button>
                            </form>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Vuoi annullare questo ordine?')">
                                <input type="hidden" name="order_id"   value="<?php echo $order['id']; ?>">
                                <input type="hidden" name="status"     value="Annullato">
                                <input type="hidden" name="admin_note" value="Ordine annullato: zona non coperta">
                                <button type="submit" name="update_status" class="btn-admin" style="background:#e74c3c; color:#fff;">
                                    <i class="fas fa-times"></i> Rifiuta
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Customer + delivery info -->
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; font-size:13px; margin-bottom:14px; padding:12px; background:#f8f9fb; border-radius:6px;">
                    <div>
                        <div style="font-weight:600; color:#7f8c8d; text-transform:uppercase; font-size:11px; margin-bottom:6px;">Cliente</div>
                        <div>
                            <?php echo htmlspecialchars($order['customer_name'] ?? '—'); ?>
                            <?php if ($has_account): ?>
                                <span style="color:#27ae60; font-size:11px;" title="Account registrato"> <i class="fas fa-user-check"></i></span>
                            <?php endif; ?>
                        </div>
                        <div style="color:#7f8c8d;"><?php echo htmlspecialchars($order['customer_email'] ?? '—'); ?></div>
                        <div style="color:#7f8c8d;"><?php echo htmlspecialchars($order['customer_phone'] ?? '—'); ?></div>
                    </div>
                    <div>
                        <div style="font-weight:600; color:#7f8c8d; text-transform:uppercase; font-size:11px; margin-bottom:6px;">Consegna</div>
                        <div><?php echo htmlspecialchars($order['delivery_address'] ?? '—'); ?></div>
                        <div style="color:#7f8c8d;">CAP: <strong><?php echo htmlspecialchars($order['delivery_cap'] ?? '—'); ?></strong></div>
                    </div>
                </div>

                <?php if ($order['admin_note']): ?>
                    <div style="background:#fff3cd; border-left:3px solid #e67e22; padding:8px 12px; border-radius:0 6px 6px 0; font-size:12px; margin-bottom:14px; color:#856404;">
                        <i class="fas fa-sticky-note" style="margin-right:6px;"></i><?php echo htmlspecialchars($order['admin_note']); ?>
                    </div>
                <?php endif; ?>

                <!-- Products -->
                <details style="margin-bottom:10px;">
                    <summary style="cursor:pointer; font-weight:600; font-size:13px; color:#526727; padding:6px 0;">
                        <i class="fas fa-list" style="margin-right:6px;"></i>Prodotti ordinati
                    </summary>
                    <?php
                    $items_stmt = $db->prepare("
                        SELECT oi.quantity, oi.price_at_order, p.name, p.image_url
                        FROM order_items oi
                        JOIN products p ON oi.product_id = p.id
                        WHERE oi.order_id = ?
                    ");
                    $items_stmt->execute([$order['id']]);
                    $items = $items_stmt->fetchAll();
                    ?>
                    <table class="admin-table" style="margin-top:10px;">
                        <thead>
                            <tr>
                                <th>Prodotto</th>
                                <th>Qtà</th>
                                <th>Prezzo unitario</th>
                                <th>Subtotale</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                                <?php
                                $fallback = 'https://images.unsplash.com/photo-1517433670267-08bbd4be890f?q=80&w=60&auto=format&fit=crop';
                                $img_src  = !empty($item['image_url']) ? get_image_url($item['image_url'], '../') : $fallback;
                                ?>
                                <tr>
                                    <td style="display:flex; align-items:center; gap:10px;">
                                        <img src="<?php echo htmlspecialchars($img_src); ?>"
                                             onerror="this.src='<?php echo $fallback; ?>'"
                                             style="width:36px; height:36px; object-fit:cover; border-radius:4px; flex-shrink:0;">
                                        <?php echo htmlspecialchars($item['name']); ?>
                                    </td>
                                    <td><?php echo $item['quantity']; ?></td>
                                    <td>&euro;<?php echo number_format($item['price_at_order'], 2); ?></td>
                                    <td>&euro;<?php echo number_format($item['price_at_order'] * $item['quantity'], 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </details>

                <!-- Update status -->
                <details style="margin-bottom:10px;">
                    <summary style="cursor:pointer; font-weight:600; font-size:13px; color:#526727; padding:6px 0;">
                        <i class="fas fa-edit" style="margin-right:6px;"></i>Aggiorna stato ordine
                        <?php if ($order['status'] === 'Confermato'): ?>
                            <small style="color:#7f8c8d; font-weight:400;"> — imposta su "Consegnato" per inviare notifica automatica al cliente</small>
                        <?php endif; ?>
                    </summary>
                    <form method="POST" style="margin-top:12px; display:flex; gap:12px; flex-wrap:wrap; align-items:flex-end;">
                        <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                        <div>
                            <label>Stato</label>
                            <select name="status" style="width:190px;">
                                <?php foreach ($statuses as $s): ?>
                                    <option value="<?php echo $s; ?>" <?php echo $order['status'] === $s ? 'selected' : ''; ?>>
                                        <?php echo $s; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div style="flex:1; min-width:200px;">
                            <label>Nota interna (opzionale)</label>
                            <input type="text" name="admin_note"
                                   value="<?php echo htmlspecialchars($order['admin_note'] ?? ''); ?>"
                                   placeholder="es. Consegna posticipata...">
                        </div>
                        <button type="submit" name="update_status" class="btn-admin btn-primary">
                            <i class="fas fa-save"></i> Salva
                        </button>
                    </form>
                </details>

                <!-- Manual notification -->
                <?php if ($has_account): ?>
                    <details>
                        <summary style="cursor:pointer; font-weight:600; font-size:13px; color:#526727; padding:6px 0;">
                            <i class="fas fa-bell" style="margin-right:6px;"></i>Invia notifica manuale al cliente
                        </summary>
                        <form method="POST" style="margin-top:12px; display:flex; gap:12px; flex-wrap:wrap; align-items:flex-end;">
                            <input type="hidden" name="order_id"      value="<?php echo $order['id']; ?>">
                            <input type="hidden" name="notif_user_id" value="<?php echo $order['registered_user_id']; ?>">
                            <div style="flex:1; min-width:280px;">
                                <label>Messaggio per <?php echo htmlspecialchars($order['customer_name']); ?></label>
                                <input type="text" name="notif_message"
                                       placeholder="es. Il tuo ordine #<?php echo $order['id']; ?> è in preparazione!"
                                       required>
                            </div>
                            <button type="submit" name="send_notification" class="btn-admin" style="background:#8b4513; color:#fff;">
                                <i class="fas fa-paper-plane"></i> Invia
                            </button>
                        </form>
                    </details>
                <?php else: ?>
                    <div style="font-size:12px; color:#b0bec5; padding:6px 0; border-top:1px solid #f0f2f5; margin-top:8px;">
                        <i class="fas fa-bell-slash" style="margin-right:4px;"></i>
                        Notifiche non disponibili — cliente ospite senza account.
                    </div>
                <?php endif; ?>

            </div>
        <?php endforeach; ?>
    <?php endif; ?>

</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>