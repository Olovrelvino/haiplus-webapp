import { el, icon, button } from '../components/ui.js';
import { avatar } from '../layouts/shells.js';
import { inputField, checkField, mutationForm } from '../components/forms.js';
import { section, status, number, date, remotePanel, hashLink, table, empty, externalLink } from '../components/data.js';
import { requireConsent } from './member.js';
import { memberRewardSections } from './rewards.js';

export function walletPanel({ api, path, signal, params, admin = false, timezone = 'UTC' }) {
    return remotePanel(() => api.request(`${path}/wallet?page=${params.get('ledger_page') ?? 1}`, { signal }), (wallet) => {
        const paging = el('nav', { class: 'state-actions', 'aria-label': 'Halaman ledger' });
        for (const [url, label] of [[wallet.transactions.prev_page_url, 'Poin sebelumnya'], [wallet.transactions.next_page_url, 'Poin berikutnya']]) {
            if (url) paging.append(hashLink(label, location.pathname, { ...Object.fromEntries(params), ledger_page: new URL(url, location.origin).searchParams.get('page') }));
        }
        if (!admin) {
            const ledger = params.get('view') === 'ledger';
            const filter = ['in', 'out'].includes(params.get('flow')) ? params.get('flow') : 'all';
            const rows = wallet.transactions.data.filter((entry) => filter === 'in' ? entry.points_delta > 0 : filter === 'out' ? entry.points_delta < 0 : true);
            return [el('section', {class: ledger ? 'panel stack ledger-balance' : 'wallet-card stack'},
                el('p', {class:'wallet-label'},icon('wallet'),'Poin'), el('p', {class:'wallet-value'},number(wallet.balance)),
                ledger ? null : hashLink('Riwayat ›','/member/rewards',{...Object.fromEntries(params),view:'ledger'}),
                el('p',{},ledger ? 'Saldo wallet berbeda dari skor leaderboard.' : 'Bisa ditukar hadiah saat katalog dibuka')),
                ledger ? [
                    el('nav', { class: 'tabs ledger-tabs', 'aria-label': 'Filter mutasi poin pada halaman ini' }, [['all', 'Semua'], ['in', 'Masuk'], ['out', 'Keluar']].map(([value, label]) => {
                        const link = hashLink(label, '/member/rewards', { ...Object.fromEntries(params), flow: value === 'all' ? '' : value });
                        if (filter === value) link.setAttribute('aria-current', 'page');
                        return link;
                    })),
                    el('div',{class:'ledger-list'}, rows.length ? rows.map(entry => el('article',{class:'ledger-entry'},
                        el('span',{class:'entry-icon'},icon(entry.points_delta < 0 ? 'alert' : 'wallet')),
                        el('div',{},el('h2',{},eventLabel(entry.event_type)),el('p',{},date(entry.created_at,timezone,true))),
                        el('div',{class:`ledger-delta${entry.points_delta < 0 ? ' ledger-delta--negative' : ''}`},el('strong',{},`${entry.points_delta > 0 ? '+' : ''}${number(entry.points_delta)}`),el('span',{class:'status'},entry.ranking_eligible ? 'Ranking' : 'Non-ranking')))) : empty('Belum ada mutasi poin untuk filter ini pada halaman ini.')),
                    paging,
                ] : null];
        }
        const search = inputField('ledger_q', 'Cari event pada halaman ledger ini', { type: 'search', required: false, placeholder: 'Cari event pada halaman ini' });
        const searchBox = el('div', { class: 'points-search points-ledger-search', role: 'search' }, search.node, icon('search'));
        const ledger = table(['No', 'Waktu', 'Event', 'Delta', 'Ranking'], wallet.transactions.data.map((entry, index) => [
            number((wallet.transactions.from ?? ((Number(params.get('ledger_page') ?? 1) - 1) * (wallet.transactions.per_page ?? 25) + 1)) + index),
            date(entry.created_at, timezone, true), eventLabel(entry.event_type),
            el('strong', { class: entry.points_delta < 0 ? 'points-delta points-delta--negative' : 'points-delta' }, `${entry.points_delta > 0 ? '+' : ''}${number(entry.points_delta)}`),
            el('span', { class: `status status--${entry.ranking_eligible ? 'approved' : 'todo'}` }, entry.ranking_eligible ? 'Ya' : 'Tidak'),
        ]));
        const noMatches = empty('Tidak ada event yang cocok pada halaman ledger ini.');
        noMatches.hidden = true;
        search.input.addEventListener('input', () => {
            const query = search.input.value.trim().toLocaleLowerCase('id-ID');
            const rows = [...ledger.querySelectorAll('tbody tr')];
            rows.forEach((row, index) => {
                row.hidden = !eventLabel(wallet.transactions.data[index].event_type).toLocaleLowerCase('id-ID').includes(query);
            });
            noMatches.hidden = !rows.length || rows.some(row => !row.hidden);
        });
        paging.classList.add('points-pagination');
        paging.prepend(el('p', {}, `Halaman ${number(params.get('ledger_page') ?? 1)} · ${number(wallet.transactions.data.length)} transaksi · ${timezone}`));
        return el('div', { class: 'admin-wallet' },
            el('div', { class: 'points-header-actions' }, el('button', { type: 'button', class: 'button button--secondary', disabled: true, title: 'Ekspor ledger belum tersedia dari API.' }, icon('file-download'), 'Ekspor CSV')),
            searchBox,
            el('section', { class: 'points-table-card points-ledger-card', 'aria-label': 'Ledger KOL terpilih' }, ledger, noMatches, paging,
                el('div', { class: 'points-wallet-summary' }, el('p', {}, 'Saldo wallet ', el('strong', {}, `${number(wallet.balance)} poin`)), hashLink('Pilih KOL lain', '/admin/points', Object.fromEntries([...params].filter(([key]) => !['member', 'ledger_page'].includes(key))))),
                el('aside', { class: 'points-ledger-note' }, icon('shield'), 'Saldo wallet berbeda dari skor leaderboard. Transaksi historis mempertahankan snapshot aturan saat kredit diberikan.')));
    }, signal);
}

