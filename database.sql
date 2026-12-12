-- Remove existing tables before rebuilding the initial schema.
DROP TABLE IF EXISTS recipe_items;
DROP TABLE IF EXISTS dishes;

-- Store each dish, its meal and taste categories, and its nutrition estimates.
CREATE TABLE dishes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    meal_type ENUM('breakfast', 'lunch', 'dinner', 'snack') NOT NULL,
    -- Example: 'spicy,salty,fit'; spicy and sweet cannot be combined.
    tastes VARCHAR(100) NOT NULL,
    description VARCHAR(255) NOT NULL,
    carb_pct TINYINT UNSIGNED NOT NULL DEFAULT 40,
    protein_pct TINYINT UNSIGNED NOT NULL DEFAULT 30,
    fat_pct TINYINT UNSIGNED NOT NULL DEFAULT 20,
    salt_pct TINYINT UNSIGNED NOT NULL DEFAULT 10,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Store recipe steps and remove them automatically when their dish is deleted.
CREATE TABLE recipe_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    dish_id INT NOT NULL,
    step_text VARCHAR(255) NOT NULL,
    CONSTRAINT fk_recipe_dish
        FOREIGN KEY (dish_id) REFERENCES dishes(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed the initial dish catalog and its nutrition estimates.
INSERT INTO dishes (name, meal_type, tastes, description, carb_pct, protein_pct, fat_pct, salt_pct) VALUES
('Vanilla Protein Oats', 'breakfast', 'sweet,fit', 'Krémes zabkása vaníliás fehérjével és pirított mandulával.', 52, 30, 15, 3),
('Chili Scrambled Eggs', 'breakfast', 'spicy,salty,fit', 'Selymes rántotta friss chilivel, kovászos pirítóson.', 28, 38, 26, 8),
('Lemon Chia Pudding', 'breakfast', 'sour,sweet,fit', 'Frissítő citromos chia puding görög joghurttal.', 44, 24, 28, 4),
('Spicy Garlic Chicken Bowl', 'lunch', 'spicy,salty,fit', 'Fokhagymás-chilis csirkemell jázminrizzsel és szezámmaggal.', 45, 38, 11, 6),
('Citrus Herb Salmon', 'lunch', 'sour,salty,fit', 'Citromos-zöldfűszeres lazacfilé párolt spárgával.', 14, 46, 33, 7),
('Crispy Honey Sesame Tofu', 'lunch', 'sweet,salty', 'Ropogós szezámos tofu enyhe mézes-szójás mázzal.', 48, 24, 20, 8),
('Black Pepper Steak Strips', 'dinner', 'spicy,salty,fit', 'Frissen őrölt borsos marhacsíkok sült zöldségekkel.', 18, 48, 27, 7),
('Yuzu Glazed Cod', 'dinner', 'sour,fit', 'Könnyű tőkehal citrusos yuzu öntettel és quinoa ággyal.', 34, 44, 16, 6),
('Dark Berry Ricotta Toast', 'dinner', 'sweet,sour', 'Pirított briós krémes ricottával és erdei gyümölcsökkel.', 50, 20, 26, 4),
('Sea Salt Dark Chocolate Bark', 'snack', 'sweet,salty', '85%-os étcsokoládé lapok nagy szemű tengeri sóval.', 38, 10, 46, 6),
('Spicy Roasted Chickpeas', 'snack', 'spicy,salty,fit', 'Ropogósra sült fűszeres csicseriborsó füstölt paprikával.', 54, 22, 16, 8),
('Green Apple & Lime Bites', 'snack', 'sour,sweet,fit', 'Friss zöldalma szeletek lime-lével és fahéjjal.', 78, 4, 15, 3);

-- Seed recipe steps for dishes that have them.
INSERT INTO recipe_items (dish_id, step_text) VALUES
(1, '60g aprószemű zabpehely 200ml mandulatejben felfőzve'),
(1, '1 adag (30g) vaníliás tejsavófehérje hozzákeverve'),
(1, '10g szeletelt mandula száraz serpenyőben megpirítva'),
(2, '3 egész tojás lassú tűzön, vajon krémesre sütve'),
(2, '1/2 friss piros chili vékonyra karikázva + csipet só'),
(2, '1 szelet pirított kovászos kenyér tálaláshoz'),
(4, '180g csirkemell csíkokra vágva, fokhagymával pirítva'),
(4, '1 tk chilipehely és 1 ek szójaszósz összeforgatva'),
(4, '120g főtt jázminrizs és pirított szezámmag a tetejére');