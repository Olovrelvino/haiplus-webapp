import { el, dataState, icon } from '../components/ui.js';
import { inputField, checkField, mutationForm, disclosure } from '../components/forms.js';
import { avatar } from '../layouts/shells.js';
import { section, facts, status, number, date, remotePanel, collection, hashLink, externalLink, downloadButton, empty } from '../components/data.js';

export const policyNames = { program_terms: 'Ketentuan program', progress_data: 'Pemrosesan tracker pribadi', leaderboard_display: 'Nama publik pada leaderboard' };

export function consentPanel(context) {
    const { api, policies, signal, refresh } = context;
    return section('Persetujuan data', policies.length ? policies.map((policy) => el('article', { class: 'policy-row stack' }, el('h3', {}, policyNames[policy.type] ?? policy.type),
        el('p', {}, `Versi ${policy.version} · ${policy.accepted ? 'Disetujui' : 'Belum disetujui'}`), externalLink('Baca kebijakan', policy.url),
        mutationForm({ api, path: `/member/consents/${policy.type}`, method: policy.accepted ? 'DELETE' : 'POST', signal,
            fields: policy.accepted ? [] : [checkField('accepted', 'Saya telah membaca dan menyetujui kebijakan ini', { required: true })],
            label: policy.accepted ? 'Cabut persetujuan' : 'Simpan persetujuan',
            body: () => policy.accepted ? undefined : { version: policy.version, accepted: true },
            confirm: policy.accepted ? `${policyNames[policy.type]} akan dicabut. ${policy.type === 'program_terms' ? 'Akses program akan dibatasi.' : policy.type === 'progress_data' ? 'Tracker tidak dapat dibuka sampai Anda menyetujui kembali.' : 'Nama Anda tidak tampil pada leaderboard.'} Data historis tidak otomatis dihapus. Lanjutkan?` : null,
            onSuccess: refresh,
        }),
    )) : dataState({ kind: 'error', title: 'Kebijakan belum tersedia', message: 'Hubungi Operational Admin untuk menyiapkan versi dan URL kebijakan.' }));
}

export function requireConsent(context, type, render) {
    if (!context.selected) return empty('Belum ada keikutsertaan pada halaman pilihan ini. Pilih halaman program lain bila tersedia.');
    if (!context.policies.some((policy) => policy.type === type && policy.accepted)) return consentPanel(context);
    return render();
}

