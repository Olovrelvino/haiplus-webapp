import { createApiClient } from './api/client.js';
import { createAuthStore } from './auth/store.js';
import { resolveRoute } from './routing/routes.js';
import { el, button, dataState } from './components/ui.js';
import { roleLayout, recoveryLayout } from './layouts/shells.js';
import { loginPage } from './pages/login.js';
import { activationPage, takeInvitation } from './pages/activation.js';
import { programPage } from './pages/program.js';
import { homePage, profilePage } from './pages/member.js';
import { trackerPage } from './pages/tracker.js';
import { memberMissions } from './pages/missions.js';
import { memberPoints } from './pages/points.js';
import { adminDashboard, adminMembers, adminMissions, adminReview, adminParticipation, adminPoints, adminProfile } from './pages/admin.js';

const root = document.getElementById('app');
const api = createApiClient({ onUnauthorized: () => {
    if (auth.getState().status === 'authenticated') auth.expire();
} });
const auth = createAuthStore(api);
let pageController;
const activating = /^\/activation\/?$/.test(location.pathname);
let invitation = activating ? takeInvitation(location, history) : null;
const pageRenderers = {
    '/member/home': homePage, '/member/tracker': trackerPage, '/member/missions': memberMissions,
    '/member/rewards': memberPoints, '/member/profile': profilePage,
    '/admin/dashboard': adminDashboard, '/admin/members': adminMembers, '/admin/missions': adminMissions,
    '/admin/submissions': adminReview, '/admin/participation': adminParticipation, '/admin/points': adminPoints,
    '/admin/reports': (context) => adminParticipation(context, true),
};

async function endSession(event) {
    const control = event.currentTarget;
    if (control.disabled) return;
    if (document.querySelector('form[data-dirty]') && !window.confirm('Masukan belum tersimpan. Keluar dari akun dan tinggalkan masukan ini?')) return;
    const label = control.textContent;
    control.disabled = true;
    control.textContent = 'Mengakhiri sesi…';
    try { await auth.logout(); } catch (error) {
        control.disabled = false;
        control.textContent = label;
        root.querySelector('.logout-feedback')?.remove();
        const feedback = el('p', { class: 'form-feedback logout-feedback', role: 'alert', tabindex: '-1' }, error.message);
        root.querySelector('main').prepend(feedback);
        feedback.focus();
    }
}

function render() {
    pageController?.abort();
    pageController = new AbortController();
    if (activating) {
        root.replaceChildren(activationPage(api, invitation, pageController.signal));
        invitation = null;
        return;
    }
    const state = auth.getState();
    const page = resolveRoute(location.hash, state);
    if (page.redirect) {
        history.replaceState(null, '', `#${page.redirect}`);
        previousHash = location.hash;
        render();
        return;
    }
    let view;
    let title;
    switch (page.kind) {
        case 'loading':
            title = 'Memuat sesi';
            view = recoveryLayout({ title, showReturn: false, content: dataState({ kind: 'loading', title: 'Memeriksa sesi…', message: 'Mohon tunggu sebentar.' }) });
            break;
        case 'error':
            title = state.error?.status === 403 ? 'Akses tidak tersedia' : 'Sesi belum dapat dimuat';
            view = recoveryLayout({ title, showReturn: false, content: dataState({ kind: 'error', title, message: state.error?.message,
                action: el('div', { class: 'state-actions' }, button('Periksa sesi kembali', () => auth.restore()), button('Akhiri sesi dan masuk', endSession, 'secondary')),
            }) });
            break;
        case 'login':
            title = 'Masuk';
            view = loginPage(auth);
            break;
        case 'foundation':
            title = page.route.title;
            view = roleLayout({ user: state.user, route: page.route,
                content: page.route.path === '/admin/profile' ? adminProfile({ api, signal: pageController.signal })
                    : programPage({ api, role: state.user.role, params: page.params, path: page.route.path, signal: pageController.signal, render: pageRenderers[page.route.path] }),
                params: page.params,
                onLogout: endSession,
            });
            break;
        default:
            title = page.kind === 'forbidden' ? 'Akses tidak tersedia' : 'Halaman tidak ditemukan';
            view = recoveryLayout({ title, user: state.user, content: dataState({ kind: 'error', title, message: page.kind === 'forbidden' ? 'Halaman ini tidak tersedia untuk peran akun Anda.' : 'Periksa alamat atau kembali ke halaman utama.' }) });
    }
    document.title = `${title} | HAI+`;
    root.replaceChildren(view);
}

document.querySelector('.skip-link').addEventListener('click', (event) => {
    event.preventDefault();
    document.getElementById('main-content')?.focus();
});
let previousHash = location.hash;
window.addEventListener('hashchange', () => {
    if (location.hash === previousHash) return;
    if (document.querySelector('form[data-dirty]') && !window.confirm('Masukan belum tersimpan atau permintaan masih berjalan. Tinggalkan halaman?')) {
        history.replaceState(null, '', `${location.pathname}${location.search}${previousHash}`);
        return;
    }
    previousHash = location.hash;
    render();
    document.getElementById('main-content')?.focus();
    window.scrollTo(0, 0);
});
window.addEventListener('beforeunload', (event) => { if (document.querySelector('form[data-dirty]')) { event.preventDefault(); event.returnValue = ''; } });
window.addEventListener('hai:refresh', render);
window.addEventListener('hai:identity', () => auth.restore({ silent: true }));
window.addEventListener('pageshow', (event) => { if (event.persisted && !activating) auth.restore(); });
document.addEventListener('visibilitychange', () => {
    if (!activating && document.visibilityState === 'visible' && auth.getState().status === 'authenticated') auth.restore({ silent: true });
});
matchMedia('(min-width: 1280px)').addEventListener('change', () => {
    const menu = document.getElementById('admin-menu');
    if (menu) menu.open = matchMedia('(min-width: 1280px)').matches;
});
let lastIdentity;
auth.subscribe((state) => {
    const identity = JSON.stringify([state.status, state.user]);
    if (lastIdentity !== identity) { lastIdentity = identity; render(); }
});
render();
if (!activating) auth.restore();
