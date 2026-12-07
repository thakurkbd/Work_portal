document.querySelectorAll('[data-newsletter-demo]').forEach(form => {
    form.addEventListener('submit', event => {
        event.preventDefault();
        form.reset();
        const button = form.querySelector('.footer-newsletter-btn');
        if (button) button.innerHTML = '<i class="bi bi-check-lg"></i> Subscribed';
    });
});
