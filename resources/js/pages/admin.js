import { el, button, icon, dataState } from '../components/ui.js';
import { inputField, checkField, mutationForm, reasonField, disclosure } from '../components/forms.js';
import { section, facts, status, number, date, remotePanel, collection, hashLink, downloadButton, table, uuidPattern, empty } from '../components/data.js';
import { missionDetail } from './missions.js';
import { walletPanel, leaderboardPanel } from './points.js';

const eventTypes = ['onboarding', 'daily_checkin', 'weekly_reflection', 'healthy_habit_challenge', 'instagram_story', 'instagram_reels_tiktok', 'content_insights'];
const missionTypes = eventTypes.filter((type) => !['onboarding', 'daily_checkin'].includes(type));
const transitions = { invited: ['approved', 'rejected'], approved: ['suspended', 'rejected'], active: ['suspended', 'completed'], suspended: ['active', 'rejected'] };

function enrollmentForm(context, userId = '') {
    const { api, selected, signal, refresh } = context;
    return mutationForm({ api, path: '/admin/program-members', signal, label: 'Buat enrollment', fields: [
        inputField('user_id', 'ID publik akun Member', { value: userId, pattern: uuidPattern.source }),
        inputField('start_date', 'Tanggal mulai', { type: 'date' }), inputField('end_date', 'Tanggal selesai', { type: 'date', help: `Periode harus sesuai durasi ${selected.duration_days} hari program ${selected.name}.` }),
    ], body: (values) => ({ ...values, program_id: selected.id }), onSuccess: refresh });
}

function intake(context) {
    const { api, selected, signal } = context;
    const next = el('div', { class: 'stack', 'aria-live': 'polite' });
    const node = disclosure('Intake akun Member baru', el('p', {}, 'Akun baru inactive. Lanjutkan enrollment, approval, unggah agreement bila ada, lalu buat invitation untuk dikirim manual.'),
        mutationForm({ api, path: '/admin/member-accounts', signal, label: 'Buat akun inactive', fields: [
            inputField('name', 'Nama lengkap', { maxlength: 255 }), inputField('email', 'Email', { type: 'email', maxlength: 255, spellcheck: 'false' }), inputField('phone', 'Nomor HP', { type: 'tel', maxlength: 32, help: 'Nomor unik untuk intake; normalisasi tidak berarti verifikasi HP.' }),
        ], onSuccess: ({ data }, form) => {
            form.querySelector('[type=submit]').dataset.committed = 'true';
            next.replaceChildren(section('Lanjutkan enrollment', facts([['Akun', data.name], ['ID publik akun', data.id]]), el('p', {}, `Simpan ID publik ini bila enrollment belum selesai. Program tujuan: ${selected.name}.`), enrollmentForm(context, data.id)));
        } }), next,
    );
    const summary = node.querySelector('summary');
    summary.setAttribute('aria-label','Intake akun Member baru'); summary.textContent = 'Undang KOL';
    return node;
}

function invitationForm(context, member) {
    const { api, signal } = context;
    const output = el('div', { class: 'stack', 'aria-live': 'polite' });
    return disclosure('Invitation manual',
        el('p', {}, 'Link hanya diberikan sekali. Undangan baru mencabut semua undangan dan grant lama akun. Kirim hanya kepada penerima yang benar melalui proses operasional terpercaya.'),
        mutationForm({ api, path: `/admin/program-members/${member.id}/invitations`, signal, fields: [reasonField()], label: 'Terbitkan invitation baru', confirm: 'Terbitkan undangan baru dan cabut seluruh undangan/grant sebelumnya untuk akun ini?',
            onSuccess: ({ data }) => {
                const field = inputField('invitation_url', 'Link invitation (sekali tampil)', { type: 'textarea', value: data.invitation_url, readonly: true, required: false });
                const copied = el('p', { role: 'status' });
                output.replaceChildren(field.node, el('p', {}, `Status ${data.status} · Kedaluwarsa ${date(data.expires_at, member.program.timezone, true)}`),
                    button('Salin link untuk pengiriman manual', async () => { try { await navigator.clipboard.writeText(field.input.value); copied.textContent = 'Link disalin. Kirim hanya ke penerima undangan.'; } catch { field.input.focus(); field.input.select(); copied.textContent = 'Salin link yang dipilih secara manual.'; } }, 'secondary'),
                    button('Sembunyikan link', () => output.replaceChildren(), 'secondary'), copied);
            } }), output,
        mutationForm({ api, path: `/admin/program-members/${member.id}/invitations`, method: 'DELETE', signal, fields: [reasonField()], label: 'Cabut invitation outstanding', confirm: 'Cabut seluruh invitation outstanding dan grant aktivasi akun ini?', onSuccess: () => output.replaceChildren(el('p', { role: 'status' }, 'Invitation dan grant outstanding dicabut.')) }),
    );
}

