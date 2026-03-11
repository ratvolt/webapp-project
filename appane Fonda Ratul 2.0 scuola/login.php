<?php
require_once 'includes/db.php';

$error = "";
// Controllo robusto: se il metodo è POST, processiamo il login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['name'] = $user['name'];
        $_SESSION['role'] = $user['role'];

        if ($user['role'] === 'admin') {
            header("Location: admin/index.php");
        } else {
            header("Location: index.php");
        }
        exit;
    } else {
        $error = "Email o password errati.";
    }
}

require_once 'includes/header.php';
?>

<div class="card" style="max-width: 450px; margin: 3rem auto; padding: 3rem;">
    <div style="text-align: center; margin-bottom: 2rem;">
        <div style="width: 70px; height: 70px; background: #fcfaf5; border: 2px solid var(--accent); border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 1.5rem;">
            <i class="fas fa-bread-slice" style="font-size: 1.8rem; color: var(--primary);"></i>
        </div>
        <h1 style="font-family: 'Playfair Display', serif; font-size: 2.2rem; margin-bottom: 0.5rem; color: var(--primary-dark);">Bentornato!</h1>
        <p style="color: var(--text-light); font-size: 0.95rem;">Accedi per gestire i tuoi ordini "Appane".</p>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error" style="margin-bottom: 2rem;"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label><i class="fas fa-envelope" style="margin-right: 0.4rem; font-size: 0.8rem; color: var(--accent);"></i> Email</label>
            <input type="email" name="email" required placeholder="esempio@email.it" style="padding: 0.85rem 1rem;">
        </div>
        <div class="form-group">
            <label><i class="fas fa-lock" style="margin-right: 0.4rem; font-size: 0.8rem; color: var(--accent);"></i> Password</label>
            <input type="password" name="password" required placeholder="********" style="padding: 0.85rem 1rem;">
        </div>
        
        <div style="margin-top: 2rem;">
            <button type="submit" name="login" class="btn btn-block btn-lg" style="padding: 1rem;">
                <i class="fas fa-sign-in-alt"></i> Accedi
            </button>
        </div>
    </form>
    
    <div style="text-align: center; margin-top: 2rem; padding-top: 1.5rem; border-top: 1px solid var(--border);">
        <p style="font-size: 0.95rem; color: var(--text-light);">
            Non hai ancora un account? <br>
            <a href="register.php" style="font-weight: 700; color: var(--secondary); text-decoration: underline;">Registrati gratuitamente</a>.
        </p>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
