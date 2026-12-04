-- =========================================================
-- FreshPrep - seed data
-- 10 meals (one per photo in /images). Add 10+ more to reach
-- the 20-meal goal once more photos are sourced.
-- Admin login:  admin / FreshPrep2026!   (change after first login)
-- =========================================================

INSERT INTO packages (name, meals_per_week, price_per_week, description) VALUES
('Basic',     5,  64.95, 'Standard rotating menu. Perfect for weekday lunches.'),
('Standard', 10, 119.90, 'Full menu access plus one premium entree each week.'),
('Premium',  15, 164.85, 'Full menu plus priority delivery windows.');

INSERT INTO categories (name, description) VALUES
('Entrees',    'Complete high-protein main meals.'),
('Appetizers', 'Small plates and snack boxes.'),
('Sides',      'Vegetables, grains and add-ons.'),
('Breakfast',  'Morning meals ready in 2 minutes.'),
('Desserts',   'Lighter sweet treats.');

INSERT INTO diet_tags (name) VALUES
('High Protein'), ('Low Carb'), ('Vegetarian'), ('Gluten Free'), ('Keto'), ('Dairy Free');

INSERT INTO meals (name, description, price, calories, image_path, category_id, is_available) VALUES
('Beef Taco Bowl',
 'Seasoned ground beef over cilantro-lime rice with black beans, shredded cheddar and green onion.',
 12.99, 620, 'images/Beef-Taco-Bowl-Meal-Prep-Website.webp', 1, TRUE),
('Mediterranean Chickpea Bowl',
 'Wild rice, chickpeas, lentils, cucumber, cherry tomatoes and black olives with lemon-herb dressing.',
 11.49, 510, 'images/images.jpg', 1, TRUE),
('Korean BBQ Beef & Rice',
 'Sweet and savory bulgogi-style ground beef with jasmine rice, steamed broccoli and toasted sesame.',
 12.99, 640, 'images/koreanbeefmealprep.jpg', 1, TRUE),
('Cajun Chicken & Yellow Rice',
 'Blackened chicken, saffron yellow rice and garlic broccoli.',
 12.49, 560, 'images/meal prep 10.webp', 1, TRUE),
('Grilled Chicken Power Platter',
 'Herb-grilled chicken over quinoa with avocado, roasted peppers, corn and bean salsa and tomatoes.',
 13.49, 490, 'images/meal prep 3.jpg', 1, TRUE),
('Garlic Beef & Veggie Rice',
 'Lean ground beef with cauliflower-carrot rice and a creamy garlic dipping sauce.',
 12.49, 450, 'images/meal prep 4.jpg', 1, TRUE),
('Chipotle Beef & Sweet Potato',
 'Ground beef and kidney beans with roasted sweet potato, broccoli, white rice and chipotle aioli.',
 13.49, 680, 'images/meal prep 5.jpg', 1, TRUE),
('Chicken Garden Salad',
 'Sliced grilled chicken on mixed greens with cherry tomatoes and a light ranch drizzle.',
 11.99, 380, 'images/meal prep 6.jpg', 2, TRUE),
('Sunrise Breakfast Box',
 'Fluffy scrambled eggs, roasted sweet potato hash, black beans and a fresh clementine.',
 9.99, 420, 'images/meal prep 7.jpg', 4, TRUE),
('Roasted Harvest Veggie Sides',
 'A rotating mix of roasted squash, quinoa salad, herb potatoes and soba noodles.',
 8.49, 310, 'images/meal prep 2.jpg', 3, FALSE);   -- shown greyed out

-- tags: 1 High Protein, 2 Low Carb, 3 Vegetarian, 4 Gluten Free, 5 Keto, 6 Dairy Free
INSERT INTO meal_diet_tags (meal_id, tag_id) VALUES
(1,1),(1,4),
(2,3),(2,6),
(3,1),(3,6),
(4,1),(4,4),(4,6),
(5,1),(5,4),
(6,1),(6,2),(6,5),(6,4),
(7,1),(7,4),
(8,1),(8,2),(8,5),(8,4),
(9,3),(9,4),
(10,3),(10,6);

INSERT INTO inventory (meal_id, quantity_on_hand, reorder_level) VALUES
(1, 60, 15), (2, 40, 10), (3, 55, 15), (4, 48, 15), (5, 12, 15),
(6, 30, 10), (7, 35, 10), (8, 8, 10),  (9, 70, 20), (10, 0, 10);

INSERT INTO admin_users (username, password_hash) VALUES
('admin', '$2y$10$r1Tmr2OlCkn1jwDa80okxO.M.IuCMqSoJ1n7.Pd75CgWY1Ix3lNLC');

INSERT INTO team_members (name, role, bio) VALUES
('Larry Gutierrez', 'Team Leader / Project Manager',
 'Runs milestones, the GitHub repository and final integration; built the admin dashboard and its Chart.js summaries.'),
('Noah Dunn', 'Front-End Developer',
 'Built the shared layout template, stylesheet, responsive breakpoints, meal grid, filters and client-side cart interactions.'),
('Oscar Ponce', 'Back-End & Database Developer',
 'Designed the PostgreSQL schema and wrote the PHP for accounts, cart, orders and admin tools using PDO prepared statements.'),
('Ryan Coble', 'Content, Research & QA Lead',
 'Wrote the meal and package content, sourced photography, assembled seed data and tested every purchase path.');
