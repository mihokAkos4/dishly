<?php
require_once __DIR__ . '/../backend/config/db.php';

$meals = ['breakfast', 'lunch', 'dinner', 'snack'];
$tastes = ['sweet', 'salty', 'sour', 'spicy', 'fit'];

$selectedMeal = isset($_GET['meal']) && in_array($_GET['meal'], $meals, true) ? $_GET['meal'] : '';
$selectedTaste = $_GET['taste'] ?? '';
$isEditMode = isset($_GET['edit']) && $_GET['edit'] === '1';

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
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dishly</title>
    <link rel="stylesheet" href="css/base.css?v=4">
    <link rel="stylesheet" href="css/glass.css?v=4">
    <link rel="stylesheet" href="css/animations.css?v=4">
    <link rel="stylesheet" href="css/components.css?v=6">
</head>
<body class="pure-black-canvas">

<?php if ($selectedMeal === ''): ?>
    <!-- CSAK A 4 KÖZÉPRE IGAZÍTOTT GOMB, FELÜL A DISHLY FELIRAT -->
    <main class="center-stage">
        <div class="home-stack">
            <h1 class="dishly-brand pop-in" style="--stagger: 0;">dishly.</h1>
            <div class="four-meal-row">
                <?php foreach ($meals as $i => $m): ?>
                    <button type="button"
                            class="meal-glass-btn liquid-glass pop-in"
                            style="--stagger: <?= $i + 1 ?>;"
                            data-meal="<?= $m ?>">
                        <?= ucfirst($m) ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>
    </main>

<?php elseif ($selectedTaste === ''): ?>
    <!-- ÍZPROFILOK + LUCKY GOMBOK, CSIGAVONAL / SORBAN BEUGRÓAN, SIMA FEKETE HÁTTÉREN -->
    <main class="center-stage">
        <div class="taste-stack">
            <?php foreach ($tastes as $i => $t): ?>
                <button type="button"
                        class="glass-pill-btn taste-choice pop-in"
                        style="--stagger: <?= $i + 1 ?>;"
                        data-taste="<?= $t ?>">
                    <?= ucfirst($t) ?>
                </button>
            <?php endforeach; ?>
            <button type="button"
                    class="glass-pill-btn taste-choice lucky-choice pop-in"
                    style="--stagger: 6;"
                    data-taste="lucky">
                Lucky ✦
            </button>
        </div>
    </main>

<?php elseif ($selectedTaste === 'lucky'): ?>
    <main class="center-stage">
        <div class="lucky-box liquid-glass pop-in" style="--stagger: 1;">
            <?php if ($luckyDish): ?>
                <p class="lucky-heading">Your lucky <?= htmlspecialchars($selectedMeal) ?> is <?= htmlspecialchars($luckyDish['name']) ?></p>
                <div class="lucky-actions">
                    <a href="nutrients.php?id=<?= (int)$luckyDish['id'] ?>&meal=<?= urlencode($selectedMeal) ?>&taste=lucky"
                       class="arrow-link static-arrow" title="Open">→</a>
                    <a href="index.php?meal=<?= urlencode($selectedMeal) ?>&taste=lucky" class="btn-ghost">↻</a>
                </div>
            <?php else: ?>
                <p class="muted">—</p>
            <?php endif; ?>
        </div>
    </main>

