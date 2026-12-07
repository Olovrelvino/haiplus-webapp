import { el, icon, button } from '../components/ui.js';
import { inputField, mutationForm, disclosure } from '../components/forms.js';
import { section, facts, status, number, date, collection, remotePanel, hashLink, externalLink, downloadButton, privateImage, empty } from '../components/data.js';
import { requireConsent } from './member.js';
import { avatar } from '../layouts/shells.js';
import { validateScreenshots } from '../components/screenshot-files.js';

function submissionReview({ api, path, signal, data, refresh, timezone, onReviewed, historyPaging }) {
    const versions = data.submissions ?? [];
    const latest = data.latest_submission ?? versions[0];
    const screenshot = (asset, version) => {
        const label = `Screenshot bukti versi ${number(version)}`;
        const preview = privateImage(api, asset.download_url, label, signal, { autoLoad: true, lazy: true, modal: true });
        preview.classList.add('review-screenshot-preview');
        return el('div', { class: 'review-screenshot' }, preview);
    };
    const contentLink = url => {
        const open = externalLink(icon('external-link'), url);
        open.setAttribute('aria-label', 'Buka link konten di tab baru');
        open.setAttribute('title', 'Buka link konten');
        const link = externalLink(url, url);
        link.className = 'review-content-url';
        return el('div', { class: 'review-content-link' }, icon('link'),
            el('div', { class: 'review-content-link-scroll', tabindex: '0', role: 'region', 'aria-label': 'Link konten, geser horizontal untuk membaca URL lengkap' }, link), open);
    };
    const evidence = (version) => el('div', { class: 'review-version-evidence' },
        version.content_url ? contentLink(version.content_url) : null,
        version.assets.length ? el('div', { class: 'review-screenshots' }, version.assets.map(asset => screenshot(asset, version.version))) : null);
    const timeline = el('aside', { class: 'review-timeline', 'aria-label': 'Riwayat submission dan review' }, el('h3', {}, 'Riwayat'),
        el('ol', {}, versions.map(version => el('li', {}, el('div', { class: 'review-history-heading' }, el('strong', {}, `Versi ${number(version.version)} dikirim`), status(version.status)),
            el('time', {}, date(version.submitted_at, timezone, true)),
            version.reviews.map(item => el('div', { class: 'review-note' }, status(item.decision), el('p', { class: 'preserve-lines' }, item.comment), el('time', {}, date(item.reviewed_at, timezone, true)))),
            version.id !== latest?.id ? evidence(version) : null)),
        el('li', {}, el('strong', {}, 'Misi ditugaskan'), el('time', {}, date(data.assigned_at, timezone, true)))), historyPaging);
    let review;
    if (data.status === 'submitted' && latest?.status === 'submitted') {
        const decision = inputField('decision', 'Keputusan', { type: 'hidden', value: 'approved' });
        const comment = inputField('comment', 'Catatan untuk KOL', { type: 'textarea', maxlength: 1000, placeholder: 'Tuliskan hasil review atau alasan penolakan…', help: 'Wajib diisi untuk setiap keputusan.' });
        review = mutationForm({ api, path: `${path}/submissions/${latest.id}/review`, signal,
            label: `Approve · +${number(data.point_value)} poin`, fields: [decision, comment],
            body: values => ({ ...values, comment: values.comment.trim() }),
            confirm: values => values.decision === 'approved' ? `Setujui bukti versi ${latest.version}? Kredit ${number(data.point_value)} poin akan diperiksa dan diterbitkan oleh server.` : 'Tolak submission ini? Penolakan bersifat final untuk assignment ini, tanpa kredit poin. Member tidak dapat mengirim ulang.', onSuccess: onReviewed ?? refresh });
        review.classList.add('review-decision-form');
        decision.node.hidden = true;
        const approve = review.querySelector('[type=submit]');
        approve.classList.add('button--approve');
        approve.dataset.decision = 'approved';
        approve.prepend(icon('check'));
        const reject = el('button', { type: 'submit', class: 'button button--secondary', 'data-decision': 'rejected' }, icon('close'), 'Reject');
        review.addEventListener('submit', event => {
            decision.input.value = event.submitter?.dataset.decision ?? 'approved';
        }, true);
        review.append(el('div', { class: 'review-decisions' }, reject, approve),
            el('p', { class: 'review-points-note' }, 'Poin diterbitkan sekali saat approve dan tercatat di ledger.'));
        const observer = new MutationObserver(() => {
            reject.disabled = approve.disabled;
        });
        observer.observe(approve, { attributes: true, attributeFilter: ['disabled'] });
        signal?.addEventListener('abort', () => observer.disconnect(), { once: true });
    }
    const memberAvatar = avatar(data.member_name);
    memberAvatar.className = 'review-member-icon';
    return el('div', { class: 'review-submission' },
        el('header', { class: 'review-submission-header' }, memberAvatar,
            el('div', {}, el('h2', {}, data.member_name), el('p', {}, latest ? `Submission v${number(latest.version)} · WIB` : 'WIB'), data.overdue ? el('strong', { class: 'overdue' }, 'Overdue') : null), status(data.status)),
        facts([['Misi', data.title], ['Deadline KOL', date(data.due_at, timezone, true)], ['Poin jika disetujui', `+${number(data.point_value)} · ${data.type.replaceAll('_', ' ')}`]]),
        el('section', { class: 'review-evidence-section', 'aria-label': 'Bukti submission' },
            el('h3', {}, latest ? `Bukti · versi ${number(latest.version)}` : 'Bukti'),
            latest?.content_url ? contentLink(latest.content_url) : null,
            el('p', { class: 'review-evidence-caption' }, latest ? `Screenshot (${number(latest.assets.length)}) · klik gambar untuk memperbesar` : 'Belum ada submission.'),
            el('div', { class: 'review-proof-history' },
                latest?.assets.length ? el('div', { class: 'review-screenshots' }, latest.assets.map(asset => screenshot(asset, latest.version))) : el('p', { class: 'review-no-screenshot' }, 'Tidak ada screenshot pada versi ini.'), timeline)),
        review);
}