function memberOperations(context, member, reload) {
    const { api, signal, params } = context;
    const base = `/admin/program-members/${member.id}`;
    return el('div', { class: 'stack' }, facts([['ID enrollment', member.id], ['ID akun', member.user_id], ['Program', member.program.name], ['Periode', `${date(member.start_date)} – ${date(member.end_date)}`]]),
        disclosure('Koreksi akun', mutationForm({ api, path: `/admin/member-accounts/${member.user_id}`, method: 'PATCH', signal, fields: [inputField('name', 'Nama lengkap', { value: member.user.name, maxlength: 255 }), inputField('phone', 'HP intake baru (opsional)', { type: 'tel', required: false, maxlength: 32, help: 'Hanya sebelum onboarding/verifikasi. Mengubah HP mencabut invitation dan grant lama.' }), reasonField()],
            body: ({ phone, ...values }) => ({ ...values, ...(phone ? { phone } : {}) }), label: 'Simpan koreksi akun', confirm: 'Simpan koreksi akun? Bila HP diubah, invitation dan grant lama dicabut.', onSuccess: reload })),
        ['invited', 'approved'].includes(member.status) ? disclosure('Edit periode sebelum joined', mutationForm({ api, path: base, method: 'PATCH', signal, fields: [inputField('start_date', 'Tanggal mulai', { type: 'date', value: member.start_date }), inputField('end_date', 'Tanggal selesai', { type: 'date', value: member.end_date }), reasonField()], label: 'Simpan periode', onSuccess: reload })) : null,
        member.status === 'invited' ? mutationForm({ api, path: `${base}/approval`, method: 'PATCH', signal, fields: [reasonField()], label: 'Approve enrollment', confirm: 'Setujui enrollment ini? Akun inactive tetap perlu menyelesaikan invitation.', onSuccess: reload }) : null,
        member.status === 'approved' ? invitationForm(context, member) : null,
        member.status === 'approved' ? disclosure('Enrollment untuk akun yang sudah aktif', el('p', {}, 'Gunakan hanya untuk akun yang sudah active. Akun inactive harus menyelesaikan invitation; tindakan ini tidak mengaktifkan credential atau memberikan bonus onboarding.'), mutationForm({ api, path: `${base}/activation`, method: 'PATCH', signal, fields: [reasonField()], label: 'Aktifkan enrollment akun aktif', confirm: 'Aktifkan enrollment untuk akun yang sudah active?', onSuccess: reload })) : null,
        transitions[member.status]?.length ? disclosure('Ubah status kerja sama', mutationForm({ api, path: `${base}/transitions`, signal, fields: [inputField('status', 'Status tujuan', { options: transitions[member.status].map((value) => [value, value]) }), reasonField()], label: 'Simpan status', confirm: 'Ubah status kerja sama? Akses Member mengikuti status baru; completed/rejected adalah terminal. Server memeriksa persyaratan transisi.', onSuccess: reload })) : null,
        disclosure('Unggah agreement', mutationForm({ api, path: `${base}/agreements`, signal, multipart: true, fields: [inputField('document', 'Dokumen agreement PDF', { type: 'file', accept: 'application/pdf', help: 'PDF maksimal 5 MB. Versi pending sebelumnya menjadi superseded.' }), inputField('document_version', 'Versi dokumen', { maxlength: 64 }), reasonField()], label: 'Unggah agreement', confirm: 'Unggah versi ini dan supersede agreement pending sebelumnya?', onSuccess: () => {} })),
        hashLink('Lihat wallet dan koreksi', '/admin/points', { ...Object.fromEntries(params), member: member.id }),
        disclosure('Riwayat check-in', () => collection(api, `${base}/checkins`, (entry) => [date(entry.checkin_date), date(entry.checked_in_at, member.program.timezone, true), entry.source], { signal, headers: ['Tanggal', 'Waktu', 'Sumber'], pageKey: `checkin_${member.id}`, page: params.get(`checkin_${member.id}`) ?? 1 })),
    );
}

