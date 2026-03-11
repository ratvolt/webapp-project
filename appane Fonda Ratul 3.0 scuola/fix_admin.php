<?php
require_once 'includes/db.php';

$hash = password_hash('appane', PASSWORD_DEFAULT);
$stmt = $db->prepare("UPDATE users SET password = ? WHERE email = 'admin@appane.it'");
$stmt->execute([$hash]);

echo "Done! Password reset to: appane";
?>
