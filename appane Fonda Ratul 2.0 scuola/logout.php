<?php
session_start();

// Svuota tutte le variabili di sessione
$_SESSION = array();

// Se desideri distruggere completamente la sessione, cancella anche il cookie di sessione.
// Nota: questo distruggerà la sessione e non solo i dati di sessione!
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Infine, distrugge la sessione.
session_destroy();

// Reindirizza alla login o alla home con un parametro per evitare cache
header("Location: login.php?loggedout=1");
exit;
