# FreshPrep — Meal-Prep Delivery Website

IST 4310 · Professor Lin · Group 4 — Larry Gutierrez (lead), Noah Dunn, Oscar Ponce, Ryan Coble

A database-driven meal-prep site: customers browse and filter meals, pick a weekly package
(Basic 5 / Standard 10 / Premium 15 meals), build a box, check out and track delivery.
Admins manage meals, inventory and orders from a protected area with Chart.js summaries.

**Stack:** HTML5, CSS3, JavaScript · PHP 8 (PDO, prepared statements, `password_hash`) · PostgreSQL · Chart.js

## Setup

1. Install PHP 8+ with the `pdo_pgsql` extension enabled, and PostgreSQL.
   (XAMPP: in `php.ini` uncomment `extension=pdo_pgsql` and `extension=pgsql`, then restart Apache.)
2. Create and load the database:
   ```
   createdb -U postgres freshprep_db
   psql -U postgres -d freshprep_db -f database/schema.sql
   psql -U postgres -d freshprep_db -f database/seed.sql
   ```
3. Edit `includes/config.php` with your PostgreSQL username/password (and the GitHub repo URL).
4. Run it: put the folder in `htdocs` (XAMPP), or from this folder run `php -S localhost:8000`
   and open http://localhost:8000.

**Admin login** (footer link → `admin/login.php`): `admin` / `FreshPrep2026!` — change it for deployment.

## Pages

| Page | File |
|---|---|
| Home | `index.php` |
| Menu (search + sidebar filters: category, diet, calories, price; unavailable meals greyed out) | `menu.php` |
| Meal Detail | `meal.php?id=` |
| Packages | `packages.php` |
| How It Works (+ FAQ) | `how-it-works.php` |
| Cart (allowance progress, saved to DB when logged in) | `cart.php` |
| Checkout (login required; JS + PHP validation) | `checkout.php` |
| Order Confirmation | `confirm.php` |
| Register / Login / Logout | `register.php`, `login.php`, `logout.php` |
| My Account (details, password, change/cancel package) | `account.php` |
| Order History (reorder) | `orders.php` |
| Delivery Status | `order-status.php?id=` |
| About the Team | `about.php` |
| Admin Login / Dashboard / Meals / Inventory / Orders | `admin/*.php` |

Shared template: `includes/header.php` (header, nav, page hero) and `includes/footer.php`.

## How it works (decisions)

- **Pricing:** the order is charged the package's weekly price; customers pick up to
  `meals_per_week` meals. `order_items.unit_price` still copies each meal's menu price at
  purchase time (used for history and admin charts).
- **Cart:** guests' carts live in the PHP session and merge into the `carts`/`cart_items`
  tables on login, so a cart survives logout.
- **Stock:** placing an order locks and reduces `inventory`; cancelling an order in admin
  puts the stock back. A meal is orderable only if `is_available` and stock > 0.
- **Delivery days:** Premium can choose next-day delivery; others start 2 days out; no Sundays.
- **Statuses:** Preparing → Packed → Out for Delivery → Delivered (or Cancelled).
- **Security:** PDO prepared statements everywhere, hashed passwords, CSRF token on every form,
  session ID regenerated on login, output escaped with `htmlspecialchars`.
- **Schema addition:** `customers.package_id` (nullable) stores the customer's current
  package — the design doc didn't have a column for "current package".

## To do

- Seed has 10 meals (one per photo). Add 10+ more to reach the 20-meal goal: drop photos in
  `images/`, then add meals in **Admin → Manage Meals** or in `seed.sql`.
- Add team photos (`team_members.photo_path`) and set `GITHUB_URL` in `config.php`.
