(() => {
    const menu = document.getElementById('navbarNav');
    const links = [...menu.querySelectorAll('a[href^="#"]')];
    const sections = [...document.querySelectorAll('main > section[id]')];
    function highlight() {
        const current = sections.filter(section => section.getBoundingClientRect().top <= 155).pop();
        links.forEach(link => {
            if (current && link.hash === '#' + current.id) link.setAttribute('aria-current','location');
            else link.removeAttribute('aria-current');
        });
    }
    menu.addEventListener('click', event => {
        const link = event.target.closest('a[href^="#"]');
        if (!link || !menu.classList.contains('show') || !window.bootstrap) return;
        const destination = document.getElementById(link.hash.slice(1));
        if (!destination) return;
        event.preventDefault();
        menu.addEventListener('hidden.bs.collapse', () => {
            history.pushState(null, '', link.hash);
            destination.scrollIntoView();
        }, {once:true});
        bootstrap.Collapse.getOrCreateInstance(menu,{toggle:false}).hide();
    });
    window.addEventListener('scroll',highlight,{passive:true});
    highlight();
})();
