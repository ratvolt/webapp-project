<?php
require_once '../includes/db.php';

if (!is_admin()) {
    header("Location: ../login.php");
    exit;
}

// Modifica Utente
if (isset($_POST['edit_user'])) {
    $id = $_POST['id'];
    $name = $_POST['name'];
    $email = $_POST['email'];
    $address = $_POST['address'];
    $cap = $_POST['cap'];
    $phone = $_POST['phone'];
    
    $stmt = $db->prepare("UPDATE users SET name = ?, email = ?, address = ?, cap = ?, phone = ? WHERE id = ?");
    $stmt->execute([$name, $email, $address, $cap, $phone, $id]);
    $success = "Anagrafica di $name aggiornata correttamente.";
}

require_once '../includes/admin_header.php';

$users = $db->query("SELECT * FROM users WHERE role != 'admin' ORDER BY name")->fetchAll();
?>

<?php if (isset($success)): ?>
    <div style="background: #e8f5e9; color: #2e7d32; padding: 1rem; border-radius: 4px; margin-bottom: 1.5rem; border-left: 5px solid #2e7d32;">
        <i class="fas fa-check-circle"></i> <?php echo $success; ?>
    </div>
<?php endif; ?>

<div class="admin-table-container">
    <table class="admin-table">
        <thead>
            <tr>
                <th>Nome</th>
                <th>Contatti</th>
                <th>Indirizzo Consegna</th>
                <th>CAP</th>
                <th style="text-align: right;">Azioni</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($u['name']); ?></strong></td>
                    <td>
                        <div style="font-size: 0.9rem;"><i class="fas fa-envelope" style="width: 15px;"></i> <?php echo htmlspecialchars($u['email']); ?></div>
                        <div style="font-size: 0.9rem;"><i class="fas fa-phone" style="width: 15px;"></i> <?php echo htmlspecialchars($u['phone']); ?></div>
                    </td>
                    <td><?php echo htmlspecialchars($u['address']); ?></td>
                    <td>
                        <span style="<?php echo strpos($u['cap'], '34') !== 0 ? 'background: #fff3e0; color: #e67e22; padding: 0.2rem 0.5rem; border-radius: 4px; font-weight: bold;' : ''; ?>">
                            <?php echo htmlspecialchars($u['cap']); ?>
                        </span>
                        <?php if (strpos($u['cap'], '34') !== 0): ?>
                            <small style="display: block; color: #e67e22;">Fuori zona standard</small>
                        <?php endif; ?>
                    </td>
                    <td style="text-align: right;">
                        <button onclick="document.getElementById('edit-user-<?php echo $u['id']; ?>').toggleAttribute('hidden')" class="btn btn-sm" style="background: var(--admin-primary); color: white;">
                            <i class="fas fa-user-edit"></i> Modifica
                        </button>
                    </td>
                </tr>
                <tr id="edit-user-<?php echo $u['id']; ?>" hidden>
                    <td colspan="5" style="background: #fdfbf7; padding: 2rem;">
                        <h4 style="margin-top: 0;"><i class="fas fa-user-circle"></i> Modifica Anagrafica Cliente</h4>
                        <form method="POST">
                            <input type="hidden" name="id" value="<?php echo $u['id']; ?>">
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                                <div>
                                    <label style="display: block; margin-bottom: 0.5rem;">Nome e Cognome</label>
                                    <input type="text" name="name" value="<?php echo htmlspecialchars($u['name']); ?>" required style="width: 100%; padding: 0.8rem; border: 1px solid #ddd; border-radius: 4px;">
                                </div>
                                <div>
                                    <label style="display: block; margin-bottom: 0.5rem;">Email</label>
                                    <input type="email" name="email" value="<?php echo htmlspecialchars($u['email']); ?>" required style="width: 100%; padding: 0.8rem; border: 1px solid #ddd; border-radius: 4px;">
                                </div>
                                <div>
                                    <label style="display: block; margin-bottom: 0.5rem;">Telefono</label>
                                    <input type="text" name="phone" value="<?php echo htmlspecialchars($u['phone']); ?>" style="width: 100%; padding: 0.8rem; border: 1px solid #ddd; border-radius: 4px;">
                                </div>
                                <div>
                                    <label style="display: block; margin-bottom: 0.5rem;">CAP</label>
                                    <input type="text" name="cap" value="<?php echo htmlspecialchars($u['cap']); ?>" maxlength="5" style="width: 100%; padding: 0.8rem; border: 1px solid #ddd; border-radius: 4px;">
                                </div>
                            </div>
                            <div style="margin-top: 1rem;">
                                <label style="display: block; margin-bottom: 0.5rem;">Indirizzo di Consegna Predefinito</label>
                                <input type="text" name="address" value="<?php echo htmlspecialchars($u['address']); ?>" style="width: 100%; padding: 0.8rem; border: 1px solid #ddd; border-radius: 4px;">
                            </div>
                            <div style="margin-top: 1.5rem;">
                                <button type="submit" name="edit_user" class="btn btn-sm" style="background: var(--admin-primary); color: white; padding: 0.6rem 1.5rem;">Aggiorna Anagrafica</button>
                                <button type="button" onclick="document.getElementById('edit-user-<?php echo $u['id']; ?>').setAttribute('hidden', 'true')" class="btn btn-sm">Annulla</button>
                            </div>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once '../includes/admin_footer.php'; ?>
