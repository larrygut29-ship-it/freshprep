<?php
/* =========================================================
   functions.php - shared helpers used by every page
   ========================================================= */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/db.php';

const DELIVERY_STAGES = ['Preparing', 'Packed', 'Out for Delivery', 'Delivered'];

/* ---------------- output helpers ---------------- */
function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/* image_path like "images/meal prep 3.jpg" -> URL-safe "images/meal%20prep%203.jpg" */
function img($path, $base = '')
{
    if (!$path) return $base . 'images/placeholder.svg';
    return $base . implode('/', array_map('rawurlencode', explode('/', $path)));
}

function money($amount)
{
    return '$' . number_format((float)$amount, 2);
}

function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

function flash($message = null, $type = 'success')
{
    if ($message !== null) {
        $_SESSION['flash'] = ['msg' => $message, 'type' => $type];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

/* only allow redirects back to one of our own pages, e.g. "checkout.php" or "meal.php?id=3" */
function safeRedirectTarget($target, $default = 'index.php')
{
    return preg_match('/^[a-z\-]+\.php(\?[\w=&%\-]*)?$/i', (string)$target) ? $target : $default;
}

/* ---------------- CSRF protection for every POST form ---------------- */
function csrfToken()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrfField()
{
    return '<input type="hidden" name="csrf" value="' . csrfToken() . '">';
}

function checkCsrf()
{
    if (!hash_equals(csrfToken(), $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Invalid form submission. Please go back and try again.');
    }
}

/* ---------------- customers ---------------- */
function currentCustomer()
{
    static $cache = [];     // cached per customer id, so logging in mid-request is picked up
    $id = (int)($_SESSION['customer_id'] ?? 0);
    if (!$id) return null;
    if (!array_key_exists($id, $cache)) {
        $stmt = db()->prepare('SELECT * FROM customers WHERE customer_id = ?');
        $stmt->execute([$id]);
        $cache[$id] = $stmt->fetch() ?: null;
        if (!$cache[$id]) unset($_SESSION['customer_id']);
    }
    return $cache[$id];
}

function isLoggedIn()
{
    return currentCustomer() !== null;
}

/* send guests to login, then back to the page they wanted */
function requireLogin()
{
    if (!isLoggedIn()) {
        $here = basename($_SERVER['SCRIPT_NAME']) . (empty($_SERVER['QUERY_STRING']) ? '' : '?' . $_SERVER['QUERY_STRING']);
        flash('Please log in to continue.', 'info');
        redirect('login.php?redirect=' . urlencode($here));
    }
    return currentCustomer();
}

function loginCustomer($customerId)
{
    session_regenerate_id(true);
    $_SESSION['customer_id'] = (int)$customerId;
    mergeGuestCart((int)$customerId);
    // keep a package picked before logging in
    if (!empty($_SESSION['package_id'])) {
        $stmt = db()->prepare('UPDATE customers SET package_id = ? WHERE customer_id = ? AND package_id IS NULL');
        $stmt->execute([$_SESSION['package_id'], $customerId]);
        unset($_SESSION['package_id']);
    }
}

/* ---------------- admin ---------------- */
function isAdmin()
{
    return !empty($_SESSION['admin_id']);
}

function requireAdmin()
{
    if (!isAdmin()) {
        redirect('login.php');
    }
}

/* ---------------- menu data ---------------- */
const MEAL_SELECT = "
    SELECT m.*, c.name AS category,
           COALESCE(i.quantity_on_hand, 0) AS stock,
           (m.is_available AND COALESCE(i.quantity_on_hand, 0) > 0) AS in_stock,
           COALESCE(string_agg(t.name, ', ' ORDER BY t.name), '') AS tags
    FROM meals m
    JOIN categories c        ON c.category_id = m.category_id
    LEFT JOIN inventory i    ON i.meal_id = m.meal_id
    LEFT JOIN meal_diet_tags mt ON mt.meal_id = m.meal_id
    LEFT JOIN diet_tags t    ON t.tag_id = mt.tag_id
";
const MEAL_GROUP = ' GROUP BY m.meal_id, c.name, i.quantity_on_hand ';

/* $f keys: category, tag, min_cal, max_cal, max_price, q, limit */
function getMeals(array $f = [])
{
    $where  = [];
    $params = [];
    if (!empty($f['category'])) { $where[] = 'm.category_id = ?'; $params[] = (int)$f['category']; }
    if (!empty($f['tag'])) {
        $where[] = 'm.meal_id IN (SELECT meal_id FROM meal_diet_tags WHERE tag_id = ?)';
        $params[] = (int)$f['tag'];
    }
    if (isset($f['min_cal']) && $f['min_cal'] !== '')     { $where[] = 'm.calories >= ?'; $params[] = (int)$f['min_cal']; }
    if (isset($f['max_cal']) && $f['max_cal'] !== '')     { $where[] = 'm.calories <= ?'; $params[] = (int)$f['max_cal']; }
    if (isset($f['max_price']) && $f['max_price'] !== '') { $where[] = 'm.price <= ?';    $params[] = (float)$f['max_price']; }
    if (!empty($f['q'])) {
        $where[] = '(m.name ILIKE ? OR m.description ILIKE ?)';
        $params[] = '%' . $f['q'] . '%';
        $params[] = '%' . $f['q'] . '%';
    }
    $sql = MEAL_SELECT . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . MEAL_GROUP
         . ' ORDER BY in_stock DESC, m.name';
    if (!empty($f['limit'])) $sql .= ' LIMIT ' . (int)$f['limit'];

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getMeal($id)
{
    $stmt = db()->prepare(MEAL_SELECT . ' WHERE m.meal_id = ? ' . MEAL_GROUP);
    $stmt->execute([(int)$id]);
    return $stmt->fetch() ?: null;
}

function getCategories()
{
    return db()->query('SELECT * FROM categories ORDER BY category_id')->fetchAll();
}

function getDietTags()
{
    return db()->query('SELECT * FROM diet_tags ORDER BY name')->fetchAll();
}

function getPackages()
{
    return db()->query('SELECT * FROM packages ORDER BY meals_per_week')->fetchAll();
}

function getPackage($id)
{
    $stmt = db()->prepare('SELECT * FROM packages WHERE package_id = ?');
    $stmt->execute([(int)$id]);
    return $stmt->fetch() ?: null;
}

/* package for the current visitor: saved on the account, or picked as a guest */
function currentPackage()
{
    $c = currentCustomer();
    $id = $c ? $c['package_id'] : ($_SESSION['package_id'] ?? null);
    return $id ? getPackage($id) : null;
}

/* ---------------- cart ----------------
   Guests: stored in the session.
   Logged-in customers: stored in carts / cart_items so it survives logout. */
function activeCartId($customerId, $create = true)
{
    $stmt = db()->prepare("SELECT cart_id FROM carts WHERE customer_id = ? AND status = 'active'");
    $stmt->execute([$customerId]);
    $id = $stmt->fetchColumn();
    if (!$id && $create) {
        $stmt = db()->prepare("INSERT INTO carts (customer_id) VALUES (?) RETURNING cart_id");
        $stmt->execute([$customerId]);
        $id = $stmt->fetchColumn();
    }
    return $id ?: null;
}

function cartItems()
{
    $c = currentCustomer();
    if (!$c) return $_SESSION['cart'] ?? [];
    $cartId = activeCartId($c['customer_id'], false);
    if (!$cartId) return [];
    $stmt = db()->prepare('SELECT meal_id, quantity FROM cart_items WHERE cart_id = ? ORDER BY cart_item_id');
    $stmt->execute([$cartId]);
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_KEY_PAIR));
}

function cartCount()
{
    return array_sum(cartItems());
}

function cartSet($mealId, $qty)
{
    $mealId = (int)$mealId;
    $qty    = max(0, min(30, (int)$qty));
    $c = currentCustomer();
    if (!$c) {
        if ($qty === 0) unset($_SESSION['cart'][$mealId]);
        else $_SESSION['cart'][$mealId] = $qty;
        return;
    }
    $cartId = activeCartId($c['customer_id']);
    if ($qty === 0) {
        db()->prepare('DELETE FROM cart_items WHERE cart_id = ? AND meal_id = ?')->execute([$cartId, $mealId]);
    } else {
        db()->prepare('INSERT INTO cart_items (cart_id, meal_id, quantity) VALUES (?,?,?)
                       ON CONFLICT (cart_id, meal_id) DO UPDATE SET quantity = EXCLUDED.quantity')
            ->execute([$cartId, $mealId, $qty]);
    }
}

function cartAdd($mealId, $qty = 1)
{
    $meal = getMeal($mealId);
    if (!$meal || !$meal['in_stock']) return false;
    $items = cartItems();
    cartSet($mealId, ($items[(int)$mealId] ?? 0) + max(1, (int)$qty));
    return $meal;
}

function cartClear()
{
    $c = currentCustomer();
    if (!$c) { $_SESSION['cart'] = []; return; }
    $cartId = activeCartId($c['customer_id'], false);
    if ($cartId) db()->prepare('DELETE FROM cart_items WHERE cart_id = ?')->execute([$cartId]);
}

/* when a guest logs in, move their session cart into the database cart */
function mergeGuestCart($customerId)
{
    if (empty($_SESSION['cart'])) return;
    $cartId = activeCartId($customerId);
    $stmt = db()->prepare('INSERT INTO cart_items (cart_id, meal_id, quantity) VALUES (?,?,?)
                           ON CONFLICT (cart_id, meal_id) DO UPDATE SET quantity = cart_items.quantity + EXCLUDED.quantity');
    foreach ($_SESSION['cart'] as $mealId => $qty) {
        $stmt->execute([$cartId, (int)$mealId, (int)$qty]);
    }
    $_SESSION['cart'] = [];
}

/* full cart breakdown, priced by the weekly package */
function cartDetails()
{
    $lines = [];
    $count = 0;
    $menuValue = 0;
    foreach (cartItems() as $id => $qty) {
        $meal = getMeal($id);
        if (!$meal) continue;
        $lines[]    = ['meal' => $meal, 'qty' => $qty, 'total' => $meal['price'] * $qty];
        $count     += $qty;
        $menuValue += $meal['price'] * $qty;
    }
    $package  = currentPackage();
    $subtotal = $package ? (float)$package['price_per_week'] : $menuValue;
    $tax      = round($subtotal * TAX_RATE, 2);
    return [
        'lines'      => $lines,
        'count'      => $count,
        'menu_value' => $menuValue,
        'package'    => $package,
        'allowance'  => $package ? (int)$package['meals_per_week'] : null,
        'subtotal'   => $subtotal,
        'tax'        => $tax,
        'total'      => $subtotal + $tax,
    ];
}

/* ---------------- delivery days ----------------
   Premium gets priority (next-day) delivery, other packages start 2 days out. */
function deliveryDays($package, $howMany = 10)
{
    $start = ($package && $package['name'] === 'Premium') ? 1 : 2;
    $days = [];
    for ($i = $start; count($days) < $howMany; $i++) {
        $d = strtotime("+$i day");
        if (date('N', $d) == 7) continue;   // no Sunday deliveries
        $days[date('Y-m-d', $d)] = date('l, M j', $d);
    }
    return $days;
}

function statusClass($status)
{
    return 'status-' . strtolower(str_replace(' ', '-', $status));
}
