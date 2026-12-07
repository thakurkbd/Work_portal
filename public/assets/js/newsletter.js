document.getElementById('newsletterForm')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const email = document.getElementById('nlEmail').value;
    const btn = this.querySelector('button');
    const originalHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';

    try {
        const res = await fetch('newsletter-subscribe', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'email=' + encodeURIComponent(email)
        });
        const data = await res.json();
        alert(data.message);
        if (data.success) this.reset();
    } catch (e) {
        alert('Error. Try again.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = originalHtml;
    }
});