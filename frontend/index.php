<?php
require_once __DIR__ . '/../backend/config/db.php';

$meals = [
    'breakfast' => 'Morning fuel',
    'lunch'     => 'Midday balance',
    'dinner'    => 'Evening plate',
    'snack'     => 'Quick bite'
];
$tastes = ['sweet', 'salty', 'sour', 'spicy', 'fit'];

$selectedMeal = isset($_GET['meal']) && array_key_exists($_GET['meal'], $meals) ? $_GET['meal'] : '';
$selectedTaste = $_GET['taste'] ?? '';

$dishes = [];
$luckyDish = null;

if ($selectedMeal !== '') {
    if ($selectedTaste === 'lucky') {
        $stmt = $pdo->prepare("SELECT * FROM dishes WHERE meal_type = ? ORDER BY RAND() LIMIT 1");
        $stmt->execute([$selectedMeal]);
        $luckyDish = $stmt->fetch();
    } elseif (in_array($selectedTaste, $tastes, true)) {
        $stmt = $pdo->prepare("SELECT * FROM dishes WHERE meal_type = ? AND FIND_IN_SET(?, tastes) > 0 ORDER BY id DESC");
        $stmt->execute([$selectedMeal, $selectedTaste]);
        $dishes = $stmt->fetchAll();
    }
}

$showAddFab = in_array($selectedTaste, ['sweet', 'salty', 'fit'], true);
$msg = $_GET['msg'] ?? '';
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dishly — Curated Plates</title>
    <link rel="stylesheet" href="css/base.css?v=3">
    <link rel="stylesheet" href="css/glass.css?v=3">
    <link rel="stylesheet" href="css/animations.css?v=3">
    <link rel="stylesheet" href="css/components.css?v=3">
</head>
<body>
<div class="page-shell">
    <header class="glass-nav liquid-glass pop-in" style="--stagger: 0;">
        <a href="index.php" class="brand-mark">dishly.</a>
        <nav class="nav-pills">
            <a href="index.php" class="active">Explore</a>
            <a href="nutrients.php">Nutrients &amp; Recipe</a>
            <a href="stats.php">Overview</a>
        </nav>
    </header>

    <?php if ($msg === 'created'): ?>
        <div class="toast-glass liquid-glass pop-in">Új étel elmentve az adatbázisba.</div>
    <?php elseif ($msg === 'deleted'): ?>
        <div class="toast-glass liquid-glass pop-in">Étel törölve.</div>
    <?php endif; ?>

    <section class="pop-in" style="--stagger: 1;">
        <p class="eyebrow">Minimalist Meal Discovery</p>
        <h1 class="hero-title">What are you craving?</h1>
    </section>

    <!-- 1. LÉPÉS: 4 KLIKKELHETŐ MENÜPONT -->
    <section class="meal-grid">
        <?php $i = 1; foreach ($meals as $mealKey => $subtitle): $i++; ?>
            <button type="button"
                    class="meal-btn liquid-glass pop-in <?= $selectedMeal === $mealKey ? 'is-active' : '' ?>"
                    style="--stagger: <?= $i ?>;"
                    data-meal="<?= $mealKey ?>">
                <span class="meal-name"><?= ucfirst($mealKey) ?></span>
                <span class="meal-sub"><?= $subtitle ?></span>
            </button>
        <?php endforeach; ?>
    </section>

    <!-- 2. LÉPÉS: ÍZPROFILOK + LUCKY -->
    <?php if ($selectedMeal !== ''): ?>
        <section class="taste-bar">
            <?php $tIndex = 0; foreach ($tastes as $t): $tIndex++; ?>
                <button type="button"
                        class="glass-pill-btn taste-btn pop-in <?= $selectedTaste === $t ? 'is-active' : '' ?>"
                        style="--stagger: <?= $tIndex ?>;"
                        data-taste="<?= $t ?>">
                    <?= ucfirst($t) ?>
                </button>
            <?php endforeach; ?>
            <button type="button"
                    class="glass-pill-btn taste-btn lucky-btn pop-in <?= $selectedTaste === 'lucky' ? 'is-active' : '' ?>"
                    style="--stagger: 6;"
                    data-taste="lucky">
                Lucky ✦
            </button>
        </section>
    <?php endif; ?>

    <!-- 3. LÉPÉS: LUCKY EREDMÉNY VAGY NÉGYZET KÁRTYÁK -->
    <?php if ($selectedTaste === 'lucky'): ?>
        <section class="lucky-banner liquid-glass pop-in" style="--stagger: 1;">
            <?php if ($luckyDish): ?>
                <p class="eyebrow">Random Pick</p>
                <h2>Your lucky <?= htmlspecialchars($selectedMeal) ?> is <?= htmlspecialchars($luckyDish['name']) ?></h2>
                <p class="muted" style="margin-bottom: 1.5rem;"><?= htmlspecialchars($luckyDish['description']) ?></p>
                <div style="display:flex; gap:0.75rem; justify-content:center; flex-wrap:wrap;">
                    <a href="nutrients.php?id=<?= (int)$luckyDish['id'] ?>" class="btn-white">View Nutrients &amp; Recipe →</a>
                    <a href="index.php?meal=<?= urlencode($selectedMeal) ?>&taste=lucky" class="btn-ghost">Spin again</a>
                </div>
            <?php else: ?>
                <p class="muted">Nincs még étel ebben a kategóriában.</p>
            <?php endif; ?>
        </section>
    <?php elseif ($selectedTaste !== ''): ?>
        <?php if (empty($dishes)): ?>
            <div class="lucky-banner liquid-glass pop-in">
                <p class="muted">Még nincs étel ebben a kombinációban. Adj hozzá egyet a + gombbal!</p>
            </div>
        <?php else: ?>
            <section class="dish-grid">
                <?php foreach ($dishes as $idx => $dish): ?>
                    <article class="dish-square liquid-glass pop-in" style="--stagger: <?= $idx + 1 ?>;">
                        <div class="dish-tags">
                            <?php foreach (explode(',', $dish['tastes']) as $tag): ?>
                                <span class="taste-chip"><?= htmlspecialchars($tag) ?></span>
                            <?php endforeach; ?>
                        </div>

                        <div>
                            <h3 class="dish-title"><?= htmlspecialchars($dish['name']) ?></h3>
                            <p class="dish-desc"><?= htmlspecialchars($dish['description']) ?></p>
                        </div>

                        <a href="nutrients.php?id=<?= (int)$dish['id'] ?>" class="arrow-link" title="Nutrients & Recipe">→</a>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
    <?php endif; ?>
