<?php
require_once 'includes/db.php';

if (empty($_SESSION['cart'])) {
    header("Location: index.php");
    exit;
}

$error = "";
$user_id = get_current_user_id();
$user_data = null;

function is_within_order_window() {
    $now = new DateTime();
    $day_of_week = (int)$now->format('w');
    if ($day_of_week == 3 || $day_of_week == 4) {
        return true;
    }
    return false;
}

if ($user_id) {
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user_data = $stmt->fetch();
}

// Prepara dati carrello per riepilogo
$ids = array_keys($_SESSION['cart']);
$placeholders = implode(',', array_fill(0, count($ids), '?'));
$stmt = $db->prepare("SELECT id, name, price, category FROM products WHERE id IN ($placeholders)");
$stmt->execute($ids);
$products_in_cart = $stmt->fetchAll();
$total = 0;
foreach ($products_in_cart as $p) {
    $total += $p['price'] * $_SESSION['cart'][$p['id']];
}

if (isset($_POST['place_order'])) {
    $name = $_POST['name'] ?? ($user_data['name'] ?? '');
    $email = $_POST['email'] ?? ($user_data['email'] ?? '');
    $phone = $_POST['phone'] ?? ($user_data['phone'] ?? '');
    $address = $_POST['address'] ?? '';
    $cap = $_POST['cap'] ?? '';
    $register = isset($_POST['register_account']);
    $password = $_POST['password'] ?? '';

    $is_zone_34 = (substr($cap, 0, 2) === '34');
    $is_within_window = is_within_order_window();

    if (!$user_id && $register) {
        if (empty($password)) {
            $error = "La password è obbligatoria per la registrazione.";
        } else {
            $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = "Questa email è già registrata. Effettua il login o usa un'altra email.";
            }
        }
    }

    if (!$error) {
        $status = "Confermato";
        $admin_note = null;

        if (!$is_zone_34) {
            $admin_note = "Consegna fuori zona standard (Trieste)";
        }
        if (!$is_within_window) {
            $note_extra = "Ordine effettuato fuori dalla finestra standard (Mercoledi-Giovedi)";
            $admin_note = $admin_note ? $admin_note . ", " . $note_extra : $note_extra;
        }

        try {
            $db->beginTransaction();

            if (!$user_id && $register) {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $db->prepare("INSERT INTO users (name, email, password, address, cap, phone) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$name, $email, $hashed_password, $address, $cap, $phone]);
                $user_id = $db->lastInsertId();
                $_SESSION['user_id'] = $user_id;
                $_SESSION['role'] = 'user';
                $_SESSION['name'] = $name;
            }

            $stmt = $db->prepare("INSERT INTO orders (user_id, guest_name, guest_email, guest_phone, delivery_address, delivery_cap, total_amount, status, admin_note) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $user_id,
                $user_id ? null : $name,
                $user_id ? null : $email,
                $user_id ? null : $phone,
                $address,
                $cap,
                $total,
                $status,
                $admin_note
            ]);

            $order_id = $db->lastInsertId();

            $stmt_item = $db->prepare("INSERT INTO order_items (order_id, product_id, quantity, price_at_order) VALUES (?, ?, ?, ?)");
            foreach ($products_in_cart as $p) {
                $stmt_item->execute([$order_id, $p['id'], $_SESSION['cart'][$p['id']], $p['price']]);
            }

            $db->commit();
            unset($_SESSION['cart']);

            header("Location: success.php?id=" . $order_id);
            exit;
        } catch (Exception $e) {
            $db->rollBack();
            $error = "Errore durante l'invio dell'ordine: " . $e->getMessage();
        }
    }
}

require_once 'includes/header.php';
?>