export function adminMembers(context) {
    const { api, signal, selected, params } = context;
    return [selected ? el('div',{class:'admin-tools'},intake(context), disclosure('Enrollment akun Member existing', enrollmentForm(context))) : empty('Master program belum tersedia pada halaman pilihan ini.'),
        collection(api, '/admin/program-members', (member, reload) => [member.user.name, member.program.name, status(member.status), `${date(member.start_date)} – ${date(member.end_date)}`, disclosure('Kelola KOL', memberOperations(context, member, reload))], { signal, headers: ['KOL', 'Program', 'Status', 'Periode', 'Tindakan'], page: params.get('page') ?? 1, intro: kolFilters() }),
        el('aside',{class:'privacy-note'},'Daftar berisi enrollment seluruh program, bukan seluruh akun inactive. Data tracker pribadi tidak tersedia bagi Operational Admin.'),
    ];
}

function kolFilters() {
    const query = inputField('kol_query','Cari nama KOL pada halaman ini',{required:false,type:'search'});
    const state = inputField('kol_status','Status',{required:false,options:[['','Semua status'],...Object.keys(transitions).concat(['completed','rejected']).map(value => [value,value])]});
    const feedback = el('p',{role:'status',hidden:true},'Tidak ada KOL yang sesuai pada halaman ini.');
    const filters = el('form',{class:'table-tools',onSubmit:event => event.preventDefault()},query.node,state.node,feedback);
    query.node.querySelector('label').classList.add('sr-only'); query.input.placeholder = 'Cari nama KOL pada halaman ini';
    state.node.querySelector('label').classList.add('sr-only');
    filters.addEventListener('input',() => {
        const rows = [...filters.closest('.async-panel').querySelectorAll('tbody > tr')];
        for (const row of rows) row.hidden = !row.cells[0].textContent.toLocaleLowerCase('id-ID').includes(query.input.value.toLocaleLowerCase('id-ID')) || !!state.input.value && row.cells[2].textContent.toLowerCase() !== state.input.value;
        feedback.hidden = rows.some(row => !row.hidden) || !rows.length;
    });
    return filters;
}

function missionForm(context, mission, refresh) {
    const { api, signal, selected } = context;
    const evidence = mission?.evidence ?? {};
    return mutationForm({ api, path: mission ? `/admin/missions/${mission.id}` : '/admin/missions', method: mission ? 'PUT' : 'POST', signal, label: mission ? 'Simpan perubahan misi' : 'Buat misi', fields: [
        inputField('title', 'Judul misi', { value: mission?.title, maxlength: 255 }), inputField('type', 'Jenis misi', { value: mission?.type, options: [...missionTypes, 'story', 'reels', 'tiktok'].map((value) => [value, value]) }),
        inputField('brief', 'Brief', { type: 'textarea', value: mission?.brief, maxlength: 65535 }),
        inputField('deadline_at', 'Deadline ISO 8601 dengan offset', { value: mission?.deadline_at ? (/(?:Z|[+-]\d\d:\d\d)$/.test(mission.deadline_at) ? mission.deadline_at.replace(/Z$/, '+00:00') : `${mission.deadline_at.replace(' ', 'T')}+00:00`) : '', help: 'Format: YYYY-MM-DDTHH:mm:ss+07:00. Waktu database tanpa offset ditampilkan dalam UTC (+00:00).' }),
        inputField('status', 'Status master', { value: mission?.status, options: ['draft', 'published', 'archived'].map((value) => [value, value]) }),
        inputField('parent_mission_id', 'ID publik misi konten induk (wajib untuk insights)', { required: false, pattern: uuidPattern.source, help: 'API list master belum mengembalikan parent_mission_id. Saat mengedit insights, pilih ulang ID konten induk dari daftar program yang sama.' }),
        inputField('mode', 'Mode bukti', { value: evidence.mode, options: ['link', 'screenshot', 'both', 'either', 'none'].map((value) => [value, value]) }),
        checkField('late_submission_allowed', 'Izinkan submission terlambat', { checked: evidence.late_submission_allowed }), checkField('late_revision_allowed', 'Izinkan revisi terlambat', { checked: evidence.late_revision_allowed }),
    ], body: ({ mode, late_submission_allowed, late_revision_allowed, parent_mission_id, ...values }) => {
        if (!/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}[+-]\d{2}:\d{2}$/.test(values.deadline_at)) throw new Error('Deadline harus memuat tanggal, jam, detik dan offset seperti +07:00.');
        if (values.type === 'content_insights' && !parent_mission_id) throw new Error('Pilih ID publik misi konten induk.');
        return { ...values, ...(!mission ? { program_id: selected.id } : {}), parent_mission_id: parent_mission_id || null, evidence: { mode, late_submission_allowed, late_revision_allowed } };
    }, confirm: 'Simpan master misi? Poin mengikuti aturan aktif server; assignment lama mempertahankan snapshotnya.', onSuccess: refresh });
}

