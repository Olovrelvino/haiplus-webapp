import { el } from '../components/ui.js';
import { remotePanel, hashLink } from '../components/data.js';
import { inputField } from '../components/forms.js';

export function programPage({ api, role, params, path, signal, render }) {
    const member = role === 'member';
    const prefix = member ? '/member' : '/admin';
    return remotePanel(async () => {
        const programs = await api.request(`${prefix}/programs?page=${params.get('program_page') ?? 1}`, { signal });
        const policies = member ? (await api.request('/member/consents', { signal })).data : [];
        return { programs, policies };
    }, ({ programs, policies }) => {
        const key = member ? 'membership' : 'program';
        const selected = programs.data.find((program) => program.id === params.get(key))
            ?? (!params.has(key) ? programs.data.find((program) => program.status === 'active') ?? programs.data[0] : null);
        const selector = inputField(key, member ? 'Keikutsertaan program' : 'Program', { options: programs.data.map((program) => [program.id, `${program.program?.name ?? program.name}${program.status ? ` · ${program.status}` : ''}`]), value: selected?.id });
        const switcher = el('form', { class: 'program-switcher' }, selector.node, el('button', { type: 'submit', class: 'button button--secondary' }, 'Pilih program'));
        switcher.addEventListener('submit', (event) => {
            event.preventDefault();
            const next = new URLSearchParams({ [key]: selector.input.value, ...(params.has('program_page') ? { program_page: params.get('program_page') } : {}) });
            location.hash = `${path}?${next}`;
        });
        const pages = el('nav', { class: 'state-actions', 'aria-label': 'Halaman pilihan program' });
        for (const [url, label] of [[programs.prev_page_url, 'Program sebelumnya'], [programs.next_page_url, 'Program berikutnya']]) {
            if (url) pages.append(hashLink(label, path, { program_page: new URL(url, location.origin).searchParams.get('page') }));
        }
        const context = selected ? { api, signal, params, path, selected, policies, base: `${prefix}/programs/${selected.id}`, refresh: () => { window.dispatchEvent(new Event('hai:refresh')); } } : null;
        const showSwitcher = programs.data.length && (programs.data.length > 1 || pages.childNodes.length);
        return [showSwitcher ? switcher : !member && selected ? el('p',{class:'admin-program-caption'},selected.name) : null, pages.childNodes.length ? pages : null,
            context ? render(context) : render({ api, signal, params, path, selected: null, policies, base: null, refresh: () => window.dispatchEvent(new Event('hai:refresh')) }),
        ].filter(Boolean);
    }, signal);
}
