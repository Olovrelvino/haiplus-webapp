import { el, icon } from '../components/ui.js';
import { inputField, mutationForm, reasonField, disclosure } from '../components/forms.js';
import { section, facts, status, number, date, collection, remotePanel, hashLink, externalLink, downloadButton, privateImage, empty } from '../components/data.js';
import { requireConsent } from './member.js';

export function missionDetail({ api, path, signal, admin = false, back, timezone = 'UTC' }) {
    return remotePanel(() => api.request(path, { signal }), ({ data }, refresh) => {
        const versions = data.submissions ?? [];
        const latest = versions[0];
        const canSubmit = !admin && ['to_do', 'revision'].includes(data.status) && (!data.overdue || data.evidence[data.status === 'revision' ? 'late_revision_allowed' : 'late_submission_allowed']);
        const mode = data.evidence.mode;
        const fields = [
            ...(['link', 'both', 'either'].includes(mode) ? [inputField('content_url', 'Link konten', { type: 'url', maxlength: 2048, required: ['link', 'both'].includes(mode) })] : []),
            ...(['screenshot', 'both', 'either'].includes(mode) ? [inputField('screenshot', 'Screenshot bukti', { type: 'file', accept: 'image/*', required: ['screenshot', 'both'].includes(mode), help: 'Jenis dan ukuran unggahan diperiksa server sesuai kebijakan program.' })] : []),
        ];
        const submission = canSubmit ? section(data.status === 'revision' ? 'Kirim revisi' : 'Kirim bukti', el('p', {}, `Mode bukti: ${mode}. Poin masuk setelah approval, bukan saat pengiriman.`),
            mutationForm({ api, path: `${path}/submissions`, fields, signal, multipart: true, label: data.status === 'revision' ? 'Kirim revisi' : 'Kirim submission',
                body: (values) => { if (mode === 'either' && !values.content_url && !values.screenshot) throw new Error('Masukkan link atau unggah screenshot.'); return values; }, onSuccess: refresh })) : null;
        if (submission) {
            const form = submission.querySelector('form');
            const submit = form.querySelector('[type=submit]');
            form.append(el('div', {class:'mission-submit-bar'}, el('p', {}, 'Bukti dicek admin sebelum poin diberikan.'), submit));
        }
        const review = admin && data.status === 'submitted' && latest?.status === 'submitted' ? section('Keputusan review',
            mutationForm({ api, path: `${path}/submissions/${latest.id}/review`, signal, label: 'Simpan keputusan', fields: [
                inputField('decision', 'Keputusan', { options: [['approved', 'Approved'], ['revision', 'Minta revisi'], ['rejected', 'Rejected (terminal)']] }),
                inputField('comment', 'Catatan untuk Member', { type: 'textarea', maxlength: 1000 }),
            ], confirm: (values) => values.decision === 'approved' ? `Setujui bukti versi ${latest.version}? Kredit ${number(data.point_value)} poin akan diperiksa dan diterbitkan oleh server.` : values.decision === 'rejected' ? 'Tolak assignment ini? Member tidak dapat mengirim ulang pada assignment yang ditolak.' : 'Kirim permintaan revisi beserta catatan kepada Member?', onSuccess: refresh })) : null;
        if (review) {
            const decision = review.querySelector('[name=decision]');
            const submit = review.querySelector('[type=submit]');
            const tone = () => submit.classList.toggle('button--approve',decision.value === 'approved');
            decision.addEventListener('change',tone); tone();
        }
        if (!admin && back) back.classList.add('mission-back');
        return [back,
            el('section',{class:'panel stack mission-detail-summary'}, el('p',{class:'mission-type'},data.type.replaceAll('_',' ')),el('h2',{},data.title), el('div', { class: 'state-actions' }, status(data.status), data.overdue ? el('strong', { class: 'overdue' }, 'Overdue') : null),
                facts([['Tenggat', date(data.due_at, timezone, true)], ['Poin setelah approval', number(data.point_value)]]),
                disclosure('Ketentuan bukti',el('p', {}, `Bukti: ${mode} · Zona waktu: ${timezone} · Kirim terlambat: ${data.evidence.late_submission_allowed ? 'diizinkan' : 'tidak'} · Revisi terlambat: ${data.evidence.late_revision_allowed ? 'diizinkan' : 'tidak'}`))),
            section('Brief', el('p', { class: 'preserve-lines' }, data.brief)),
            !admin && !canSubmit && data.overdue ? el('p', { class: 'form-feedback' }, 'Tenggat telah lewat dan kebijakan misi tidak menerima pengiriman ini. Hubungi Operational Admin.') : null,
            submission, review,
            section('Riwayat bukti dan review', versions.length ? versions.map((version) => el('article', { class: 'list-row stack' },
                el('h3', {}, `Versi ${number(version.version)}`), status(version.status), el('p', {}, date(version.submitted_at, timezone, true)),
                version.content_url ? externalLink('Buka konten', version.content_url) : null,
                version.assets.map((asset) => el('div', { class: 'stack' }, privateImage(api, asset.download_url, 'Lihat screenshot bukti', signal), downloadButton(api, 'Unduh screenshot', asset.download_url, 'hai-mission-evidence', signal))),
                version.reviews.map((item) => el('div', { class: 'review-note stack' }, status(item.decision), el('p', { class: 'preserve-lines' }, item.comment), el('p', {}, date(item.reviewed_at, timezone, true)))),
            )) : empty('Belum ada submission.')),
            admin && data.status !== 'cancelled' ? disclosure('Batalkan assignment', el('p', {}, 'Cancellation juga membatalkan insights turunan dan membalik kredit positif yang terkait. Riwayat tetap disimpan.'),
                mutationForm({ api, path: `${path}/cancellation`, signal, fields: [reasonField()], label: 'Batalkan assignment', confirm: 'Batalkan assignment dan insights terkait beserta kredit poinnya? Riwayat dipertahankan.', onSuccess: refresh })) : null,
        ];
    }, signal);
}

