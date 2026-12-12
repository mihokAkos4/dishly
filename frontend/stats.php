<?php
require_once __DIR__ . '/../backend/config/db.php';

// Load aggregate values for the overview cards and meal distribution chart.
$totalDishes = (int)$pdo->query("SELECT COUNT(*) FROM dishes")->fetchColumn();
$avgProtein = round((float)$pdo->query("SELECT AVG(protein_pct) FROM dishes")->fetchColumn(), 1);
$totalSteps = (int)$pdo->query("SELECT COUNT(*) FROM recipe_items")->fetchColumn();

$mealCounts = $pdo->query("
    SELECT meal_type, COUNT(*) AS cnt, ROUND(AVG(carb_pct), 0) AS avg_c, ROUND(AVG(protein_pct), 0) AS avg_p
    FROM dishes
    GROUP BY meal_type
    ORDER BY cnt DESC
")->fetchAll();

// Clamp the user-supplied filter and bind it when selecting matching dishes.
$minProtein = isset($_GET['min_protein']) ? max(0, min(100, (int)$_GET['min_protein'])) : 25;
$stmt = $pdo->prepare("SELECT * FROM dishes WHERE protein_pct >= ? ORDER BY protein_pct DESC");
$stmt->execute([$minProtein]);
$highProteinDishes = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dishly — Overview</title>
    <link rel="stylesheet" href="/frontend/css/base.css?v=4">
    <link rel="stylesheet" href="/frontend/css/glass.css?v=4">
    <link rel="stylesheet" href="/frontend/css/animations.css?v=4">
    <link rel="stylesheet" href="/frontend/css/components.css?v=10">
</head>
<body>
<a href="/index.php" class="home-dot-btn" aria-label="Home" title="Home">•</a>
<div class="page-shell">
    <!-- Link the overview pages from the shared site navigation. -->
    <header class="glass-nav liquid-glass pop-in" style="--stagger: 0;">
        <a href="/index.php" class="brand-mark">dishly.</a>
        <nav class="nav-pills">
            <a href="/index.php">Explore</a>
            <a href="/nutrients.php">Nutrients &amp; Recipe</a>
            <a href="/stats.php" class="active">Overview</a>
        </nav>
    </header>

    <!-- Summarize the total number of dishes, average protein, and recipe steps. -->
    <section class="meal-grid" style="grid-template-columns: repeat(3, 1fr);">
        <div class="nutrient-panel liquid-glass pop-in" style="--stagger: 1; margin-bottom:0;">
            <p class="eyebrow">Total Dishes</p>
            <div class="hero-title"><?= $totalDishes ?></div>
        </div>
        <div class="nutrient-panel liquid-glass pop-in" style="--stagger: 2; margin-bottom:0;">
            <p class="eyebrow">Avg Protein</p>
            <div class="hero-title"><?= $avgProtein ?>%</div>
        </div>
        <div class="nutrient-panel liquid-glass pop-in" style="--stagger: 3; margin-bottom:0;">
            <p class="eyebrow">Recipe Lines</p>
            <div class="hero-title"><?= $totalSteps ?></div>
        </div>
    </section>

    <!-- Compare average nutrition values across meal categories. -->
    <section class="nutrient-panel liquid-glass pop-in" style="--stagger: 4; margin-top:1.5rem;">
        <h2 style="font-size:1rem; margin-bottom:1rem; text-transform:uppercase; letter-spacing:0.06em; color:var(--ink-muted);">Distribution by Meal</h2>
        <?php foreach ($mealCounts as $row): ?>
            <div class="bar-row">
                <div class="bar-head">
                    <span><?= ucfirst(htmlspecialchars($row['meal_type'])) ?> (<?= (int)$row['cnt'] ?> dishes)</span>
                    <span class="muted">Avg Carb <?= (int)$row['avg_c'] ?>% · Protein <?= (int)$row['avg_p'] ?>%</span>
                </div>
                <div class="bar-track">
                    <?php $share = $totalDishes > 0 ? round(($row['cnt'] / $totalDishes) * 100) : 0; ?>
                    <div class="bar-fill" style="--target-w: <?= $share ?>%;"></div>
                </div>
            </div>
        <?php endforeach; ?>
    </section>

    <!-- Filter the dish list by its minimum protein percentage. -->
    <section class="nutrient-panel liquid-glass pop-in" style="--stagger: 5;">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; margin-bottom:1.25rem;">
            <h2 style="font-size:1rem; text-transform:uppercase; letter-spacing:0.06em; color:var(--ink-muted);">Protein Filter (min %)</h2>
            <form method="GET" action="/stats.php" style="display:flex; gap:0.5rem;">
                <input type="number" name="min_protein" value="<?= $minProtein ?>" min="0" max="100" class="glass-input" style="width:95px;">
                <button type="submit" class="btn-white">Filter</button>
            </form>
        </div>

        <ul class="dot-recipe">
            <?php foreach ($highProteinDishes as $hp): ?>
                <li>
                    <a href="/nutrients.php?id=<?= (int)$hp['id'] ?>" style="color:#fff; text-decoration:none; font-weight:500;">
                        <?= htmlspecialchars($hp['name']) ?>
                    </a>
                    <span class="muted"> — <?= ucfirst($hp['meal_type']) ?> · <?= (int)$hp['protein_pct'] ?>% protein</span>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
</div>
</body>
</html>