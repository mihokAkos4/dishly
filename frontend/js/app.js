document.addEventListener('DOMContentLoaded', () => {
    const params = new URLSearchParams(window.location.search);
    const currentMeal = params.get('meal') || '';
    const currentTaste = params.get('taste') || '';

    // 4 étkezés gomb
    document.querySelectorAll('.meal-glass-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            window.location.href = `/index.php?meal=${encodeURIComponent(btn.dataset.meal)}`;
        });
    });

    // Ízprofil + Lucky gombok
    document.querySelectorAll('.taste-choice').forEach(btn => {
        btn.addEventListener('click', () => {
            if (!currentMeal) return;
            window.location.href = `/index.php?meal=${encodeURIComponent(currentMeal)}&taste=${encodeURIComponent(btn.dataset.taste)}`;
        });
    });

    // + gomb -> Create modal
    const createModal = document.getElementById('createDishModal');
    const openCreate = document.getElementById('openCreateInTaste');
    const closeCreate = document.getElementById('closeCreateModal');
    if (openCreate && createModal) {
        openCreate.addEventListener('click', () => createModal.classList.add('is-open'));
    }
    if (closeCreate && createModal) {
        closeCreate.addEventListener('click', () => createModal.classList.remove('is-open'));
    }

    // Edit mód ki/be + módosítás mentésének megerősítése
    const editToggle = document.getElementById('editModeToggle');
    const confirmModal = document.getElementById('confirmSaveModal');
    const confirmSaveBtn = document.getElementById('confirmSaveBtn');
    const discardChangesBtn = document.getElementById('discardChangesBtn');

    const getChangedCards = () => {
        const changed = [];
        document.querySelectorAll('.dish-square').forEach(card => {
            const titleEl = card.querySelector('.dish-title');
            const descEl = card.querySelector('.dish-desc');
            const name = (titleEl?.textContent || '').trim();
            const desc = (descEl?.textContent || '').trim();
            if (name !== card.dataset.origName || desc !== card.dataset.origDesc) {
                changed.push({ card, name, desc });
            }
        });
        return changed;
    };

    const exitEditUrl = () =>
        `/index.php?meal=${encodeURIComponent(currentMeal)}&taste=${encodeURIComponent(currentTaste)}`;

    if (editToggle) {
        editToggle.addEventListener('click', () => {
            const isActive = editToggle.dataset.editActive === '1';
            if (!isActive) {
                window.location.href = `${exitEditUrl()}&edit=1`;
                return;
            }

            const changes = getChangedCards();
            if (changes.length > 0 && confirmModal) {
                confirmModal.classList.add('is-open');
            } else {
                window.location.href = exitEditUrl();
            }
        });
    }

    if (discardChangesBtn) {
        discardChangesBtn.addEventListener('click', () => {
            window.location.href = exitEditUrl();
        });
    }

    if (confirmSaveBtn) {
        confirmSaveBtn.addEventListener('click', async () => {
            const changes = getChangedCards();
            for (const item of changes) {
                const body = new URLSearchParams();
                body.set('id', item.card.dataset.dishId);
                body.set('name', item.name);
                body.set('description', item.desc);
                body.set('meal_type', item.card.dataset.meal || currentMeal);
                (item.card.dataset.tastes || currentTaste).split(',').forEach(t => {
                    if (t) body.append('tastes[]', t);
                });

                await fetch('/backend/actions/dish_action.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: body.toString()
                });
            }
            window.location.href = exitEditUrl();
        });
    }
});