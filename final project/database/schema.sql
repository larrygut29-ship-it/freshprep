-- =========================================================
-- FreshPrep - PostgreSQL schema (freshprep_db)
-- IST 4310 Group 4 - matches Project Design, section 6
--
-- Run:  createdb freshprep_db
--       psql -d freshprep_db -f schema.sql
--       psql -d freshprep_db -f seed.sql
-- =========================================================

DROP TABLE IF EXISTS order_items, orders, cart_items, carts, inventory,
                     meal_diet_tags, diet_tags, meals, categories,
                     customers, packages, admin_users, team_members CASCADE;

-- ---------- packages (Basic / Standard / Premium) ----------
CREATE TABLE packages (
    package_id      INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name            VARCHAR(50)   NOT NULL UNIQUE,
    meals_per_week  INT           NOT NULL CHECK (meals_per_week > 0),
    price_per_week  NUMERIC(8,2)  NOT NULL CHECK (price_per_week >= 0),
    description     TEXT
);

-- ---------- customers ----------
CREATE TABLE customers (
    customer_id     INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    first_name      VARCHAR(50)   NOT NULL,
    last_name       VARCHAR(50)   NOT NULL,
    email           VARCHAR(255)  NOT NULL UNIQUE,
    password_hash   VARCHAR(255)  NOT NULL,
    phone           VARCHAR(20),
    address_line1   VARCHAR(255),
    city            VARCHAR(100),
    state           CHAR(2)       DEFAULT 'CA',
    postal_code     VARCHAR(10),
    -- Added beyond the design doc: the customer's current subscription
    -- (needed for "current package / change or cancel" on My Account).
    package_id      INT REFERENCES packages(package_id) ON DELETE SET NULL,
    created_at      TIMESTAMP     NOT NULL DEFAULT NOW()
);

-- ---------- categories ----------
CREATE TABLE categories (
    category_id     INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name            VARCHAR(50)   NOT NULL UNIQUE,
    description     TEXT
);

-- ---------- meals ----------
CREATE TABLE meals (
    meal_id         INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name            VARCHAR(100)  NOT NULL,
    description     TEXT,
    price           NUMERIC(8,2)  NOT NULL CHECK (price >= 0),
    calories        INT           NOT NULL CHECK (calories >= 0),
    image_path      VARCHAR(255),
    category_id     INT           NOT NULL REFERENCES categories(category_id),
    is_available    BOOLEAN       NOT NULL DEFAULT TRUE,
    created_at      TIMESTAMP     NOT NULL DEFAULT NOW()
);

-- ---------- diet tags + junction ----------
CREATE TABLE diet_tags (
    tag_id          INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name            VARCHAR(50)   NOT NULL UNIQUE
);

CREATE TABLE meal_diet_tags (
    meal_id         INT NOT NULL REFERENCES meals(meal_id) ON DELETE CASCADE,
    tag_id          INT NOT NULL REFERENCES diet_tags(tag_id) ON DELETE CASCADE,
    PRIMARY KEY (meal_id, tag_id)
);

-- ---------- inventory ----------
CREATE TABLE inventory (
    inventory_id     INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    meal_id          INT NOT NULL UNIQUE REFERENCES meals(meal_id) ON DELETE CASCADE,
    quantity_on_hand INT NOT NULL DEFAULT 0 CHECK (quantity_on_hand >= 0),
    reorder_level    INT NOT NULL DEFAULT 10 CHECK (reorder_level >= 0),
    last_updated     TIMESTAMP NOT NULL DEFAULT NOW()
);

-- ---------- carts (persist across logins) ----------
CREATE TABLE carts (
    cart_id         INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    customer_id     INT NOT NULL REFERENCES customers(customer_id) ON DELETE CASCADE,
    created_at      TIMESTAMP NOT NULL DEFAULT NOW(),
    status          VARCHAR(20) NOT NULL DEFAULT 'active'
                    CHECK (status IN ('active', 'ordered', 'abandoned'))
);
-- only one active cart per customer
CREATE UNIQUE INDEX one_active_cart ON carts (customer_id) WHERE status = 'active';

CREATE TABLE cart_items (
    cart_item_id    INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    cart_id         INT NOT NULL REFERENCES carts(cart_id) ON DELETE CASCADE,
    meal_id         INT NOT NULL REFERENCES meals(meal_id),
    quantity        INT NOT NULL CHECK (quantity > 0),
    UNIQUE (cart_id, meal_id)
);

-- ---------- orders ----------
CREATE TABLE orders (
    order_id         INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    customer_id      INT NOT NULL REFERENCES customers(customer_id),
    package_id       INT REFERENCES packages(package_id),
    order_date       TIMESTAMP     NOT NULL DEFAULT NOW(),
    delivery_date    DATE          NOT NULL,
    subtotal         NUMERIC(8,2)  NOT NULL CHECK (subtotal >= 0),
    tax              NUMERIC(8,2)  NOT NULL CHECK (tax >= 0),
    total            NUMERIC(8,2)  NOT NULL CHECK (total >= 0),
    delivery_status  VARCHAR(20)   NOT NULL DEFAULT 'Preparing'
                     CHECK (delivery_status IN ('Preparing', 'Packed', 'Out for Delivery', 'Delivered', 'Cancelled')),
    delivery_address TEXT          NOT NULL
);

CREATE TABLE order_items (
    order_item_id   INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    order_id        INT NOT NULL REFERENCES orders(order_id) ON DELETE CASCADE,
    meal_id         INT NOT NULL REFERENCES meals(meal_id),
    quantity        INT NOT NULL CHECK (quantity > 0),
    unit_price      NUMERIC(8,2) NOT NULL CHECK (unit_price >= 0)   -- copied at purchase time
);

-- ---------- admin + about page ----------
CREATE TABLE admin_users (
    admin_id        INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    username        VARCHAR(50)  NOT NULL UNIQUE,
    password_hash   VARCHAR(255) NOT NULL,
    last_login      TIMESTAMP
);

CREATE TABLE team_members (
    member_id       INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name            VARCHAR(100) NOT NULL,
    role            VARCHAR(100) NOT NULL,
    bio             TEXT,
    photo_path      VARCHAR(255)
);

CREATE INDEX idx_meals_category    ON meals (category_id);
CREATE INDEX idx_orders_customer   ON orders (customer_id);
CREATE INDEX idx_order_items_order ON order_items (order_id);
