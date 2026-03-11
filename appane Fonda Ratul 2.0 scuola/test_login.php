<?php
require_once 'includes/db.php';

$email = 'admin@appane.it';
$password_da_testare = 'appane';

$stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

echo "--- Diagnostica Login Admin ---<br>";
if (!$user) {
    echo "❌ Errore: Utente con email $email non trovato nel database.<br>";
} else {
    echo "✅ Utente trovato!<br>";
    echo "Ruolo: " . $user['role'] . "<br>";
    echo "Hash nel DB: " . $user['password'] . "<br>";
    
    if (password_verify($password_da_testare, $user['password'])) {
        echo "✅ SUCCESS: La password 'appane' CORRISPONDE all'hash nel database.<br>";
    } else {
        echo "❌ ERROR: La password 'appane' NON corrisponde all'hash nel database.<br>";
        echo "Provo a rigenerare l'hash per te...<br>";
        $new_hash = password_hash($password_da_testare, PASSWORD_DEFAULT);
        $db->prepare("UPDATE users SET password = ? WHERE email = ?")->execute([$new_hash, $email]);
        echo "✅ Nuovo hash generato e salvato. Riprova il login ora.<br>";
    }
}
?>
