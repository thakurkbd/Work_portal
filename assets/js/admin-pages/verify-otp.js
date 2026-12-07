
(function(){
    try {
        const t = localStorage.getItem('login_theme') || 'light';
        document.documentElement.setAttribute('data-theme', t);
    } catch(e){}
})();
