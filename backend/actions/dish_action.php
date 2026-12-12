<?php
require_once __DIR__ . '/../config/db.php';

$allowedMeals = ['breakfast', 'lunch', 'dinner', 'snack'];
$allowedTastes = ['sweet', 'salty', 'sour', 'spicy', 'fit'];

// Delete the requested dish and return to its filtered list.
if (isset($_GET['delete'])) {
    $id = is_scalar($_GET['delete']) ? (int)$_GET['delete'] : 0;
    $mealInput = $_GET['meal'] ?? 'breakfast';
    $tasteInput = $_GET['taste'] ?? 'fit';
    $meal = is_string($mealInput) && in_array($mealInput, $allowedMeals, true) ? $mealInput : 'breakfast';
    $taste = is_string($tasteInput) && in_array($tasteInput, $allowedTastes, true) ? $tasteInput : 'fit';
    $stmt = $pdo->prepare("DELETE FROM dishes WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: /index.php?meal=" . urlencode($meal) . "&taste=" . urlencode($taste) . "&edit=1");
    exit;
}

/**
 * Estimate carbohydrate, protein, fat, and salt ratios from ingredient text and taste tags.
 * The returned percentages always add up to 100.
 */
function estimateMacrosFromIngredients(string $ingredientsText, array $tastes): array
{
    $txt = mb_strtolower($ingredientsText, 'UTF-8');

    $carbScore = 35;
    $proteinScore = 25;
    $fatScore = 25;
    $saltScore = 15;

    // Protein-rich ingredients increase the protein estimate.
    $proteinKeywords = [
        'csirke', 'chicken', 'tojás', 'egg', 'hal', 'lazac', 'salmon', 'tőkehal',
        'marha', 'steak', 'tofu', 'fehérje', 'protein', 'joghurt', 'túró', 'sajt',
        'bab', 'csicseriborsó', 'lencse', 'pulyka', 'tonhal'
    ];
    foreach ($proteinKeywords as $kw) {
        if (mb_strpos($txt, $kw) !== false) {
            $proteinScore += 14;
            $carbScore -= 5;
        }
    }

    // Starchy and sweet ingredients increase the carbohydrate estimate.
    $carbKeywords = [
        'zab', 'oat', 'rizs', 'rice', 'kenyér', 'pirítós', 'toast', 'tészta',
        'pasta', 'burgonya', 'krumpli', 'banán', 'alma', 'méz', 'cukor', 'liszt',
        'quinoa', 'chia', 'briós', 'kifli', 'zsemle'
    ];
    foreach ($carbKeywords as $kw) {
        if (mb_strpos($txt, $kw) !== false) {
            $carbScore += 14;
            $fatScore -= 4;
        }
    }

    // Oils, nuts, and similar ingredients increase the fat estimate.
    $fatKeywords = [
        'vaj', 'butter', 'olaj', 'oil', 'olíva', 'avokádó', 'avocado', 'dió',
        'mandula', 'mogyoró', 'csoki', 'csokoládé', 'tejszín', 'mag', 'szalonna'
    ];
    foreach ($fatKeywords as $kw) {
        if (mb_strpos($txt, $kw) !== false) {
            $fatScore += 13;
            $carbScore -= 4;
        }
    }

    // Salty ingredients increase the salt estimate.
    $saltKeywords = ['só', 'salt', 'szója', 'soy', 'bacon', 'szalonna', 'feta', 'olívabogyó', 'sós'];
    foreach ($saltKeywords as $kw) {
        if (mb_strpos($txt, $kw) !== false) {
            $saltScore += 10;
        }
    }

    if (in_array('fit', $tastes, true)) {
        $proteinScore += 8;
        $fatScore -= 6;
    }
    if (in_array('sweet', $tastes, true)) {
        $carbScore += 10;
        $saltScore -= 4;
    }
    if (in_array('salty', $tastes, true)) {
        $saltScore += 8;
    }

    $c = max(5, $carbScore);
    $p = max(5, $proteinScore);
    $f = max(5, $fatScore);
    $s = max(2, $saltScore);

    $sum = $c + $p + $f + $s;
    $carbPct = (int)round(($c / $sum) * 100);
    $proteinPct = (int)round(($p / $sum) * 100);
    $fatPct = (int)round(($f / $sum) * 100);
    $saltPct = max(0, 100 - ($carbPct + $proteinPct + $fatPct));

    return [
        'carb'    => $carbPct,
        'protein' => $proteinPct,
        'fat'     => $fatPct,
        'salt'    => $saltPct,
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Reject malformed form fields before normalizing or saving their values.
    $idInput = $_POST['id'] ?? 0;
    $nameInput = $_POST['name'] ?? '';
    $mealInput = $_POST['meal_type'] ?? 'breakfast';
    $descInput = $_POST['description'] ?? '';
    $ingredientsInput = $_POST['ingredients_text'] ?? '';
    $rawTastes = $_POST['tastes'] ?? [];

    if (!is_scalar($idInput) || !is_string($nameInput) || !is_string($mealInput)
        || !is_string($descInput) || !is_string($ingredientsInput)) {
        http_response_code(400);
        exit('Invalid form input.');
    }

    $id = (int)$idInput;
    $name = trim($nameInput);
    $meal = in_array($mealInput, $allowedMeals, true) ? $mealInput : 'breakfast';
    $desc = trim($descInput);
    $ingredientsRaw = trim($ingredientsInput);
    // Keep only supported taste tags and preserve the sweet/spicy restriction.
    $rawTastes = is_array($rawTastes) ? array_filter($rawTastes, 'is_string') : [];
    $tastes = array_values(array_intersect($allowedTastes, $rawTastes));
    if (in_array('spicy', $tastes, true) && in_array('sweet', $tastes, true)) {
        $tastes = array_values(array_diff($tastes, ['sweet']));
    }
    if (empty($tastes)) {
        $tastes = ['fit'];
    }
    $tasteStr = implode(',', $tastes);
    $firstTaste = $tastes[0];

    // Match the database column limits and cap the total ingredient payload.
    if ($name === '' || mb_strlen($name, 'UTF-8') > 120 || mb_strlen($desc, 'UTF-8') > 255
        || mb_strlen($ingredientsRaw, 'UTF-8') > 4000) {
        http_response_code(400);
        exit('Please enter valid dish details.');
    }

    // Ensure every stored recipe line fits its database column.
    $ingredientLines = preg_split('/[\r\n,;]+/', $ingredientsRaw);
    foreach ($ingredientLines as $line) {
        if (mb_strlen(trim($line), 'UTF-8') > 255) {
            http_response_code(400);
            exit('Each ingredient or instruction must be 255 characters or fewer.');
        }
    }

    // Derive a fallback description and estimate nutrition before writing.
    if ($name !== '') {
        if ($desc === '') {
            $desc = mb_substr(
                $ingredientsRaw !== '' ? $ingredientsRaw : ucfirst($meal) . ' · ' . $tasteStr,
                0,
                255,
                'UTF-8'
            );
        }

        $macros = estimateMacrosFromIngredients($ingredientsRaw . ' ' . $name . ' ' . $desc, $tastes);

        if ($id > 0) {
            // Update the existing dish using bound values.
            $stmt = $pdo->prepare("
                UPDATE dishes
                SET name = ?, meal_type = ?, tastes = ?, description = ?,
                    carb_pct = ?, protein_pct = ?, fat_pct = ?, salt_pct = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $name, $meal, $tasteStr, $desc,
                $macros['carb'], $macros['protein'], $macros['fat'], $macros['salt'],
                $id
            ]);
            header("Location: /index.php?meal=" . urlencode($meal) . "&taste=" . urlencode($firstTaste));
            exit;
        } else {
            // Insert a new dish, then store each non-empty ingredient as a recipe step.
            $stmt = $pdo->prepare("
                INSERT INTO dishes (name, meal_type, tastes, description, carb_pct, protein_pct, fat_pct, salt_pct)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $name, $meal, $tasteStr, $desc,
                $macros['carb'], $macros['protein'], $macros['fat'], $macros['salt']
            ]);
            $newId = (int)$pdo->lastInsertId();

            if ($ingredientsRaw !== '') {
                $insStep = $pdo->prepare("INSERT INTO recipe_items (dish_id, step_text) VALUES (?, ?)");
                foreach ($ingredientLines as $line) {
                    $clean = trim($line);
                    if ($clean !== '') {
                        $insStep->execute([$newId, $clean]);
                    }
                }
            }

            header("Location: /index.php?meal=" . urlencode($meal) . "&taste=" . urlencode($firstTaste) . "&edit=1");
            exit;
        }
    }
}

header("Location: /index.php");
exit;