export function missionDetail({ api, path, signal, admin = false, back, timezone = 'UTC', onReviewed,
    historyPage = new URLSearchParams(location.search).get('history_page') ?? 1, onHistoryPage }) {
    let request;
    return remotePanel(() => {
        request ??= api.request(`${path}?history_page=${encodeURIComponent(historyPage)}`, { signal }).finally(() => { request = null; });
        return request;
    }, ({ data }, refresh) => {
        const historyPaging = el('nav', { class: 'state-actions', 'aria-label': 'Halaman riwayat submission' });
        for (const [key, label] of [['prev_page_url', 'Sebelumnya'], ['next_page_url', 'Berikutnya']]) {
            const url = data.submission_history?.[key];
            if (!url) continue;
            const page = Number(new URL(url, location.origin).searchParams.get('history_page'));
            if (!Number.isSafeInteger(page) || page < 1) continue;
            historyPaging.append(onHistoryPage ? button(label, () => onHistoryPage(page), 'secondary')
                : hashLink(label, location.pathname, { ...Object.fromEntries(new URLSearchParams(location.search)), history_page: page }));
        }
        if (historyPaging.childNodes.length) historyPaging.prepend(el('span', {}, `Halaman ${number(data.submission_history.current_page)}`));
        if (admin) return submissionReview({ api, path, signal, data, refresh, timezone, onReviewed, historyPaging });
        const versions = data.submissions ?? [];
        const latest = data.latest_submission ?? versions[0];
        const canSubmit = !admin && ['to_do', 'revision'].includes(data.status) && (!data.overdue || data.evidence[data.status === 'revision' ? 'late_revision_allowed' : 'late_submission_allowed']);
        const mode = data.evidence.mode;
        const fields = [
            ...(['link', 'both', 'either'].includes(mode) ? [inputField('content_url', 'Link konten', { type: 'url', maxlength: 2048, required: ['link', 'both'].includes(mode) })] : []),
            ...(['screenshot', 'both', 'either'].includes(mode) ? [inputField('screenshot', 'Screenshot bukti', { type: 'file', multiple: true,
                accept: '.jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp', required: ['screenshot', 'both'].includes(mode),
                help: 'Maksimal 3 gambar, masing-masing 5 MB. JPG, JPEG, PNG, atau WebP; maksimal 8192 px per sisi dan 16 megapiksel. Gambar dioptimalkan ke WebP, maksimal 1920 px tanpa crop.' })] : []),
        ];
        const screenshotField = fields.find(field => field.name === 'screenshot');
        let checkedFiles = [];
        let validationVersion = 0;
        screenshotField?.input.addEventListener('change', async () => {
            const current = ++validationVersion;
            const files = [...screenshotField.input.files];
            checkedFiles = [];
            screenshotField.input.setCustomValidity('Tunggu pemeriksaan screenshot selesai.');
            screenshotField.error.hidden = true;
            try {
                await validateScreenshots(files);
                if (signal?.aborted || current !== validationVersion) return;
                checkedFiles = files;
                screenshotField.input.setCustomValidity('');
                screenshotField.input.removeAttribute('aria-invalid');
            } catch (error) {
                if (signal?.aborted || current !== validationVersion) return;
                screenshotField.input.setCustomValidity(error.message);
                screenshotField.input.setAttribute('aria-invalid', 'true');
                screenshotField.error.textContent = error.message;
                screenshotField.error.hidden = false;
            }
        });
        const progressBar = el('progress', { max: 100, 'aria-label': 'Proses upload screenshot' });
        const progressLabel = el('p', {}, 'Menyiapkan upload bukti…');
        const uploadProgress = el('div', { class: 'stack screenshot-upload-progress', hidden: true, role: 'status' }, progressBar, progressLabel);
        const submission = canSubmit ? section(data.status === 'revision' ? 'Kirim revisi' : 'Kirim bukti', el('p', {}, `Mode bukti: ${mode}. Poin masuk setelah approval, bukan saat pengiriman.`),
            mutationForm({ api, path: `${path}/submissions`, fields, signal, multipart: true, label: data.status === 'revision' ? 'Kirim revisi' : 'Kirim submission',
                body: values => {
                    const files = values.screenshot ?? [];
                    if (files.length !== checkedFiles.length || files.some((file, index) => file !== checkedFiles[index])) throw new Error('Tunggu pemeriksaan screenshot selesai atau pilih ulang gambar.');
                    if (mode === 'either' && !values.content_url && !files.length) throw new Error('Masukkan link atau unggah screenshot.');
                    return values;
                }, onUploadProgress: ({ loaded, total }) => {
                    if (signal?.aborted) return;
                    if (!total) {
                        progressBar.removeAttribute('value');
                        progressLabel.textContent = 'Mengunggah bukti…';
                        return;
                    }
                    const percentage = Math.min(100, Math.round(loaded / total * 100));
                    progressBar.value = percentage;
                    progressLabel.textContent = loaded >= total ? 'Upload selesai. Mengoptimalkan dan menyimpan bukti…' : `Mengunggah bukti ${percentage}%`;
                }, errorMessages: { 413: 'Unggahan melebihi batas server. Maksimal 3 screenshot, masing-masing 5 MB.',
                    503: 'Screenshot belum dapat diproses. Coba lagi nanti atau hubungi pengelola.' }, onSuccess: refresh })) : null;
        if (submission) {
            const form = submission.querySelector('form');
            const submit = form.querySelector('[type=submit]');
            form.append(uploadProgress, el('div', {class:'mission-submit-bar'}, el('p', {}, 'Bukti dicek admin sebelum poin diberikan.'), submit));
            const observer = new MutationObserver(() => {
                uploadProgress.hidden = !form.hasAttribute('aria-busy');
                if (!uploadProgress.hidden) {
                    progressBar.removeAttribute('value');
                    progressLabel.textContent = 'Menyiapkan upload bukti…';
                }
            });
            observer.observe(form, { attributes: true, attributeFilter: ['aria-busy'] });
            signal?.addEventListener('abort', () => observer.disconnect(), { once: true });
        }
        if (!admin && back) back.classList.add('mission-back');
        const revisionNote = !admin && data.status === 'revision' ? latest?.reviews?.find((item) => item.decision === 'revision') ?? latest?.reviews?.[0] : null;
        return [back,
            el('section',{class:'panel stack mission-detail-summary'}, el('p',{class:'mission-type'},data.type.replaceAll('_',' ')),el('h2',{},data.title), el('div', { class: 'state-actions' }, status(data.status), data.overdue ? el('strong', { class: 'overdue' }, 'Overdue') : null),
                facts([[admin ? 'Deadline KOL' : 'Deadline pribadi', date(data.due_at, timezone, true)], ['Poin setelah approval', number(data.point_value)]]),
                disclosure('Ketentuan bukti',el('p', {}, `Bukti: ${mode} · Zona waktu: ${timezone} · Kirim terlambat: ${data.evidence.late_submission_allowed ? 'diizinkan' : 'tidak'} · Revisi terlambat: ${data.evidence.late_revision_allowed ? 'diizinkan' : 'tidak'}`))),
            revisionNote ? el('section', { class: 'panel stack revision-callout', role: 'status' }, el('h2', {}, 'Perlu revisi'), el('p', { class: 'preserve-lines' }, revisionNote.comment), el('p', { class: 'admin-scope' }, `Ditinjau ${date(revisionNote.reviewed_at, timezone, true)}`)) : null,
            section('Brief', el('p', { class: 'preserve-lines' }, data.brief)),
            data.evidence.deliverables?.length ? section('Deliverables', el('ul', {}, data.evidence.deliverables.map(item => el('li', {}, item)))) : null,
            !admin && !canSubmit && data.overdue ? el('p', { class: 'form-feedback' }, 'Tenggat telah lewat dan kebijakan misi tidak menerima pengiriman ini. Hubungi Operational Admin.') : null,
            submission,
            section('Riwayat bukti dan review', versions.length ? versions.map((version) => el('article', { class: 'list-row stack' },
                el('h3', {}, `Versi ${number(version.version)}`), status(version.status), el('p', {}, date(version.submitted_at, timezone, true)),
                version.content_url ? externalLink('Buka konten', version.content_url) : null,
                version.assets.map((asset) => el('div', { class: 'stack' }, privateImage(api, asset.download_url, 'Lihat screenshot bukti', signal), downloadButton(api, 'Unduh screenshot', asset.download_url, 'hai-mission-evidence', signal))),
                version.reviews.map((item) => el('div', { class: 'review-note stack' }, status(item.decision), el('p', { class: 'preserve-lines' }, item.comment), el('p', {}, date(item.reviewed_at, timezone, true)))),
            )) : empty('Belum ada submission.'), historyPaging),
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
                el('nav',{class:'mission-filters','aria-label':'Filter status pada halaman ini'}, [['','Semua'],['to_do','To Do'],['submitted','Submitted'],['rejected','Rejected'],['approved','Approved']].map(([value,label]) => {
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
