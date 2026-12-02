import { el, button, icon } from '../components/ui.js';
import { inputField, mutationForm, disclosure } from '../components/forms.js';
import { section, facts, date, number, remotePanel, collection, hashLink, downloadButton, privateImage, table } from '../components/data.js';
import { requireConsent } from './member.js';

const kinds = [['weights', 'Berat badan'], ['activities', 'Aktivitas'], ['photos', 'Foto privat'], ['checkins', 'Check-in']];
const activityTypes = [['walking', 'Jalan kaki'], ['gym', 'Gym'], ['cycling', 'Bersepeda'], ['other', 'Lainnya']];
const angles = [['front', 'Depan'], ['side', 'Samping']];

function trackerFields(kind, entry = {}, creating = false) {
    if (kind === 'weights') return [inputField('measured_on', 'Tanggal pengukuran', { type: 'date', value: entry.measured_on }), inputField('weight_kg', 'Berat (kg)', { type: 'number', value: entry.weight_kg, min: '0.01', max: '9999.99', step: '0.01', inputmode: 'decimal' })];
    if (kind === 'activities') return [inputField('activity_date', 'Tanggal aktivitas', { type: 'date', value: entry.activity_date }), inputField('activity_type', 'Jenis aktivitas', { options: activityTypes, value: entry.activity_type }), inputField('duration_minutes', 'Durasi (menit, opsional)', { type: 'number', value: entry.duration_minutes, required: false, min: 1, max: 65535, step: 1 }), inputField('notes', 'Catatan (opsional)', { type: 'textarea', value: entry.notes, required: false, maxlength: 65535 })];
    return [inputField('captured_on', 'Tanggal foto', { type: 'date', value: entry.captured_on }), inputField('angle', 'Sudut foto', { options: angles, value: entry.angle }), ...(creating ? [inputField('photo', 'Foto privat', { type: 'file', accept: 'image/*', help: 'Foto opsional untuk program. Jenis dan ukuran yang diizinkan diperiksa oleh server; error unggah akan tampil di sini.' })] : [])];
}

function trackerBody(values) {
    const data = { ...values };
    if ('weight_kg' in data) data.weight_kg = Number(data.weight_kg);
    if ('duration_minutes' in data) data.duration_minutes = data.duration_minutes === '' ? null : Number(data.duration_minutes);
    if ('notes' in data && data.notes === '') data.notes = null;
    return data;
}

function trend(entries) {
    const sorted = [...entries].reverse();
    if (sorted.length < 2) return el('p', {}, 'Grafik tampil setelah ada minimal dua pengukuran pada halaman ini.');
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('viewBox', '0 0 360 160'); svg.setAttribute('class', 'weight-chart'); svg.setAttribute('role', 'img'); svg.setAttribute('aria-label', 'Tren berat pada halaman riwayat ini. Nilai lengkap tersedia pada daftar pengukuran.');
    const low = Math.min(...sorted.map((entry) => entry.weight_kg));
    const high = Math.max(...sorted.map((entry) => entry.weight_kg));
    for (let index = 0; index < 4; index++) {
        const y = 16 + index * 42;
        const grid = document.createElementNS(svg.namespaceURI, 'line');
        grid.setAttribute('x1', '28'); grid.setAttribute('x2', '344'); grid.setAttribute('y1', y); grid.setAttribute('y2', y); grid.setAttribute('class', 'chart-grid');
        const label = document.createElementNS(svg.namespaceURI, 'text');
        label.setAttribute('x', '0'); label.setAttribute('y', y + 4); label.textContent = number(high - (high - low) * index / 3);
        svg.append(grid, label);
    }
    const line = document.createElementNS(svg.namespaceURI, 'polyline');
    line.setAttribute('points', sorted.map((entry, index) => `${28 + index / (sorted.length - 1) * 316},${high === low ? 80 : 142 - (entry.weight_kg - low) / (high - low) * 126}`).join(' '));
    svg.append(line);
    sorted.forEach((entry, index) => {
        const dot = document.createElementNS(svg.namespaceURI, 'circle');
        dot.setAttribute('cx', 28 + index / (sorted.length - 1) * 316); dot.setAttribute('cy', high === low ? 80 : 142 - (entry.weight_kg - low) / (high - low) * 126); dot.setAttribute('r', '3'); svg.append(dot);
    });
    return el('figure', { class: 'stack' }, svg, el('figcaption', {}, `${date(sorted[0].measured_on)} – ${date(sorted.at(-1).measured_on)} · ${number(low)}–${number(high)} kg. Tidak digunakan untuk penilaian atau poin.`));
}

