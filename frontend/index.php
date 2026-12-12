<?php
require_once __DIR__ . '/../backend/config/db.php';

// Whitelist the meal and taste values accepted from the query string.
$meals = ['breakfast', 'lunch', 'dinner', 'snack'];
$tastes = ['sweet', 'salty', 'sour', 'spicy', 'fit'];
$tasteChoices = ['sweet', 'sour', 'spicy', 'fit'];

$requestedMeal = $_GET['meal'] ?? '';
$selectedMeal = is_string($requestedMeal) && in_array($requestedMeal, $meals, true) ? $requestedMeal : '';
$requestedTaste = $_GET['taste'] ?? '';
$selectedTaste = is_string($requestedTaste) && ($requestedTaste === 'lucky' || in_array($requestedTaste, $tastes, true))
    ? $requestedTaste
    : '';
$isEditMode = isset($_GET['edit']) && $_GET['edit'] === '1';

$dishes = [];
$luckyDish = null;

// Fetch the requested dishes with bound parameters; Lucky goes straight to the chosen dish.
if ($selectedMeal !== '') {
    if ($selectedTaste === 'lucky') {
        $stmt = $pdo->prepare("SELECT * FROM dishes WHERE meal_type = ? ORDER BY RAND() LIMIT 1");
        $stmt->execute([$selectedMeal]);
        $luckyDish = $stmt->fetch();
        if ($luckyDish) {
            header(
                'Location: /nutrients.php?id=' . (int)$luckyDish['id']
                . '&meal=' . urlencode($selectedMeal)
                . '&taste=lucky'
            );
            exit;
        }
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
    <link rel="stylesheet" href="/frontend/css/base.css?v=4">
    <link rel="stylesheet" href="/frontend/css/glass.css?v=4">
    <link rel="stylesheet" href="/frontend/css/animations.css?v=4">
    <link rel="stylesheet" href="/frontend/css/components.css?v=10">
</head>
<body class="pure-black-canvas">
<?php if ($selectedMeal !== ''): ?>
    <a href="/index.php" class="home-dot-btn" aria-label="Home" title="Home">•</a>
<?php endif; ?>

<?php if ($selectedMeal === ''): ?>
    <!-- Landing view with the Dishly brand and meal selection buttons. -->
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
    <!-- Taste choices appear together, with Lucky separated below them. -->
    <main class="center-stage">
        <div class="taste-options">
            <div class="taste-stack">
                <?php foreach ($tasteChoices as $i => $t): ?>
                    <button type="button"
                            class="glass-pill-btn taste-choice pop-in"
                            style="--stagger: <?= $i + 1 ?>;"
                            data-taste="<?= $t ?>">
                        <?= ucfirst($t) ?>
                    </button>
                <?php endforeach; ?>
            </div>
            <div class="taste-lucky-row">
                <button type="button"
                        class="glass-pill-btn taste-choice lucky-choice pop-in"
                        style="--stagger: <?= count($tasteChoices) + 1 ?>;"
                        data-taste="lucky">
                    lucky
                </button>
            </div>
        </div>
    </main>

<?php elseif ($selectedTaste === 'lucky'): ?>
    <main class="center-stage">
        <div class="lucky-box liquid-glass pop-in" style="--stagger: 1;">
            <?php if ($luckyDish): ?>
                <p class="eyebrow">Lucky pick</p>
                <p class="lucky-heading">Your lucky <?= htmlspecialchars($selectedMeal) ?> is <?= htmlspecialchars($luckyDish['name']) ?></p>
                <div class="lucky-actions">
                    <a href="/nutrients.php?id=<?= (int)$luckyDish['id'] ?>&meal=<?= urlencode($selectedMeal) ?>&taste=lucky"
                       class="circle-icon-btn" title="Open" aria-label="Open dish">→</a>
                    <a href="/index.php?meal=<?= urlencode($selectedMeal) ?>&taste=lucky"
                       class="circle-icon-btn" title="Try another" aria-label="Try another dish">↻</a>
                </div>
            <?php else: ?>
                <p class="eyebrow">Lucky pick</p>
                <p class="lucky-heading">No dishes found for this meal yet.</p>
            <?php endif; ?>
        </div>
    </main>

<?php else: ?>
    <!-- Show matching dishes and the controls available in edit mode. -->
    <div class="page-shell">
        <div class="toolbar-row pop-in" style="--stagger: 0;">
            <a href="/index.php?meal=<?= urlencode($selectedMeal) ?>"
               class="circle-icon-btn" aria-label="Back to tastes" title="Back to tastes">‹</a>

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
                        <a href="/backend/actions/dish_action.php?delete=<?= (int)$dish['id'] ?>&meal=<?= urlencode($selectedMeal) ?>&taste=<?= urlencode($selectedTaste) ?>"
                           class="red-x-btn"
                           title="Delete" aria-label="Delete dish">×</a>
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

                    <a href="/nutrients.php?id=<?= (int)$dish['id'] ?>&meal=<?= urlencode($selectedMeal) ?>&taste=<?= urlencode($selectedTaste) ?>"
                       class="arrow-link static-arrow"
                       title="Nutrients & Recipe">→</a>
                </article>
            <?php endforeach; ?>
        </section>
    </div>

    <!-- Create a dish in the currently selected meal and taste category. -->
    <div class="modal-backdrop" id="createDishModal">
        <div class="modal-card liquid-glass">
            <form method="POST" action="/backend/actions/dish_action.php">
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

    <!-- Confirm or discard edits before leaving edit mode. -->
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

<script src="/frontend/js/app.js?v=5"></script>
</body>
</html>