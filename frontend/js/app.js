document.addEventListener('DOMContentLoaded', () => {
    const params = new URLSearchParams(window.location.search);
    const currentMeal = params.get('meal') || '';

    // 4 étkezés gomb
    document.querySelectorAll('.meal-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const meal = btn.dataset.meal;
            window.location.href = `index.php?meal=${encodeURIComponent(meal)}`;
        });
    });

    // Ízprofil + Lucky gombok
    document.querySelectorAll('.taste-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const taste = btn.dataset.taste;
            if (!currentMeal) return;
            window.location.href = `index.php?meal=${encodeURIComponent(currentMeal)}&taste=${encodeURIComponent(taste)}`;
        });
    });

    // + gomb -> Add Modal
    const dishModal = document.getElementById('dishModal');
    const openAdd = document.getElementById('openAddModal');
    const closeAdd = document.getElementById('closeAddModal');
    const cancelAdd = document.getElementById('cancelAddModal');

    if (openAdd && dishModal) {
        openAdd.addEventListener('click', () => dishModal.classList.add('is-open'));
    }
    [closeAdd, cancelAdd].forEach(el => {
        if (el && dishModal) {
            el.addEventListener('click', () => dishModal.classList.remove('is-open'));
        }
    });

    // Nutrients Edit & Delete modálok
    const openEdit = document.getElementById('openEditModal');
    const openDel = document.getElementById('openDeleteModal');
    if (openEdit) {
        openEdit.addEventListener('click', () => document.getElementById('editModal')?.classList.add('is-open'));
    }
    if (openDel) {
        openDel.addEventListener('click', () => document.getElementById('deleteModal')?.classList.add('is-open'));
    }

    document.querySelectorAll('[data-close]').forEach(btn => {
        btn.addEventListener('click', () => {
            document.getElementById(btn.dataset.close)?.classList.remove('is-open');
        });
    });

    document.querySelectorAll('.modal-backdrop').forEach(backdrop => {
        backdrop.addEventListener('click', (e) => {
            if (e.target === backdrop) backdrop.classList.remove('is-open');
        });
    });

    // Spicy és Sweet egymás kizárása a checkboxoknál
    const checkGroup = document.getElementById('tasteCheckGroup');
    if (checkGroup) {
        const syncSpicySweet = () => {
            const spicy = checkGroup.querySelector('input[value="spicy"]');
            const sweet = checkGroup.querySelector('input[value="sweet"]');
            if (!spicy || !sweet) return;

            sweet.disabled = spicy.checked;
            sweet.closest('.taste-check-pill')?.classList.toggle('is-disabled', spicy.checked);

            spicy.disabled = sweet.checked;
            spicy.closest('.taste-check-pill')?.classList.toggle('is-disabled', sweet.checked);
        };
        checkGroup.addEventListener('change', syncSpicySweet);
        syncSpicySweet();
    }
});