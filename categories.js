function filterProducts(category, button) {
    const products = document.querySelectorAll('.product-card');
    const buttons = document.querySelectorAll('.icon-card');

    products.forEach(product => {
        if (product.classList.contains(category)) {
            product.style.display = 'block';
        } else {
            product.style.display = 'none';
        }
    });

    buttons.forEach(btn => btn.classList.remove('active'));
    if (button) {
        button.classList.add('active');
    }
}

// Default view: show Egg Production Equipment on initial load
document.addEventListener('DOMContentLoaded', function () {
    const firstButton = document.querySelector('.icon-card');
    if (firstButton) {
        filterProducts('egg', firstButton);
    }
});
