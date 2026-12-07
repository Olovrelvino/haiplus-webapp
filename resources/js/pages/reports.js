import { el, icon } from '../components/ui.js';
import { inputField } from '../components/forms.js';
import { section, table, number, date, status, remotePanel, downloadButton } from '../components/data.js';
import { navigate } from '../routing/history.js';

const contentName = value => ({ story: 'Instagram Story', instagram_story: 'Instagram Story', reels: 'Instagram Reels', instagram_reels: 'Instagram Reels', tiktok: 'TikTok', instagram_reels_tiktok: 'Reels / TikTok (historis)' })[value] ?? value.replaceAll('_', ' ');

export function reportView(params) {
    return params.has('member') || params.get('view') === 'participation' ? 'participation' : 'analytics';
}

export function reportAnalytics({ api, selected, signal, params }) {
    const range = ['7', '30', 'custom'].includes(params.get('range')) ? params.get('range') : '7';
    const filters = new URLSearchParams({ range, ...(range === 'custom' ? { from: params.get('from') ?? '', to: params.get('to') ?? '' } : {}) });
    const base = `/admin/programs/${selected.id}/participation`;
    const period = inputField('range', 'Periode analytics', { value: range, leadingIcon: 'calendar', options: [['7', '7 hari terakhir'], ['30', '30 hari terakhir'], ['custom', 'Custom range']] });
    const today = new Intl.DateTimeFormat('sv-SE', { timeZone: 'Asia/Jakarta' }).format(new Date());
    const from = inputField('from', 'Dari tanggal', { type: 'date', value: params.get('from') ?? '', max: today });
    const to = inputField('to', 'Sampai tanggal', { type: 'date', value: params.get('to') ?? '', max: today });
    const validateRange = () => {
        to.input.min = from.input.value;
        to.input.setCustomValidity(Date.parse(to.input.value) - Date.parse(from.input.value) > 365 * 86400000 ? 'Rentang analytics maksimal 366 hari.' : '');
    };
    from.input.addEventListener('input', validateRange);
    to.input.addEventListener('input', validateRange);
    const sync = () => {
        for (const field of [from, to]) {
            field.node.hidden = period.input.value !== 'custom';
            field.input.disabled = field.node.hidden;
        }
    };
    period.input.addEventListener('change', sync);
    sync();
    validateRange();
    const form = el('form', { class: 'reports-date-filter', onSubmit: event => {
        event.preventDefault();
        if (!form.reportValidity()) return;
        const next = new URLSearchParams(params);
        next.set('range', period.input.value);
        for (const field of [from, to]) period.input.value === 'custom' ? next.set(field.name, field.input.value) : next.delete(field.name);
        navigate(`/admin/reports?${next}`);
    } }, period.node, from.node, to.node, el('button', { type: 'submit', class: 'button button--secondary' }, 'Terapkan'));
    const exportControl = downloadButton(api, [icon('file-download'), 'Export CSV Analytics'], `/api${base}/export?scope=analytics&${filters}`, 'hai-reports-analytics.csv', signal);
    exportControl.classList.add('participation-export');
    const analytics = remotePanel(() => api.request(`${base}?only=analytics&${filters}`, { signal }), ({ data }) => {
        const summary = data.summary;
        const percent = value => value == null ? '—' : `${number(value)}%`;
        const cards = [
            ['Total Member KOL', number(summary.total_members), 'people'],
            ['Check-in Compliance', percent(summary.checkin_compliance), 'calendar'],
            ['Mission Completion Rate', percent(summary.mission_completion_rate), 'missions'],
            ['Total Points Issued', number(summary.total_points_issued), 'wallet'],
        ];
        const maximum = Math.max(1, ...data.checkin_trend.map(day => day.checkins));
        const trend = el('ol', { class: 'checkin-trend reports-trend', style: `--report-days:${data.checkin_trend.length}`, 'aria-label': 'Jumlah check-in harian, geser untuk melihat tanggal lainnya', tabindex: '0' }, data.checkin_trend.map(day => {
            const label = `${date(day.date)}: ${number(day.checkins)} check-in`;
            return el('li', { title: label }, el('strong', {}, number(day.checkins)),
                el('div', { class: 'trend-bar', role: 'img', 'aria-label': label }, el('span', { style: `height:${day.checkins / maximum * 100}%` })),
                el('span', {}, new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', timeZone: 'UTC' }).format(new Date(`${day.date}T12:00:00Z`))));
        }));
        return [el('p', { class: 'admin-scope' }, `${date(data.from)} – ${date(data.to)} · WIB · histori Deleted disertakan secara anonim`),
            el('div', { class: 'admin-kpis reports-kpis' }, cards.map(([label, value, glyph]) => el('section', { class: 'panel admin-kpi' }, icon(glyph), el('h2', {}, label), el('strong', { class: 'metric' }, value)))),
            el('p', { class: 'reports-definitions' }, `Total Member mencakup seluruh peserta program. Compliance: ${number(summary.valid_checkins)}/${number(summary.eligible_days)} hari kalender eligible sejak aktivasi, sampai hari ini/akhir program/penghapusan. Suspensi tidak mengulang periode program. Mission completion: ${number(summary.approved_assignments)}/${number(summary.total_assignments)} assignment yang diberikan dalam rentang. Kredit poin tidak termasuk debit, refund, atau kredit yang dibalik. — berarti belum ada denominator.`),
            el('div', { class: 'reports-analytics-grid' },
                section('Tren Check-in Harian', trend),
                section('Performa Misi', el('p', { class: 'admin-scope' }, '10 misi dengan assignment terbanyak dalam rentang; status Approved saat ini.'), table(['Nama Misi', 'Approved / Assignment'], data.mission_performance.map(mission => [mission.title, `${number(mission.approved)}/${number(mission.assigned)}`]))),
                section('Distribusi Jenis Konten', table(['Tipe Konten', 'Misi Unik', 'Assignment'], data.content_types.map(item => [contentName(item.type), number(item.missions), number(item.assignments)]))),
                section('Status Submission', el('p', { class: 'admin-scope' }, 'Status versi terakhir yang dikirim dalam rentang, dihitung sekali per assignment.'), table(['Status', 'Assignment'], data.submission_statuses.map(item => [status(item.status), number(item.total)]))))];
    }, signal);
    return el('div', { class: 'reports-analytics stack' }, el('div', { class: 'participation-header' }, el('h2', {}, 'Analytic Programs'), exportControl), form, analytics);
}
