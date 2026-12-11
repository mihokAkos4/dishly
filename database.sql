CREATE TABLE IF NOT EXISTS recipes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    category VARCHAR(50) NOT NULL,
    prep_time INT NOT NULL DEFAULT 15,
    servings INT NOT NULL DEFAULT 2,
    instructions TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ingredients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    recipe_id INT NOT NULL,
    name VARCHAR(120) NOT NULL,
    amount DECIMAL(8,2) NOT NULL DEFAULT 1,
    unit VARCHAR(30) NOT NULL DEFAULT 'db',
    CONSTRAINT fk_ingredients_recipe
        FOREIGN KEY (recipe_id) REFERENCES recipes(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS shopping_list (
    id INT AUTO_INCREMENT PRIMARY KEY,
    item_name VARCHAR(120) NOT NULL,
    amount DECIMAL(8,2) NOT NULL DEFAULT 1,
    unit VARCHAR(30) NOT NULL DEFAULT 'db',
    is_bought TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO recipes (title, category, prep_time, servings, instructions) VALUES
('Palacsinta', 'Desszert', 25, 4, 'Keverd csomómentesre a tésztát, majd süsd ki vékonyan kevés olajon.'),
('Tejszínes csirke tésztával', 'Főétel', 35, 3, 'Pirítsd meg a felkockázott csirkét, öntsd fel tejszínnel, és forgasd össze a kifőtt tésztával.'),
('Avokádós pirítós', 'Reggeli', 10, 2, 'Törd össze az avokádót citromlével, sóval és borssal, majd kend pirítósra.');

INSERT INTO ingredients (recipe_id, name, amount, unit) VALUES
(1, 'Finomliszt', 200, 'g'),
(1, 'Tej', 300, 'ml'),
(1, 'Tojás', 2, 'db'),
(2, 'Csirkemellfilé', 500, 'g'),
(2, 'Főzőtejszín', 200, 'ml'),
(2, 'Tészta', 300, 'g'),
(3, 'Avokádó', 2, 'db'),
(3, 'Kenyérszelet', 4, 'szelet');

INSERT INTO shopping_list (item_name, amount, unit, is_bought) VALUES
('Citrom', 1, 'db', 0),
('Parmezán', 80, 'g', 1);