<?php
require_once '../includes/db.php';

if (!is_admin()) {
    header("Location: ../login.php");
    exit;
}

// Aggiungi Ingrediente
if (isset($_POST['add_ingredient'])) {
    $name = $_POST['name'];
    $supplier = $_POST['supplier'];
    
    $stmt = $db->prepare("INSERT INTO ingredients (name, supplier) VALUES (?, ?)");
    $stmt->execute([$name, $supplier]);
    $success = "Ingrediente aggiunto.";
}

// Modifica Ingrediente
if (isset($_POST['edit_ingredient'])) {
    $id = $_POST['id'];
    $name = $_POST['name'];
    $supplier = $_POST['supplier'];
    
    $stmt = $db->prepare("UPDATE ingredients SET name = ?, supplier = ? WHERE id = ?");
    $stmt->execute([$name, $supplier, $id]);
    $success = "Ingrediente aggiornato.";
}

// Elimina Ingrediente
if (isset($_GET['delete'])) {
    $stmt = $db->prepare("DELETE FROM ingredients WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    header("Location: ingredients.php");
    exit;
}

require_once '../includes/admin_header.php';

$ingredients = $db->query("SELECT * FROM ingredients ORDER BY name")->fetchAll();
?>

<div class="admin-actions" style="margin-bottom: 2rem;">
    <button onclick="document.getElementById('add-ingredient-form').toggleAttribute('hidden')" class="btn" style="background: var(--admin-primary); color: white;">
        <i class="fas fa-plus"></i> Aggiungi Nuovo Ingrediente
    </button>
</div>

<?php if (isset($success)): ?>
    <div style="background: #e8f5e9; color: #2e7d32; padding: 1rem; border-radius: 4px; margin-bottom: 1.5rem; border-left: 5px solid #2e7d32;">
        <i class="fas fa-check-circle"></i> <?php echo $success; ?>
    </div>
<?php endif; ?>

<div id="add-ingredient-form" class="card" style="margin-bottom: 2rem; background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);" hidden>
    <h3>Nuovo Ingrediente</h3>
    <form method="POST">
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
            <div>
                <label style="display: block; margin-bottom: 0.5rem;">Nome Ingrediente (Visibile ai clienti)</label>
                <input type="text" name="name" required placeholder="es. Farina di Segale" style="width: 100%; padding: 0.8rem; border: 1px solid #ddd; border-radius: 4px;">
            </div>
            <div>
                <label style="display: block; margin-bottom: 0.5rem;">Fornitore (Privato Admin)</label>
                <input type="text" name="supplier" required placeholder="es. Mulino Bianco" style="width: 100%; padding: 0.8rem; border: 1px solid #ddd; border-radius: 4px;">
            </div>
        </div>
        
        <div style="margin-top: 1.5rem;">
            <button type="submit" name="add_ingredient" class="btn" style="background: var(--admin-primary); color: white; padding: 0.8rem 2rem;">Salva Ingrediente</button>
            <button type="button" onclick="document.getElementById('add-ingredient-form').setAttribute('hidden', 'true')" class="btn" style="background: #eee;">Annulla</button>
        </div>
    </form>
</div>

<div class="admin-table-container">
    <table class="admin-table">
        <thead>
            <tr>
                <th>Ingrediente</th>
                <th>Fornitore (Solo Admin)</th>
                <th style="text-align: right;">Azioni</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($ingredients as $i): ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($i['name']); ?></strong></td>
                    <td style="color: #666;"><?php echo htmlspecialchars($i['supplier']); ?></td>
                    <td style="text-align: right;">
                        <button onclick="document.getElementById('edit-form-<?php echo $i['id']; ?>').toggleAttribute('hidden')" class="btn btn-sm" style="color: var(--admin-primary); background: none; border: 1px solid var(--admin-primary);">
                            <i class="fas fa-edit"></i> Modifica
                        </button>
                        <a href="ingredients.php?delete=<?php echo $i['id']; ?>" onclick="return confirm('Eliminare questo ingrediente?')" class="btn btn-sm" style="color: #c0392b; background: none; border: 1px solid #c0392b; text-decoration: none;">
                            <i class="fas fa-trash"></i> Elimina
                        </a>
                    </td>
                </tr>
                <tr id="edit-form-<?php echo $i['id']; ?>" hidden>
                    <td colspan="3" style="background: #f9f9f9; padding: 2rem;">
                        <form method="POST">
                            <input type="hidden" name="id" value="<?php echo $i['id']; ?>">
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                                <div>
                                    <label style="display: block; margin-bottom: 0.5rem;">Nome Ingrediente</label>
                                    <input type="text" name="name" value="<?php echo htmlspecialchars($i['name']); ?>" required style="width: 100%; padding: 0.6rem; border: 1px solid #ddd; border-radius: 4px;">
                                </div>
                                <div>
                                    <label style="display: block; margin-bottom: 0.5rem;">Fornitore</label>
                                    <input type="text" name="supplier" value="<?php echo htmlspecialchars($i['supplier']); ?>" required style="width: 100%; padding: 0.6rem; border: 1px solid #ddd; border-radius: 4px;">
                                </div>
                            </div>
                            <div style="margin-top: 1rem;">
                                <button type="submit" name="edit_ingredient" class="btn btn-sm" style="background: var(--admin-primary); color: white;">Salva Modifiche</button>
                                <button type="button" onclick="document.getElementById('edit-form-<?php echo $i['id']; ?>').setAttribute('hidden', 'true')" class="btn btn-sm">Annulla</button>
                            </div>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once '../includes/admin_footer.php'; ?>
