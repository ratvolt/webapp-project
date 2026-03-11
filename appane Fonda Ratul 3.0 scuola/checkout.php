<?php
require_once 'includes/db.php';

if (empty($_SESSION['cart'])) { header("Location: index.php"); exit; }

$error     = "";
$user_id   = get_current_user_id();
$user_data = null;

if ($user_id) {
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user_data = $stmt->fetch();
}

$ids              = array_keys($_SESSION['cart']);
$placeholders     = implode(',', array_fill(0, count($ids), '?'));
$stmt             = $db->prepare("SELECT id, name, price, category FROM products WHERE id IN ($placeholders)");
$stmt->execute($ids);
$products_in_cart = $stmt->fetchAll();
$total            = 0;
foreach ($products_in_cart as $p) $total += $p['price'] * $_SESSION['cart'][$p['id']];

if (isset($_POST['place_order'])) {
    $name     = trim($_POST['name']    ?? ($user_data['name']  ?? ''));
    $email    = trim($_POST['email']   ?? ($user_data['email'] ?? ''));
    $phone    = trim($_POST['phone']   ?? ($user_data['phone'] ?? ''));
    $address  = trim($_POST['address'] ?? '');
    $cap      = trim($_POST['cap']     ?? '');
    $register = isset($_POST['register_account']);
    $password = $_POST['password'] ?? '';

    if (!$user_id && $register) {
        if (empty($password)) {
            $error = "La password è obbligatoria per la registrazione.";
        } else {
            $chk = $db->prepare("SELECT id FROM users WHERE email = ?");
            $chk->execute([$email]);
            if ($chk->fetch()) $error = "Questa email è già registrata.";
        }
    }

    if (!$error) {
        // ONLY 34100 is auto-confirmed. Everything else waits for admin approval.
        $is_exact_34100 = ($cap === '34100');
        $status         = $is_exact_34100 ? 'Confermato' : 'Da confermare';
        $admin_note     = $is_exact_34100 ? null : "CAP $cap — zona non coperta, richiede approvazione";

        try {
            $db->beginTransaction();

            if (!$user_id && $register) {
                $stmt = $db->prepare("INSERT INTO users (name, email, password, address, cap, phone) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $address, $cap, $phone]);
                $user_id = $db->lastInsertId();
                $_SESSION['user_id'] = $user_id;
                $_SESSION['role']    = 'user';
                $_SESSION['name']    = $name;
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

            $order_id  = $db->lastInsertId();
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
            $error = "Errore durante l'invio: " . $e->getMessage();
        }
    }
}

require_once 'includes/header.php';
?>

<div style="display:grid; grid-template-columns:1.2fr 0.8fr; gap:2rem;">
    <div>
        <div class="card">
            <h2 style="margin-bottom:1.5rem;">
                <i class="fas fa-truck" style="color:var(--primary); margin-right:0.5rem;"></i> Dati di Spedizione
            </h2>

            <?php if ($error): ?>
                <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST">
                <?php if (!$user_id): ?>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:1rem;">
                        <div class="form-group">
                            <label>Nome Completo</label>
                            <input type="text" name="name" required placeholder="Mario Rossi">
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" required placeholder="mario@email.it">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Telefono</label>
                        <input type="text" name="phone" required placeholder="333 1234567">
                    </div>
                    <div class="form-group" style="margin:1.5rem 0; padding:1.25rem; background:#fcfaf5; border:1px dashed var(--accent); border-radius:12px;">
                        <label style="display:flex; align-items:center; cursor:pointer; font-weight:600;">
                            <input type="checkbox" name="register_account" style="margin-right:12px; width:auto;"
                                   onchange="document.getElementById('pw_field').style.display = this.checked ? 'block' : 'none'">
                            Crea un account per i prossimi ordini
                        </label>
                        <div id="pw_field" style="display:none; margin-top:1.25rem;">
                            <label>Scegli una Password</label>
                            <input type="password" name="password" placeholder="Minimo 6 caratteri">
                        </div>
                    </div>
                <?php else: ?>
                    <div class="alert alert-success" style="display:flex; align-items:center; gap:1rem;">
                        <i class="fas fa-user-check" style="font-size:1.5rem;"></i>
                        <div>
                            <strong>Bentornato, <?php echo htmlspecialchars($user_data['name']); ?>!</strong><br>
                            <span style="font-size:0.85rem;">I tuoi dati sono pronti.</span>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="form-group">
                    <label>Indirizzo di Consegna</label>
                    <input type="text" name="address" required
                           value="<?php echo htmlspecialchars($user_data['address'] ?? ''); ?>"
                           placeholder="Via Roma 12, Trieste">
                </div>

                <div class="form-group">
                    <label>CAP</label>
                    <input type="text" name="cap" required maxlength="5"
                           value="<?php echo htmlspecialchars($user_data['cap'] ?? ''); ?>"
                           placeholder="34100"
                           id="cap_input" oninput="checkCap(this.value)">
                    <small id="cap_hint" style="margin-top:6px; display:block;">
                        Inserisci il tuo CAP.
                    </small>
                </div>

                <div style="margin-top:2rem; padding:1.5rem; background:#fff8e1; border-radius:12px; border-left:5px solid var(--warning);">
                    <h4 style="margin-bottom:0.5rem; color:#8a5a00;"><i class="fas fa-wallet"></i> Pagamento alla Consegna</h4>
                    <p style="font-size:0.9rem; margin:0; color:#8a5a00;">Pagherai l'importo totale direttamente alla consegna, in contanti o tramite POS.</p>
                </div>

                <div style="margin-top:2rem;">
                    <button type="submit" name="place_order" class="btn btn-block btn-lg">
                        <i class="fas fa-check-circle"></i> Conferma e Invia Ordine
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div>
        <div class="card" style="position:sticky; top:100px;">
            <h2 style="margin-bottom:1.5rem;">
                <i class="fas fa-receipt" style="color:var(--primary); margin-right:0.5rem;"></i> Riepilogo
            </h2>
            <?php foreach ($products_in_cart as $p): ?>
                <div style="display:flex; justify-content:space-between; margin-bottom:1rem; padding-bottom:1rem; border-bottom:1px solid #f0eee8;">
                    <div>
                        <span style="font-weight:700;"><?php echo $_SESSION['cart'][$p['id']]; ?>x</span>
                        <?php echo htmlspecialchars($p['name']); ?>
                        <br><small style="color:var(--text-light);"><?php echo $p['category']; ?></small>
                    </div>
                    <div style="font-weight:700;">&euro;<?php echo number_format($p['price'] * $_SESSION['cart'][$p['id']], 2); ?></div>
                </div>
            <?php endforeach; ?>
            <div style="display:flex; justify-content:space-between; font-size:1.3rem; font-weight:800; color:var(--primary);">
                <span>Totale</span><span>&euro;<?php echo number_format($total, 2); ?></span>
            </div>
            <div style="margin-top:2rem;">
                <a href="cart.php" class="btn btn-secondary btn-block">
                    <i class="fas fa-arrow-left"></i> Modifica Carrello
                </a>
            </div>
        </div>
    </div>
</div>

<script>
function checkCap(val) {
    const hint = document.getElementById('cap_hint');
    val = val.trim();
    if (val.length < 5) {
        hint.style.color = '#888';
        hint.innerHTML = 'Inserisci il tuo CAP (5 cifre).';
    } else if (val === '34100') {
        hint.style.color = '#27ae60';
        hint.innerHTML = '<i class="fas fa-check-circle"></i> Zona coperta — ordine confermato automaticamente.';
    } else {
        hint.style.color = '#e67e22';
        hint.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Zona non coperta — l\'ordine sarà in attesa di approvazione.';
    }
}
</script>

<?php require_once 'includes/footer.php'; ?>