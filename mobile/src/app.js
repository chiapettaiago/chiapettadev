const mobileArea = document.currentScript.dataset.area;
document.addEventListener("DOMContentLoaded", () => {
    const area=mobileArea;
    const qs=(selector,root=document)=>root.querySelector(selector);
    const all=(selector,root=document)=>Array.from(root.querySelectorAll(selector));
    const create=(tag,cls,text)=>{
        const el=document.createElement(tag);
        if(cls) el.className=cls;
        if(text) el.textContent=text;
        return el;
    };
    const notice=qs('.m-live');
    let timer;
    function toast(text){
        clearTimeout(timer);
        notice.textContent=text;
        timer=setTimeout(()=>notice.textContent='',4400);
    }
    function openSheet(id){
        const target=document.getElementById(id);
        qs('.m-sheet[open]')?.close();
        target.showModal();
        target.scrollTop=0;
    }
    document.addEventListener('click',event=>{
        const button=event.target.closest('[data-sheet]');
        if(button)openSheet(button.dataset.sheet);
        const sheet=event.target.closest('.m-sheet');
        if(sheet&&(event.target.closest('a,[data-close]')||event.target===sheet))sheet.close();
    });
    const pending=qs('.m-loading');
    document.addEventListener('submit',event=>{
        queueMicrotask(()=>{
            if(event.defaultPrevented)return;
            pending.hidden=false;
            setTimeout(()=>pending.hidden=true,12000);
        });
    });
    window.addEventListener('pageshow',()=>pending.hidden=true);
    window.addEventListener('offline',()=>toast('Sem conexão. Aguarde antes de salvar.'));
    window.addEventListener('online',()=>toast('Conexão restabelecida.'));
    const initial=qs('.alert,.reader-alert,.comment-alert');
    if(initial)initial.setAttribute('role','alert');
    all('img[loading=lazy]').forEach(img=>{
        if(img.complete)return;
        img.classList.add('m-skeleton');
        for(const event of ['load','error'])img.addEventListener(event,()=>img.classList.remove('m-skeleton'),{once:true});
    });
    if(location.hash==='#buscar')qs('#buscar')?.focus();
    const current=qs('.m-filters [aria-current]');
    if(current)current.parentNode.scrollLeft=current.offsetLeft-24;
    function selectTab(){
        if(location.pathname!=='/')return;
        all('.m-dock a').forEach(el=>{
            if(el.getAttribute('href')===(location.hash==='#projetos'?'/#projetos':'/'))el.setAttribute('aria-current','page');
            else el.removeAttribute('aria-current');
        });
    }
    selectTab();
    window.addEventListener('hashchange',selectTab);
    const install=qs('#m-install');
    let prompt;
    window.addEventListener('beforeinstallprompt',event=>{event.preventDefault();prompt=event;});
    if(matchMedia('(display-mode:standalone)').matches||navigator.standalone)install.hidden=true;
    install.onclick=async()=>{
        if(!prompt){qs('#m-install-help').hidden=false;return;}
        await prompt.prompt();
        prompt=null;
    };
    window.addEventListener('appinstalled',()=>{install.hidden=true;toast('Aplicativo instalado.');});
    if('serviceWorker' in navigator){
        navigator.serviceWorker.register('/mobile-sw.js?v=2',{updateViaCache:'none'}).then(reg=>{
            const offer=()=>{
                if(!reg.waiting||qs('#m-update'))return;
                const update=create('button','','Aplicar atualização');
                update.id='m-update';
                update.onclick=()=>{
                    if(!confirm('A página será recarregada. Salve suas alterações antes de continuar.'))return;
                    navigator.serviceWorker.addEventListener('controllerchange',()=>location.reload(),{once:true});
                    reg.waiting?.postMessage('activate');
                };
                install.before(update);
                toast('Atualização disponível em Conta e preferências.');
            };
            offer();
            reg.addEventListener('updatefound',()=>reg.installing?.addEventListener('statechange',offer));
        }).catch(()=>{install.hidden=true;});
    }
    const article=qs('.blog-post-body');
    if(article){
        const tools=qs('.reader-tools');
        const chapters=qs('#chapter-list');
        const jump=create('button','','Índice');
        jump.type='button';
        jump.dataset.sheet='m-chapters';
        jump.setAttribute('aria-haspopup','dialog');
        const sheet=create('dialog','m-sheet');
        sheet.id='m-chapters';
        sheet.setAttribute('aria-label','Índice do artigo');
        const bar=create('div','m-sheet-bar','Neste artigo');
        const close=create('button','','×');close.dataset.close='';close.setAttribute('aria-label','Fechar');
        bar.append(close);
        sheet.append(bar,chapters.querySelector('nav'));
        document.body.append(sheet);
        chapters.hidden=true;
        if(sheet.querySelector('a'))tools.prepend(jump);
        const share=create('button','m-share','Compartilhar');
        qs('.start-reading').after(share);
        share.onclick=async()=>{
            try{
                const url=location.href.split('#')[0];
                if(navigator.share)await navigator.share({title:document.title,url});
                else {await navigator.clipboard.writeText(url);toast('Link copiado.');}
            }catch(err){if(err.name!=='AbortError')qs('.share-actions')?.scrollIntoView();}
        };
    }
    // Reutiliza as ações e campos dos controladores nos cartões móveis.
    function makeList(box,items){
        if(!items.length)return;
        const tools=create('div','m-find');
        const search=create('input');
        search.type='search';search.placeholder='Filtrar esta lista';search.setAttribute('aria-label',search.placeholder);
        const count=create('output');
        const status=create('select');status.setAttribute('aria-label','Status');
        status.add(new Option('Todos',''));
        for(const key of new Set(items.map(row=>row.dataset.status).filter(Boolean))){
            status.add(new Option(({published:'Publicados',draft:'Rascunhos',scheduled:'Agendados'})[key]||key,key));
        }
        tools.append(search);
        if(status.length>1)tools.append(status);
        const more=create('button','m-more','Mostrar mais');more.type='button';
        const normalize=s=>s.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().trim();
        const text=items.map(el=>normalize(el.textContent+' '+(qs('img',el)?.alt||'')));
        let limit=10;
        function render(){
            const term=normalize(search.value);
            let found=0;
            items.forEach((item,i)=>{
                const match=(!status.value||status.value===item.dataset.status)&&text[i].includes(term);
                item.hidden=!match||++found>limit;
            });
            count.textContent=found?Math.min(found,limit)+' de '+found:'Nenhum resultado. Tente outra busca.';
            more.hidden=found<=limit;
        }
        search.oninput=status.onchange=()=>{limit=10;render();};
        more.onclick=()=>{limit+=10;render();};
        box.before(tools,count);box.after(more);render();
    }
    if(area==='studio'){
        all('table').forEach(table=>{
            if(table.closest('.tox,.wp-editor-main,.modal')||!table.tHead)return;
            const labels=all('thead th',table).map(th=>th.textContent.trim());
            const rows=all('tbody > tr',table);
            if(!rows.length)return;
            table.classList.add('m-cards');
            for(const row of rows)Array.from(row.cells).forEach((cell,i)=>{
                if(i&&labels[i]&&!cell.querySelector('button,form,.action-buttons'))cell.dataset.field=labels[i];
            });
            if(!rows[0].querySelector('td[colspan]'))makeList(table.closest('.table-wrap,.category-table-wrap,.table-responsive')||table,rows);
        });
        const images=qs('.gallery');
        if(images)makeList(images,all('.gallery-item',images));
        const editor=qs('.wp-editor-layout');
        if(editor && !qs('#writer')){
            const aside=qs('.wp-editor-aside',editor);
            if(aside){
                aside.id='m-publish';
                const jump=create('a','m-jump','Publicação ↓');
                jump.href='#m-publish';
                jump.onclick=()=>{const details=qs('details',aside);if(details)details.open=true;};
                qs('.wp-editor-header-actions')?.prepend(jump);
                const top=create('a','m-jump','↑ Voltar ao conteúdo');
                editor.id='m-content';top.href='#m-content';aside.append(top);
            }
        }
        const sections=all('.admin-main .section').filter(s=>qs('h2',s));
        if(sections.length>1){
            const nav=create('nav','m-filters');nav.setAttribute('aria-label','Seções');
            sections.forEach((s,i)=>{
                s.id ||= 'm-section-'+i;
                const l=create('a','',qs('h2',s).textContent.trim());l.href='#'+s.id;nav.append(l);
            });
            sections[0].before(nav);
        }
        all('input[id],select[id],textarea[id]').forEach(el=>{
            if(el.labels?.length||el.type==='hidden'||el.hasAttribute('aria-label'))return;
            const label=el.closest('.form-group')?.querySelector('label');
            if(label&&!label.htmlFor)label.htmlFor=el.id;
        });
        all('.chart-canvas canvas').forEach(el=>{
            const chart=window.Chart?.getChart(el);
            if(!chart)return;
            const data=create('details','m-data');
            data.append(create('summary','','Ver dados'));
            chart.data.labels.forEach((label,index)=>data.append(create('div','',label+' · '+chart.data.datasets[0].data[index])));
            el.parentNode.after(data);
        });
    }
    if(area==='course'){
        const modules=qs('aside.sidebar');
        if(modules){
            const details=create('details','m-lessons');details.append(create('summary','','Escolher módulo'));
            modules.before(details);details.append(modules);
            modules.addEventListener('click',()=>{details.open=false;});
        }
    }
});