function assignmentForm(context, mission) {
    const { api, signal } = context;
    return remotePanel(() => api.request(`/admin/program-members?page=${context.params.get('assignment_page') ?? 1}`, { signal }), (result) => {
        const candidates = result.data.filter((member) => member.program_id === mission.program_id && ['approved', 'active'].includes(member.status));
        const paging = el('nav', { class: 'state-actions', 'aria-label': 'Pilihan KOL assignment' });
        for (const [url, label] of [[result.prev_page_url, 'KOL sebelumnya'], [result.next_page_url, 'KOL berikutnya']]) {
            if (url) paging.append(hashLink(label, '/admin/missions', { ...Object.fromEntries(context.params), assignment_page: new URL(url, location.origin).searchParams.get('page') }));
        }
        return [candidates.length ? mutationForm({ api, path: `/admin/missions/${mission.id}/assignments`, signal, label: 'Assign misi', fields: [
            inputField('program_member_id', 'KOL approved/active', { options: candidates.map((member) => [member.id, member.user.name]) }), inputField('due_at', 'Tenggat assignment dengan offset', { help: 'YYYY-MM-DDTHH:mm:ss+07:00. Tidak boleh melewati deadline master.' }),
        ], body: (values) => { if (!/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}[+-]\d{2}:\d{2}$/.test(values.due_at)) throw new Error('Tenggat harus memuat detik dan offset timezone.'); return values; }, confirm: 'Assign misi published ini kepada KOL terpilih dengan snapshot aturan poin saat ini?' }) : empty('Tidak ada KOL eligible pada halaman pilihan ini.'), paging];
    }, signal);
}

export function adminMissions(context) {
    const { api, selected, signal, params } = context;
    if (!selected) return empty('Master program belum tersedia.');
    return [el('div',{class:'admin-tools'},disclosure('Buat master misi', missionForm(context, null, context.refresh))),
        collection(api, `/admin/missions?program_id=${selected.id}`, (mission, reload) => el('article', { class: 'panel stack' }, el('h2', {}, mission.title), status(mission.status), facts([['Jenis', mission.type], ['Deadline', `${date(mission.deadline_at, selected.timezone, true)} (${selected.timezone})`], ['Nilai master', `${number(mission.point_value)} poin`], ['ID publik', mission.id]]),
            disclosure('Edit master misi',el('div',{class:'mission-editor'},section('Detail misi',missionForm(context, mission, reload)),section('Tugaskan ke KOL',mission.status === 'published' ? disclosure('Assign KOL',() => assignmentForm(context, mission)) : el('p',{},'Assignment tersedia setelah misi dipublikasikan.'))))), { signal, page: params.get('page') ?? 1 }),
    ];
}