export function leaderboardPanel({ api, path, signal, params, routePath, key, selected }) {
    const member = key === 'membership';
    const period = params.get('period') === 'monthly' ? 'monthly' : 'weekly';
    const tabs = el('nav', { class: member ? 'tabs leaderboard-tabs' : 'points-tabs leaderboard-tabs', 'aria-label': 'Periode ranking' }, [['weekly', 'Mingguan'], ['monthly', 'Bulanan']].map(([value, label]) => {
        const link = hashLink(label, routePath, { ...Object.fromEntries(params), [key]: selected.id, period: value });
        if (period === value) link.setAttribute('aria-current', 'page');
        return link;
    }));
    const panel = remotePanel(() => api.request(`${path}/leaderboard?period=${period}`, { signal }), result => {
        const range = `${date(result.starts_on)} – ${date(result.ends_on)}`;
        if (!member) return [el('div', { class: 'leaderboard-toolbar' }, tabs, el('p', {}, `${range} · ${result.timezone}`)),
            el('section', { class: 'points-table-card points-ranking-card', 'aria-label': 'Leaderboard' },
                table(['Peringkat', 'Nama tampilan', 'Poin ranking'], result.data.map(entry => [number(entry.rank), entry.display_name, number(entry.points)])),
                el('p', { class: 'points-table-caption' }, `${number(result.data.length)} dari ${number(result.total)} peserta dengan poin ranking. Hanya nama publik dengan persetujuan yang ditampilkan.`))];

        const self = result.self;
        const shortRange = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', timeZone: 'UTC' })
            .formatRange(new Date(`${result.starts_on}T12:00:00Z`), new Date(`${result.ends_on}T12:00:00Z`));
        const list = el('ol', { class: 'leaderboard-list', start: 4, 'aria-label': 'Peringkat berikutnya' }, result.data.slice(3).map((entry, index) => el('li', { 'data-self': String(entry.is_self), hidden: index >= 5 },
            el('span', {}, number(entry.rank)), avatar(entry.display_name), el('strong', {}, `${entry.display_name}${entry.is_self ? ' (kamu)' : ''}`), el('b', {}, `${number(entry.points)} poin`))));
        const more = result.data.length > 8 ? button(`Lihat semua ${number(result.data.length)} peserta${result.data.length < result.total ? ' teratas' : ''}`, () => {
            list.querySelectorAll('li').forEach(row => { row.hidden = false; });
            more.hidden = true;
        }, 'text') : null;
        more?.classList.add('leaderboard-more');
        return [self ? el('section', { class: 'leaderboard-summary', 'aria-label': 'Ranking kamu' },
            el('div', { class: 'leaderboard-summary-heading' }, icon('trophy'), el('h2', {}, `Poin ranking ${period === 'weekly' ? 'minggu' : 'bulan'} ini`), el('span', { title: range }, shortRange)),
            el('p', {}, el('strong', {}, number(self.points)), el('span', {}, self.rank === null ? 'poin · belum masuk peringkat' : `poin · peringkat #${number(self.rank)} dari ${number(result.total)}`))) : null,
            el('h2', { class: 'leaderboard-heading' }, 'Leaderboard'), tabs,
            result.data.length ? [el('div', { class: 'leaderboard-podium-card' },
                el('ol', { class: 'leaderboard-podium', 'aria-label': 'Peringkat teratas' }, result.data.slice(0, 3).map((entry, index) => el('li', { 'data-place': index + 1, 'data-rank': entry.rank, 'data-self': String(entry.is_self) },
                    avatar(entry.display_name), el('strong', {}, number(entry.rank)), el('span', {}, `${entry.display_name}${entry.is_self ? ' (kamu)' : ''}`), el('b', {}, `${number(entry.points)} poin`)))),
                el('p', {}, 'Peringkat dihitung dari poin partisipasi, bukan berat badan.')),
                result.data.length > 3 ? list : null, more,
            ] : empty('Belum ada peserta dengan nama publik, persetujuan, dan poin ranking pada periode ini.'),
            hashLink(self?.display_enabled && self.display_name ? 'Atur nama dan privasi leaderboard' : 'Aktifkan nama pada leaderboard', '/member/rewards', { ...Object.fromEntries(params), membership: selected.id, view: 'leaderboard-settings' })];
    }, signal);
    panel.classList.add(member ? 'member-leaderboard' : 'admin-leaderboard');
    return panel;
}

