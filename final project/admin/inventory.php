<?php
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $stmt = $pdo->prepare('UPDATE inventory SET quantity_on_hand = ?, reorder_level = ?, last_updated = NOW() WHERE meal_id = ?');
    $bad = 0;
    foreach ((array)($_POST['qty'] ?? []) as $mealId => $qty) {
        $reorder = $_POST['reorder'][$mealId] ?? '';
        if (!ctype_digit((string)$qty) || !ctype_digit((string)$reorder)) { $bad++; continue; }
        $stmt->execute([(int)$qty, (int)$reorder, (int)$mealId]);
    }
    flash($bad ? "Inventory saved. $bad row(s) skipped - quantities must be whole numbers." : 'Inventory saved.', $bad ? 'error' : 'success');
    redirect('inventory.php');
}

$rows = $pdo->query('SELECT m.meal_id, m.name, m.is_available, c.name AS category,
                            i.quantity_on_hand, i.reorder_level, i.last_updated,
                            (i.quantity_on_hand <= i.reorder_level) AS low
                     FROM inventory i
                     JOIN meals m ON m.meal_id = i.meal_id
                     JOIN categories c ON c.category_id = m.category_id
                     ORDER BY low DESC, m.name')->fetchAll();
$lowCount = count(array_filter($rows, fn($r) => $r['low']));

$pageTitle = 'Inventory';
$adminPage = 'inventory';
require __DIR__ . '/admin-header.php';
?>

<p class="muted"><?= $lowCount ?> of <?= count($rows) ?> meals are at or below their reorder level.</p>

<form action="inventory.php" method="post" class="card">
    <?= csrfField() ?>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Meal</th><th>Category</th><th>On Hand</th><th>Reorder Level</th><th>Status</th><th>Last Updated</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr class="<?= $r['low'] ? 'low-row' : '' ?>">
                    <td><strong><?= e($r['name']) ?></strong><?= $r['is_available'] ? '' : ' <small class="muted">(retired)</small>' ?></td>
                    <td><?= e($r['category']) ?></td>
                    <td><input type="number" name="qty[<?= (int)$r['meal_id'] ?>]" value="<?= (int)$r['quantity_on_hand'] ?>" min="0" class="qty-input" aria-label="On hand for <?= e($r['name']) ?>"></td>
                    <td><input type="number" name="reorder[<?= (int)$r['meal_id'] ?>]" value="<?= (int)$r['reorder_level'] ?>" min="0" class="qty-input" aria-label="Reorder level for <?= e($r['name']) ?>"></td>
                    <td>
                        <?php if ((int)$r['quantity_on_hand'] === 0): ?><span class="status status-cancelled">Out of stock</span>
                        <?php elseif ($r['low']): ?><span class="status status-packed">Reorder</span>
                        <?php else: ?><span class="status status-delivered">OK</span><?php endif; ?>
                    </td>
                    <td class="small muted"><?= e(date('M j, g:i a', strtotime($r['last_updated']))) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <button type="submit" class="btn">Save Inventory</button>
</form>

<?php require __DIR__ . '/admin-footer.php'; ?>
