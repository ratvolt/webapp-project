<?php
require_once 'includes/db.php';

$error = "";
if (isset($_POST['register'])) {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $address = $_POST['address'];
    $cap = $_POST['cap'];
    $phone = $_POST['phone'];

    try {
        $stmt = $db->prepare("INSERT INTO users (name, email, password, address, cap, phone) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $email, $password, $address, $cap, $phone]);
        header("Location: login.php");
        exit;
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            $error = "Email gia registrata.";
        } else {
            $error = "Errore durante la registrazione: " . $e->getMessage();
        }
    }
}

require_once 'includes/header.php';
?>

<div class="card" style="max-width: 550px; margin: 3rem auto; padding: 3rem;">
    <div style="text-align: center; margin-bottom: 2.5rem;">
        <div style="width: 70px; height: 70px; background: #fcfaf5; border: 2px solid var(--accent); border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 1.5rem;">
            <i class="fas fa-user-plus" style="font-size: 1.8rem; color: var(--primary);"></i>
        </div>
        <h1 style="font-family: 'Playfair Display', serif; font-size: 2.2rem; margin-bottom: 0.5rem; color: var(--primary-dark);">Crea il tuo Account</h1>
        <p style="color: var(--text-light); font-size: 0.95rem;">Unisciti alla nostra comunità di amanti del buon pane.</p>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error" style="margin-bottom: 2rem;"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">
            <div class="form-group" style="margin-bottom: 0;">
                <label><i class="fas fa-user" style="color: var(--accent); font-size: 0.8rem; margin-right: 0.4rem;"></i> Nome Completo</label>
                <input type="text" name="name" required placeholder="Mario Rossi">
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label><i class="fas fa-envelope" style="color: var(--accent); font-size: 0.8rem; margin-right: 0.4rem;"></i> Email</label>
                <input type="email" name="email" required placeholder="mario@email.it">
            </div>
        </div>

        <div class="form-group">
            <label><i class="fas fa-lock" style="color: var(--accent); font-size: 0.8rem; margin-right: 0.4rem;"></i> Password</label>
            <input type="password" name="password" required placeholder="********">
        </div>

        <div class="form-group">
            <label><i class="fas fa-map-marker-alt" style="color: var(--accent); font-size: 0.8rem; margin-right: 0.4rem;"></i> Indirizzo di Consegna</label>
            <input type="text" name="address" required placeholder="Via Roma 12, Trieste">
        </div>

        <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">
            <div class="form-group" style="margin-bottom: 0;">
                <label><i class="fas fa-mail-bulk" style="color: var(--accent); font-size: 0.8rem; margin-right: 0.4rem;"></i> CAP</label>
                <input type="text" name="cap" required maxlength="5" placeholder="34100">
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label><i class="fas fa-phone" style="color: var(--accent); font-size: 0.8rem; margin-right: 0.4rem;"></i> Telefono</label>
                <input type="text" name="phone" required placeholder="333 1234567">
            </div>
        </div>

        <div style="margin-top: 2.5rem;">
            <button type="submit" name="register" class="btn btn-block btn-lg" style="padding: 1rem;">
                <i class="fas fa-check"></i> Registrati Ora
            </button>
        </div>
    </form>
    
    <div style="text-align: center; margin-top: 2rem; padding-top: 1.5rem; border-top: 1px solid var(--border);">
        <p style="font-size: 0.95rem; color: var(--text-light);">
            Hai già un account? <br>
            <a href="login.php" style="font-weight: 700; color: var(--secondary); text-decoration: underline;">Accedi qui</a>.
        </p>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