function leaderboardSettings(context) {
    const { api, signal, policies, params, selected, refresh } = context;
    const policy = policies.find(item => item.type === 'leaderboard_display');
    return [hashLink('Kembali ke Leaderboard', '/member/rewards', { ...Object.fromEntries(params), membership: selected.id, view: '' }),
        remotePanel(() => api.request('/member/profile', { signal }), ({ data }) => section('Nama pada leaderboard',
            el('p', {}, 'Pilih nama publik. Nama ini hanya tampil setelah kamu menyetujui penayangan di leaderboard.'),
            mutationForm({ api, path: '/member/profile', method: 'PATCH', signal,
                fields: [inputField('display_name', 'Nama tampilan', { value: data.display_name, required: false, maxlength: 255, autocomplete: 'nickname' })],
                body: values => ({ display_name: values.display_name.trim() || null }), label: 'Simpan nama tampilan', onSuccess: refresh })), signal),
        section('Persetujuan leaderboard', policy ? [externalLink('Baca kebijakan leaderboard', policy.url),
            mutationForm({ api, path: '/member/consents/leaderboard_display', method: policy.accepted ? 'DELETE' : 'POST', signal,
                fields: policy.accepted ? [] : [checkField('accepted', 'Saya menyetujui nama tampilan dan poin ranking ditampilkan pada leaderboard', { required: true })],
                body: () => policy.accepted ? undefined : { version: policy.version, accepted: true },
                label: policy.accepted ? 'Cabut persetujuan' : 'Aktifkan leaderboard',
                confirm: policy.accepted ? 'Cabut persetujuan penayangan nama pada leaderboard?' : null, onSuccess: refresh })]
            : empty('Kebijakan leaderboard belum tersedia. Hubungi pengelola.'))];
}

export function memberPoints(context) {
    if (context.params.get('view') === 'leaderboard-settings') return requireConsent(context, 'program_terms', () => leaderboardSettings(context));
    if (context.params.get('view') === 'ledger') return requireConsent(context, 'program_terms', () => [hashLink('Kembali ke Rewards','/member/rewards',{membership:context.selected.id}), walletPanel({...context,path:context.base,timezone:context.selected.program.timezone})]);
    return requireConsent(context, 'program_terms', () => [
        walletPanel({ ...context, path: context.base, timezone:context.selected.program.timezone }),
        leaderboardPanel({ ...context, path: context.base, routePath: '/member/rewards', key: 'membership' }),
        memberRewardSections(),
    ]);
}

const eventLabel = value => ({daily_checkin:'Daily check-in',onboarding:'Onboarding selesai',weekly_reflection:'Refleksi mingguan',healthy_habit_challenge:'Healthy habit challenge',instagram_story:'Misi Story',instagram_reels:'Misi Reels',tiktok:'Misi TikTok',instagram_reels_tiktok:'Misi Reels / TikTok',content_insights:'Content insights',mission_approved:'Misi disetujui',participation_reversal:'Pembalikan poin',admin_adjustment:'Koreksi admin'})[value] ?? value.replaceAll('_',' ');
