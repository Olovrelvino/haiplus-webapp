import { el, icon } from '../components/ui.js';
import { avatar } from '../layouts/shells.js';
import { inputField, mutationForm, reasonField, disclosure } from '../components/forms.js';
import { section, status, number, date, remotePanel, hashLink, table, empty } from '../components/data.js';
import { requireConsent } from './member.js';

export function walletPanel({ api, path, signal, params, admin = false, timezone = 'UTC' }) {
    return remotePanel(() => api.request(`${path}/wallet?page=${params.get('ledger_page') ?? 1}`, { signal }), (wallet, refresh) => {
        const paging = el('nav', { class: 'state-actions', 'aria-label': 'Halaman ledger' });
        for (const [url, label] of [[wallet.transactions.prev_page_url, 'Poin sebelumnya'], [wallet.transactions.next_page_url, 'Poin berikutnya']]) {
            if (url) paging.append(hashLink(label, location.hash.slice(1).split('?')[0], { ...Object.fromEntries(params), ledger_page: new URL(url, location.origin).searchParams.get('page') }));
        }
        if (!admin) {
            const ledger = params.get('view') === 'ledger';
            return [el('section', {class: ledger ? 'panel stack ledger-balance' : 'wallet-card stack'},
                el('p', {class:'wallet-label'},icon('wallet'),'Saldo poin'), el('p', {class:'wallet-value'},number(wallet.balance),el('span',{},' poin')),
                ledger ? null : hashLink('Riwayat ›','/member/rewards',{...Object.fromEntries(params),view:'ledger'}),
                el('p',{},'Saldo wallet berbeda dari skor leaderboard.')),
                ledger ? [el('div',{class:'ledger-list'}, wallet.transactions.data.length ? wallet.transactions.data.map(entry => el('article',{class:'ledger-entry'},
                    el('span',{class:'entry-icon'},icon(entry.points_delta < 0 ? 'alert' : 'wallet')),
                    el('div',{},el('h2',{},eventLabel(entry.event_type)),el('p',{},date(entry.created_at,timezone,true))),
                    el('div',{class:`ledger-delta${entry.points_delta < 0 ? ' ledger-delta--negative' : ''}`},el('strong',{},`${entry.points_delta > 0 ? '+' : ''}${number(entry.points_delta)}`),el('span',{class:'status'},entry.ranking_eligible ? 'Ranking' : 'Non-ranking')))) : empty()), paging] : null];
        }
        return section('Wallet dan ledger', el('p', { class: 'metric' }, `${number(wallet.balance)} poin`), el('p', {}, 'Saldo wallet berbeda dari skor leaderboard. Transaksi historis mempertahankan snapshot aturan saat kredit diberikan.'),
            table(['Tanggal', 'Event', 'Poin', 'Ranking', ...(admin ? ['Koreksi'] : [])], wallet.transactions.data.map((entry) => [
                date(entry.created_at, timezone, true), entry.event_type, number(entry.points_delta), entry.ranking_eligible ? 'Eligible' : 'Tidak',
                ...(admin ? [entry.points_delta > 0 ? disclosure('Pembalikan kredit', mutationForm({ api, path: `${path}/point-transactions/${entry.id}/reversal`, signal, fields: [reasonField()], label: 'Balikkan kredit sumber', confirm: 'Buat transaksi pembalik kredit ini? Saldo dan ranking periode asal dapat turun. Saldo dapat menjadi negatif.', onSuccess: refresh })) : '—'] : []),
            ])), paging,
            admin ? disclosure('Adjustment non-ranking', mutationForm({ api, path: `${path}/point-adjustments`, signal, idempotent: true, fields: [inputField('points_delta', 'Perubahan poin (+ atau −)', { type: 'number', min: -2147483647, max: 2147483647, step: 1 }), reasonField()],
                body: (values) => { if (!Number(values.points_delta)) throw new Error('Perubahan poin tidak boleh nol.'); return { ...values, points_delta: Number(values.points_delta) }; }, label: 'Simpan adjustment', confirm: 'Tambahkan koreksi saldo non-ranking dengan alasan ini?', onSuccess: refresh })) : null,
        );
    }, signal);
}

export function leaderboardPanel({ api, path, signal, params, routePath, key, selected }) {
    const member = key === 'membership';
    const period = params.get('period') === 'monthly' ? 'monthly' : 'weekly';
    return section('Leaderboard', el('nav', { class: 'tabs', 'aria-label': 'Periode ranking' }, [['weekly', 'Mingguan'], ['monthly', 'Bulanan']].map(([value, label]) => {
        const link = hashLink(label, routePath, { ...Object.fromEntries(params), [key]: selected.id, period: value });
        if (period === value) link.setAttribute('aria-current', 'page');
        return link;
    })), remotePanel(() => api.request(`${path}/leaderboard?period=${period}`, { signal }), (result) => [
        el('p', {}, `${date(result.starts_on)} – ${date(result.ends_on)} · Hanya nama tampilan yang telah disetujui dan poin ranking yang memenuhi syarat.`),
        member ? result.data.length ? [
            el('ol',{class:'leaderboard-podium','aria-label':'Peringkat teratas'}, result.data.slice(0,3).map(entry => el('li',{'data-rank':entry.rank},avatar(entry.display_name),el('strong',{},`#${number(entry.rank)}`),el('span',{},entry.display_name),el('b',{},`${number(entry.points)} poin`)))),
            result.data.length > 3 ? el('ol',{class:'leaderboard-list','aria-label':'Peringkat berikutnya'},result.data.slice(3).map(entry => el('li',{},el('span',{},number(entry.rank)),avatar(entry.display_name),el('strong',{},entry.display_name),el('b',{},`${number(entry.points)} poin`)))) : null,
        ] : empty('Belum ada data ranking pada periode ini.') : table(['Peringkat', 'Nama tampilan', 'Poin ranking'], result.data.map((entry) => [number(entry.rank), entry.display_name, number(entry.points)])),
    ], signal));
}

export function memberPoints(context) {
    if (context.params.get('view') === 'ledger') return requireConsent(context, 'program_terms', () => [hashLink('Kembali ke Rewards','/member/rewards',{membership:context.selected.id}), walletPanel({...context,path:context.base,timezone:context.selected.program.timezone})]);
    return requireConsent(context, 'program_terms', () => [
        walletPanel({ ...context, path: context.base, timezone: context.selected.program.timezone }),
        leaderboardPanel({ ...context, path: context.base, routePath: '/member/rewards', key: 'membership' }),
    ]);
}

const eventLabel = value => ({daily_checkin:'Daily check-in',onboarding:'Onboarding selesai',weekly_reflection:'Refleksi mingguan',healthy_habit_challenge:'Healthy habit challenge',instagram_story:'Misi Story',instagram_reels_tiktok:'Misi Reels / TikTok',content_insights:'Content insights',mission_approved:'Misi disetujui',participation_reversal:'Pembalikan poin',admin_adjustment:'Koreksi admin'})[value] ?? value.replaceAll('_',' ');
