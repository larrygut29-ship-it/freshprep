<?php
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pdo    = db();
$errors = [];

/* images available in /images for the photo dropdown */
$imageFiles = array_map(fn($p) => 'images/' . basename($p),
                        glob(__DIR__ . '/../images/*.{jpg,jpeg,png,webp,gif,svg}', GLOB_BRACE) ?: []);

/* ---------- save / retire / restore ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $action = $_POST['action'] ?? '';
    $id     = (int)($_POST['meal_id'] ?? 0);

    if ($action === 'toggle') {
        $pdo->prepare('UPDATE meals SET is_available = NOT is_available WHERE meal_id = ?')->execute([$id]);
        flash('Meal availability updated.');
        redirect('meals.php');
    }

    if ($action === 'save') {
        $m = [
            'name'        => trim($_POST['name'] ?? ''),
            'description' => trim($_POST['description'] ?? ''),
            'price'       => $_POST['price'] ?? '',
            'calories'    => $_POST['calories'] ?? '',
            'category_id' => (int)($_POST['category_id'] ?? 0),
            'image_path'  => $_POST['image_path'] ?? '',
            'is_available'=> isset($_POST['is_available']),
        ];
        $tagIds = array_map('intval', (array)($_POST['tags'] ?? []));

        if ($m['name'] === '')                                      $errors[] = 'Name is required.';
        if (!is_numeric($m['price']) || $m['price'] < 0)            $errors[] = 'Price must be a positive number.';
        if (!ctype_digit((string)$m['calories']))                   $errors[] = 'Calories must be a whole number.';
        if (!$m['category_id'])                                     $errors[] = 'Choose a category.';
        if ($m['image_path'] !== '' && !in_array($m['image_path'], $imageFiles, true)) $errors[] = 'Choose a photo from the list.';

        if (!$errors) {
            $pdo->beginTransaction();
            if ($id) {
                $pdo->prepare('UPDATE meals SET name=?, description=?, price=?, calories=?, category_id=?, image_path=?, is_available=? WHERE meal_id=?')
                    ->execute([$m['name'], $m['description'], $m['price'], $m['calories'], $m['category_id'],
                               $m['image_path'] ?: null, $m['is_available'] ? 'true' : 'false', $id]);
            } else {
                $stmt = $pdo->prepare('INSERT INTO meals (name, description, price, calories, category_id, image_path, is_available)
                                       VALUES (?,?,?,?,?,?,?) RETURNING meal_id');
                $stmt->execute([$m['name'], $m['description'], $m['price'], $m['calories'], $m['category_id'],
                                $m['image_path'] ?: null, $m['is_available'] ? 'true' : 'false']);
                $id = $stmt->fetchColumn();
                $pdo->prepare('INSERT INTO inventory (meal_id, quantity_on_hand, reorder_level) VALUES (?, 0, 10)')->execute([$id]);
            }
            $pdo->prepare('DELETE FROM meal_diet_tags WHERE meal_id = ?')->execute([$id]);
            $tagStmt = $pdo->prepare('INSERT INTO meal_diet_tags (meal_id, tag_id) VALUES (?, ?)');
            foreach ($tagIds as $t) {
                $tagStmt->execute([$id, $t]);
            }
            $pdo->commit();
            flash('Meal "' . $m['name'] . '" saved.');
            redirect('meals.php');
        }
    }
}

/* ---------- load the meal being edited ---------- */
$editId  = (int)($_GET['edit'] ?? ($_POST['meal_id'] ?? 0));
$editing = null;
$editTags = [];
if ($editId) {
    $stmt = $pdo->prepare('SELECT * FROM meals WHERE meal_id = ?');
    $stmt->execute([$editId]);
    $editing = $stmt->fetch();
    $t = $pdo->prepare('SELECT tag_id FROM meal_diet_tags WHERE meal_id = ?');
    $t->execute([$editId]);
    $editTags = $t->fetchAll(PDO::FETCH_COLUMN);
}
if ($errors) {     // keep what the admin typed
    $editing  = array_merge($editing ?: [], $m, ['meal_id' => $editId]);
    $editTags = $tagIds;
}
$showForm = $editing || isset($_GET['new']) || $errors;