export function memberMissions(context) {
    const { api, base, signal, selected, params } = context;
    return requireConsent(context, 'program_terms', () => params.has('assignment')
        ? missionDetail({ api, path: `${base}/mission-assignments/${params.get('assignment')}`, signal, timezone: selected.program.timezone, back: hashLink('Kembali ke daftar misi', '/member/missions', { membership: selected.id, program_page: params.get('program_page') }) })
        : collection(api, `${base}/mission-assignments`, (mission) => params.has('status') && params.get('status') !== mission.status ? null : missionCard(mission, selected.program.timezone,
            hashLink('Lihat brief dan bukti', '/member/missions', { membership: selected.id, program_page: params.get('program_page'), assignment: mission.id })),
        { signal, page: params.get('page') ?? 1, intro: (result) => {
            const approved = result.data.filter(mission => mission.status === 'approved').length;
            const filter = params.get('status') ?? '';
            return [el('section', {class:'mission-summary'}, el('strong',{}, `${number(approved)} dari ${number(result.data.length)} misi disetujui`), el('p',{}, 'Pada halaman ini · poin diberikan setelah approval'), el('progress',{max:Math.max(1,result.data.length),value:approved,'aria-label':'Misi disetujui pada halaman ini'})),
                el('nav',{class:'mission-filters','aria-label':'Filter status pada halaman ini'}, [['','Semua'],['to_do','To Do'],['submitted','Submitted'],['revision','Revision'],['approved','Approved']].map(([value,label]) => {
                    const link = hashLink([label, el('span',{},number(result.data.filter(mission => !value || mission.status === value).length))], '/member/missions', {...Object.fromEntries(params),status:value});
                    if (filter === value) link.setAttribute('aria-current','page'); return link;
                })), filter && !result.data.some(mission => mission.status === filter) ? empty('Tidak ada misi dengan status ini pada halaman pilihan.') : null];
        } }));
}

export function missionCard(mission, timezone, link) {
    return el('article', {class:`panel mission-card${mission.overdue ? ' mission-card--overdue' : ''}`},
        el('span',{class:'entry-icon'},icon(['instagram_story','story'].includes(mission.type) ? 'instagram' : 'video')),
        el('p',{class:'mission-type'},mission.type.replaceAll('_',' ')), status(mission.status), el('h2',{},mission.title),
        el('div',{class:'mission-meta'}, el('span',{},icon('calendar'),date(mission.due_at,timezone,true)), mission.overdue ? el('strong',{class:'overdue'},'Overdue') : null, el('strong',{class:'points-chip'},`+${number(mission.point_value)} poin`)),link);
}
