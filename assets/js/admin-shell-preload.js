
(function() {
    try {
        const theme = localStorage.getItem('theme') || 'light';
        document.documentElement.setAttribute('data-theme', theme);
        const mini = localStorage.getItem('sidebar_mini') === '1';
        if (mini && window.innerWidth >= 992) document.documentElement.classList.add('sidebar-mini-preload');
    } catch(e) {}
})();