export function trackerPage(context) {
    const { api, base, signal, params, selected, refresh } = context;
    const tab = kinds.some(([kind]) => kind === params.get('tab')) ? params.get('tab') : 'weights';
    return requireConsent(context, 'program_terms', () => [
        el('nav', { class: 'tabs tracker-tabs', 'aria-label': 'Jenis tracker' }, ['activities', 'weights', 'photos'].map((kind) => { const link = hashLink(({ weights: 'Berat', photos: 'Foto', activities: 'Aktivitas' })[kind], '/member/tracker', { membership: selected.id, program_page: params.get('program_page'), tab: kind }); if (kind === tab) link.setAttribute('aria-current', 'page'); return link; })),
        tab === 'checkins' ? hashLink('Kembali ke aktivitas', '/member/tracker', { membership: selected.id, tab: 'activities' }) : null,
        tab === 'checkins' ? remotePanel(() => api.request(`${base}/home`, { signal }), ({ data }) => section('Riwayat check-in', table(['Tanggal', 'Status'], data.checkin_dates.map((day) => [date(day), 'Tersimpan']))), signal)
            : requireConsent(context, 'progress_data', () => [
                tab === 'photos' ? el('p', { class: 'privacy-note' }, 'Foto bersifat opsional dan privat. Tidak tampil di leaderboard, profil publik, atau panel admin.') : null,
                tab === 'activities' && selected.status === 'active' ? section('Catat aktivitas', el('p', {}, 'Tidak wajib untuk check-in dan tidak menambah poin.'), el('div', { class: 'activity-choices' }, activityTypes.map(([value, label]) => button([icon(({walking:'walking',gym:'gym',cycling:'cycling',other:'spark'})[value]), el('span', {}, label)], (event) => {
                    const details = event.currentTarget.closest('.async-panel').querySelector('.tracker-create');
                    chooseTracker(details, 'activity_type', value);
                }, 'secondary')))) : null,
                selected.status === 'active' ? tab !== 'weights' ? createTracker(context, tab) : null : el('p', {}, 'Penambahan catatan tersedia selama program aktif. Riwayat dapat dikoreksi atau dihapus.'),
                tab === 'weights' ? remotePanel(() => api.request(`${base}/weights?page=${params.get('page') ?? 1}`, { signal }), (result) => [
                    section(Number(params.get('page') ?? 1) === 1 ? 'Catatan terakhir' : 'Catatan pada halaman ini', result.data.length ? [el('p', {class:'metric'}, `${number(result.data[0].weight_kg)} kg`), el('p', {}, date(result.data[0].measured_on))] : el('p', {}, 'Belum ada pengukuran.'), selected.status === 'active' ? createTracker(context, tab) : null),
                    section('Grafik pribadi', trend(result.data)),
                    el('p', {class:'privacy-note'}, 'Grafik ini hanya catatan pribadi. Berat badan tidak memengaruhi poin atau peringkat.'),
                ], signal) : null,
                tab === 'photos' && selected.status === 'active' ? section('Tambah foto progres', el('div', {class:'photo-choices'}, angles.map(([value,label]) => button([icon('camera'), el('span',{}, label)], event => chooseTracker(event.currentTarget.closest('.async-panel').querySelector('.tracker-create'), 'angle', value), 'secondary')))) : null,
                section(tab === 'weights' ? 'Riwayat' : tab === 'photos' ? 'Galeri saya' : 'Riwayat aktivitas', collection(api, `${base}/${tab}`, (entry) => trackerEntry(context, tab, entry),
                    { signal, page: params.get('page') ?? 1 })),
                tab === 'activities' ? remotePanel(() => api.request(`${base}/home`, {signal}), ({data}) => checkinCalendar(data), signal) : null,
            ]),
    ]);
}

function chooseTracker(details, name, value) {
    const choose = () => { const input = details.querySelector(`[name=${name}]`); if (input) { input.value = value; input.focus(); } };
    if (details.open) choose();
    else { details.addEventListener('toggle', choose, { once: true }); details.open = true; }
}