<?php else: ?>
    <!-- KÁRTYÁK + EDIT GOMB + SZERKESZTŐ MÓDBAN PIROS X ÉS + GOMB -->
    <div class="page-shell">
        <div class="toolbar-row pop-in" style="--stagger: 0;">
            <a href="index.php?meal=<?= urlencode($selectedMeal) ?>" class="btn-ghost">←</a>

            <div class="edit-cluster">
                <button type="button"
                        id="editModeToggle"
                        class="btn-ghost <?= $isEditMode ? 'is-active-mode' : '' ?>"
                        data-edit-active="<?= $isEditMode ? '1' : '0' ?>">
                    Edit
                </button>

                <?php if ($isEditMode): ?>
                    <button type="button" id="openCreateInTaste" class="mini-plus-btn" title="Add item">+</button>
                <?php endif; ?>
            </div>
        </div>

        <section class="dish-grid">
            <?php foreach ($dishes as $idx => $dish): ?>
                <article class="dish-square liquid-glass pop-in <?= $isEditMode ? 'is-editing' : '' ?>"
                         style="--stagger: <?= $idx + 1 ?>;"
                         data-dish-id="<?= (int)$dish['id'] ?>"
                         data-orig-name="<?= htmlspecialchars($dish['name'], ENT_QUOTES) ?>"
                         data-orig-desc="<?= htmlspecialchars($dish['description'], ENT_QUOTES) ?>"
                         data-meal="<?= htmlspecialchars($selectedMeal, ENT_QUOTES) ?>"
                         data-tastes="<?= htmlspecialchars($dish['tastes'], ENT_QUOTES) ?>">

                    <?php if ($isEditMode): ?>
                        <a href="../backend/actions/dish_action.php?delete=<?= (int)$dish['id'] ?>&meal=<?= urlencode($selectedMeal) ?>&taste=<?= urlencode($selectedTaste) ?>"
                           class="red-x-btn"
                           title="Delete">×</a>
                    <?php endif; ?>

                    <div class="dish-tags">
                        <?php foreach (explode(',', $dish['tastes']) as $tag): ?>
                            <span class="taste-chip"><?= htmlspecialchars($tag) ?></span>
                        <?php endforeach; ?>
                    </div>

                    <div class="dish-body">
                        <h3 class="dish-title" <?= $isEditMode ? 'contenteditable="true"' : '' ?>><?= htmlspecialchars($dish['name']) ?></h3>
                        <p class="dish-desc" <?= $isEditMode ? 'contenteditable="true"' : '' ?>><?= htmlspecialchars($dish['description']) ?></p>
                    </div>

                    <a href="nutrients.php?id=<?= (int)$dish['id'] ?>&meal=<?= urlencode($selectedMeal) ?>&taste=<?= urlencode($selectedTaste) ?>"
                       class="arrow-link static-arrow"
                       title="Nutrients & Recipe">→</a>
                </article>
            <?php endforeach; ?>
        </section>
    </div>

    <!-- ÚJ ITEM FELVÉTELE AZ AKTUÁLIS MEAL + TASTE KATEGÓRIÁBA -->
    <div class="modal-backdrop" id="createDishModal">
        <div class="modal-card liquid-glass">
            <form method="POST" action="../backend/actions/dish_action.php">
                <input type="hidden" name="meal_type" value="<?= htmlspecialchars($selectedMeal) ?>">
                <input type="hidden" name="tastes[]" value="<?= htmlspecialchars($selectedTaste) ?>">

                <div class="form-row">
                    <label>Name</label>
                    <input type="text" name="name" class="glass-input" required placeholder="Dish name">
                </div>

                <div class="form-row">
                    <label>Description</label>
                    <input type="text" name="description" class="glass-input" placeholder="Short description">
                </div>

                <div class="form-row">
                    <label>Ingredients (AI estimates Carb, Protein, Fat, Salt %)</label>
                    <textarea name="ingredients_text" class="glass-input" rows="3" required placeholder="pl. 3 tojás, avokádó, teljes kiőrlésű kenyér, só"></textarea>
                </div>

                <div class="modal-actions">
                    <button type="button" class="btn-ghost" id="closeCreateModal">Cancel</button>
                    <button type="submit" class="btn-white">Save</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MENTÉS MEGERŐSÍTŐ POPUP, HA EDIT MÓDBAN VÁLTOZTATTÁL -->
    <div class="modal-backdrop" id="confirmSaveModal">
        <div class="modal-card liquid-glass" style="max-width:360px; text-align:center;">
            <p style="margin-bottom:1.2rem; font-weight:500;">Save changes?</p>
            <div class="modal-actions" style="justify-content:center;">
                <button type="button" class="btn-ghost" id="discardChangesBtn">Discard</button>
                <button type="button" class="btn-white" id="confirmSaveBtn">Save</button>
            </div>
        </div>
    </div>
<?php endif; ?>

<script src="js/app.js?v=4"></script>
</body>
</html>