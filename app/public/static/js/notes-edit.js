(() => {
    const card = document.getElementById('edit-card');
    if (!card) return;
    document.querySelectorAll('input[name="color"]').forEach((radio) => {
        radio.addEventListener('change', () => {
            card.classList.remove('edit-splat--blue', 'edit-splat--yellow', 'edit-splat--green', 'edit-splat--pink');
            card.classList.add(`edit-splat--${radio.value}`);
        });
    });
})();
