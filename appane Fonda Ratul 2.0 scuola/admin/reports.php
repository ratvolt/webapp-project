<?php
require_once '../includes/db.php';

if (!is_admin()) {
    header("Location: ../login.php");
    exit;
}

require_once '../includes/admin_header.php';

$reports = $db->query("
    SELECT 
        DATE_FORMAT(created_at, '%m/%Y') as month_year,
        COUNT(id) as total_orders,
        SUM(total_amount) as estimated_total,
        SUM(total_amount) as actual_total
    FROM orders 
    WHERE status != 'Annullato'
    GROUP BY month_year
    ORDER BY created_at DESC
")->fetchAll();
?>

<div class="card" style="background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 2rem;">
    <p><i class="fas fa-info-circle"></i> Questo report mostra il riepilogo mensile degli ordini non annullati o rifiutati. L'<strong>Incasso Reale</strong> si basa sugli importi effettivamente inseriti durante la consegna (al netto degli sconti manuali).</p>
</div>

<div class="admin-table-container">
    <table class="admin-table">
        <thead>
            <tr>
                <th>Mese / Anno</th>
                <th style="text-align: center;">Ordini</th>
                <th style="text-align: right;">Totale da Listino</th>
                <th style="text-align: right;">Incasso Reale</th>
                <th style="text-align: right;">Differenza (Sconti)</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($reports as $r): 
                $diff = ($r['actual_total'] ?: 0) - $r['estimated_total'];
            ?>
                <tr>
                    <td><strong><?php echo $r['month_year']; ?></strong></td>
                    <td style="text-align: center;"><?php echo $r['total_orders']; ?></td>
                    <td style="text-align: right; color: #666;">€<?php echo number_format($r['estimated_total'], 2); ?></td>
                    <td style="text-align: right; font-weight: bold; color: var(--admin-primary); font-size: 1.1rem;">€<?php echo number_format($r['actual_total'] ?: 0, 2); ?></td>
                    <td style="text-align: right; font-weight: bold; color: <?php echo $diff < 0 ? '#e74c3c' : ($diff > 0 ? '#2ecc71' : '#7f8c8d'); ?>">
                        <?php echo $diff > 0 ? '+' : ''; ?>€<?php echo number_format($diff, 2); ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if (empty($reports)): ?>
    <div style="text-align: center; padding: 3rem; color: #999;">
        <i class="fas fa-chart-line fa-3x" style="display: block; margin-bottom: 1rem;"></i>
        <p>Nessun dato disponibile per la reportistica.</p>
    </div>
<?php endif; ?>

<?php require_once '../includes/admin_footer.php'; ?>
