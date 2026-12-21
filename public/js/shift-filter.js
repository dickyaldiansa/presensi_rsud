document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('form').forEach(form => {
        const category = form.querySelector('.category-select');
        const shift = form.querySelector('.shift-select');
        if (!category || !shift) return;
        const options = [...shift.querySelectorAll('option[data-category]')];
        const filter = () => {
            const selectedCategory = category.value;
            options.forEach(option => {
                option.hidden = option.dataset.category !== selectedCategory;
                option.disabled = option.hidden;
            });
            const selected = shift.options[shift.selectedIndex];
            if (selected?.dataset.category && selected.dataset.category !== selectedCategory) shift.value = '';
        };
        category.addEventListener('change', filter);
        filter();
    });
});
