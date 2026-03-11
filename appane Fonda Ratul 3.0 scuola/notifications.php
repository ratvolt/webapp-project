<?php
require_once 'includes/db.php';

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }

$user_id = $_SESSION['user_id'];

// Mark as read
if (isset($_GET['read'])) {
    $stmt = $db->prepare("UPDATE notifications SET is_read = 1, read_at = NOW() WHERE id = ? AND user_id = ? AND is_read = 0");
    $stmt->execute([(int)$_GET['read'], $user_id]);
    header("Location: notifications.php"); exit;
}

require_once 'includes/header.php';

$stmt = $db->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$notifications = $stmt->fetchAll();

$unread_count = count(array_filter($notifications, fn($n) => !$n['is_read']));
?>

<div class="card" style="padding: 3rem;">
    <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 2.5rem;">
        <i class="fas fa-bell" style="font-size: 2rem; color: var(--primary);"></i>
        <div>
            <h1 style="margin: 0; font-family: 'Playfair Display', serif; font-size: 2.2rem;">Le Tue Notifiche</h1>
            <?php if ($unread_count > 0): ?>
                <p style="margin: 0; color: var(--warning); font-weight: 600; font-size: 0.95rem;">
                    <?php echo $unread_count; ?> non letta<?php echo $unread_count > 1 ? 'e' : ''; ?>
                </p>
            <?php else: ?>
                <p style="margin: 0; color: var(--text-light); font-size: 0.9rem;">Tutto letto</p>
            <?php endif; ?>
        </div>
    </div>

    <?php if (empty($notifications)): ?>
        <div class="empty-state" style="padding: 4rem 2rem;">
            <div style="font-size: 4rem; color: #f0eee8; margin-bottom: 1.5rem;"><i class="fas fa-bell-slash"></i></div>
            <p style="font-size: 1.1rem; color: var(--text-light);">Non hai ancora ricevuto notifiche dal panificio.</p>
            <a href="index.php" class="btn" style="margin-top: 1rem;">Torna al Catalogo</a>
        </div>
    <?php else: ?>
        <div style="display: flex; flex-direction: column; gap: 1rem;">
            <?php foreach ($notifications as $n): ?>
                <div style="
                    padding: 1.5rem;
                    border-radius: 12px;
                    border: 1px solid <?php echo !$n['is_read'] ? 'var(--accent)' : 'var(--border)'; ?>;
                    background: <?php echo !$n['is_read'] ? '#fdfbf7' : 'white'; ?>;
                    display: flex;
                    justify-content: space-between;
                    align-items: flex-start;
                    gap: 1.5rem;
                ">
                    <div style="display: flex; gap: 1rem; align-items: flex-start; flex: 1;">
                        <div style="width: 42px; height: 42px; border-radius: 50%; background: <?php echo !$n['is_read'] ? 'var(--primary)' : '#eee'; ?>; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                            <i class="fas fa-bread-slice" style="color: <?php echo !$n['is_read'] ? 'white' : '#aaa'; ?>; font-size: 0.9rem;"></i>
                        </div>
                        <div style="flex: 1;">
                            <?php if (!$n['is_read']): ?>
                                <span style="background: var(--primary); color: white; font-size: 0.7rem; font-weight: 700; padding: 0.15rem 0.6rem; border-radius: 20px; text-transform: uppercase; letter-spacing: 0.5px; display: inline-block; margin-bottom: 0.4rem;">Nuova</span>
                            <?php endif; ?>
                            <p style="margin: 0; font-size: 1rem; color: var(--text); line-height: 1.6;">
                                <?php echo htmlspecialchars($n['message']); ?>
                            </p>
                            <small style="color: var(--text-light); display: block; margin-top: 0.4rem;">
                                <i class="fas fa-clock" style="font-size: 0.75rem;"></i>
                                <?php echo date('d/m/Y \a\l\l\e H:i', strtotime($n['created_at'])); ?> — da <strong>Appane</strong>
                            </small>
                        </div>
                    </div>
                    <div style="flex-shrink: 0;">
                        <?php if (!$n['is_read']): ?>
                            <a href="notifications.php?read=<?php echo $n['id']; ?>"
                               style="background: var(--primary); color: white; padding: 0.5rem 1rem; border-radius: 8px; font-size: 0.85rem; font-weight: 600; text-decoration: none; white-space: nowrap;">
                                <i class="fas fa-envelope-open"></i> Segna come letta
                            </a>
                        <?php else: ?>
                            <span style="color: #aaa; font-size: 0.8rem; white-space: nowrap;"><i class="fas fa-check-double"></i> Letta</span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