export function adminReview(context) {
    const { api, signal, params, selected } = context;
    const queue = section('Antrean submitted',el('p',{class:'admin-scope'},'Seluruh program · halaman terpilih'),collection(api, '/admin/mission-submissions', assignment => {
        const link = hashLink([el('strong',{},assignment.title),el('p',{},`${date(assignment.due_at,'UTC',true)} UTC`),status(assignment.status),el('span',{},'Review bukti')],'/admin/submissions',{...Object.fromEntries(params),assignment:assignment.id});
        link.classList.add('review-queue-item'); if (params.get('assignment') === assignment.id) link.setAttribute('aria-current','page'); return link;
    },{signal,page:params.get('page') ?? 1}));
    return el('div',{class:'review-grid'},queue,el('section',{class:'review-detail','aria-label':'Detail submission'},params.has('assignment') ? missionDetail({ api, path: `/admin/mission-assignments/${params.get('assignment')}`, signal, admin: true, timezone: 'UTC', back: hashLink('Kembali ke antrean', '/admin/submissions', Object.fromEntries([...params].filter(([key]) => key !== 'assignment'))) }) : empty('Pilih submission dari antrean untuk meninjau bukti.')));
}

export function adminParticipation(context, reports = false) {
    const { api, selected, signal, params } = context;
    if (!selected) return empty('Program belum tersedia.');
    const path = `/admin/programs/${selected.id}/participation`;
    return section(reports ? 'Laporan partisipasi program' : 'Rekap partisipasi non-kesehatan', el('p', {}, 'Rekap check-in, misi, dan poin untuk seluruh periode enrollment dalam program terpilih. Berat badan dan foto tubuh bersifat privat.'),
        downloadButton(api, 'Ekspor CSV partisipasi', `/api${path}/export`, 'hai-participation.csv', signal),
        collection(api, path, (row) => [row.id, status(row.status), `${date(row.start_date)} – ${date(row.end_date)}`, number(row.checkins), number(row.submitted_missions), number(row.approved_missions), number(row.point_balance),
            disclosure('Check-in KOL', () => collection(api, `/admin/program-members/${row.id}/checkins`, (entry) => [date(entry.checkin_date), date(entry.checked_in_at, selected.timezone, true)], { signal, headers: ['Tanggal', 'Waktu'], pageKey: `checkin_${row.id}`, page: params.get(`checkin_${row.id}`) ?? 1 }))],
        { signal, headers: ['ID enrollment', 'Status', 'Periode', 'Check-in', 'Submitted', 'Approved', 'Saldo poin', 'Riwayat'], page: params.get('page') ?? 1 }));
}

function ruleForm(context, rule, refresh) {
    const { api, signal } = context;
    return mutationForm({ api, path: `/admin/point-rules${rule ? `/${rule.id}` : ''}`, method: rule ? 'PUT' : 'POST', signal, idempotent: true, label: 'Terbitkan versi aturan', fields: [
        inputField('event_type', 'Event Phase 1', { value: rule?.event_type, options: (rule ? [rule.event_type] : eventTypes).map((event) => [event, event]) }), inputField('points', 'Poin', { type: 'number', value: rule?.points, min: 0, max: 1000000, step: 1 }), checkField('ranking_eligible', 'Eligible leaderboard', { checked: rule?.ranking_eligible }), reasonField(),
    ], body: (values) => ({ ...values, points: Number(values.points) }), confirm: 'Terbitkan versi baru dan tutup aturan aktif event ini? Master misi mengikuti nilai baru; ledger dan assignment lama tetap memakai snapshotnya.', onSuccess: refresh });
}

export function adminPoints(context) {
    const { api, signal, params, selected } = context;
    return [params.has('member') ? [hashLink('Pilih KOL lain', '/admin/points', Object.fromEntries([...params].filter(([key]) => !['member', 'ledger_page'].includes(key)))), section('Enrollment terpilih', el('p', {}, params.get('member')), el('p', {}, 'Waktu transaksi ditampilkan dalam UTC.')), walletPanel({ ...context, path: `/admin/program-members/${params.get('member')}`, admin: true, timezone: 'UTC' })]
        : section('Pilih wallet KOL · seluruh program', collection(api, '/admin/program-members', (member) => [member.user.name, member.program.name, hashLink('Buka ledger', '/admin/points', { ...Object.fromEntries(params), member: member.id })], { signal, headers: ['KOL', 'Program', 'Ledger'], page: params.get('page') ?? 1 })),
        selected ? leaderboardPanel({ ...context, path: `/admin/programs/${selected.id}`, routePath: '/admin/points', key: 'program' }) : null,
        section('Aturan poin Phase 1', disclosure('Buat versi aturan', ruleForm(context, null, context.refresh)),
            collection(api, '/admin/point-rules', (rule, reload) => eventTypes.includes(rule.event_type) ? el('article', { class: 'list-row stack' }, el('h3', {}, rule.event_type), facts([['Poin', number(rule.points)], ['Ranking', rule.ranking_eligible ? 'Eligible' : 'Tidak'], ['Status', rule.is_active ? 'Aktif' : 'Riwayat'], ['Efektif mulai (UTC)', date(rule.effective_from, 'UTC', true)], ['Efektif sampai (UTC)', rule.effective_until ? date(rule.effective_until, 'UTC', true) : 'Terbuka']]),
                rule.is_active ? [disclosure('Versi aturan baru', ruleForm(context, rule, reload)), disclosure('Retire aturan', mutationForm({ api, path: `/admin/point-rules/${rule.id}`, method: 'DELETE', signal, fields: [reasonField()], label: 'Retire versi aturan', confirm: 'Retire aturan aktif? Event baru membutuhkan konfigurasi kembali; check-in/misi dapat ditolak sampai aturan baru tersedia.', onSuccess: reload }))] : null,
            ) : el('p', {}, 'Aturan di luar Phase 1 disembunyikan.'), { signal, page: params.get('rule_page') ?? 1, pageKey: 'rule_page' })),
    ];
}

