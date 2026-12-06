import { el, icon, button, dataState } from '../components/ui.js';
import { date, hashLink, remotePanel, uuidPattern } from '../components/data.js';
import { navigate } from '../routing/history.js';

const labels = {
    published: ['Misi baru untukmu', 'Misi baru sudah tersedia. Buka detail untuk melihat brief dan tenggat.'],
    approved: ['Misi disetujui', 'Submission kamu sudah disetujui.'],
    rejected: ['Submission ditolak', 'Submission kamu ditolak. Buka detail misi untuk melihat alasan penolakan.'],
    revision: ['Revisi misi diminta', 'Submission kamu perlu direvisi. Buka detail misi untuk melihat catatan.'],
};

export function createNotificationState(api) {
    let user, base = null, membership = null, controller = new AbortController();
    const counts = new Map(), listeners = new Set();
    const snapshot = () => ({ membership, unread_count: counts.get(base)?.count ?? null });
    const emit = () => listeners.forEach(listener => listener(snapshot()));
    const update = (scope, count) => {
        if (!scope || !Number.isSafeInteger(count) || count < 0) return;
        counts.set(scope, { count });
        if (scope === base) emit();
    };
    const load = scope => {
        if (!scope || counts.has(scope)) return;
        const entry = { count: null, pending: true };
        counts.set(scope, entry);
        api.request(`${scope}/notifications`, { signal: controller.signal }).then(({ unread_count }) => {
            if (counts.get(scope) !== entry) return;
            counts.delete(scope);
            update(scope, unread_count);
        }).catch(() => {
            if (counts.get(scope) === entry) { counts.delete(scope); if (scope === base) emit(); }
        });
    };
    return {
        setUser(id) {
            if (user === id) return;
            controller.abort();
            controller = new AbortController();
            user = id;
            counts.clear();
            base = membership = null;
            emit();
        },
        activate(scope, id = null, { load: fetchCount = true } = {}) {
            base = scope;
            membership = id;
            emit();
            if (fetchCount) load(scope);
        },
        subscribe(listener, signal) {
            if (signal?.aborted) return;
            listeners.add(listener);
            listener(snapshot());
            signal?.addEventListener('abort', () => listeners.delete(listener), { once: true });
        },
        update,
        read(scope) {
            const count = counts.get(scope)?.count;
            if (Number.isSafeInteger(count)) update(scope, Math.max(0, count - 1));
        },
        refresh() {
            if (!base || counts.get(base)?.pending) return;
            counts.delete(base);
            load(base);
        },
    };
}

export function notificationBell({ notifications, signal, params }) {
    const badge = el('span', { class: 'notification-count', hidden: true, 'aria-hidden': 'true' });
    const link = hashLink([icon('bell'), badge], '/member/notifications', Object.fromEntries([...params].filter(([key]) => ['membership', 'program_page'].includes(key))));
    link.className = 'home-notification-link';
    link.setAttribute('aria-label', 'Buka notifikasi');
    notifications.subscribe(({ membership, unread_count }) => {
        const query = new URLSearchParams([...params].filter(([key]) => ['membership', 'program_page'].includes(key)));
        if (membership) query.set('membership', membership);
        link.href = `/member/notifications${query.size ? `?${query}` : ''}`;
        badge.hidden = unread_count === null || unread_count === 0;
        badge.textContent = unread_count > 99 ? '99+' : String(unread_count ?? '');
        link.setAttribute('aria-label', unread_count === null ? 'Buka notifikasi' : `Buka notifikasi, ${unread_count} belum dibaca`);
    }, signal);
    return link;
}

export function notificationPage({ api, base, signal, selected, params, notifications: notificationState }) {
    if (!selected) return dataState({ message: 'Notifikasi tersedia setelah kamu bergabung dengan program.' });
    const page = Number(params.get('page') ?? 1);
    return remotePanel(() => api.request(`${base}/notifications?page=${page}`, { signal }), ({ notifications, unread_count }, refresh) => {
        notificationState.update(base, unread_count);
        const feedback = el('p', { class: 'form-feedback', role: 'alert', hidden: true });
        const markAll = button('Tandai semua dibaca', async () => {
            markAll.disabled = true;
            feedback.hidden = true;
            try {
                await api.request(`${base}/notifications/read-all`, { method: 'PATCH', signal });
                notificationState.update(base, 0);
                refresh();
            } catch (error) {
                if (!signal.aborted) { feedback.textContent = error.message; feedback.hidden = false; markAll.disabled = false; }
            }
        }, 'secondary');
        markAll.disabled = unread_count === 0;
        const rows = notifications.data.map(item => {
            const [title, description] = item.event_type === 'mission_status' ? labels[item.payload?.status] ?? ['Pembaruan misi', 'Ada pembaruan untuk misi kamu.'] : ['Notifikasi program', 'Ada pembaruan untuk program kamu.'];
            const assignment = ['mission_status', 'mission_reminder'].includes(item.event_type) && uuidPattern.test(item.payload?.resource_id ?? '') ? item.payload.resource_id : null;
            const control = el('button', { type: 'button', class: 'notification-item', onClick: async () => {
                if (control.disabled) return;
                control.disabled = true;
                feedback.hidden = true;
                try {
                    if (!item.read_at) {
                        await api.request(`${base}/notifications/${item.id}`, { method: 'PATCH', body: { read: true }, signal });
                        notificationState.read(base);
                    }
                    if (assignment) navigate(`/member/missions?${new URLSearchParams({ membership: selected.id, assignment })}`);
                    else refresh();
                } catch (error) {
                    if (!signal.aborted) { feedback.textContent = error.message; feedback.hidden = false; control.disabled = false; }
                }
            } }, el('span', { class: 'entry-icon' }, icon('bell')),
            el('span', { class: 'notification-copy' }, el('strong', {}, title), el('span', {}, description), el('time', {}, date(item.sent_at, selected.program.timezone, true))),
            item.read_at ? null : el('span', { class: 'notification-unread', 'aria-label': 'Belum dibaca' }));
            if (!item.read_at) control.classList.add('notification-item--unread');
            return control;
        });
        const paging = el('nav', { class: 'state-actions', 'aria-label': 'Halaman notifikasi' });
        for (const [key, label] of [['prev_page_url', 'Sebelumnya'], ['next_page_url', 'Berikutnya']]) {
            const url = notifications[key];
            if (!url) continue;
            const target = new URL(url, location.origin).searchParams.get('page');
            paging.append(hashLink(label, '/member/notifications', { membership: selected.id, page: target }));
        }
        return [el('div', { class: 'notification-actions' }, el('p', {}, `${unread_count} belum dibaca`), markAll), feedback,
            rows.length ? el('div', { class: 'notification-list' }, rows) : dataState({ message: 'Belum ada notifikasi untuk program ini.' }),
            paging.childNodes.length ? paging : null];
    }, signal);
}