export function homePage(context) {
    const { api, base, signal, selected, refresh } = context;
    if (selected && !context.policies.some((policy) => policy.type === 'program_terms' && policy.accepted)) {
        return [section('Program Anda', el('h3', {}, selected.program.name),
            facts([['Periode', `${date(selected.start_date)} – ${date(selected.end_date)}`], ['Status', status(selected.status)]]),
            el('p', {}, 'Anda berhasil masuk. Persetujuan ketentuan program diperlukan sebelum membuka check-in, misi, dan ringkasan poin.')), consentPanel(context)];
    }
    return requireConsent(context, 'program_terms', () => remotePanel(() => api.request(`${base}/home`, { signal }), ({ data }) => {
        const duration = selected.program.duration_days;
        const checked = data.checkin_dates.includes(data.today);
        const inPeriod = data.day !== null;
        const checkin = mutationForm({ api, path: `${base}/checkins`, signal, fields: [], body: () => ({}), label: 'Check-in hari ini', onSuccess: refresh });
        const start = new Date(`${data.today}T12:00:00Z`);
        start.setUTCDate(start.getUTCDate() - (start.getUTCDay() + 6) % 7);
        const calendar = el('ol', { class: 'week-calendar', 'aria-label': 'Check-in minggu ini' }, Array.from({ length: 7 }, (_, index) => {
            const day = new Date(start); day.setUTCDate(day.getUTCDate() + index);
            const iso = day.toISOString().slice(0, 10);
            const recorded = data.checkin_dates.includes(iso);
            const state = iso < data.start_date || iso > data.end_date ? 'Di luar periode' : recorded ? 'Check-in tersimpan' : iso > data.today ? 'Belum tiba' : iso === data.today ? 'Hari ini, belum check-in' : 'Terlewat';
            return el('li', { class: recorded ? 'checked-day' : '', 'aria-current': iso === data.today ? 'date' : null, 'aria-label': `${date(iso)}: ${state}` },
                el('span', {}, new Intl.DateTimeFormat('id-ID', { weekday: 'short', timeZone: 'UTC' }).format(day)), el('strong', {}, day.getUTCDate()), el('span', { 'aria-hidden': 'true' }, recorded ? '✓' : ''));
        }));
        return [
            el('section', { class: 'progress-panel stack' }, el('h2', {}, selected.program.name),
                el('p', { class: 'program-day' }, data.day === null ? 'Di luar periode program' : [el('strong', {}, `Day ${number(data.day)}`), el('span', {}, ` / ${number(duration)}`)]),
                el('p', { class: 'program-end' }, `Selesai ${date(data.end_date)}`),
                data.day === null ? null : el('div', { class: 'day-ring', style: `--progress:${Math.round(data.day / duration * 100)}%`, 'aria-hidden': 'true' }, el('strong', {}, `${Math.round(data.day / duration * 100)}%`), el('span', {}, 'selesai')),
                data.day === null ? null : el('progress', { class: 'sr-only', max: duration, value: data.day, 'aria-label': `Hari ${data.day} dari ${duration}` }),
                el('p', { class: 'streak-pill' }, icon('flame'), `${number(data.streak)} hari beruntun`)),
            section('Check-in hari ini', el('p', {}, `${date(data.today)} · ${data.timezone}`),
                checked ? el('p', { class: 'success-feedback', role: 'status' }, 'Check-in hari ini sudah tersimpan.') : inPeriod && data.status === 'active' ? checkin : el('p', {}, 'Check-in tersedia pada hari program aktif.')),
            section('Minggu ini', calendar, hashLink('Riwayat check-in', '/member/tracker', { membership: selected.id, tab: 'checkins' })),
            el('div', { class: 'home-stats' },
                el('section', { class: 'home-balance' }, icon('wallet'), el('p', { class: 'metric' }, number(data.wallet_balance)), el('p', {}, 'Saldo poin')),
                el('section', { class: 'home-ranking' }, icon('rewards'), hashLink('Lihat ranking', '/member/rewards', { membership: selected.id }), el('p', {}, 'Peringkat mingguan'))),
            section('Pintasan', el('div', { class: 'home-shortcuts' }, hashLink([icon('tracker'), el('strong', {}, 'Progress saya'), el('span', {}, 'Berat & foto')], '/member/tracker', { membership: selected.id }), hashLink([icon('people'), el('strong', {}, 'Catat aktivitas'), el('span', {}, 'Jalan, gym, dll.')], '/member/tracker', { membership: selected.id, tab: 'activities' }))),
            section('Misi terdekat', data.mission_reminders.length ? data.mission_reminders.map((mission) => el('article', { class: 'list-row stack' }, el('h3', {}, mission.title), status(mission.status), el('p', {}, `Tenggat ${date(mission.due_at, data.timezone, true)}`), hashLink('Lihat misi', '/member/missions', { membership: selected.id, assignment: mission.id }))) : empty('Tidak ada misi yang perlu dikirim saat ini.')),
        ];
    }, signal));
}