$meals      = getMeals();
$categories = getCategories();
$tags       = getDietTags();

$pageTitle = 'Manage Meals';
$adminPage = 'meals';
require __DIR__ . '/admin-header.php';
?>

<?php if ($showForm): ?>
    <form action="meals.php" method="post" class="card form-card">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="meal_id" value="<?= (int)($editing['meal_id'] ?? 0) ?>">
        <h2><?= !empty($editing['meal_id']) ? 'Edit Meal' : 'Add a New Meal' ?></h2>
        <?php if ($errors): ?>
            <div class="alert"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <label>Name<input type="text" name="name" value="<?= e($editing['name'] ?? '') ?>" required maxlength="100"></label>
        <label>Description<textarea name="description" rows="3"><?= e($editing['description'] ?? '') ?></textarea></label>
        <div class="form-row three">
            <label>Price ($)<input type="number" name="price" step="0.01" min="0" value="<?= e($editing['price'] ?? '') ?>" required></label>
            <label>Calories<input type="number" name="calories" min="0" value="<?= e($editing['calories'] ?? '') ?>" required></label>
            <label>Category
                <select name="category_id" required>
                    <option value="">Choose...</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int)$c['category_id'] ?>" <?= ($editing['category_id'] ?? 0) == $c['category_id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>
        <label>Photo
            <select name="image_path">
                <option value="">No photo</option>
                <?php foreach ($imageFiles as $f): ?>
                    <option value="<?= e($f) ?>" <?= ($editing['image_path'] ?? '') === $f ? 'selected' : '' ?>><?= e(basename($f)) ?></option>
                <?php endforeach; ?>
            </select>
            <small class="hint">Upload new photos to the /images folder, then pick them here.</small>
        </label>
        <fieldset>
            <legend>Diet Tags</legend>
            <div class="check-grid">
                <?php foreach ($tags as $t): ?>
                    <label class="check"><input type="checkbox" name="tags[]" value="<?= (int)$t['tag_id'] ?>" <?= in_array($t['tag_id'], $editTags) ? 'checked' : '' ?>> <?= e($t['name']) ?></label>
                <?php endforeach; ?>
            </div>
        </fieldset>
        <label class="check"><input type="checkbox" name="is_available" <?= ($editing['is_available'] ?? true) ? 'checked' : '' ?>> Available on the menu</label>
        <div class="btn-row">
            <button type="submit" class="btn">Save Meal</button>
            <a href="meals.php" class="btn btn-outline">Cancel</a>
        </div>
    </form>
<?php else: ?>
    <p><a href="meals.php?new=1" class="btn">+ Add Meal</a></p>
<?php endif; ?>

<div class="card">
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Photo</th><th>Meal</th><th>Category</th><th>Diet Tags</th><th>Price</th><th>Cal</th><th>Stock</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($meals as $m): ?>
                <tr class="<?= $m['is_available'] ? '' : 'unavailable' ?>">
                    <td><img src="<?= e(img($m['image_path'], '../')) ?>" alt="" class="thumb"></td>
                    <td><strong><?= e($m['name']) ?></strong></td>
                    <td><?= e($m['category']) ?></td>
                    <td class="small"><?= e($m['tags']) ?></td>
                    <td><?= money($m['price']) ?></td>
                    <td><?= (int)$m['calories'] ?></td>
                    <td><?= (int)$m['stock'] ?></td>
                    <td><span class="status <?= $m['is_available'] ? 'status-delivered' : 'status-cancelled' ?>"><?= $m['is_available'] ? 'Available' : 'Retired' ?></span></td>
                    <td class="actions">
                        <a href="meals.php?edit=<?= (int)$m['meal_id'] ?>" class="btn btn-small btn-outline">Edit</a>
                        <form action="meals.php" method="post">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="meal_id" value="<?= (int)$m['meal_id'] ?>">
                            <button type="submit" class="btn btn-small <?= $m['is_available'] ? 'btn-outline' : '' ?>"><?= $m['is_available'] ? 'Retire' : 'Restore' ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/admin-footer.php'; ?>