</div>

<!-- KEREK + GOMB (CSAK SWEET, SALTY, FIT OLDALAKON) -->
<?php if ($showAddFab): ?>
    <div class="fab-zone" title="Új étel hozzáadása">
        <button type="button" class="fab-plus" id="openAddModal">+</button>
    </div>
<?php endif; ?>

<!-- SAJÁT LIQUID GLASS POPUP MODAL (CREATE) -->
<div class="modal-backdrop" id="dishModal">
    <div class="modal-card liquid-glass">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1.1rem;">
            <h2 style="font-size:1.25rem; font-weight:600;">Add New Dish</h2>
            <button type="button" class="btn-ghost" id="closeAddModal" style="padding:0.35rem 0.75rem;">✕</button>
        </div>

        <form method="POST" action="../backend/actions/dish_action.php">
            <div class="form-row">
                <label>Dish Name *</label>
                <input type="text" name="name" class="glass-input" required placeholder="pl. Chili Lime Shrimp">
            </div>

            <div class="form-row">
                <label>Meal Category</label>
                <select name="meal_type" class="glass-input">
                    <?php foreach (array_keys($meals) as $mKey): ?>
                        <option value="<?= $mKey ?>" <?= $selectedMeal === $mKey ? 'selected' : '' ?>>
                            <?= ucfirst($mKey) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-row">
                <label>Taste Tags (Spicy &amp; Sweet cannot be combined)</label>
                <div class="taste-checks" id="tasteCheckGroup">
                    <?php foreach ($tastes as $t): ?>
                        <label class="taste-check-pill">
                            <input type="checkbox" name="tastes[]" value="<?= $t ?>"
                                   <?= $selectedTaste === $t ? 'checked' : '' ?>>
                            <span><?= ucfirst($t) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="form-row">
                <label>Short Hover Description *</label>
                <input type="text" name="description" class="glass-input" required placeholder="Rövid leírás, ami hoverre megjelenik">
            </div>

            <div class="form-row">
                <label>Nutrients (%)</label>
                <div class="macro-inputs">
                    <input type="number" name="carb_pct" class="glass-input" value="40" min="0" max="100" title="Carb %">
                    <input type="number" name="protein_pct" class="glass-input" value="30" min="0" max="100" title="Protein %">
                    <input type="number" name="fat_pct" class="glass-input" value="20" min="0" max="100" title="Fat %">
                    <input type="number" name="salt_pct" class="glass-input" value="10" min="0" max="100" title="Salt %">
                </div>
            </div>

            <div class="form-row">
                <label>First Recipe Ingredient / Step (optional)</label>
                <input type="text" name="first_step" class="glass-input" placeholder="pl. 200g csirkemell, 1 tk chilipehely">
            </div>

            <div style="display:flex; justify-content:flex-end; gap:0.6rem; margin-top:1.2rem;">
                <button type="button" class="btn-ghost" id="cancelAddModal">Cancel</button>
                <button type="submit" class="btn-white">Save Dish</button>
            </div>
        </form>
    </div>
</div>

<script src="js/app.js?v=3"></script>
</body>
</html>