export function profilePage(context) {
    const { api, signal, selected, base, refresh } = context;
    const profile = remotePanel(() => api.request('/member/profile', { signal }), ({ data }, reloadProfile) => [
        el('header',{class:'profile-hero'},avatar(data.name,true),el('h2',{},data.name),el('p',{},data.display_name ? `Nama tampilan: ${data.display_name}` : 'Nama tampilan belum diatur'),selected ? status(selected.status) : null),
        section('Akun sosial',el('div',{class:'profile-social-row'},el('span',{class:'entry-icon'},icon('instagram')),el('div',{},el('h3',{},'Instagram'),el('p',{},data.instagram_handle || 'Belum ditambahkan'))),el('div',{class:'profile-social-row'},el('span',{class:'entry-icon'},icon('video')),el('div',{},el('h3',{},'TikTok'),el('p',{},data.tiktok_handle || 'Belum ditambahkan')))),
        disclosure('Edit profil',
        facts([['Email', data.email], ['Nomor HP', data.phone]]), el('p', {}, 'Nama tampilan hanya dipublikasikan setelah persetujuan leaderboard. Perubahan HP ditangani melalui proses operasional.'),
        mutationForm({ api, path: '/member/profile', method: 'PATCH', signal, label: 'Simpan profil', fields: [
            inputField('name', 'Nama lengkap', { value: data.name, maxlength: 255, autocomplete: 'name' }),
            inputField('display_name', 'Nama tampilan publik', { value: data.display_name, required: false, maxlength: 255 }),
            inputField('instagram_handle', 'Instagram', { value: data.instagram_handle, required: false, maxlength: 64, spellcheck: 'false' }),
            inputField('tiktok_handle', 'TikTok', { value: data.tiktok_handle, required: false, maxlength: 64, spellcheck: 'false' }),
        ], body: (values) => Object.fromEntries(Object.entries(values).map(([key, value]) => [key, value === '' ? null : value])), onSuccess: () => { window.dispatchEvent(new Event('hai:identity')); reloadProfile(); } }),
    )], signal);
    const agreements = selected && context.policies.some((policy) => policy.type === 'program_terms' && policy.accepted) ? section('Agreement', collection(api, `${base}/agreements`, (agreement, reload) => el('article', { class: 'list-row stack' },
        el('h3', {}, `Versi ${agreement.document_version}`), status(agreement.status),
        downloadButton(api, 'Unduh agreement', `/api${base}/agreements/${agreement.id}/download`, 'hai-agreement.pdf', signal),
        agreement.status === 'pending' ? mutationForm({ api, path: `${base}/agreements/${agreement.id}/acceptance`, signal, fields: [checkField('accepted', 'Saya menerima agreement versi ini', { required: true })], body: () => ({ accepted: true, document_version: agreement.document_version }), label: 'Terima agreement', onSuccess: reload }) : null,
    ), { signal, page: context.params.get('agreement_page') ?? 1, pageKey: 'agreement_page' })) : null;
    return [profile, section('Kerja sama',selected ? disclosure('Periode program', facts([['Program', selected.program.name], ['Mulai', date(selected.start_date)], ['Selesai', date(selected.end_date)], ['Status', status(selected.status)]])) : empty('Tidak ada program pada halaman pilihan ini.'), agreements ? disclosure('Agreement',agreements) : null),
        section('Pengaturan',disclosure('Privasi & persetujuan',consentPanel(context)),selected ? disclosure('Hak data pribadi',privacyPanel(context)) : null)].filter(Boolean);
}

function privacyPanel({ api, base, signal, params }) {
    return section('Hak data pribadi', el('p', {}, 'Ekspor data Anda atau ajukan penghapusan tracker. Ledger, audit dan agreement tetap disimpan sesuai ketentuan. Penghapusan tracker diproses maintenance.'),
        mutationForm({ api, path: `${base}/privacy-requests`, signal, idempotent: true, fields: [inputField('type', 'Jenis permintaan', { options: [['export', 'Ekspor data pribadi'], ['delete_tracker', 'Hapus seluruh tracker']] })], label: 'Ajukan permintaan',
            confirm: (values) => values.type === 'delete_tracker' ? 'Seluruh catatan berat, aktivitas dan foto tracker pada program ini akan dihapus. Tindakan tidak dapat dibatalkan setelah diproses. Ajukan penghapusan?' : 'Buat arsip ekspor data pribadi program ini?',
            onSuccess: () => window.dispatchEvent(new Event('hai:refresh')) }),
        collection(api, `${base}/privacy-requests`, (entry) => el('article', { class: 'list-row stack' }, el('h3', {}, entry.type === 'export' ? 'Ekspor data' : 'Penghapusan tracker'), status(entry.status), el('p', {}, date(entry.created_at)),
            entry.type === 'export' && entry.status === 'completed' ? downloadButton(api, 'Unduh data pribadi', `/api${base}/privacy-requests/${entry.id}/export`, 'hai-personal-data.json', signal) : null),
        { signal, page: params.get('privacy_page') ?? 1, pageKey: 'privacy_page' }),
    );
}
