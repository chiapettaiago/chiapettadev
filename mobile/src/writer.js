(() => {
    const find = selector => document.querySelector(selector);
    const form = find('#postEditorForm');
    const shell = find('.wp-editor-shell');
    const layout = form.querySelector('.wp-editor-layout');
    const writer = find('#writer');
    const bar = find('#writerBar');
    const next = find('#writerNext');
    const back = find('#writerBack');
    const title = find('#title');
    const content = find('#content');
    const publish = find('.wp-publish-box');
    const submit = find('#primarySubmitButton');
    const tabs = find('.wp-editor-tabs');
    const state = find('#postSaveState');

    shell.prepend(bar);
    find('#writerState').append(state);
    layout.before(writer);
    writer.prepend(title);
    find('#writerBody').append(content);
    find('#writerFoot').append(find('.post-content-metrics'), tabs);
    tabs.setAttribute('role','group');
    tabs.lastElementChild.textContent = 'HTML';
    content.setAttribute('aria-label','Conteúdo em HTML');
    title.setAttribute('aria-label','Título do post');
    const boxes = layout.querySelectorAll('.wp-editor-main > section');
    boxes[0].querySelector('h2').textContent = 'Endereço';
    boxes[0].querySelector('label').hidden = true;
    boxes[1].hidden = true;
    const live = find('.post-view-button');
    if (live) publish.querySelector('.wp-publish-body').append(live);
    const actions = document.createElement('div');
    actions.id = 'writerActions';
    actions.append(submit);
    layout.after(actions);
    document.body.classList.add('writing');
    function review(show) {
        document.body.classList.toggle('reviewing',show);
        writer.hidden = show;
        layout.hidden = actions.hidden = !show;
        next.textContent = show ? '← Escrever' : 'Revisar →';
        bar.querySelector('strong').textContent = show ? 'Publicação' : (form.elements.post_id ? 'Editar post' : 'Novo post');
        if (show) publish.open = true;
        window.scrollTo(0,0);
        resize();
    }
    function resize() {
        const viewport = window.visualViewport;
        const height = viewport?.height || innerHeight;
        if (viewport?.scale !== undefined && viewport.scale !== 1) return;
        document.body.classList.toggle('short-writer',height < 470);
        if (writer.hidden) return;
        title.style.height = 'auto';
        title.style.height = title.scrollHeight + 'px';
        const start = writer.getBoundingClientRect().top + scrollY;
        writer.style.height = Math.max(245,height - start) + 'px';
    }
    next.onclick = () => review(!writer.hidden);
    back.onclick = event => {
        if (writer.hidden) {event.preventDefault();review(false);}
    };
    form.addEventListener('invalid', event => {
        review(layout.contains(event.target));
        const group = event.target.closest('details');
        if (group) group.open = true;
    },true);
    title.onkeydown = event => {
        if (event.key !== 'Enter' || event.isComposing) return;
        event.preventDefault();
        if (content.offsetHeight) content.focus();
        else window.tinymce?.get('content')?.focus();
    };
    title.oninput = resize;
    window.visualViewport?.addEventListener('resize',resize);
    window.addEventListener('resize',resize);
    new ResizeObserver(resize).observe(bar);
    new MutationObserver(resize).observe(find('#postRecoveryBanner'),{attributes:true,attributeFilter:['hidden']});
    review(false);
    window.postWriter = {
        write: () => review(false),
        resize,
        toolbar: 'undo | bold italic | image | h2 bullist link | redo numlist blockquote codesample table media removeformat preview',
    };
})();