export function adminDashboard(context) {
    const { api, selected, signal, params } = context;
    if (!selected) return empty('Master program belum tersedia.');
    return remotePanel(() => Promise.all([
        api.request('/admin/program-members', {signal}), api.request('/admin/mission-submissions', {signal}),
        api.request(`/admin/missions?program_id=${selected.id}`, {signal}), api.request(`/admin/programs/${selected.id}/participation`, {signal}),
    ]), ([members, submissions, missions, participation]) => [
        el('div',{class:'admin-kpis'},
            kpi('KOL aktif',members.data.filter(member => member.status === 'active').length,'people','Seluruh program · halaman pertama'),
            kpi('Submission menunggu',submissions.data.length,'missions','Seluruh program · halaman pertama'),
            kpi('Check-in tercatat',participation.data.reduce((sum,row) => sum + row.checkins,0),'calendar','Program terpilih · halaman pertama'),
            kpi('Misi published',missions.data.filter(mission => mission.status === 'published').length,'rows','Program terpilih · halaman pertama')),
        el('div',{class:'dashboard-columns'},
            section('Tingkat check-in harian', dataState({title:'Tren harian belum tersedia',message:'Rekap partisipasi program tersedia melalui laporan.'}),hashLink('Buka rekap partisipasi','/admin/participation',Object.fromEntries(params))),
            section('Misi jatuh tempo',missions.data.filter(mission => mission.status === 'published').length ? missions.data.filter(mission => mission.status === 'published').slice(0,5).map(mission => el('article',{class:'deadline-row'},el('strong',{},mission.title),el('p',{},date(mission.deadline_at,selected.timezone,true)),el('span',{class:'points-chip'},`${number(mission.point_value)} poin`))) : empty('Belum ada misi published.'),hashLink('Lihat semua','/admin/missions',Object.fromEntries(params)))),
        section('Antrean review terbaru',el('p',{class:'admin-scope'},'Seluruh program · halaman pertama'),table(['Misi','Tenggat (UTC)','Poin','Status','Review'],submissions.data.map(assignment => [assignment.title,date(assignment.due_at,'UTC',true),number(assignment.point_value),status(assignment.status),hashLink('Review bukti','/admin/submissions',{...Object.fromEntries(params),assignment:assignment.id})])),hashLink('Buka antrean','/admin/submissions',Object.fromEntries(params))),
        disclosure('Rekap partisipasi',adminParticipation(context)),
    ],signal);
}

function kpi(label,value,glyph,scope) {
    return el('section',{class:'panel admin-kpi'},el('span',{class:'entry-icon'},icon(glyph)),el('h2',{},label),el('strong',{class:'metric'},number(value)),el('p',{},scope));
}

export function adminProfile({ api, signal }) {
    return remotePanel(() => api.request('/me', { signal }), ({ data }) => section('Akun Operational Admin', facts([['Nama', data.name], ['Email', data.email], ['Role', data.role]]), el('p', {}, 'API belum menyediakan perubahan profil atau credential Admin. Hubungi pengelola akun melalui proses administrasi terpercaya.')), signal);
}