function createTracker(context, tab) {
    const { api, base, signal, refresh } = context;
    const create = disclosure(`Tambah ${kinds.find(([kind]) => kind === tab)[1].toLowerCase()}`, mutationForm({ api, path: `${base}/${tab}`, signal, fields: trackerFields(tab, {}, true), label: 'Simpan catatan', body: trackerBody, multipart: tab === 'photos', onSuccess: refresh }));
    create.classList.add('tracker-create');
    create.classList.add(`tracker-create--${tab}`);
    if (tab === 'weights') {
        const summary = create.querySelector('summary');
        summary.setAttribute('aria-label', summary.textContent);
        summary.replaceChildren('+ Tambah');
    }
    return create;
}

function checkinCalendar(data) {
    const today = new Date(`${data.today}T12:00:00Z`);
    const first = new Date(Date.UTC(today.getUTCFullYear(), today.getUTCMonth(), 1, 12));
    const count = new Date(Date.UTC(today.getUTCFullYear(), today.getUTCMonth() + 1, 0)).getUTCDate();
    const offset = (first.getUTCDay() + 6) % 7;
    return section('Riwayat check-in', el('p', {}, new Intl.DateTimeFormat('id-ID', {month:'long', year:'numeric', timeZone:'UTC'}).format(today)),
        el('ol', {class:'checkin-calendar', 'aria-label':'Kalender check-in bulan ini'},
            ['S','S','R','K','J','S','M'].map(day => el('li', {class:'calendar-weekday', 'aria-hidden':'true'}, day)),
            Array.from({length:offset}, () => el('li', {'aria-hidden':'true'})),
            Array.from({length:count}, (_, index) => {
                const iso = `${data.today.slice(0,7)}-${String(index + 1).padStart(2,'0')}`;
                const checked = data.checkin_dates.includes(iso);
                return el('li', {class:checked ? 'calendar-checked' : '', 'aria-current':iso === data.today ? 'date' : null, 'aria-label':`${date(iso)}: ${checked ? 'Check-in tersimpan' : 'Tidak ada check-in'}`}, index + 1);
            })), el('p', {class:'calendar-caption'}, '● Check-in tersimpan · garis putus-putus: hari ini'));
}

function trackerEntry({api, base, signal, refresh}, tab, entry) {
    const actions = disclosure('Kelola catatan',
                    el('h3', {}, date(entry.measured_on ?? entry.activity_date ?? entry.captured_on)),
                    tab === 'activities' && entry.notes ? el('p', {}, entry.notes) : null,
                    tab === 'photos' ? [privateImage(api, entry.download_url, `Lihat foto ${entry.angle === 'front' ? 'depan' : 'samping'}`, signal), downloadButton(api, 'Unduh foto privat', entry.download_url, 'hai-progress-photo', signal)] : null,
                    disclosure('Koreksi catatan', mutationForm({ api, path: `${base}/${tab}/${entry.id}`, method: 'PATCH', signal, fields: trackerFields(tab, entry), body: trackerBody, label: 'Simpan koreksi', onSuccess: refresh })),
                    mutationForm({ api, path: `${base}/${tab}/${entry.id}`, method: 'DELETE', signal, body: () => undefined, label: 'Hapus catatan', confirm: 'Catatan ini akan dihapus permanen. Hapus catatan?', onSuccess: refresh }),
                );
    return el('article', { class: `tracker-entry tracker-entry--${tab}` },
        tab === 'activities' ? el('span', {class:'entry-icon'}, icon(({walking:'walking',gym:'gym',cycling:'cycling',other:'spark'})[entry.activity_type] ?? 'tracker')) : null,
        el('div', {class:'entry-heading'}, el('h3', {}, tab === 'activities' ? activityTypes.find(([type]) => type === entry.activity_type)?.[1] ?? entry.activity_type : date(entry.measured_on ?? entry.captured_on)),
            tab === 'activities' ? el('p', {}, date(entry.activity_date)) : null),
        el('strong', {class:'entry-value'}, tab === 'weights' ? `${number(entry.weight_kg)} kg` : tab === 'activities' ? entry.duration_minutes ? `${number(entry.duration_minutes)} menit` : '—' : angles.find(([angle]) => angle === entry.angle)?.[1] ?? entry.angle),
        actions);
}