<div class="checkout-container" style="display: grid; grid-template-columns: 1.2fr 0.8fr; gap: 2rem;">
    <!-- Colonna Sinistra: Form -->
    <div class="checkout-form-column">
        <div class="card">
            <h2 style="margin-bottom: 1.5rem;"><i class="fas fa-truck" style="color: var(--primary); margin-right: 0.5rem;"></i> Dati di Spedizione</h2>

            <?php if (!is_within_order_window()): ?>
                <div class="alert alert-warning">
                    <i class="fas fa-clock"></i>
                    <strong>Avviso:</strong> La finestra di ordinazione standard (Mer-Gio) è chiusa. La Signora Fane gestirà l'ordine in base alla disponibilità.
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST">
                <?php if (!$user_id): ?>
                    <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                        <div class="form-group">
                            <label>Nome Completo</label>
                            <input type="text" name="name" required placeholder="Mario Rossi">
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" required placeholder="mario.rossi@email.it">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Telefono</label>
                        <input type="text" name="phone" required placeholder="333 1234567">
                    </div>

                    <div class="form-group" style="margin: 1.5rem 0; padding: 1.25rem; background: #fcfaf5; border: 1px dashed var(--accent); border-radius: 12px;">
                        <label style="display: flex; align-items: center; cursor: pointer; font-weight: 600; color: var(--primary-dark);">
                            <input type="checkbox" name="register_account" id="register_account" style="margin-right: 12px; width: auto; height: 18px;" onchange="document.getElementById('password_field').style.display = this.checked ? 'block' : 'none'">
                            Crea un account per i prossimi ordini
                        </label>
                        
                        <div id="password_field" style="display: none; margin-top: 1.25rem;">
                            <label>Scegli una Password</label>
                            <input type="password" name="password" placeholder="Minimo 6 caratteri">
                            <small>Potrai gestire i tuoi ordini e velocizzare il checkout futuro.</small>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info" style="display: flex; align-items: center; gap: 1rem; background: #f0fdf4; border-color: #bbf7d0;">
                        <i class="fas fa-user-check" style="font-size: 1.5rem; color: var(--success);"></i>
                        <div>
                            <strong>Bentornato, <?php echo htmlspecialchars($user_data['name']); ?>!</strong><br>
                            <span style="font-size: 0.85rem;">I tuoi dati di spedizione salvati sono pronti.</span>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="form-group">
                    <label>Indirizzo di Consegna</label>
                    <input type="text" name="address" required value="<?php echo htmlspecialchars($user_data['address'] ?? ''); ?>" placeholder="Via Roma 12, Trieste">
                </div>

                <div class="form-group">
                    <label>CAP</label>
                    <input type="text" name="cap" required maxlength="5" value="<?php echo htmlspecialchars($user_data['cap'] ?? ''); ?>" placeholder="34100">
                    <small><i class="fas fa-info-circle"></i> Solo i CAP di Trieste (34xxx) sono accettati automaticamente.</small>
                </div>

                <div style="margin-top: 2rem; padding: 1.5rem; background: #fff8e1; border-radius: 12px; border-left: 5px solid var(--warning);">
                    <h4 style="margin-bottom: 0.5rem; color: #8a5a00;"><i class="fas fa-wallet"></i> Pagamento alla Consegna</h4>
                    <p style="font-size: 0.9rem; margin: 0; color: #8a5a00; font-family: var(--body-font);">Pagherai l'importo totale direttamente alla consegna, in contanti o tramite POS.</p>
                </div>

                <div style="margin-top: 2rem;">
                    <button type="submit" name="place_order" class="btn btn-block btn-lg">
                        <i class="fas fa-check-circle"></i> Conferma e Invia Ordine
                    </button>
                    <p style="text-align: center; font-size: 0.8rem; color: var(--text-light); margin-top: 1rem;">
                        Inviando l'ordine accetti i termini del servizio.
                    </p>
                </div>
            </form>
        </div>
    </div>

    <!-- Colonna Destra: Riepilogo -->
    <div class="checkout-summary-column">
        <div class="card" style="position: sticky; top: 100px;">
            <h2 style="margin-bottom: 1.5rem;"><i class="fas fa-receipt" style="color: var(--primary); margin-right: 0.5rem;"></i> Riepilogo</h2>
            
            <div class="summary-items" style="margin-bottom: 1.5rem;">
                <?php foreach ($products_in_cart as $p): ?>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 1rem; padding-bottom: 1rem; border-bottom: 1px solid #f0eee8;">
                        <div>
                            <span style="font-weight: 700; color: var(--primary-dark);"><?php echo $_SESSION['cart'][$p['id']]; ?>x</span>
                            <span style="font-weight: 500;"><?php echo htmlspecialchars($p['name']); ?></span>
                            <br><small style="color: var(--text-light);"><?php echo $p['category']; ?></small>
                        </div>
                        <div style="font-weight: 700;">
                            &euro;<?php echo number_format($p['price'] * $_SESSION['cart'][$p['id']], 2); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div style="display: flex; justify-content: space-between; font-size: 1.3rem; font-weight: 800; color: var(--primary); padding-top: 0.5rem;">
                <span>Totale</span>
                <span>&euro;<?php echo number_format($total, 2); ?></span>
            </div>

            <div style="margin-top: 2rem; text-align: center;">
                <a href="cart.php" class="btn btn-secondary btn-block">
                    <i class="fas fa-arrow-left"></i> Modifica Carrello
                </a>
            </div>
        </div>
    </div>
</div>

<style>
@media (max-width: 900px) {
    .checkout-container {
        grid-template-columns: 1fr !important;
    }
    .checkout-summary-column {
        order: -1;
    }
    .form-row {
        grid-template-columns: 1fr !important;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?>
