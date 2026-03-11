<?php
/**
 * Script Unificato di Inizializzazione e Seed - Appane
 * Genera: Struttura, Ingredienti, Prodotti, Menu, Utenti e Ordini Storici.
 */

require_once 'includes/db.php';

if (php_sapi_name() === 'cli') { define('NL', "\n"); } else { define('NL', "<br>"); }

echo "--- Inizio Reset e Popolamento Completo Database ---" . NL;

try {
    $db->exec("SET FOREIGN_KEY_CHECKS = 0");

    // 1. Pulizia Totale
    $tables = ['order_items', 'orders', 'weekly_menu', 'product_ingredients', 'ingredients', 'products', 'menu_history', 'users'];
    foreach ($tables as $table) {
        $db->exec("DROP TABLE IF EXISTS `$table` ");
    }

    // 2. Importazione Struttura da database.sql
    echo "Importazione struttura..." . NL;
    if (!file_exists('database.sql')) throw new Exception("File database.sql non trovato!");
    $sql = file_get_contents('database.sql');
    $sql = preg_replace('/--.*?\n/', '', $sql);
    $queries = explode(';', $sql);
    foreach ($queries as $query) {
        $query = trim($query);
        if (!empty($query)) $db->exec($query);
    }

    // 3. Creazione Utenti (Admin e Cliente Base)
    echo "Creazione utenti di sistema..." . NL;
    $db->exec("DELETE FROM users"); // Pulisce eventuali insert dal file SQL
    
    $stmt_user = $db->prepare("INSERT INTO users (name, email, password, address, cap, phone, role) VALUES (?, ?, ?, ?, ?, ?, ?)");
    
    // Admin
    $stmt_user->execute(['admin', 'admin@appane.it', password_hash('appane', PASSWORD_DEFAULT), 'Laboratorio Via del Pane 1', '34100', '040123456', 'admin']);
    // Cliente Base
    $stmt_user->execute(['cliente', 'cliente@appane.it', password_hash('cliente', PASSWORD_DEFAULT), 'Via delle Rose 12', '34123', '3339988777', 'customer']);
    
    // Altri Clienti per i report
    $nomi = ['Marco Gialli', 'Laura Blu', 'Stefano Verdi', 'Elena Neri', 'Paolo Bianchi'];
    $caps = ['34100', '34121', '34141', '33100', '34015'];
    foreach ($nomi as $i => $nome) {
        $email = strtolower(str_replace(' ', '.', $nome)) . "@email.it";
        $stmt_user->execute([$nome, $email, password_hash('user123', PASSWORD_DEFAULT), 'Via Test ' . ($i+1), $caps[$i], '340' . rand(1000000, 9999999), 'customer']);
    }

    // 4. Ingredienti
    echo "Inserimento ingredienti..." . NL;
    $ingredients = [
        ['Farina di Segale Bio', 'Molino Rosso'],
        ['Lievito Madre Centenario', 'Produzione Propria'],
        ['Acqua di Sorgente', 'Fonte Locale'],
        ['Sale Integrale', 'Saline di Sicula'],
        ['Pomodoro San Marzano DOP', 'Agricola Bio'],
        ['Mozzarella di Bufala Campana', 'Caseificio del Prato'],
        ['Burro di Malga', 'Alpeggio Alti'],
        ['Miele d\'Acacia', 'Apicoltura Bee']
    ];
    $stmt_ing = $db->prepare("INSERT INTO ingredients (name, supplier) VALUES (?, ?)");
    foreach ($ingredients as $ing) $stmt_ing->execute($ing);

    // 5. Prodotti e Associazione Ingredienti
    echo "Inserimento prodotti e ricette..." . NL;
    $products_data = [
        ['Pane di Segale 800g', 6.50, 'Pane nero intenso, ricchissimo di fibre e dal sapore deciso.', 'Pane', [1, 2, 3, 4], 'photo/pane_segale.jpg'],
        ['Pane Bianco Tradizionale', 5.00, 'Il classico pane quotidiano con crosta croccante.', 'Pane', [2, 3, 4], 'photo/pane_bianco.jpg'],
        ['Pizza Margherita Bio', 12.00, 'Pomodoro bio, mozzarella di bufala e basilico fresco.', 'Pizze', [3, 5, 6], 'photo/pizza_margherita.jpg'],
        ['Pizza Bianca ai Formaggi', 14.00, 'Mozzarella, gorgonzola e noci su base bianca.', 'Pizze', [3, 6], 'photo/pizza_formaggi.jpg'],
        ['La Briocha Semplice', 3.00, 'Soffice brioche al burro, ideale per colazione.', 'La Briocha', [7, 8], 'photo/brioche_semplice.jpg'],
        ['La Briocha Integrale', 3.50, 'Versione integrale dolcificata con miele.', 'La Briocha', [1, 7, 8], 'photo/brioche_integrale.jpg']
    ];

    $stmt_p = $db->prepare("INSERT INTO products (name, price, description, category, image_url) VALUES (?, ?, ?, ?, ?)");
    $stmt_pi = $db->prepare("INSERT INTO product_ingredients (product_id, ingredient_id) VALUES (?, ?)");
    
    foreach ($products_data as $p) {
        $stmt_p->execute([$p[0], $p[1], $p[2], $p[3], $p[5]]);
        $pid = $db->lastInsertId();
        foreach ($p[4] as $iid) $stmt_pi->execute([$pid, $iid]);
    }

    // 6. Menu Settimanale
    $all_pids = $db->query("SELECT id FROM products")->fetchAll(PDO::FETCH_COLUMN);
    $stmt_menu = $db->prepare("INSERT INTO weekly_menu (product_id) VALUES (?)");
    foreach ($all_pids as $pid) $stmt_menu->execute([$pid]);

    // 7. Generazione Ordini Storici (circa 50 ordini negli ultimi 60 giorni)
    echo "Generazione 50 ordini storici per i report..." . NL;
    $user_ids = $db->query("SELECT id FROM users WHERE role = 'customer'")->fetchAll(PDO::FETCH_COLUMN);
    $statuses = ['Consegnato', 'Consegnato', 'Consegnato', 'Annullato', 'Rifiutato', 'Nuovo'];
    
    for ($i = 0; $i < 50; $i++) {
        $uid = $user_ids[array_rand($user_ids)];
        $user_info = $db->query("SELECT address, cap FROM users WHERE id = $uid")->fetch();
        
        $days_ago = rand(0, 60);
        $date = date('Y-m-d H:i:s', strtotime("-$days_ago days"));
        $status = $statuses[array_rand($statuses)];
        
        // Calcolo totale random
        $num_items = rand(1, 3);
        $total = 0;
        $order_items = [];
        for ($j = 0; $j < $num_items; $j++) {
            $pid = $all_pids[array_rand($all_pids)];
            $price = $db->query("SELECT price FROM products WHERE id = $pid")->fetchColumn();
            $qty = rand(1, 2);
            $total += ($price * $qty);
            $order_items[] = [$pid, $qty, $price];
        }

        $actual = ($status === 'Consegnato') ? ($total - (rand(0, 4) * 0.5)) : null;

        $stmt_o = $db->prepare("INSERT INTO orders (user_id, delivery_address, delivery_cap, total_amount, actual_amount, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt_o->execute([$uid, $user_info['address'], $user_info['cap'], $total, $actual, $status, $date]);
        
        $oid = $db->lastInsertId();
        $stmt_oi = $db->prepare("INSERT INTO order_items (order_id, product_id, quantity, price_at_order) VALUES (?, ?, ?, ?)");
        foreach ($order_items as $item) {
            $stmt_oi->execute([$oid, $item[0], $item[1], $item[2]]);
        }
    }

    $db->exec("SET FOREIGN_KEY_CHECKS = 1");
    echo NL . "✅ DATABASE POPOLATO CON SUCCESSO!" . NL;
    echo "Credenziali Admin: admin@appane.it / appane" . NL;
    echo "Credenziali Cliente: cliente@appane.it / cliente" . NL;

} catch (Exception $e) {
    echo "❌ ERRORE: " . $e->getMessage() . NL;
}
