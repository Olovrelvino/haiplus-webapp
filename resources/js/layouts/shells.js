import { el, button, brand, icon, routeLink } from '../components/ui.js';
import { memberRoutes, adminRoutes, homeFor } from '../routing/routes.js';

export function authLayout(content) {
    return el('div', { class: 'member-shell auth-shell' }, content, el('footer', { class: 'auth-footer' }, 'HAI+ · Start Friday Asia'));
}

function navigation(routes, current, className, params) {
    const query = new URLSearchParams([...params].filter(([key]) => ['membership', 'program', 'program_page'].includes(key)));
    return el('nav', { class: className, 'aria-label': routes === memberRoutes ? 'Navigasi Member' : 'Navigasi Operational Admin' },
        routes.map((item) => el('a', { href: `#${item.path}${query.size ? `?${query}` : ''}`, 'aria-current': item.path === current ? 'page' : null }, icon(item.icon), el('span', {}, item.title))),
    );
}

export function roleLayout({ user, route, content, onLogout, params = new URLSearchParams() }) {
    const logout = button('Keluar', onLogout, 'secondary');
    const identity = el('div', { class: 'identity' }, el('strong', {}, user.name), el('span', {}, user.role === 'member' ? 'Member' : 'Operational Admin'));
    const main = el('main', { id: 'main-content', tabindex: '-1', class: 'page-content' }, el('h1', {}, route.title), content);
    if (user.role === 'member') {
        main.classList.add('member-page', `member-page--${route.path.split('/').at(-1)}`);
        const detail = route.path === '/member/missions' && params.has('assignment');
        if (detail) { main.classList.add('mission-detail-page'); main.querySelector('h1').textContent = 'Detail misi'; }
        if (['/member/home', '/member/profile'].includes(route.path)) main.querySelector('h1').classList.add('sr-only');
        if (route.path === '/member/home') main.prepend(el('header', { class: 'home-greeting' }, avatar(user.name), el('div', {}, el('strong', {}, `Halo, ${user.name}`), el('p', {}, 'Selamat datang di HAI+'))));
        if (route.path === '/member/tracker') main.querySelector('h1').after(el('div', { class: 'member-subtitle' }, el('p', {}, 'Progress Saya · hanya kamu yang bisa melihat'), el('span', { class: 'status status--approved private-badge' }, icon('lock'), 'Privat')));
        if (route.path === '/member/rewards') main.querySelector('h1').after(el('p', { class: 'member-subtitle' }, 'Poin dan peringkat program'));
        if (route.path === '/member/missions' && !detail) main.querySelector('h1').after(el('p', {class:'member-subtitle'}, 'Misi untuk program ini'));
        if (route.path === '/member/profile') main.append(el('div', { class: 'member-header profile-logout' }, logout), el('p', { class: 'member-footer' }, 'HAI+ · Start Friday Asia'));
        return el('div', { class: 'member-shell' }, main, detail ? null : navigation(memberRoutes, route.path, 'member-nav', params));
    }

    const nav = navigation(adminRoutes, route.path, 'admin-nav', params);
    const menu = el('details', { class: 'admin-menu', id: 'admin-menu', open: matchMedia('(min-width: 1280px)').matches }, el('summary', {}, 'Menu operasional'), nav);
    menu.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !matchMedia('(min-width: 1280px)').matches) {
            menu.open = false;
            menu.querySelector('summary').focus();
        }
    });
    main.classList.add(`admin-page--${route.path.split('/').at(-1)}`);
    return el('div', { class: 'admin-shell' },
        el('aside', { class: 'admin-sidebar' }, el('header', { class: 'admin-brand' }, brand(), el('span', {}, 'Back office')), menu, el('div', { class: 'admin-account' }, identity, logout)),
        main,
    );
}

export function avatar(name, large = false) {
    return el('span', { class: `avatar${large ? ' avatar--large' : ''}`, 'aria-hidden': 'true' }, String(name ?? '').trim().split(/\s+/).slice(0, 2).map(part => part[0]).join('').toUpperCase());
}

export function recoveryLayout({ title, content, user, showReturn = true }) {
    return authLayout(el('main', { id: 'main-content', tabindex: '-1', class: 'page-content recovery-page' }, brand(true), el('h1', {}, title), content,
        showReturn ? routeLink(user ? 'Kembali ke halaman utama' : 'Kembali ke halaman masuk', user ? homeFor(user.role) : '/login') : null));
}
