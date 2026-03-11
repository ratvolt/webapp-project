<?php
require_once '../includes/db.php';
if (!is_admin()) { header("Location: ../login.php"); exit; }

if (isset($_POST['send_notification'])) {
    $user_id = (int)$_POST['user_id'];
    $message = trim($_POST['message']);
    if ($user_id > 0 && !empty($message)) {
        $stmt = $db->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
        $stmt->execute([$user_id, $message]);
        $success = "Notifica inviata con successo.";
    } else {
        $error = "Seleziona un utente e scrivi un messaggio.";
    }
}

if (isset($_GET['delete'])) {
    $db->prepare("DELETE FROM notifications WHERE id = ?")->execute([(int)$_GET['delete']]);
    header("Location: notifications.php"); exit;
}

require_once '../includes/admin_header.php';

$users         = $db->query("SELECT id, name, email FROM users WHERE role != 'admin' ORDER BY name")->fetchAll();
$notifications = $db->query("
    SELECT n.*, u.name as user_name, u.email as user_email
    FROM notifications n
    JOIN users u ON n.user_id = u.id
    ORDER BY n.created_at DESC
")->fetchAll();
?>

<div class="card" style="background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 2rem;">
    <h3 style="margin-top: 0; margin-bottom: 1.5rem;"><i class="fas fa-paper-plane"></i> Invia Notifica a un Cliente</h3>

    <?php if (isset($success)): ?>
        <div style="background: #e8f5e9; color: #2e7d32; padding: 1rem; border-radius: 4px; margin-bottom: 1.5rem; border-left: 5px solid #2e7d32;">
            <i class="fas fa-check-circle"></i> <?php echo $success; ?>
        </div>
    <?php endif; ?>
    <?php if (isset($error)): ?>
        <div style="background: #fdecea; color: #c0392b; padding: 1rem; border-radius: 4px; margin-bottom: 1.5rem; border-left: 5px solid #c0392b;">
            <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <form method="POST">
        <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 1.5rem; align-items: start;">
            <div>
                <label style="display: block; font-weight: 600; margin-bottom: 0.5rem;">Destinatario</label>
                <select name="user_id" required style="width: 100%; padding: 0.8rem; border: 1px solid #ddd; border-radius: 4px; font-size: 0.95rem;">
                    <option value="">-- Seleziona Cliente --</option>
                    <?php foreach ($users as $u): ?>
                        <option value="<?php echo $u['id']; ?>"><?php echo htmlspecialchars($u['name']); ?> (<?php echo htmlspecialchars($u['email']); ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label style="display: block; font-weight: 600; margin-bottom: 0.5rem;">Messaggio</label>
                <textarea name="message" required rows="3" placeholder="Scrivi un messaggio per il cliente..." style="width: 100%; padding: 0.8rem; border: 1px solid #ddd; border-radius: 4px; font-size: 0.95rem; resize: vertical; font-family: inherit;"></textarea>
            </div>
        </div>
        <div style="margin-top: 1rem;">
            <button type="submit" name="send_notification" class="btn-admin btn-primary" style="padding: 0.7rem 2rem;">
                <i class="fas fa-paper-plane"></i> Invia Notifica
            </button>
        </div>
    </form>
</div>

<div class="admin-table-container">
    <table class="admin-table">
        <thead>
            <tr>
                <th>Cliente</th>
                <th>Messaggio</th>
                <th>Inviata il</th>
                <th style="text-align: center;">Stato</th>
                <th style="text-align: right;">Azioni</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($notifications)): ?>
                <tr><td colspan="5" style="text-align: center; padding: 2rem; color: #aaa; font-style: italic;">Nessuna notifica inviata ancora.</td></tr>
            <?php endif; ?>
            <?php foreach ($notifications as $n): ?>
                <tr>
                    <td>
                        <strong><?php echo htmlspecialchars($n['user_name']); ?></strong><br>
                        <small style="color: #888;"><?php echo htmlspecialchars($n['user_email']); ?></small>
                    </td>
                    <td style="max-width: 350px;"><?php echo htmlspecialchars($n['message']); ?></td>
                    <td style="white-space: nowrap; color: #666; font-size: 0.9rem;"><?php echo date('d/m/Y H:i', strtotime($n['created_at'])); ?></td>
                    <td style="text-align: center;">
                        <?php if ($n['is_read']): ?>
                            <span style="background: #e8f5e9; color: #2e7d32; padding: 0.3rem 0.8rem; border-radius: 20px; font-size: 0.8rem; font-weight: 700;">
                                <i class="fas fa-check-double"></i> Letta
                            </span><br>
                            <small style="color: #aaa; font-size: 0.75rem;"><?php echo date('d/m/Y H:i', strtotime($n['read_at'])); ?></small>
                        <?php else: ?>
                            <span style="background: #fff3e0; color: #e67e22; padding: 0.3rem 0.8rem; border-radius: 20px; font-size: 0.8rem; font-weight: 700;">
                                <i class="fas fa-clock"></i> Non letta
                            </span>
                        <?php endif; ?>
                    </td>
                    <td style="text-align: right;">
                        <a href="notifications.php?delete=<?php echo $n['id']; ?>"
                           onclick="return confirm('Eliminare questa notifica?')"
                           style="color: #c0392b; border: 1px solid #c0392b; padding: 0.3rem 0.8rem; border-radius: 4px; font-size: 0.85rem; text-decoration: none;">
                            <i class="fas fa-trash"></i> Elimina
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once '../includes/admin_footer.php'; ?>
