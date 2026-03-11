<?php
// Configurazione DB

// SQLite
/*
$sqlite_path = __DIR__ . '/../data/database.sqlite';
try {
    $db = new PDO("sqlite:$sqlite_path");
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Errore di connessione a SQLite: " . $e->getMessage());
}
*/
// MySQL

$host = 'localhost';
$dbname = 'appane_fonda';
$user = 'quintae';
$pass = 'Qu!nta';

try {
    $db = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Errore di connessione: " . $e->getMessage());
}


// Sessione
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Funzioni
function get_current_user_id()
{
    return $_SESSION['user_id'] ?? null;
}

function is_admin()
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}
