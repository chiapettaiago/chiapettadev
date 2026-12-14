(() => {
    const body = document.body;
    const nav = document.getElementById('nav-toggle');
    const compact = matchMedia('(max-width: 1080px)');
    function setMenu(collapsed) {
        body.classList.toggle('admin-sidebar-collapsed', collapsed);
        nav.setAttribute('aria-expanded', String(!collapsed));
    }
    function loadMenu() {
        let saved;
        try { saved = localStorage.getItem('cms.sidebar'); } catch {}
        setMenu(compact.matches || saved === 'compact');
    }
    nav.addEventListener('click', () => {
        const collapse = !body.classList.contains('admin-sidebar-collapsed');
        setMenu(collapse);
        if (!compact.matches) {
            try { localStorage.setItem('cms.sidebar', collapse ? 'compact' : 'full'); } catch {}
        }
    });
    const sidebar = document.getElementById('studio-nav');
    sidebar.addEventListener('click', event => {
        const summary = event.target.closest('summary');
        if (!summary || !body.classList.contains('admin-sidebar-collapsed')) return;
        event.preventDefault();
        setMenu(false);
        summary.parentElement.open = true;
    });
    sidebar.addEventListener('keydown', event => {
        const group = event.target.closest('details[open]');
        if (event.key === 'Escape' && group) {
            group.open = false;
            group.querySelector('summary').focus();
        }
    });
    loadMenu();
    compact.addEventListener('change', loadMenu);

    const main = document.querySelector('.admin-main');
    const clean = value => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
    const list = main.querySelector('.container .table-responsive, .container .table-wrap, .category-table-wrap, .container .gallery');
    if (list) {
        const items = Array.from(list.querySelectorAll('tbody > tr, .gallery-item'));
        const labels = items.map(item => clean(item.textContent + ' ' + (item.querySelector('img')?.alt || '')));
        const tools = document.createElement('div');
        tools.className = 'list-tools';
        tools.innerHTML = '<input type="search" aria-label="Pesquisar nesta lista" placeholder="Pesquisar nesta lista…"><output aria-live="polite"></output>';
        const search = tools.querySelector('input');
        const count = tools.querySelector('output');
        let status = '';
        function filter() {
            const query = clean(search.value);
            let visible = 0;
            items.forEach((item, i) => {
                item.hidden = !labels[i].includes(query) || !!(status && item.dataset.status !== status);
                if (!item.hidden) visible++;
            });
            count.textContent = visible ? visible + ' de ' + items.length : 'Nenhum resultado';
        }
        if (items.some(item => item.dataset.status)) {
            const select = document.createElement('select');
            select.setAttribute('aria-label', 'Filtrar por status');
            Object.entries({'':'Todos os status',published:'Publicados',draft:'Rascunhos',scheduled:'Agendados'}).forEach(([key,label]) => select.add(new Option(label,key)));
            select.onchange = () => { status = select.value; filter(); };
            tools.insertBefore(select,count);
        }
        search.oninput = filter;
        if (items.length) { list.before(tools); filter(); }
    }
    const sections = main.querySelectorAll('.container > .section > h2');
    if (sections.length > 1 && location.pathname.startsWith('/admin/configuracoes')) {
        const links = document.createElement('nav');
        links.className = 'settings-links';
        links.setAttribute('aria-label','Seções das configurações');
        sections.forEach((title,i) => {
            title.id = 'config-' + i;
            const link = document.createElement('a');
            link.href = '#' + title.id;
            link.textContent = title.textContent.trim();
            links.append(link);
        });
        sections[0].parentNode.before(links);
    }
    const actions = main.querySelector('.wp-editor-header-actions');
    if (actions && main.querySelector('.wp-editor-main')) {
        const focus = document.createElement('button');
        focus.type = 'button';
        focus.className = 'btn-cancel';
        function toggle(enabled) {
            body.classList.toggle('studio-focus',enabled);
            focus.setAttribute('aria-pressed',String(enabled));
            focus.textContent = enabled ? 'Sair do foco' : 'Modo foco';
            window.dispatchEvent(new Event('resize'));
        }
        focus.onclick = () => toggle(!body.classList.contains('studio-focus'));
        document.addEventListener('keydown',event => {
            if(event.key === 'Escape' && body.classList.contains('studio-focus')) toggle(false);
        });
        actions.prepend(focus);
        toggle(false);
    }
})();
