(() => {
    const reader = document.querySelector('.reader');
    const article = reader.querySelector('.blog-post-body');
    const tools = reader.querySelector('.reader-tools');
    const paper = reader.querySelector('#paper');
    const list = reader.querySelector('#chapter-list');
    const chapters = [...article.querySelectorAll('h2,h3')].filter(h => h.textContent.trim());
    const wide = matchMedia('(min-width: 1000px)');
    let scale = 0;
    let light = false;
    try {
        light = localStorage.getItem('reading.paper') === 'light';
        scale = Math.min(3, Math.max(-2, parseInt(localStorage.getItem('reading.scale'),10) || 0));
    } catch {}
    function apply() {
        reader.classList.toggle('light-paper', light);
        paper.textContent = light ? 'Fundo escuro' : 'Fundo claro';
        paper.setAttribute('aria-label', light ? 'Usar fundo escuro' : 'Usar fundo claro');
        reader.style.setProperty('--font-step', scale * 0.125 + 'rem');
        tools.querySelector('[data-size="-1"]').disabled = scale <= -2;
        tools.querySelector('[data-size="1"]').disabled = scale >= 3;
        try {
            localStorage.setItem('reading.paper',light ? 'light' : 'dark');
            localStorage.setItem('reading.scale',scale);
        } catch {}
    }
    tools.querySelectorAll('[data-size]').forEach(button => {
        button.onclick = () => { scale += Number(button.dataset.size); apply(); };
    });
    paper.onclick = () => { light = !light; apply(); };
    apply();
    tools.hidden = false;
    list.hidden = !chapters.length;
    list.open = wide.matches;
    list.addEventListener('keydown', e => {
        if (e.key === 'Escape') {
            list.open = false;
            list.querySelector('summary').focus();
        }
    });
    wide.addEventListener('change', () => { list.open = wide.matches; });
    const nested = chapters.some(h => h.tagName === 'H2');
    const links = chapters.map((heading,index) => {
        if (!heading.id) heading.id = 'secao-' + (index+1);
        const link = document.createElement('a');
        link.textContent = heading.textContent.trim();
        link.href = '#' + encodeURIComponent(heading.id);
        if (nested && heading.tagName === 'H3') link.className = 'subheading';
        link.onclick = () => { if (!wide.matches) list.open = false; };
        list.querySelector('nav').append(link);
        return link;
    });
    let previous = -1;
    function highlight() {
        let current = -1;
        chapters.forEach((heading,i) => {
            if (heading.getBoundingClientRect().top <= 175) current = i;
        });
        if (current === previous) return;
        links[previous]?.removeAttribute('aria-current');
        const active = links[current];
        if (active) {
            active.setAttribute('aria-current','location');
            if (wide.matches && list.open) {
                const bounds = active.getBoundingClientRect();
                const frame = tools.getBoundingClientRect();
                if (bounds.bottom > frame.bottom) tools.scrollTop += bounds.bottom - frame.bottom + 10;
                if (bounds.top < frame.top) tools.scrollTop -= frame.top - bounds.top + 10;
            }
        } else tools.scrollTop = 0;
        previous = current;
    }
    window.addEventListener('scroll',highlight,{passive:true});
    if (location.hash.startsWith('#secao-')) document.getElementById(location.hash.slice(1))?.scrollIntoView();
    highlight();
    article.querySelectorAll('pre').forEach(pre => {
        const text = pre.textContent.trimEnd();
        if (!text || !navigator.clipboard) return;
        const box = document.createElement('div');
        box.className = 'code-block';
        const bar = document.createElement('div');
        bar.className = 'code-title';
        const language = pre.querySelector('code')?.className.match(/language-([\w+-]+)/);
        bar.textContent = language ? language[1] : 'Código';
        const copy = document.createElement('button');
        copy.type = 'button';
        copy.textContent = 'Copiar';
        copy.setAttribute('aria-live','polite');
        copy.onclick = async () => {
            try {
                await navigator.clipboard.writeText(text);
                copy.textContent = 'Copiado ✓';
            } catch {
                copy.textContent = 'Falha ao copiar';
            }
            setTimeout(() => { copy.textContent = 'Copiar'; },2000);
        };
        bar.append(copy);
        pre.before(box);
        box.append(bar,pre);
    });
})();
