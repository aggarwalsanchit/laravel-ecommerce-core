'use strict';
document.querySelectorAll('[data-notification-bell]').forEach(root => {
    const find = s => root.querySelector(s), toggle = find('[data-bell-toggle]'), menu = find('[data-bell-menu]'), items = find('[data-bell-items]'), status = find('[data-bell-status]'), count = find('[data-bell-count]');
    let busy = false, stopped = false, pendingReadAll = false;
    async function request(url, method = 'GET') {
        const target = new URL(url, location.href);
        if (target.origin !== location.origin) throw new Error('Invalid endpoint');
        const response = await fetch(target, {method, credentials:'same-origin', cache:'no-store', headers:{'Accept':'application/json','X-CSRF-TOKEN':root.dataset.csrf,...(method === 'GET' && root.classList.contains('topbar-item') ? {'X-Panel-Loader':'off'} : {})}});
        if ([401,403,419].includes(response.status) || response.redirected) stopped = true;
        if (!response.ok || response.redirected) throw new Error('Request failed');
        return response;
    }
    async function refresh() {
        if (busy || stopped) return;
        busy = true;
        try {
            const data = await (await request(root.dataset.feed)).json();
            count.textContent = data.unread > 99 ? '99+' : (data.unread || '');
            toggle.setAttribute('aria-label', `Notifications, ${data.unread} unread`);
            items.replaceChildren();
            for (const n of data.items) {
                const row = document.createElement('div'); row.className = 'border-bottom border-b py-2';
                for (const [tag,value] of [['strong',n.title],['p',n.message],['small',n.time]]) {const el=document.createElement(tag);el.textContent=value;row.append(el);}
                if(n.unread){const b=document.createElement('button');b.type='button';b.className='btn btn-sm btn-link text-blue-600';b.textContent='Mark as read';b.addEventListener('click',()=>mark(n.read_url));row.append(b);}
                items.append(row);
            }
            status.textContent = data.items.length ? '' : 'No notifications yet.';
        } catch {status.textContent = stopped ? 'Session expired. Reload this page.' : 'Unable to load notifications. Try again.';} finally {busy=false;if(pendingReadAll){pendingReadAll=false;mark(root.dataset.readAll);}}
    }
    async function mark(url){if(stopped)return;if(busy){if(url===root.dataset.readAll)pendingReadAll=true;return;}busy=true;try{await request(url,'POST');}catch{status.textContent='Unable to mark notifications as read.';busy=false;pendingReadAll=false;return;}busy=false;await refresh();}
    function close(){menu.hidden=true;toggle.setAttribute('aria-expanded','false');}
    toggle.addEventListener('click',()=>{if(!menu.hidden){close();return;}menu.hidden=false;toggle.setAttribute('aria-expanded','true');if(busy){pendingReadAll=true;}else{mark(root.dataset.readAll);}});
    find('[data-bell-all]').addEventListener('click',()=>mark(root.dataset.readAll));
    document.addEventListener('click',e=>{if(!root.contains(e.target))close();});
    root.addEventListener('keydown',e=>{if(e.key==='Escape'){close();toggle.focus();}});
    document.addEventListener('visibilitychange',()=>{if(!document.hidden)refresh();});
    let refreshTimer;
    root.addEventListener('notifications:changed',()=>{clearTimeout(refreshTimer);refreshTimer=setTimeout(()=>{if(!document.hidden)refresh();},750);});
    refresh();setInterval(()=>{if(!document.hidden)refresh();},30000);
});
