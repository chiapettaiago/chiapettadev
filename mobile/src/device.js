(() => {
    const {view,check} = document.currentScript.dataset;
    const read = key => document.cookie.split('; ').find(c => c.startsWith(key+'='))?.split('=')[1];
    const set = (key,value,age) => {
        document.cookie = key+'='+value+'; Path=/; SameSite=Lax; Max-Age='+age+(location.protocol==='https:'?'; Secure':'');
    };
    const preference = read('cd_view');
    const touch = navigator.maxTouchPoints>0 || matchMedia('(pointer: coarse)').matches;
    const narrow = Math.min(screen.width||innerWidth,screen.height||innerHeight,innerWidth);
    const phone = navigator.userAgentData?.mobile || /iPhone|iPod|Android.*Mobile|Windows Phone|Fold/i.test(navigator.userAgent);
    const tablet = /Android|iPad|Tablet|Silk/i.test(navigator.userAgent) || (touch && /Mac/.test(navigator.platform));
    const mobile = phone || ((touch || tablet) && narrow<=1024 && (!matchMedia('(pointer:fine)').matches || tablet || narrow<=700));
    const target = mobile ? 'mobile' : 'desktop';
    const canCheck = check==='1' && !location.pathname.startsWith('/auth/');
    if (!preference && canCheck && (touch || tablet || phone || read('cd_device'))) {
        set('cd_device',target,1800);
        if (view!==target && read('cd_device')===target) {
            try {
                const last = Number(sessionStorage.getItem('cd_checked')||0);
                if (Date.now()-last>10000) {
                    sessionStorage.setItem('cd_checked', Date.now());
                    location.reload();
                    return;
                }
            } catch {}
        }
    }
    if(view==='desktop'){
        const bar=document.createElement('div');
        bar.style.cssText='text-align:center;padding:14px 8px;font:14px system-ui;position:relative;z-index:2';
        const host=document.querySelector('.admin-sidebar .tree-footer, footer .container, .login-container, .admin-mobile-menu-sheet footer, main, footer') || document.body;
        bar.innerHTML='<button type="button" data-view-choice="mobile" style="background:none;color:inherit;border:1px solid currentColor;border-radius:16px;padding:8px 14px;cursor:pointer">Versão móvel</button>';
        if(host.closest('.admin-sidebar'))bar.style.color='#d9eee7';
        host.append(bar);
        const sheet=document.querySelector('.admin-mobile-sheet-content');
        if(sheet)sheet.append(bar.cloneNode(true));
    }
    document.addEventListener('click',event=>{
        const choice=event.target.closest('[data-view-choice]')?.dataset.viewChoice;
        if(!['auto','desktop','mobile'].includes(choice))return;
        if(document.querySelector('form[data-edited]') && !confirm('Trocar de interface descarta alterações não salvas. Continuar?'))return;
        set('cd_view',choice,choice==='auto'?0:15552000);
        set('cd_device',target,1800);
        if(choice!=='auto' && read('cd_view')!==choice){alert('Ative os cookies para guardar sua preferência.');return;}
        location.replace(location.href);
        if(location.hash)location.reload();
    });
    document.addEventListener('input',e=>{if(e.target.form)e.target.form.dataset.edited='1'});
})();
